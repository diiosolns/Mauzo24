<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    protected $table = 'notification_preferences';

    protected $fillable = ['user_id', 'notification_key', 'via_database', 'via_mail'];

    protected $casts = ['via_database' => 'boolean', 'via_mail' => 'boolean'];
}
