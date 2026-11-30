<?php

namespace App\Models\Platform;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $table = 'payment_transactions';

    public const PENDING = 'pending';
    public const VERIFIED = 'verified';
    public const REJECTED = 'rejected';
    public const FAILED = 'failed';
    public const REFUNDED = 'refunded';
    public const PARTIALLY_REFUNDED = 'partially_refunded';

    /** Statuses whose money was actually received. */
    public const COLLECTED = [self::VERIFIED, self::PARTIALLY_REFUNDED, self::REFUNDED];

    protected $fillable = [
        'reference', 'businessid', 'invoice_id', 'method', 'provider', 'provider_reference', 'payer_name',
        'payer_phone', 'amount', 'refunded_amount', 'currency', 'status', 'source', 'paid_at', 'recorded_by',
        'verified_by', 'verified_at', 'rejection_reason', 'receipt_number', 'reconciled_at', 'reconciled_by',
        'notes', 'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:2', 'refunded_amount' => 'decimal:2', 'paid_at' => 'datetime',
        'verified_at' => 'datetime', 'reconciled_at' => 'datetime', 'meta' => 'array',
    ];

    public function invoice()
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'invoice_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function refunds()
    {
        return $this->hasMany(PaymentRefund::class, 'payment_transaction_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function netAmount(): float
    {
        return round((float) $this->amount - (float) $this->refunded_amount, 2);
    }
}
