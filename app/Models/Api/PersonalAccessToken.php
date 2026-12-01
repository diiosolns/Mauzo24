<?php

namespace App\Models\Api;

use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * Sanctum token plus the device it was issued to and the business selected for it.
 * A token's business is independent of the user's web session, so a phone and a
 * browser can work in different businesses at the same time.
 */
class PersonalAccessToken extends SanctumToken
{
    protected $table = 'personal_access_tokens';

    protected $casts = [
        'abilities' => 'json',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $fillable = ['name', 'token', 'abilities', 'expires_at', 'device_id', 'businessid', 'last_used_ip'];

    public function device()
    {
        return $this->belongsTo(ApiDevice::class, 'device_id');
    }
}
