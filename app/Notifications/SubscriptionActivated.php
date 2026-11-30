<?php

namespace App\Notifications;

use App\Models\Platform\BusinessSubscription;

class SubscriptionActivated extends PlatformNotification
{
    public function __construct(public BusinessSubscription $subscription, public bool $renewal = false) {}

    public function key(): string { return 'subscription_activated'; }

    public function title(): string { return $this->renewal ? 'Subscription renewed' : 'Subscription activated'; }

    public function message(): string
    {
        $end = $this->subscription->ends_at?->format('d M Y') ?? 'no expiry';

        return "Your {$this->subscription->plan->name} plan is active until {$end}.";
    }

    public function url(): ?string { return route('billing.index'); }

    public function level(): string { return 'success'; }
}
