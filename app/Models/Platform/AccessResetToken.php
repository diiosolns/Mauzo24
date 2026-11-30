<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AccessResetToken extends Model
{
    protected $table = 'access_reset_tokens';

    protected $fillable = ['user_id', 'token_hash', 'expires_at', 'used_at', 'created_by'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
