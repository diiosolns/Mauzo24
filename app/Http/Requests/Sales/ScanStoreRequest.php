<?php

namespace App\Http\Requests\Sales;

use App\Http\Requests\Concerns\TenantRules;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanStoreRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transdate' => ['required', 'date'],
            'customerid' => ['required', $this->existsInBusiness('customer')],
            // Previously any string was written to transactions.type.
            'type' => ['required', Rule::in(TransactionTypes::SCAN_TYPES)],
            'amounttotal' => ['required', 'numeric', 'min:0'],
            'amountpaid' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(config('analytics.payment_methods')))],
            'items' => ['nullable', 'array'],
            'items.*.itemid' => ['required', $this->existsInBusiness('product')],
            'items.*.qnty' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
