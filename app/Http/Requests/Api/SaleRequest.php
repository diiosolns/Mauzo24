<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Same rules as the POS (Phase 5). Prices, discounts, tax, stock and approval rules are applied again on the server. */
class SaleRequest extends ApiRequest
{
    public function rules(): array
    {
        $bid = $this->bid();

        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)->where('type', 'Customer')],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'invoice_discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array', 'max:5'],
            'payments.*.method' => ['required_with:payments', Rule::in(array_keys(config('operations.payment_methods')))],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
            // When the sale was made on the device (offline). Kept as information only: the server records its own time.
            'client_created_at' => ['nullable', 'date'],
            'client_reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
