<?php

namespace App\Models\Platform;

use App\Models\Business;
use Illuminate\Database\Eloquent\Model;

class BusinessSubscription extends Model
{
    protected $table = 'business_subscriptions';

    public const PENDING = 'pending';
    public const TRIAL = 'trial';
    public const ACTIVE = 'active';
    public const GRACE = 'grace';
    public const EXPIRED = 'expired';
    public const SUSPENDED = 'suspended';
    public const CANCELLED = 'cancelled';

    /** Statuses in which the business may use the system normally. */
    public const USABLE = [self::TRIAL, self::ACTIVE, self::GRACE];

    /** Statuses counted as "active subscriptions" on the dashboard. */
    public const ACTIVE_STATUSES = [self::TRIAL, self::ACTIVE, self::GRACE];

    protected $fillable = [
        'businessid', 'plan_id', 'plan_price_id', 'billing_cycle', 'status', 'amount',
        'starts_at', 'ends_at', 'trial_ends_at', 'grace_ends_at', 'cancelled_at', 'suspended_at',
        'auto_renew', 'scheduled_plan_price_id', 'approved_by', 'approved_at', 'previous_subscription_id', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2', 'auto_renew' => 'boolean',
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'trial_ends_at' => 'datetime',
        'grace_ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'suspended_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function price()
    {
        return $this->belongsTo(SubscriptionPlanPrice::class, 'plan_price_id');
    }

    public function scheduledPrice()
    {
        return $this->belongsTo(SubscriptionPlanPrice::class, 'scheduled_plan_price_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function invoices()
    {
        return $this->hasMany(SubscriptionInvoice::class, 'business_subscription_id');
    }

    public function events()
    {
        return $this->hasMany(SubscriptionEvent::class, 'business_subscription_id');
    }

    public function isUsable(): bool
    {
        return in_array($this->status, self::USABLE, true);
    }

    public function daysRemaining(): ?int
    {
        $end = $this->status === self::GRACE ? $this->grace_ends_at : $this->ends_at;

        return $end ? (int) max(0, now()->startOfDay()->diffInDays($end->copy()->startOfDay(), false)) : null;
    }
}
