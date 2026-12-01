<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rules\Password;

class PasswordChangeRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'max:255'],
            'logout_other_devices' => ['nullable', 'boolean'],
        ];
    }
}
