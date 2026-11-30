<?php

namespace App\Models\Rbac;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BusinessRoleAssignment extends Model
{
    protected $table = 'business_role_assignments';

    protected $fillable = ['businessid', 'user_id', 'role_id', 'assigned_by'];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
