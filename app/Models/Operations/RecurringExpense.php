<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class RecurringExpense extends Model
{
    use BelongsToBusiness;

    protected $table = 'recurring_expenses';

    protected $fillable = ['businessid', 'category', 'expensename', 'amount', 'account_id', 'frequency', 'next_run_date', 'end_date', 'is_active', 'remarks', 'user_id', 'last_posted_at'];

    protected $casts = ['next_run_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean', 'last_posted_at' => 'datetime', 'amount' => 'float'];

    public function categoryRow()
    {
        return $this->belongsTo(\App\Models\Dropdown::class, 'category');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\BankInfo::class, 'account_id');
    }
}
