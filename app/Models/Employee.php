<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'users';

    protected $fillable = [
        'businessid',
        'name',
        'phone',
        'email',
        'username',
        'password',
        'role',
        'userimg',
        'online',
        'expdate'
    ];

    // FIXED RELATIONSHIP
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }
}