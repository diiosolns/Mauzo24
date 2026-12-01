<?php

namespace App\Services\Inventory;

use App\Models\Operations\StockBatch;
use App\Models\Operations\StockCount;
use App\Models\Operations\StockCountLine;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Operations\BusinessSettings;
use App\Services\Operations\DocumentNumbers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Inventory operations on top of the StockLedger: manual receiving / issuing,
 * adjustments, damaged / expired write-offs, stock counts (reconciliation),
 * valuation and alerts.
 */
class InventoryOperations
{
    /** Movement types a user may choose for a manual adjustment, with their direction. */
    public const MANUAL_TYPES = [
        'receive' => 'in', 'adjustment_in' => 'in',
        'issue' => 'out', 'adjustment_out' => 'out', 'damaged' => 'out', 'expired' => 'out',
    ];

    public function __construct(private StockLedger $ledger, private DocumentNumbers $numbers, private BusinessSettings $settings, private AuditLogger $audit) {}

    public function adjust(Product $product, string $type, float $qty, ?float $unitCost, string $reason, ?int $locationId = null, ?int $batchId = null, ?array $batch = null): StockMovement
    {
        $direction = self::MANUAL_TYPES[$type] ?? throw new RuntimeException(__('Unknown adjustment type.'));
        if (trim($reason) === '') {
            throw new RuntimeException(__('Give a reason for the adjustment.'));
        }
        $ref = 'ADJ-'.now()->format('YmdHis');
        $m = $direction === 'in'
            ? $this->ledger->receive($product, $qty, $unitCost ?? StockLedger::averageCost($product), $type, 'adjustment', $ref,
                ['location_id' => $locationId, 'note' => $reason, 'batch_no' => $batch['batch_no'] ?? null, 'expiry_date' => $batch['expiry_date'] ?? null])
            : $this->ledger->issue($product, $qty, $type, 'adjustment', $ref, ['location_id' => $locationId, 'note' => $reason, 'batch_id' => $batchId]);
        $this->audit->log('stock.adjusted', $product, new: ['type' => $type, 'qty' => $m->quantity, 'value' => $m->total_cost], meta: ['reason' => $reason]);

        return $m;
    }

    /** Start a stock count: snapshot of the system quantity for each product. */
    public function startCount(string $businessid, ?int $locationId, ?string $category, User $user, ?string $notes = null): StockCount
    {
        return DB::transaction(function () use ($businessid, $locationId, $category, $user, $notes) {
            $location = $this->ledger->locationFor($businessid, $locationId);
            $count = StockCount::create(['businessid' => $businessid, 'reference' => DocumentNumbers::placeholder(), 'location_id' => $location->id,
                'status' => 'draft', 'notes' => $notes, 'user_id' => $user->id]);
            $this->numbers->assign($count, 'reference', 'SC');
            $products = Product::where('businessid', $businessid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))
                ->when($category, fn ($q) => $q->where('type', $category))->orderBy('name')->get();
            if ($products->isEmpty()) {
                throw new RuntimeException(__('There are no stock products to count.'));
            }
            $single = StockLocation::where('businessid', $businessid)->where('is_active', true)->count() <= 1;
            foreach ($products as $p) {
                StockCountLine::create(['stock_count_id' => $count->id, 'product_id' => $p->id,
                    'system_qty' => $single ? (float) $p->qnty : $this->ledger->locationBalance($p, $location->id),
                    'unit_cost' => round(StockLedger::averageCost($p), 4)]);
            }

            return $count->fresh('lines.product');
        });
    }

    /** @param  array<int|string, float|string|null>  $counted  line id => counted qty (blank = not counted) */
    public function saveCounts(StockCount $count, array $counted): StockCount
    {
        if ($count->status !== 'draft') {
            throw new RuntimeException(__('This count has already been posted.'));
        }
        foreach ($count->lines as $line) {
            if (array_key_exists($line->id, $counted)) {
                $v = $counted[$line->id];
                $line->update(['counted_qty' => $v === null || $v === '' ? null : max(0, (float) $v)]);
            }
        }

        return $count->fresh('lines.product');
    }

    /** Post differences (counted − system snapshot) as 'count' movements. */
    public function postCount(StockCount $count, User $user): array
    {
        return DB::transaction(function () use ($count, $user) {
            $count = StockCount::whereKey($count->id)->lockForUpdate()->firstOrFail();
            if ($count->status !== 'draft') {
                throw new RuntimeException(__('This count has already been posted.'));
            }
            $gain = 0.0;
            $loss = 0.0;
            $posted = 0;
            foreach ($count->lines()->whereNotNull('counted_qty')->get() as $line) {
                $diff = $line->difference();
                if (abs((float) $diff) < 1e-9) {
                    continue;
                }
                $product = Product::where('businessid', $count->businessid)->find($line->product_id);
                if (! $product) {
                    continue;
                }
                $m = $diff > 0
                    ? $this->ledger->receive($product, $diff, (float) $line->unit_cost, 'count', 'stock_count', $count->reference, ['location_id' => $count->location_id, 'note' => 'Stock count '.$count->reference])
                    : $this->ledger->issue($product, -$diff, 'count', 'stock_count', $count->reference, ['location_id' => $count->location_id, 'note' => 'Stock count '.$count->reference, 'allow_negative' => true]);
                $m->total_cost > 0 ? $gain += $m->total_cost : $loss += -$m->total_cost;
                $posted++;
            }
            $count->update(['status' => 'posted', 'posted_by' => $user->id, 'posted_at' => now()]);
            $this->audit->log('stock.count_posted', $count, new: ['lines' => $posted, 'gain' => round($gain, 2), 'loss' => round($loss, 2)]);

            return ['lines' => $posted, 'gain' => round($gain, 2), 'loss' => round($loss, 2)];
        });
    }

    public function cancelCount(StockCount $count): void
    {
        if ($count->status !== 'draft') {
            throw new RuntimeException(__('Only draft counts can be cancelled.'));
        }
        $count->update(['status' => 'cancelled']);
    }

    /**
     * Stock valuation at average cost, optionally for one location or category.
     *
     * @return array{rows: Collection, quantity: float, value: float}
     */
    public function valuation(string $businessid, ?int $locationId = null, ?string $category = null): array
    {
        $products = Product::where('businessid', $businessid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))
            ->when($category, fn ($q) => $q->where('type', $category))->orderBy('type')->orderBy('name')->get();
        $byLocation = $locationId !== null
            ? StockMovement::where('businessid', $businessid)->where(function ($q) use ($businessid, $locationId) {
                $q->where('location_id', $locationId);
                if ($this->ledger->defaultLocation($businessid)->id === $locationId) {
                    $q->orWhereNull('location_id');
                }
            })->selectRaw('product_id, SUM(quantity) AS q')->groupBy('product_id')->pluck('q', 'product_id')
            : null;
        $rows = $products->map(function (Product $p) use ($byLocation) {
            $qty = $byLocation !== null ? (float) ($byLocation[$p->id] ?? 0) : (float) $p->qnty;
            $avg = StockLedger::averageCost($p);

            return ['id' => $p->id, 'name' => $p->name, 'category' => $p->type, 'unit' => $p->unit, 'qty' => round($qty, 4),
                'avg_cost' => round($avg, 2), 'value' => round(max(0, $qty) * $avg, 2), 'selling_price' => $p->selling_price !== null ? (float) $p->selling_price : null];
        });

        return ['rows' => $rows, 'quantity' => round($rows->sum('qty'), 4), 'value' => round($rows->sum('value'), 2)];
    }

    /** Low / out of stock (reorder levels) and expiring / expired batches. */
    public function alerts(string $businessid): array
    {
        $threshold = (float) config('analytics.low_stock_threshold');
        $low = Product::where('businessid', $businessid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))
            ->whereRaw('qnty <= COALESCE(reorder_level, ?)', [$threshold])->orderBy('qnty')->get();
        $days = (int) $this->settings->get($businessid, 'stock.expiry_alert_days');
        $batches = StockBatch::with('product')->where('businessid', $businessid)->where('qty_remaining', '>', 0)->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString())->orderBy('expiry_date')->get();

        return [
            'out_of_stock' => $low->filter(fn ($p) => (float) $p->qnty <= 0)->values(),
            'low_stock' => $low->filter(fn ($p) => (float) $p->qnty > 0)->values(),
            'expired' => $batches->filter(fn ($b) => $b->expiry_date->lt(now()->startOfDay()))->values(),
            'expiring' => $batches->filter(fn ($b) => ! $b->expiry_date->lt(now()->startOfDay()))->values(),
            'expiry_days' => $days,
        ];
    }
}
