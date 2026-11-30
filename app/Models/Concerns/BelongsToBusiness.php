<?php

namespace App\Models\Concerns;

use App\Services\Tenancy\BusinessContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tenant scoping for legacy tables keyed by the string `businessid` column.
 *
 *   Product::forCurrentBusiness()->findOrFail($id);
 *
 * Opt-in local scope (not a global scope) so legacy reports, console
 * commands and the backfill keep working unchanged.
 */
trait BelongsToBusiness
{
    public function scopeForBusiness(Builder $query, string $businessid): Builder
    {
        return $query->where($this->qualifyColumn('businessid'), $businessid);
    }

    public function scopeForCurrentBusiness(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('businessid'), app(BusinessContext::class)->idOrFail());
    }

    public function belongsToCurrentBusiness(): bool
    {
        return (string) $this->businessid === (string) app(BusinessContext::class)->id();
    }
}
