<?php

namespace App\Contracts\Documents;

use App\Models\Documents\Document;
use App\Services\Documents\Fiscal\FiscalResult;

/**
 * Integration point for TRA fiscalization (EFD / VFD).
 *
 * Mauzo24 itself is NOT an approved fiscal device: a PDF it generates is a
 * business document, not a TRA fiscal receipt. An authorised integration
 * (an approved VFD provider or a connected EFD) implements this interface,
 * is registered in config/documents.php (fiscal.drivers) and selected with
 * MAUZO_FISCAL_DRIVER. It is called when an invoice or sales receipt is
 * issued; the result (status, fiscal reference / receipt number, verification
 * code or URL) is stored on the document and printed on it.
 */
interface Fiscalizer
{
    /** Short machine name, e.g. "none", "vfd-provider-x". */
    public function name(): string;

    /** Whether this document type must be fiscalized by this driver. */
    public function supports(Document $document): bool;

    /** Submit the issued document; must not throw for business errors (return a failed result). */
    public function fiscalize(Document $document): FiscalResult;
}
