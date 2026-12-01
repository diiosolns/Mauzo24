<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class PreferencesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'locale' => ['sometimes', Rule::in(array_keys(config('preferences.locales')))],
            'theme' => ['sometimes', Rule::in(array_keys(config('preferences.themes')))],
            'timezone' => ['sometimes', 'timezone:all'],
            'date_format' => ['sometimes', Rule::in(array_keys(config('preferences.date_formats')))],
            'number_format' => ['sometimes', Rule::in(array_keys(config('preferences.number_formats')))],
        ];
    }
}
