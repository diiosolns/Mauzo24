<?php

namespace App\Services\Specialized;

use App\Models\Product;
use App\Models\Production;
use App\Models\ProductionDetail;
use App\Models\Ratio;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockLedger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Production (Phase 5) on the legacy `production` / `prod_detail` / `ratios`
 * tables. A recipe (bill of materials) is a set of `ratios` rows of type 2:
 * item1_value units of material item1_id per item2_value units of product
 * item2_id. A production run consumes materials at average cost and puts the
 * output into stock at the total cost (materials + optional extra costs).
 */
class ProductionService
{
    public function __construct(private StockLedger $stock, private AuditLogger $audit) {}

    /** @return Collection<int, Ratio> */
    public function recipe(string $businessid, int $productId): Collection
    {
        return Ratio::with('material')->where('businessid', $businessid)->where('type', Ratio::MATERIAL_TO_PRODUCT)
            ->where('item2_id', $productId)->where('status', 'Active')->get();
    }

    public function saveRecipeLine(string $businessid, int $productId, int $materialId, float $materialQty, float $outputQty, User $user): Ratio
    {
        if ($productId === $materialId) {
            throw new RuntimeException(__('A product cannot be its own material.'));
        }
        foreach ([$productId, $materialId] as $id) {
            if (! Product::where('businessid', $businessid)->whereKey($id)->exists()) {
                throw new RuntimeException(__('Product not found in this business.'));
            }
        }
        if ($materialQty <= 0 || $outputQty <= 0) {
            throw new RuntimeException(__('Quantities must be greater than zero.'));
        }

        return Ratio::updateOrCreate(
            ['businessid' => $businessid, 'type' => Ratio::MATERIAL_TO_PRODUCT, 'item1_id' => $materialId, 'item2_id' => $productId],
            ['userid' => $user->id, 'name' => Product::find($materialId)->name.' → '.Product::find($productId)->name, 'item1_value' => $materialQty, 'item2_value' => $outputQty,
                'ratio' => rtrim(rtrim(number_format($materialQty, 4, '.', ''), '0'), '.').':'.rtrim(rtrim(number_format($outputQty, 4, '.', ''), '0'), '.'),
                'remark' => '', 'tbl' => 'product', 'status' => 'Active']
        );
    }

    /**
     * Run production. $materials overrides the recipe: [material_id => qty used].
     */
    public function run(string $businessid, int $productId, float $outputQty, User $user, ?array $materials = null, float $extraCost = 0.0, ?int $locationId = null, ?string $remarks = null): Production
    {
        if ($outputQty <= 0) {
            throw new RuntimeException(__('Output quantity must be greater than zero.'));
        }
        $product = Product::where('businessid', $businessid)->find($productId) ?? throw new RuntimeException(__('Product not found in this business.'));
        if ($materials === null) {
            $recipe = $this->recipe($businessid, $productId);
            if ($recipe->isEmpty()) {
                throw new RuntimeException(__(':v1 has no recipe. Add materials to its recipe or enter the materials used.', ['v1' => $product->name]));
            }
            $materials = $recipe->mapWithKeys(fn (Ratio $r) => [$r->item1_id => round($r->perUnit() * $outputQty, 4)])->all();
        }
        $materials = array_filter($materials, fn ($q) => (float) $q > 0);
        if (! $materials) {
            throw new RuntimeException(__('Enter at least one material used.'));
        }

        return DB::transaction(function () use ($businessid, $product, $outputQty, $user, $materials, $extraCost, $locationId, $remarks) {
            $run = Production::create([
                'businessid' => $businessid, 'productionid' => 'PRD-TMP-'.bin2hex(random_bytes(3)), 'productid' => $product->id, 'userid' => $user->id,
                'qnty' => $outputQty, 'totalprice' => 0, 'remarks' => $remarks, 'approval' => 'Accepted', 'status' => 'Closed',
                'productioncreated_at' => now()->toDateString(), 'location_id' => $locationId,
            ]);
            $run->forceFill(['productionid' => 'PRD-'.str_pad((string) $run->id, 6, '0', STR_PAD_LEFT)])->save();
            $total = 0.0;
            foreach ($materials as $materialId => $qty) {
                $material = Product::where('businessid', $businessid)->find($materialId) ?? throw new RuntimeException(__('Material not found in this business.'));
                $m = $this->stock->issue($material, (float) $qty, 'production_out', 'production', $run->productionid, ['location_id' => $locationId, 'note' => 'Used for '.$product->name]);
                $cost = round(-$m->total_cost, 2);
                ProductionDetail::create(['businessid' => $businessid, 'userid' => $user->id, 'productionid' => $run->productionid, 'materialid' => $material->id,
                    'name' => $material->name, 'qnty' => (float) $qty, 'unit_cost' => $m->unit_cost, 'total_cost' => $cost, 'ratioid' => 0, 'status' => 'Active']);
                $total += $cost;
            }
            $total = round($total + max(0, $extraCost), 2);
            $unitCost = round($total / $outputQty, 4);
            $this->stock->receive($product, $outputQty, $unitCost, 'production_in', 'production', $run->productionid, ['location_id' => $locationId, 'note' => 'Production '.$run->productionid]);
            $run->forceFill(['totalprice' => $total, 'unit_cost' => $unitCost, 'posted_at' => now()])->save();
            $this->audit->log('production.posted', $run, new: ['product' => $product->name, 'qty' => $outputQty, 'cost' => $total]);

            return $run->fresh();
        });
    }

    /** Undo a run while its output is still in stock: materials come back, output goes out. */
    public function cancel(Production $run, User $user, string $reason): Production
    {
        return DB::transaction(function () use ($run, $user, $reason) {
            $run = Production::where('businessid', $run->businessid)->whereKey($run->id)->lockForUpdate()->firstOrFail();
            if ($run->cancelled_at) {
                throw new RuntimeException(__('This production run has already been cancelled.'));
            }
            $product = Product::where('businessid', $run->businessid)->find($run->productid);
            if ($product && (float) $product->qnty + 1e-9 < (float) $run->qnty) {
                throw new RuntimeException(__('Part of this run\'s output has already been sold or used; it can no longer be cancelled.'));
            }
            $this->stock->reverse($run->businessid, 'production', $run->productionid, 'Production '.$run->productionid.' cancelled: '.$reason, $user->id);
            $run->forceFill(['status' => 'Cancelled', 'cancelled_at' => now(), 'remarks' => trim(($run->remarks ? $run->remarks.' · ' : '').'Cancelled: '.$reason)])->save();
            $this->audit->log('production.cancelled', $run, meta: ['reason' => $reason]);

            return $run;
        });
    }
}
