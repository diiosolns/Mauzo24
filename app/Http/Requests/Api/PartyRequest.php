<?php

namespace App\Http\Requests\Api;

class PartyRequest extends ApiRequest
{
    public function rules(): array
    {
        $create = $this->isMethod('post');

        return [
            'name' => [$create ? 'required' : 'sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'location' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tin' => ['sometimes', 'nullable', 'string', 'max:30'],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:100'],
            'credit_limit' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'discount_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms_days' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:365'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'status' => ['sometimes', 'in:Active,Inactive'],
            'expected_updated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
