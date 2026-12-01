<?php

namespace App\Models\Api;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** A phone, tablet or other client that signed in through the API (one row per user and device id). */
class ApiDevice extends Model
{
    protected $table = 'api_devices';

    protected $fillable = ['user_id', 'device_uid', 'name', 'platform', 'app_version', 'os_version', 'last_ip', 'last_seen_at',
        'last_sync_at', 'last_sync_status', 'last_sync_report', 'revoked_at'];

    protected $casts = ['last_seen_at' => 'datetime', 'last_sync_at' => 'datetime', 'revoked_at' => 'datetime', 'last_sync_report' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tokens()
    {
        return $this->hasMany(PersonalAccessToken::class, 'device_id');
    }
}
