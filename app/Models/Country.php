<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    // Legacy table has no created_at/updated_at columns.
    public $timestamps = false;

    protected $table = 'country';
    
    protected $fillable = [
        'name', 'code', 'currency'
    ];
}
