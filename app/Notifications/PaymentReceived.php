<?php

namespace App\Notifications;

use App\Models\Platform\PaymentTransaction;

class PaymentReceived extends PlatformNotification
{
    public function __construct(public PaymentTransaction $payment) {}

    public function key(): string { return 'payment_received'; }

    public function title(): string { return 'Payment received'; }

    public function message(): string
    {
        return 'We confirmed your payment of TZS '.number_format((float) $this->payment->amount)
            ." (receipt {$this->payment->receipt_number}).";
    }

    public function url(): ?string { return route('billing.index'); }

    public function level(): string { return 'success'; }
}
