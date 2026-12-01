<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Base for API form requests. Authorisation is done by route middleware and controllers. */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function bid(): string
    {
        return (string) app(\App\Services\Tenancy\BusinessContext::class)->id();
    }
}
