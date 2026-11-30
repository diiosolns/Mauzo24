<?php

namespace App\Services\Inventory;

use App\Models\Product;
use RuntimeException;

/**
 * Product stock mutations. Must be called inside DB::transaction(); rows are
 * locked (SELECT ... FOR UPDATE) so two concurrent sales cannot both pass the
 * stock check and oversell. Lookups are restricted to the given business.
 */
class StockService
{
    public function lockProduct(string $businessid, int|string $productId): Product
    {
        $product = Product::forBusiness($businessid)->whereKey($productId)->lockForUpdate()->first();

        if (! $product) {
            throw new RuntimeException('Product not found in this business.');
        }

        return $product;
    }

    /** Current average unit cost (legacy formula totalprice / qnty). */
    public function averageCost(Product $product): float
    {
        return (float) $product->qnty != 0.0 ? (float) $product->totalprice / (float) $product->qnty : 0.0;
    }

    /**
     * Decrease stock for a sale using the legacy arithmetic
     * (qnty -= n; totalprice -= n * unitprice; both floored at 0).
     */
    public function removeForSale(Product $product, float $qnty): void
    {
        $product->qnty = max(0, (float) $product->qnty - $qnty);
        $product->totalprice = max(0, (float) $product->totalprice - ($qnty * (float) $product->unitprice));
        $product->save();
    }

    /** Increase stock for a purchase: qnty += n; totalprice += line total. */
    public function addForPurchase(Product $product, float $qnty, float $lineTotal): void
    {
        $product->qnty = (float) $product->qnty + $qnty;
        $product->totalprice = (float) $product->totalprice + $lineTotal;
        $product->save();
    }

    /** Scan-flow purchase: legacy adds qnty * unitprice to totalprice. */
    public function addAtUnitPrice(Product $product, float $qnty): void
    {
        $this->addForPurchase($product, $qnty, $qnty * (float) $product->unitprice);
    }

    public function assertAvailable(Product $product, float $qnty): void
    {
        if ($qnty <= 0) {
            throw new RuntimeException('Quantity can not be zero: '.$product->name);
        }
        if ($qnty > (float) $product->qnty) {
            throw new RuntimeException('Quantity exceeds available stock for product: '.$product->name);
        }
    }
}
