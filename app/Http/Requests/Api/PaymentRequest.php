<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** A payment received or made: amount, method and (optionally) the cash / bank / mobile-money account. */
class PaymentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $this->bid())],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'invoice_transids' => ['nullable', 'array', 'max:100'],
            'invoice_transids.*' => ['string', 'max:50'],
        ];
    }
}
