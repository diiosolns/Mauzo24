<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dropdown extends Model
{
    protected $table = 'dropdown';
    
    protected $fillable = [
        'businessid', 'userid', 'keyword', 'rate', 'cat', 'remarks'
    ];

    public function business() {
        return $this->belongsTo(Business::class, 'businessid');
    }

    public function user() {
        return $this->belongsTo(User::class, 'userid');
    }
}
