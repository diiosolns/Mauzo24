<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\BusinessFactory::new();
    }

    public function memberships()
    {
        return $this->hasMany(BusinessMembership::class, 'businessid', 'businessid');
    }

    protected $table = 'business';

    protected $fillable = [
        'businessid', 'userid', 'name', 'country', 'city', 
        'street', 'website', 'currency', 'type', 'phone', 
        'email', 'img', 'status', 'expdate'
    ];

    // Relationship: Business belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    // Relationship: Business has many Categories
    public function categories()
    {
        return $this->hasMany(BusinessCategory::class, 'typeid', 'type');
    }

    // Relationship: Business has many Products
    public function products()
    {
        return $this->hasMany(Product::class, 'businessid', 'businessid');
    }

    // Relationship: Business has many Transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'businessid', 'businessid');
    }

    // Relationship: Business has many Expenses
    public function expenses()
    {
        return $this->hasMany(Expense::class, 'businessid', 'businessid');
    }
}
