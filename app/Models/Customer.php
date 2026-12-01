<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'customer';

    protected $fillable = [
        'businessid', 'userid', 'name', 'phone', 'email', 'type', 'location',
        'status', 'credit_limit', 'discount_rate', 'tin', 'contact_person', 'payment_terms_days', 'notes'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'customerid', 'id');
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
