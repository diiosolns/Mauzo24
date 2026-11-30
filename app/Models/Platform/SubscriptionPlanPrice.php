<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlanPrice extends Model
{
    protected $table = 'subscription_plan_prices';

    protected $fillable = ['plan_id', 'billing_cycle', 'months', 'price', 'currency', 'is_active'];

    protected $casts = ['price' => 'decimal:2', 'months' => 'integer', 'is_active' => 'boolean'];

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function label(): string
    {
        return $this->plan->name.' — '.ucfirst($this->billing_cycle).' (TZS '.number_format((float) $this->price).')';
    }
}
