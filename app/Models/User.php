<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = [
        'businessid', 'name', 'phone', 'email', 'username', 
        'password', 'role', 'userimg', 'online', 'expdate'
    ];

    // Relationship: User belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    //  Relationship: All businesses user belongs to
    public function businesses()
    {
        return $this->hasMany(Business::class, 'userid', 'id');
    }


    // Relationship: User has many transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'userid', 'id');
    }

    // Relationship: User has many expenses
    public function expenses()
    {
        return $this->hasMany(Expense::class, 'userid', 'id');
    }
}
