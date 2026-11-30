<?php

namespace App\Services\Tenancy;

use App\Models\Business;

/**
 * Legacy format: 'MB25' + business.id zero-padded to 4 digits (BusinessController).
 * Registration previously guessed the next id from MAX(id)+1, which crashed on an
 * empty table and could collide under concurrency. Both paths now derive the
 * identifier from the row's own auto-increment id and verify uniqueness.
 */
class BusinessIdGenerator
{
    public const PLACEHOLDER = 'MB250000';

    public function forBusiness(Business $business): string
    {
        $base = 'MB25'.str_pad((string) $business->id, 4, '0', STR_PAD_LEFT);
        $candidate = $base;
        $suffix = 0;

        while (Business::where('businessid', $candidate)->where('id', '!=', $business->id)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        return $candidate;
    }
}
