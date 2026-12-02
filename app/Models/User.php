<?php

namespace App\Models;

use App\Models\Platform\PlatformUserRole;
use App\Services\Api\TokenService;
use App\Services\Platform\PlatformAccess;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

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

    /** Set by the API password endpoint when the app asks to keep its other devices signed in. */
    public static bool $keepTokensOnPasswordChange = false;

    /**
     * Phase 10: a new password signs out every phone. Whatever changed it (profile page, reset link,
     * platform access reset, an owner editing an employee, the API), all of the user's API tokens
     * are revoked, except the token making the change when the user changes it from the app.
     */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if (self::$keepTokensOnPasswordChange || ! $user->wasChanged('password') || ! $user->tokens()->exists()) {
                return;
            }
            // Upgrading an outdated hash at sign-in (legacy md5/sha1, or a new bcrypt cost) is not a new password.
            if (Hash::needsRehash((string) $user->getOriginal('password'))) {
                return;
            }
            $actor = auth()->user();
            $current = $actor instanceof self && $actor->is($user) ? $actor->currentAccessToken() : null;
            app(TokenService::class)->revokeAll($user, 'password_changed',
                $current instanceof PersonalAccessToken ? (int) $current->getKey() : null);
        });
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
        return $this->hasMany(PlatformUserRole::class, 'user_id', 'id');
    }

    public function isPlatformAdmin(): bool
    {
        return app(PlatformAccess::class)->isPlatformUser($this);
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
