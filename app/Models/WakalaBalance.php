<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WakalaBalance extends Model
{
    use HasFactory;

    protected $table = 'wakala_balance';

    protected $fillable = [
        'businessid',
        'userid',
        'agentid',
        'agentname',
        'balance',
        'cash',
        'remarks',
        'status',
        'closingdate',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }

    // Relationship with Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship with WakalaInfo
    public function wakalainfo()
    {
        return $this->belongsTo(WakalaInfo::class, 'id', 'agentid');
    }
}
