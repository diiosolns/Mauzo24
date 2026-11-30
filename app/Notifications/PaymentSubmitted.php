<?php

namespace App\Notifications;

use App\Models\Platform\PaymentTransaction;

class PaymentSubmitted extends PlatformNotification
{
    public function __construct(public PaymentTransaction $payment) {}

    public function key(): string { return 'payment_submitted'; }

    public function title(): string { return 'Payment awaiting verification'; }

    public function message(): string
    {
        return "{$this->payment->businessid}: TZS ".number_format((float) $this->payment->amount)
            ." via {$this->payment->method} (ref {$this->payment->provider_reference}).";
    }

    public function url(): ?string { return route('platform.payments.show', $this->payment->id); }

    public function level(): string { return 'warning'; }
}
