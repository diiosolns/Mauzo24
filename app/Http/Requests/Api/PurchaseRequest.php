<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Goods received from a supplier (creates the stock receipt and the supplier invoice). */
class PurchaseRequest extends ApiRequest
{
    public function rules(): array
    {
        $bid = $this->bid();

        return [
            'supplier_id' => ['required', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)->where('type', 'Supplier')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')->where('businessid', $bid)],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'supplier_invoice_no' => ['nullable', 'string', 'max:100'],
            'received_date' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'lines.*.purchase_order_line_id' => ['nullable', 'integer'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:80'],
            'lines.*.expiry_date' => ['nullable', 'date'],
            'payment.amount' => ['nullable', 'numeric', 'min:0'],
            'payment.method' => ['required_with:payment.amount', Rule::in(array_keys(config('operations.payment_methods')))],
            'payment.account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $bid)],
            'payment.reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
