<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware: platform:businesses.manage
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'name' => ['required', 'string', 'max:200'],
            'country' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'street' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:5'],
            'type' => ['required', 'integer', Rule::exists('business_type', 'id')],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:200'],
            'website' => ['nullable', 'string', 'max:255'],
            // Owner (create only): existing user OR new owner account
            'owner_mode' => $creating ? ['required', 'in:existing,new'] : ['prohibited'],
            'owner_phone' => $creating ? ['required_if:owner_mode,existing', 'nullable', 'string', Rule::exists('users', 'phone')] : ['prohibited'],
            'owner_name' => $creating ? ['required_if:owner_mode,new', 'nullable', 'string', 'max:100'] : ['prohibited'],
            'new_owner_phone' => $creating ? ['required_if:owner_mode,new', 'nullable', 'numeric', 'max_digits:20', Rule::unique('users', 'phone'), Rule::unique('users', 'username')] : ['prohibited'],
            'owner_email' => $creating ? ['nullable', 'email', 'max:200'] : ['prohibited'],
            'owner_password' => $creating ? ['required_if:owner_mode,new', 'nullable', 'string', 'min:8'] : ['prohibited'],
            'start_trial' => ['nullable', 'boolean'],
        ];
    }

    public function businessData(): array
    {
        return [
            'name' => $this->name, 'country' => $this->country, 'city' => $this->city, 'street' => (string) $this->street,
            'currency' => $this->currency, 'type' => (int) $this->type, 'phone' => (string) $this->phone,
            'email' => (string) $this->email, 'website' => (string) $this->website,
        ];
    }
}
