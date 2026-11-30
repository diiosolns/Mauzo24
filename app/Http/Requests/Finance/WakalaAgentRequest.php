<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class WakalaAgentRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'operator' => ['required', 'string', 'max:100'],
            'agentno' => ['required', 'string', 'max:100'],
            'agentname' => ['required', 'string', 'max:200'],
            'capital' => ['required', 'numeric'],
            'balance' => ['required', 'numeric'],
            'service' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
