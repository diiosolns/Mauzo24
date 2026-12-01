<?php

namespace App\Services\Documents\Fiscal;

final class FiscalResult
{
    /**
     * @param  string  $status  not_fiscalized | fiscalized | failed | pending
     */
    public function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
        public readonly ?string $verificationUrl = null,
        public readonly array $payload = [],
        public readonly ?string $error = null,
    ) {}

    public static function notFiscalized(): self
    {
        return new self('not_fiscalized');
    }
}
