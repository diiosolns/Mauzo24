<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class WakalaTransactionRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'transdate' => ['required', 'date'],
            'agentid' => ['required', 'integer', $this->existsInBusiness('wakala_info')],
            'phone' => ['nullable', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'type' => ['required', 'string', 'in:Cash-In,Cash-Out'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
