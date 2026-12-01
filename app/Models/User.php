<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Legacy Mauzo24 `users` table (latin1). NOTE: `users_laravel` is an unused
 * leftover of the Laravel skeleton; authentication uses this table.
 *
 * `businessid` = the user's ACTIVE business pointer. It is validated on every
 * request by App\Services\Tenancy\BusinessContext; never trust it elsewhere.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'businessid', 'name', 'phone', 'email', 'username',
        'password', 'role', 'userimg', 'online', 'expdate',
    ];

    // Never serialise credentials (previously exposed via toArray()/JSON).
    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'last_login_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    protected static function newFactory()
    {
        return UserFactory::new();
    }

    // Relationship: User's active business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship: businesses this user OWNS (business.userid)
    public function businesses()
    {
        return $this->hasMany(Business::class, 'userid', 'id');
    }

    // Relationship: explicit memberships (business_user)
    public function memberships()
    {
        return $this->hasMany(BusinessMembership::class, 'user_id', 'id');
    }

    // Relationship: User has many transactions
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'userid', 'id');
    }

    // Relationship: User has many expenses
    public function expenses()
    {
        return $this->hasMany(Expense::class, 'userid', 'id');
    }

    /** Platform roles (Phase 2). Legacy users.role = 'admin' is treated as super_admin. */
    public function platformRoles()
    {
        return $this->hasMany(\App\Models\Platform\PlatformUserRole::class, 'user_id', 'id');
    }

    public function isPlatformAdmin(): bool
    {
        return app(\App\Services\Platform\PlatformAccess::class)->isPlatformUser($this);
    }

    public function isActive(): bool
    {
        return ($this->status ?? 'Active') === 'Active';
    }

    public function routeNotificationForMail(): ?string
    {
        return filter_var($this->email, FILTER_VALIDATE_EMAIL) ? $this->email : null;
    }
}
