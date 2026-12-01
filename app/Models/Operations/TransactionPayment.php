<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class TransactionPayment extends Model
{
    use BelongsToBusiness;

    protected $table = 'transaction_payments';

    protected $fillable = ['businessid', 'receipt_no', 'transid', 'direction', 'method', 'account_id', 'amount', 'reference', 'paid_at', 'status', 'reversal_of', 'customer_id', 'notes', 'user_id'];

    protected $casts = ['paid_at' => 'datetime', 'amount' => 'float'];

    public function account()
    {
        return $this->belongsTo(\App\Models\BankInfo::class, 'account_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
