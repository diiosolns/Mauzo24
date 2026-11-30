<?php

namespace App\Services\Payments;

final class GatewayResult
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const FAILED = 'failed';

    public function __construct(
        public readonly string $status,
        public readonly ?string $providerReference = null,
        public readonly ?float $amount = null,
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {}

    public static function pending(?string $message = null, ?string $ref = null): self
    {
        return new self(self::PENDING, $ref, null, $message);
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::CONFIRMED;
    }
}
