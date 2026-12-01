<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    protected $table = 'user_preferences';

    protected $fillable = ['user_id', 'locale', 'theme', 'timezone', 'date_format', 'number_format'];
}
