<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Subscriptions\FeatureGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creating and editing catalogue items, shared by the web forms and the API (Phase 9).
 * Opening stock goes through the stock ledger; later quantity changes must use
 * stock adjustments, receipts or sales, never a direct edit (API).
 */
class ProductCatalog
{
    public const EDITABLE = ['name', 'type', 'cat', 'unit', 'selling_price', 'unitprice', 'reorder_level', 'variant_of', 'variant_label', 'track_batches', 'tax_exempt', 'remarks'];

    public function __construct(private FeatureGate $gate, private StockLedger $ledger, private AuditLogger $audit) {}

    public function create(string $businessid, array $data, User $user): Product
    {
        if (! $this->gate->canAdd($businessid, 'limit.products', Product::where('businessid', $businessid)->count())) {
            throw new RuntimeException(__('Your plan allows :v1 products. Upgrade the subscription to add more.', ['v1' => $this->gate->limit($businessid, 'limit.products')]));
        }

        // Empty form fields mean "not set".
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

        $product = DB::transaction(function () use ($businessid, $data, $user) {
            $qty = (float) ($data['qnty'] ?? 0);
            $unit = (float) ($data['unitprice'] ?? 0);
            $product = Product::create([
                'businessid' => $businessid,
                'name' => $data['name'],
                'type' => $data['type'] ?? '',
                'cat' => $data['cat'] ?? 'Item',
                'qnty' => $qty,
                'unitprice' => $unit,
                'totalprice' => isset($data['totalprice']) ? (float) $data['totalprice'] : round($qty * $unit, 2),
                'reorder_level' => $data['reorder_level'] ?? null,
                'selling_price' => $data['selling_price'] ?? null,
                'unit' => ($data['unit'] ?? null) ?: null,
                'variant_of' => ($data['variant_of'] ?? null) ?: null,
                'variant_label' => ($data['variant_label'] ?? null) ?: null,
                'track_batches' => (bool) ($data['track_batches'] ?? false),
                'tax_exempt' => (bool) ($data['tax_exempt'] ?? false),
                'remarks' => $data['remarks'] ?? null,
                'approval' => 'Accepted',
                'status' => 'Closed',
                'userid' => $user->id,
                'barcode' => ($data['barcode'] ?? null) ?: 'TMP'.Str::uuid(),   // unique placeholder until the id is known
            ]);
            if (empty($data['barcode'])) {
                $product->barcode = str_pad((string) $product->id, 8, '0', STR_PAD_LEFT);
                $product->save();
            }
            $this->ledger->recordOpening($product, $user->id);

            return $product;
        });
        $this->audit->log('product.created', $product, new: $product->only(['name', 'cat', 'qnty', 'unitprice', 'selling_price']));

        return $product;
    }

    /** Edits catalogue details only (no quantity / stock value: those go through the stock ledger). */
    public function update(Product $product, array $data): Product
    {
        $data = array_map(fn ($v) => $v === '' ? null : $v, array_intersect_key($data, array_flip(self::EDITABLE)));
        $old = $product->only(array_keys($data));
        $product->fill($data)->save();
        $this->audit->log('product.updated', $product, $old, $product->only(array_keys($data)));

        return $product;
    }
}
