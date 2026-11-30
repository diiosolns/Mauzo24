<?php

namespace App\Notifications;

use App\Models\Platform\PaymentTransaction;

class PaymentFailed extends PlatformNotification
{
    public function __construct(public PaymentTransaction $payment) {}

    public function key(): string { return 'payment_failed'; }

    public function title(): string { return 'Payment could not be confirmed'; }

    public function message(): string
    {
        $reason = $this->payment->rejection_reason ? " Reason: {$this->payment->rejection_reason}." : '';

        return 'Your payment of TZS '.number_format((float) $this->payment->amount)
            ." (ref {$this->payment->provider_reference}) was not confirmed.".$reason;
    }

    public function url(): ?string { return route('billing.index'); }

    public function level(): string { return 'danger'; }
}
