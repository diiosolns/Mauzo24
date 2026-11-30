<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class PaymentRefund extends Model
{
    protected $table = 'payment_refunds';

    protected $fillable = ['payment_transaction_id', 'amount', 'reason', 'refund_reference', 'method', 'recorded_by', 'refunded_at'];

    protected $casts = ['amount' => 'decimal:2', 'refunded_at' => 'datetime'];

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }
}
