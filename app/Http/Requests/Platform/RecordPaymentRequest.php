<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // platform:payments.record
    }

    public function rules(): array
    {
        return [
            'businessid' => ['required', 'string', 'exists:business,businessid'],
            'invoice_id' => ['nullable', 'integer', Rule::exists('subscription_invoices', 'id')->where('businessid', $this->input('businessid'))],
            'method' => ['required', Rule::in(array_keys(config('platform.payment_methods')))],
            'provider' => ['nullable', 'required_if:method,mobile_money,bank_transfer', Rule::in(array_keys(config('platform.payment_providers')))],
            'provider_reference' => ['nullable', 'required_if:method,mobile_money,bank_transfer', 'string', 'max:100'],
            'payer_name' => ['nullable', 'string', 'max:150'],
            'payer_phone' => ['nullable', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'verify_now' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['provider_reference.required_if' => 'Enter the transaction/receipt reference from the bank or mobile-money statement.'];
    }
}
