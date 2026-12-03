<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class PaymentStatementLine extends Model
{
    public const MATCHED = 'matched';

    public const AMOUNT_MISMATCH = 'amount_mismatch';

    public const UNMATCHED = 'unmatched';

    public const DUPLICATE = 'duplicate';

    public const IGNORED = 'ignored';

    public const STATUSES = [
        self::MATCHED => 'Matched',
        self::AMOUNT_MISMATCH => 'Amount differs',
        self::UNMATCHED => 'No payment recorded',
        self::DUPLICATE => 'Already in an earlier statement',
        self::IGNORED => 'Ignored',
    ];

    protected $fillable = ['payment_statement_id', 'line_no', 'txn_date', 'reference', 'reference_key', 'amount', 'payer', 'phone',
        'description', 'status', 'payment_id', 'note', 'confirmed_at'];

    protected $casts = ['txn_date' => 'datetime', 'amount' => 'decimal:2', 'confirmed_at' => 'datetime', 'line_no' => 'integer'];

    public function statement()
    {
        return $this->belongsTo(PaymentStatement::class, 'payment_statement_id');
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_id');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public static function key(string $reference): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $reference));
    }
}
