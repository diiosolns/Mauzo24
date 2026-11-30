<?php

namespace App\Services\Payments\Contracts;

use App\Models\Platform\PaymentTransaction;
use App\Services\Payments\GatewayResult;

/**
 * Provider-agnostic payment gateway contract (M-Pesa, Airtel Money, Mixx by Yas,
 * bank APIs, aggregators such as Snippe/Selcom ...).
 *
 * To add a provider: implement this interface, register the class under
 * config('platform.gateways.<key>'), and call PaymentService::confirmFromGateway()
 * from a signed webhook/callback controller. A driver must ONLY report
 * GatewayResult::CONFIRMED when the provider has positively confirmed the funds
 * (signed callback or authenticated status query) — never optimistically.
 */
interface PaymentGateway
{
    public function key(): string;

    /** Start a collection (e.g. STK/USSD push). Must return PENDING or FAILED, never CONFIRMED. */
    public function initiate(PaymentTransaction $payment): GatewayResult;

    /** Ask the provider for the authoritative status of a transaction. */
    public function verify(PaymentTransaction $payment): GatewayResult;
}
