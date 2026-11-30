<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null; // route is behind permission:users.manage
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $creating = $id === null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20',
                Rule::unique('users', 'phone')->ignore($id),
                Rule::unique('users', 'username')->ignore($id)],
            'email' => ['nullable', 'email', 'max:200', Rule::unique('users', 'email')->ignore($id)],
            'password' => $creating ? ['required', 'string', 'min:8'] : ['nullable', 'string', 'min:8'],
            // Never allow privilege escalation to platform admin.
            'role' => ['required', Rule::in(config('mauzo.assignable_business_roles'))],
            'expdate' => ['nullable', 'date'],
            'access_role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ];
    }
}
