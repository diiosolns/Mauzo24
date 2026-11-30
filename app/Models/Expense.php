<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'expenses';

    protected $fillable = [
        'businessid', 'category', 'orderno', 'userid', 'itemid',
        'expensename', 'qnty', 'unit', 'amount', 'remarks', 
        'approval', 'expdate', 'status'
    ];

    // Relationship: Expense belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    // Relationship: Expense belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship: Expense belongs to a Dropdown
    public function dropdown()
    {
        return $this->belongsTo(Dropdown::class, 'category', 'id');
    }
}
