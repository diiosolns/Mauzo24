<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class ExpenseRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        $rules = [
            // The expense forms submit hard-coded categories (1 Sales, 2 Store, 3 Purchases),
            // not dropdown ids; store_easy writes 1. Keep the legacy integer contract.
            'category' => ['required', 'integer', 'min:1'],
            'expensename' => ['required', 'string', 'max:100'],
            'qnty' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->isMethod('post')) {
            $rules['date'] = ['required', 'date'];
            // Phase 5: optionally paid from a cash / bank / mobile-money account of this business.
            $rules['account_id'] = ['nullable', 'integer', \Illuminate\Validation\Rule::exists('bank_info', 'id')->where('businessid', app(\App\Services\Tenancy\BusinessContext::class)->idOrFail())];
        }

        return $rules;
    }
}
