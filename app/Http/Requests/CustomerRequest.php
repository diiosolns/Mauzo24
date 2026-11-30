<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\TenantRules;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    use TenantRules;

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:200'],
            // customer.type is NOT NULL; the old code could insert NULL.
            'type' => ['required', 'string', 'in:Customer,Supplier'],
            'location' => ['nullable', 'string', 'max:200'],
        ];
    }
}
