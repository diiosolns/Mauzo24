<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlanFeature extends Model
{
    protected $table = 'subscription_plan_features';

    protected $fillable = ['plan_id', 'feature_key', 'enabled', 'limit_value'];

    protected $casts = ['enabled' => 'boolean', 'limit_value' => 'integer'];

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }
}
