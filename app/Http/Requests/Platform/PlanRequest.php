<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // platform:plans.manage
    }

    public function rules(): array
    {
        $plan = $this->route('plan');
        $rules = [
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('subscription_plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_public' => ['boolean'],
            'is_active' => ['boolean'],
            'prices' => ['array'],
            'features' => ['array'],
        ];
        foreach (array_keys(config('platform.billing_cycles')) as $cycle) {
            $rules["prices.$cycle.price"] = ['nullable', 'numeric', 'min:0', 'max:100000000'];
            $rules["prices.$cycle.active"] = ['boolean'];
        }
        foreach (config('platform.features') as $key => $def) {
            $k = str_replace('.', '__', $key);
            $rules["features.$k.enabled"] = ['boolean'];
            if ($def['type'] === 'limit') {
                $rules["features.$k.limit"] = ['nullable', 'integer', 'min:0', 'max:1000000'];
            }
        }

        return $rules;
    }
}
