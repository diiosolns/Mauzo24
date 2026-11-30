<?php

namespace App\Support\Legacy;

/**
 * Transaction type vocabulary found in production code paths.
 *
 * transactions.type    : 'Income' (sales), 'Purchase', 'Sales' (queried, never written),
 *                        arbitrary request value from scan_store (now restricted)
 * transactions.category: 'Invoice' (sale), 'Bill' (purchase), or = type (scan_store)
 * transactions.transname: 'Sales', 'Purchases', or type (scan_store)
 * trans_detail.type    : 'Sale' (product line), 'Income' (service line from dropdown), 'Purchase'
 *
 * Writers keep using the legacy literals; readers should use normalise().
 */
final class TransactionTypes
{
    public const SALE = 'Income';        // canonical transactions.type for a sale

    public const PURCHASE = 'Purchase';

    public const DETAIL_PRODUCT_SALE = 'Sale';

    public const DETAIL_SERVICE = 'Income';

    public const DETAIL_PURCHASE = 'Purchase';

    /** Every legacy spelling that means "sale". */
    public const SALE_ALIASES = ['Income', 'Sales', 'Sale', 'income', 'sales', 'sale'];

    public const PURCHASE_ALIASES = ['Purchase', 'Purchases', 'purchase', 'purchases'];

    /** Values accepted for scan_store's free-form `type` input. */
    public const SCAN_TYPES = [self::SALE, self::PURCHASE];

    public static function normalise(?string $type): ?string
    {
        if ($type === null) {
            return null;
        }
        if (in_array($type, self::SALE_ALIASES, true)) {
            return 'sale';
        }
        if (in_array($type, self::PURCHASE_ALIASES, true)) {
            return 'purchase';
        }

        return null;
    }
}
