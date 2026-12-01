<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectricityExpense extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'electricity_expense';

    protected $fillable = [
        'businessid', 'userid', 'electricityid', 'meter_no', 'amount', 'unit',
        'accumulative_units', 'remarks', 'status', 'expense_id', 'token', 'purchased_at', 'account_id'];

    public function electricity()
    {
        return $this->belongsTo(Electricity::class, 'electricityid');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }
}
