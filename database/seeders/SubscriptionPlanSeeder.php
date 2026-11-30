<?php

namespace Database\Seeders;

use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanFeature;
use App\Models\Platform\SubscriptionPlanPrice;
use Illuminate\Database\Seeder;

/**
 * Default subscription plans (TZS). Idempotent and production-safe:
 * existing plans, prices and features edited in Platform → Plans are never
 * overwritten — only missing rows are created.
 */
class SubscriptionPlanSeeder extends Seeder
{
    public const ALL_MODULES = ['module.sales', 'module.purchases', 'module.expenses', 'module.banking', 'module.wakala', 'module.assets', 'module.analytics'];

    public function run(): void
    {
        $plans = [
            'legacy' => [
                'name' => 'Legacy (grandfathered)', 'description' => 'All features for businesses that existed before subscription billing.',
                'is_public' => false, 'sort' => 0, 'trial_days' => 0, 'prices' => [],
                'modules' => self::ALL_MODULES, 'limits' => ['limit.users' => null, 'limit.products' => null, 'limit.businesses' => null],
            ],
            'basic' => [
                'name' => 'Basic', 'description' => 'Sales, purchases and expenses for a single small shop.',
                'is_public' => true, 'sort' => 1, 'trial_days' => 14,
                'prices' => ['monthly' => 15000, 'quarterly' => 42000, 'annual' => 150000],
                'modules' => ['module.sales', 'module.purchases', 'module.expenses', 'module.analytics'],
                'limits' => ['limit.users' => 3, 'limit.products' => 300, 'limit.businesses' => 1],
            ],
            'standard' => [
                'name' => 'Standard', 'description' => 'Adds banking and asset management for growing businesses.',
                'is_public' => true, 'sort' => 2, 'trial_days' => 14,
                'prices' => ['monthly' => 30000, 'quarterly' => 85000, 'annual' => 300000],
                'modules' => ['module.sales', 'module.purchases', 'module.expenses', 'module.analytics', 'module.banking', 'module.assets'],
                'limits' => ['limit.users' => 10, 'limit.products' => 3000, 'limit.businesses' => 3],
            ],
            'premium' => [
                'name' => 'Premium', 'description' => 'Everything, including Wakala agency, unlimited users and businesses.',
                'is_public' => true, 'sort' => 3, 'trial_days' => 14,
                'prices' => ['monthly' => 60000, 'quarterly' => 170000, 'annual' => 600000],
                'modules' => self::ALL_MODULES,
                'limits' => ['limit.users' => null, 'limit.products' => null, 'limit.businesses' => null],
            ],
        ];

        foreach ($plans as $code => $def) {
            $plan = SubscriptionPlan::firstOrCreate(['code' => $code], [
                'name' => $def['name'], 'description' => $def['description'], 'is_public' => $def['is_public'],
                'is_active' => true, 'sort_order' => $def['sort'], 'trial_days' => $def['trial_days'],
            ]);

            foreach ($def['prices'] as $cycle => $price) {
                SubscriptionPlanPrice::firstOrCreate(['plan_id' => $plan->id, 'billing_cycle' => $cycle], [
                    'months' => config("platform.billing_cycles.$cycle.months"), 'price' => $price, 'currency' => 'TZS', 'is_active' => true,
                ]);
            }

            foreach (array_keys(config('platform.features')) as $key) {
                $isLimit = str_starts_with($key, 'limit.');
                SubscriptionPlanFeature::firstOrCreate(['plan_id' => $plan->id, 'feature_key' => $key], [
                    'enabled' => $isLimit ? true : in_array($key, $def['modules'], true),
                    'limit_value' => $isLimit ? ($def['limits'][$key] ?? null) : null,
                ]);
            }
        }
    }
}
