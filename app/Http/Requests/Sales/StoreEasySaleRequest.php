<?php

namespace App\Http\Requests\Sales;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

/** Used by both sales.store_easy and purchases.store_easy (Worker2 quick entry). */
class StoreEasySaleRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transdate' => ['required', 'date'],
            'customerid' => ['required', $this->existsInBusiness('customer')],
            'amounttotal' => ['required', 'numeric', 'min:0'],
            'itemid' => ['required', $this->existsInBusiness('product')],
        ];
    }
}
