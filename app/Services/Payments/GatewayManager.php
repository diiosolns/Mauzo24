<?php

namespace App\Services\Payments;

use App\Services\Payments\Contracts\PaymentGateway;
use InvalidArgumentException;

class GatewayManager
{
    public function driver(string $key = 'manual'): PaymentGateway
    {
        $class = config("platform.gateways.$key");
        if (! $class || ! is_subclass_of($class, PaymentGateway::class)) {
            throw new InvalidArgumentException("Payment gateway [$key] is not configured.");
        }

        return app($class);
    }

    /** @return array<int, string> */
    public function available(): array
    {
        return array_keys(config('platform.gateways', []));
    }
}
