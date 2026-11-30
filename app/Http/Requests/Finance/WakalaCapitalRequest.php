<?php

namespace App\Http\Requests\Finance;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class WakalaCapitalRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'action' => ['required', 'string', 'in:increment,reduce'],
        ];
    }
}
