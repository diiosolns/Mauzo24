<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Services\Operations\BusinessSettings;
use RuntimeException;

/**
 * Compatibility facade used by the original sales / purchase screens.
 * Since Phase 5 every change goes through StockLedger, so these screens
 * also write immutable stock movements, value issues at average cost and
 * respect the business's negative-stock rule.
 */
class StockService
{
    public function __construct(private StockLedger $ledger, private BusinessSettings $settings) {}

    public function lockProduct(string $businessid, int|string $productId): Product
    {
        return $this->ledger->lock($businessid, $productId);
    }

    public function averageCost(Product $product): float
    {
        return StockLedger::averageCost($product);
    }

    public function removeForSale(Product $product, float $qnty, ?string $transid = null): void
    {
        $this->ledger->issue($product, $qnty, 'sale', 'sale', $transid);
        $product->refresh();
    }

    public function addForPurchase(Product $product, float $qnty, float $lineTotal, ?string $transid = null): void
    {
        $this->ledger->receive($product, $qnty, $qnty > 0 ? $lineTotal / $qnty : 0, 'purchase', 'purchase', $transid);
        $product->refresh();
    }

    public function addAtUnitPrice(Product $product, float $qnty, ?string $transid = null): void
    {
        $this->addForPurchase($product, $qnty, $qnty * (float) $product->unitprice, $transid);
    }

    public function assertAvailable(Product $product, float $qnty): void
    {
        if ($qnty <= 0) {
            throw new RuntimeException(__('Quantity can not be zero: :v1', ['v1' => $product->name]));
        }
        if ($qnty > (float) $product->qnty && ! $this->settings->get($product->businessid, 'stock.allow_negative')) {
            throw new RuntimeException(__('Quantity exceeds available stock for product: :v1', ['v1' => $product->name]));
        }
    }
}
