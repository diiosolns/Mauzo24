<?php

namespace App\Http\Requests\Api;

class LoginRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'max:255'],
            'device_id' => ['required', 'string', 'min:8', 'max:100', 'regex:/^[A-Za-z0-9_\-:.]+$/'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'in:android,ios,web,other'],
            'app_version' => ['nullable', 'string', 'max:30'],
            'os_version' => ['nullable', 'string', 'max:50'],
            'businessid' => ['nullable', 'string', 'max:100'],
        ];
    }
}
