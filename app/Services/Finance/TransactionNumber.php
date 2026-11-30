<?php

namespace App\Services\Finance;

use Illuminate\Database\Eloquent\Model;

/**
 * Legacy document numbers: '24' + id zero-padded to 6 digits
 * (transactions.transid, expenses.orderno). Rows are inserted with the
 * placeholder '00000000' and renumbered inside the same DB transaction.
 * NOTE: '00000000' is ALSO the transid used by the scan "cart" rows in
 * trans_detail, so the placeholder must never be committed.
 */
final class TransactionNumber
{
    public const PLACEHOLDER = '00000000';

    public static function for(int $id): string
    {
        return '24'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public static function assign(Model $model, string $column): string
    {
        $model->{$column} = self::for((int) $model->getKey());
        $model->save();

        return $model->{$column};
    }
}
