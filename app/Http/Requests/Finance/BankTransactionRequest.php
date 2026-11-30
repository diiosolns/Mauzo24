<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class BankTransactionRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transdate' => ['required', 'date'],
            'accid' => ['required', 'integer', $this->existsInBusiness('bank_info')],
            // gt:0 - negative amounts previously inverted deposits/withdrawals.
            'amount' => ['required', 'numeric', 'gt:0'],
            'type' => ['required', 'string', 'in:Deposite,Withdraw'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
