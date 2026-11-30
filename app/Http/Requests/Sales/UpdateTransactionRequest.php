<?php

namespace App\Http\Requests\Sales;

use App\Http\Requests\Concerns\TenantRules;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** transaction.update / sales.update previously wrote every input unvalidated. */
class UpdateTransactionRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transname' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_merge(TransactionTypes::SALE_ALIASES, TransactionTypes::PURCHASE_ALIASES))],
            'payment' => ['required', 'string', Rule::in(['Pending', 'Paid', 'Partial'])],
            'amountpaid' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(config('analytics.payment_methods')))],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'transdate' => ['required', 'date'],
            'duedate' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
