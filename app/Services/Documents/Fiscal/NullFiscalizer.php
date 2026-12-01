<?php

namespace App\Services\Documents\Fiscal;

use App\Contracts\Documents\Fiscalizer;
use App\Models\Documents\Document;

/** Default: no fiscal device connected. Documents carry a "not a TRA fiscal receipt" note. */
class NullFiscalizer implements Fiscalizer
{
    public function name(): string
    {
        return 'none';
    }

    public function supports(Document $document): bool
    {
        return false;
    }

    public function fiscalize(Document $document): FiscalResult
    {
        return FiscalResult::notFiscalized();
    }
}
