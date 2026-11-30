<?php

namespace App\Notifications;

use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\SubscriptionInvoice;

class RenewalUpcoming extends PlatformNotification
{
    public function __construct(public BusinessSubscription $subscription, public ?SubscriptionInvoice $invoice = null) {}

    public function key(): string { return 'renewal_upcoming'; }

    public function title(): string { return 'Subscription renewal due'; }

    public function message(): string
    {
        $msg = "Your {$this->subscription->plan->name} plan renews on {$this->subscription->ends_at?->format('d M Y')}.";
        if ($this->invoice) {
            $msg .= " Invoice {$this->invoice->invoice_number}: TZS ".number_format((float) $this->invoice->amount).'.';
        }

        return $msg;
    }

    public function url(): ?string { return route('billing.index'); }

    public function level(): string { return 'warning'; }
}
