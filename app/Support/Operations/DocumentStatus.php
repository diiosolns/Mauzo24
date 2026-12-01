<?php

namespace App\Support\Operations;

/**
 * Status vocabulary for sale / purchase documents (legacy `transactions.status`).
 * Legacy rows use 'Closed' (normal) and occasionally 'Open'; analytics excludes
 * everything in config('analytics.void_statuses').
 */
final class DocumentStatus
{
    public const CLOSED = 'Closed';      // posted (legacy value)

    public const PENDING = 'Pending';    // held for approval: no stock or payments posted yet

    public const CANCELLED = 'Cancelled'; // stock and payments reversed; kept for audit

    public const REJECTED = 'Rejected';  // approval refused

    /** transactions.category for credit notes (customer returns) and debit notes (returns to supplier). */
    public const RETURN = 'Return';

    public static function isPosted(?string $status): bool
    {
        return ! in_array($status, [self::PENDING, self::CANCELLED, self::REJECTED, 'Reversed', 'Void', 'Deleted'], true);
    }
}
