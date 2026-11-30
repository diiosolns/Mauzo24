<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $table = 'subscription_plans';

    protected $fillable = ['code', 'name', 'description', 'trial_days', 'is_public', 'is_active', 'sort_order'];

    protected $casts = ['is_public' => 'boolean', 'is_active' => 'boolean', 'trial_days' => 'integer'];

    public function prices()
    {
        return $this->hasMany(SubscriptionPlanPrice::class, 'plan_id')->orderBy('months');
    }

    public function features()
    {
        return $this->hasMany(SubscriptionPlanFeature::class, 'plan_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(BusinessSubscription::class, 'plan_id');
    }

    public function priceFor(string $cycle): ?SubscriptionPlanPrice
    {
        return $this->prices->firstWhere('billing_cycle', $cycle);
    }

    public function feature(string $key): ?SubscriptionPlanFeature
    {
        return $this->features->firstWhere('feature_key', $key);
    }
}
