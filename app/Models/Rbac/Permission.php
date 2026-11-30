<?php

namespace App\Models\Rbac;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = ['scope', 'key', 'module', 'label', 'sort_order'];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }
}
