<?php

namespace App\Services\Operations;

use Illuminate\Database\Eloquent\Model;

/**
 * Human-readable document numbers derived from the row id (unique without
 * extra locking): RCPT-000123, PO-000045, GRN-000012, INC-000007, SC-000003.
 */
class DocumentNumbers
{
    public function assign(Model $model, string $column, string $prefix): void
    {
        $model->forceFill([$column => $prefix.'-'.str_pad((string) $model->getKey(), 6, '0', STR_PAD_LEFT)])->save();
    }

    public static function placeholder(): string
    {
        return 'TMP-'.bin2hex(random_bytes(6));
    }
}
