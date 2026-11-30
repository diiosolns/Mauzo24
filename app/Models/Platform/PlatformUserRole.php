<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PlatformUserRole extends Model
{
    protected $table = 'platform_user_roles';

    protected $fillable = ['user_id', 'role', 'granted_by'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantor()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
