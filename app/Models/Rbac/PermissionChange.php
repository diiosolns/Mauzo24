<?php

namespace App\Models\Rbac;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PermissionChange extends Model
{
    protected $table = 'permission_changes';

    public const UPDATED_AT = null;

    protected $fillable = ['scope', 'businessid', 'actor_id', 'subject_type', 'subject_id', 'action', 'summary', 'before', 'after'];

    protected $casts = ['before' => 'array', 'after' => 'array'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
