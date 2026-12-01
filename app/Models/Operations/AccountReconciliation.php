<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class AccountReconciliation extends Model
{
    use BelongsToBusiness;

    protected $table = 'account_reconciliations';

    protected $fillable = ['businessid', 'account_id', 'statement_date', 'statement_balance', 'book_balance', 'difference', 'status', 'notes', 'user_id'];

    protected $casts = ['statement_date' => 'date', 'statement_balance' => 'float', 'book_balance' => 'float', 'difference' => 'float'];

    public function account()
    {
        return $this->belongsTo(\App\Models\BankInfo::class, 'account_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
