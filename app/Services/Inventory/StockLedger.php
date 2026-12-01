<?php

namespace App\Services\Inventory;

use App\Models\Operations\StockBatch;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Product;
use App\Services\Operations\BusinessSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The single entry point for stock quantity changes (Phase 5).
 *
 *  - Every change writes an IMMUTABLE stock_movements row (type, signed qty,
 *    unit cost, running quantity & value, reference, user).
 *  - product.qnty / product.totalprice (legacy columns read by every screen)
 *    are updated in the same database transaction under a row lock.
 *  - Issues are valued at weighted-average cost (totalprice / qnty), so cost
 *    of goods sold and stock valuation stay consistent.
 *  - Negative stock is refused unless the business enables it
 *    (Settings → Operations → Allow negative stock) or the caller forces it.
 *  - Batch-tracked products consume batches first-expiry-first-out.
 *  - Corrections are new movements (reverse()), never edits.
 */
class StockLedger
{
    public function __construct(private BusinessSettings $settings) {}

    public function lock(string $businessid, int|string $productId): Product
    {
        $product = Product::where('businessid', $businessid)->whereKey($productId)->lockForUpdate()->first();
        if (! $product) {
            throw new RuntimeException(__('Product not found in this business.'));
        }

        return $product;
    }

    public function defaultLocation(string $businessid): StockLocation
    {
        return StockLocation::where('businessid', $businessid)->where('is_default', true)->first()
            ?? StockLocation::create(['businessid' => $businessid, 'name' => 'Main store', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
    }

    public function locationFor(string $businessid, $locationId): StockLocation
    {
        if ($locationId === null || $locationId === '') {
            return $this->defaultLocation($businessid);
        }

        return StockLocation::where('businessid', $businessid)->whereKey($locationId)->where('is_active', true)->first()
            ?? throw new RuntimeException(__('Stock location not found.'));
    }

    public static function averageCost(Product $product): float
    {
        return (float) $product->qnty > 0 ? (float) $product->totalprice / (float) $product->qnty : (float) $product->unitprice;
    }

    /**
     * Stock in. $unitCost = cost per unit (purchase price, production cost, or
     * the average cost for returns/adjustments).
     *
     * @param  array{location_id?: int|null, batch_no?: string|null, expiry_date?: string|null, note?: string|null, user_id?: int|null}  $opts
     */
    public function receive(Product $product, float $qty, float $unitCost, string $type, ?string $refType = null, ?string $refId = null, array $opts = []): StockMovement
    {
        if ($qty <= 0) {
            throw new RuntimeException(__('Quantity must be greater than zero.'));
        }
        $this->assertStockItem($product);

        return $this->inTransaction(function () use ($product, $qty, $unitCost, $type, $refType, $refId, $opts) {
            $p = $this->lock($product->businessid, $product->id);
            $location = $this->locationFor($p->businessid, $opts['location_id'] ?? null);
            $batch = null;
            if (! empty($opts['batch_no']) || $p->track_batches) {
                $batch = StockBatch::create([
                    'businessid' => $p->businessid, 'product_id' => $p->id, 'location_id' => $location->id,
                    'batch_no' => $opts['batch_no'] ?: 'B'.now()->format('ymdHis'), 'expiry_date' => $opts['expiry_date'] ?? null,
                    'qty_received' => $qty, 'qty_remaining' => $qty, 'unit_cost' => $unitCost, 'received_at' => now(),
                ]);
            }
            $value = round($qty * $unitCost, 4);

            return $this->write($p, $location->id, $batch?->id, $type, $qty, $unitCost, $value, $refType, $refId, $opts);
        });
    }

    /**
     * Stock out, valued at average cost. Returns the movement (its unit_cost
     * is the cost of goods for sales).
     *
     * @param  array{location_id?: int|null, note?: string|null, user_id?: int|null, allow_negative?: bool, unit_cost?: float|null, batch_id?: int|null}  $opts
     */
    public function issue(Product $product, float $qty, string $type, ?string $refType = null, ?string $refId = null, array $opts = []): StockMovement
    {
        if ($qty <= 0) {
            throw new RuntimeException(__('Quantity must be greater than zero.'));
        }
        $this->assertStockItem($product);

        return $this->inTransaction(function () use ($product, $qty, $type, $refType, $refId, $opts) {
            $p = $this->lock($product->businessid, $product->id);
            $location = $this->locationFor($p->businessid, $opts['location_id'] ?? null);
            $allowNegative = ($opts['allow_negative'] ?? false) || $this->settings->get($p->businessid, 'stock.allow_negative');
            if (! $allowNegative && $qty > (float) $p->qnty + 1e-9) {
                throw new InsufficientStock(__('Not enough stock for :v1: :v2 available, :v3 requested.', ['v1' => $p->name, 'v2' => $this->fmt((float)$p->qnty), 'v3' => $this->fmt($qty)]));
            }
            $unitCost = $opts['unit_cost'] ?? self::averageCost($p);
            $value = round(-$qty * $unitCost, 4);
            if (! empty($opts['batch_id'])) {
                // Write-off of one specific batch (e.g. expired).
                $batch = StockBatch::where('businessid', $p->businessid)->where('product_id', $p->id)->whereKey($opts['batch_id'])->lockForUpdate()->first()
                    ?? throw new RuntimeException(__('Batch not found for this product.'));
                if ($qty > (float) $batch->qty_remaining + 1e-9) {
                    throw new InsufficientStock(__('Batch :v1 has only :v2 left.', ['v1' => $batch->batch_no, 'v2' => $this->fmt((float)$batch->qty_remaining)]));
                }
                $batch->update(['qty_remaining' => round((float) $batch->qty_remaining - $qty, 4)]);
                $batchId = $batch->id;
            } else {
                $batchId = $p->track_batches ? $this->consumeBatches($p, $qty, $location->id) : null;
            }

            return $this->write($p, $location->id, $batchId, $type, -$qty, $unitCost, $value, $refType, $refId, $opts);
        });
    }

    /** Set the quantity to a counted figure (stock count / correction) with a single signed movement. */
    public function adjustTo(Product $product, float $countedQty, string $type, ?string $refType = null, ?string $refId = null, array $opts = []): ?StockMovement
    {
        return $this->inTransaction(function () use ($product, $countedQty, $type, $refType, $refId, $opts) {
            $p = $this->lock($product->businessid, $product->id);
            $delta = round($countedQty - (float) $p->qnty, 4);
            if (abs($delta) < 1e-9) {
                return null;
            }

            return $delta > 0
                ? $this->receive($p, $delta, self::averageCost($p), $type, $refType, $refId, $opts)
                : $this->issue($p, -$delta, $type, $refType, $refId, $opts + ['allow_negative' => true]);
        });
    }

    /** Move stock between locations: two movements, total quantity and value unchanged. */
    public function transfer(Product $product, float $qty, int $fromLocationId, int $toLocationId, ?string $note = null, ?int $userId = null): array
    {
        if ($fromLocationId === $toLocationId) {
            throw new RuntimeException(__('Choose two different locations.'));
        }

        return $this->inTransaction(function () use ($product, $qty, $fromLocationId, $toLocationId, $note, $userId) {
            $p = $this->lock($product->businessid, $product->id);
            $from = $this->locationFor($p->businessid, $fromLocationId);
            $to = $this->locationFor($p->businessid, $toLocationId);
            $available = $this->locationBalance($p, $from->id);
            if ($qty <= 0 || $qty > $available + 1e-9) {
                throw new InsufficientStock("Only {$this->fmt($available)} of {$p->name} at {$from->name}.");
            }
            $cost = self::averageCost($p);
            $ref = 'TRF-'.now()->format('YmdHis').'-'.$p->id;
            $out = $this->write($p, $from->id, null, 'transfer_out', -$qty, $cost, round(-$qty * $cost, 4), 'transfer', $ref,
                ['note' => $note, 'user_id' => $userId, 'skip_product_update' => true]);
            $in = $this->write($p, $to->id, null, 'transfer_in', $qty, $cost, round($qty * $cost, 4), 'transfer', $ref,
                ['note' => $note, 'user_id' => $userId, 'skip_product_update' => true]);

            return [$out, $in];
        });
    }

    /**
     * Reverse every movement of a reference (e.g. a cancelled sale) with
     * opposite movements at the original unit cost. Idempotent: movements
     * already reversed are skipped.
     */
    public function reverse(string $businessid, string $refType, string $refId, ?string $note = null, ?int $userId = null): int
    {
        return $this->inTransaction(function () use ($businessid, $refType, $refId, $note, $userId) {
            $movements = StockMovement::where('businessid', $businessid)->where('reference_type', $refType)->where('reference_id', $refId)
                ->where('movement_type', '!=', 'reversal')->orderBy('id')->get();
            $reversed = StockMovement::where('businessid', $businessid)->where('reference_type', $refType.'_reversal')->where('reference_id', $refId)->count();
            if ($reversed > 0) {
                return 0;
            }
            $n = 0;
            foreach ($movements as $m) {
                if (in_array($m->movement_type, ['transfer_in', 'transfer_out'], true)) {
                    continue;
                }
                $p = $this->lock($businessid, $m->product_id);
                $qty = -$m->quantity;
                if ($m->batch_id && $qty > 0) {
                    StockBatch::whereKey($m->batch_id)->increment('qty_remaining', $qty);
                } elseif ($m->batch_id && $qty < 0) {
                    StockBatch::whereKey($m->batch_id)->decrement('qty_remaining', -$qty);
                }
                $this->write($p, $m->location_id, $m->batch_id, 'reversal', $qty, $m->unit_cost, round(-$m->total_cost, 4), $refType.'_reversal', $refId,
                    ['note' => $note ?: 'Reversal of '.$m->movement_type, 'user_id' => $userId]);
                $n++;
            }

            return $n;
        });
    }

    /** Quantity held at one location (from the ledger). */
    /**
     * Record the opening balance of a product whose quantity was entered
     * directly (new product form). The product row already holds the stock,
     * so only the ledger entry is written. Skipped when it has movements.
     */
    public function recordOpening(Product $product, ?int $userId = null): ?StockMovement
    {
        $qty = (float) $product->qnty;
        if (abs($qty) < 1e-9 || StockMovement::where('businessid', $product->businessid)->where('product_id', $product->id)->exists()) {
            return null;
        }
        $value = (float) $product->totalprice;

        return $this->write($product, $this->defaultLocation($product->businessid)->id, null, 'opening', $qty, $value / $qty, $value,
            'opening', (string) $product->id, ['user_id' => $userId, 'note' => 'Opening balance', 'skip_product_update' => true]);
    }

    public function locationBalance(Product $product, int $locationId): float
    {
        $default = $this->defaultLocation($product->businessid)->id;
        $movements = StockMovement::where('businessid', $product->businessid)->where('product_id', $product->id);
        if ($locationId !== $default) {
            return round((float) $movements->where('location_id', $locationId)->sum('quantity'), 4);
        }
        // product.qnty is the authoritative total; the default location holds
        // everything not held elsewhere (covers stock entered before the ledger
        // existed or through legacy screens that do not write movements).
        $elsewhere = (float) $movements->whereNotNull('location_id')->where('location_id', '!=', $default)->sum('quantity');

        return round((float) $product->fresh()->qnty - $elsewhere, 4);
    }

    // ───────────────────────── internals ─────────────────────────

    private function write(Product $p, ?int $locationId, ?int $batchId, string $type, float $qty, float $unitCost, float $value,
        ?string $refType, ?string $refId, array $opts): StockMovement
    {
        if (empty($opts['skip_product_update'])) {
            $newQty = round((float) $p->qnty + $qty, 4);
            $newValue = round((float) $p->totalprice + $value, 4);
            if (abs($newQty) < 1e-9) {
                $newQty = 0.0;
                $newValue = 0.0; // no stock → no value (avoids rounding drift)
            }
            $p->forceFill(['qnty' => $newQty, 'totalprice' => $newQty > 0 ? max(0.0, $newValue) : $newValue])->save();
        }

        return StockMovement::create([
            'businessid' => $p->businessid, 'product_id' => $p->id, 'location_id' => $locationId, 'batch_id' => $batchId,
            'movement_type' => $type, 'quantity' => $qty, 'unit_cost' => round($unitCost, 4), 'total_cost' => $value,
            'qty_after' => (float) $p->qnty, 'value_after' => (float) $p->totalprice,
            'reference_type' => $refType, 'reference_id' => $refId, 'note' => isset($opts['note']) ? mb_substr((string) $opts['note'], 0, 500) : null,
            'user_id' => $opts['user_id'] ?? Auth::id(),
        ]);
    }

    /** First-expiry-first-out; returns the first batch used (for the movement reference). */
    private function consumeBatches(Product $p, float $qty, int $locationId): ?int
    {
        $remaining = $qty;
        $first = null;
        $batches = StockBatch::where('businessid', $p->businessid)->where('product_id', $p->id)->where('qty_remaining', '>', 0)
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')->orderBy('expiry_date')->orderBy('id')->lockForUpdate()->get();
        foreach ($batches as $b) {
            if ($remaining <= 1e-9) {
                break;
            }
            $take = min($remaining, (float) $b->qty_remaining);
            $b->update(['qty_remaining' => round((float) $b->qty_remaining - $take, 4)]);
            $first ??= $b->id;
            $remaining -= $take;
        }

        return $first;
    }

    private function assertStockItem(Product $product): void
    {
        if ($product->cat === 'Service') {
            throw new RuntimeException(__(':v1 is a service and does not hold stock.', ['v1' => $product->name]));
        }
    }

    private function inTransaction(callable $fn): mixed
    {
        return DB::transactionLevel() > 0 ? $fn() : DB::transaction($fn);
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2), '0'), '.');
    }
}
