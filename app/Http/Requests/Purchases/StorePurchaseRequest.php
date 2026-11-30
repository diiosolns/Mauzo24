<?php

namespace App\Http\Requests\Purchases;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transdate' => ['required', 'date'],
            'customerid' => ['required', $this->existsInBusiness('customer')],
            'duedate' => ['required', 'date'],
            'delivery' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'amounttotal' => ['required', 'numeric', 'min:0'],
            'amountpaid' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(config('analytics.payment_methods')))],
            // The old code did foreach($request->items) without checking it exists.
            'items' => ['required', 'array', 'min:1'],
            'items.*.itemid' => ['required', $this->existsInBusiness('product')],
            'items.*.qnty' => ['required', 'integer', 'min:1'],
            'items.*.total_amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
