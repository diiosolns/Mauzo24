<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SubscriptionEvent extends Model
{
    protected $table = 'subscription_events';

    public const UPDATED_AT = null;

    protected $fillable = [
        'businessid', 'business_subscription_id', 'event', 'from_status', 'to_status',
        'from_plan_id', 'to_plan_id', 'performed_by', 'notes', 'meta',
    ];

    protected $casts = ['meta' => 'array'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function fromPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'from_plan_id');
    }

    public function toPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'to_plan_id');
    }
}
