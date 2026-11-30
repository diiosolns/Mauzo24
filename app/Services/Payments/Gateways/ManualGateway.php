<?php

namespace App\Services\Payments\Gateways;

use App\Models\Platform\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\GatewayResult;

/**
 * Manual payments (cash, bank transfer, mobile money sent to the platform's
 * till/account). Nothing is confirmed automatically: a platform user with
 * payments.verify must check the bank/mobile-money statement and verify.
 */
class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function initiate(PaymentTransaction $payment): GatewayResult
    {
        return GatewayResult::pending('Awaiting manual verification against the bank / mobile-money statement.', $payment->provider_reference);
    }

    public function verify(PaymentTransaction $payment): GatewayResult
    {
        return GatewayResult::pending('Manual payments must be verified by finance staff.', $payment->provider_reference);
    }
}
