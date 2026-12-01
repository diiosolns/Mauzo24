<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class IncomeEntry extends Model
{
    use BelongsToBusiness;

    protected $table = 'income_entries';

    protected $fillable = ['businessid', 'income_number', 'category_id', 'description', 'amount', 'account_id', 'customer_id', 'received_date', 'reference', 'status', 'user_id', 'reversed_by', 'reversed_at', 'reversal_reason'];

    protected $casts = ['received_date' => 'date', 'reversed_at' => 'datetime', 'amount' => 'float'];

    public function category()
    {
        return $this->belongsTo(\App\Models\Dropdown::class, 'category_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\BankInfo::class, 'account_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
