<?php

namespace App\Http\Requests\Concerns;

use App\Services\Tenancy\BusinessContext;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rule;

trait TenantRules
{
    /** exists:{table},{column} restricted to the current business. */
    protected function existsInBusiness(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('businessid', app(BusinessContext::class)->idOrFail());
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }
}
