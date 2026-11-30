<?php

namespace App\Notifications;

use App\Models\Platform\BusinessSubscription;

class SubscriptionExpired extends PlatformNotification
{
    public function __construct(public BusinessSubscription $subscription, public bool $graceStarted = false) {}

    public function key(): string { return 'subscription_expired'; }

    public function title(): string { return $this->graceStarted ? 'Subscription in grace period' : 'Subscription expired'; }

    public function message(): string
    {
        return $this->graceStarted
            ? "Your {$this->subscription->plan->name} plan ended. Pay before {$this->subscription->grace_ends_at?->format('d M Y')} to avoid interruption."
            : "Your {$this->subscription->plan->name} plan has expired. Renew to continue using all features.";
    }

    public function url(): ?string { return route('billing.index'); }

    public function level(): string { return $this->graceStarted ? 'warning' : 'danger'; }
}
