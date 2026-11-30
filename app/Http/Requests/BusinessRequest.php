<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validation for creating / updating a business profile (column sizes from the legacy schema). */
class BusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null; // ownership is checked by BusinessPolicy in the controller
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'country' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'street' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:5'],
            'type' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:200'],
        ];
    }
}
