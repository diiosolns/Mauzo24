<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class BankAccountRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'bank' => ['required', 'string', 'max:100'],
            'accno' => ['required', 'string', 'max:100'],
            'accname' => ['required', 'string', 'max:200'],
            'balance' => ['required', 'numeric'],
            'acctype' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
