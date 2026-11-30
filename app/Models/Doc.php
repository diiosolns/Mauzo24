<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Doc extends Model
{
    protected $table = 'doc';
    
    protected $fillable = [
        'title', 'summary', 'description', 'file', 'type'
    ];
}
