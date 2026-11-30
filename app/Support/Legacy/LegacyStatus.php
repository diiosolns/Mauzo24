<?php

namespace App\Support\Legacy;

/**
 * Status / approval vocabulary. Note the counter-intuitive legacy meaning:
 * product.status = 'Closed' means the product is ACTIVE/listed.
 * 'Clpsed' is a historic typo written by ExpenseController (fixed for new rows).
 */
final class LegacyStatus
{
    public const PRODUCT_ACTIVE = 'Closed';

    public const RECORD_ACTIVE = 'Active';

    public const CLOSED = 'Closed';

    public const APPROVAL_ACCEPTED = 'Accepted';

    public const APPROVAL_PENDING = 'Pending';

    public const CLOSED_ALIASES = ['Closed', 'Clpsed', 'closed'];

    public static function isClosed(?string $status): bool
    {
        return in_array($status, self::CLOSED_ALIASES, true);
    }
}
