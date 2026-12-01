<?php

namespace App\Models\Rbac;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * scope = business | platform. businessid NULL = system template (business
 * scope) or platform-wide role; businessid set = custom role of that business.
 */
class Role extends Model
{
    protected $table = 'roles';

    public const BUSINESS = 'business';

    public const PLATFORM = 'platform';

    public const OWNER_KEY = 'business_owner';

    protected $fillable = ['scope', 'businessid', 'key', 'name', 'description', 'is_system', 'is_active', 'copied_from_role_id', 'created_by'];

    protected $casts = ['is_system' => 'boolean', 'is_active' => 'boolean'];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    public function assignments()
    {
        return $this->hasMany(BusinessRoleAssignment::class, 'role_id');
    }

    /** Roles usable inside a business: system templates + that business's custom roles. */
    public function scopeAvailableToBusiness(Builder $q, string $businessid): Builder
    {
        return $q->where('scope', self::BUSINESS)
            ->where(fn ($w) => $w->whereNull('businessid')->orWhere('businessid', $businessid));
    }

    public function permissionKeys(): array
    {
        return $this->permissions->pluck('key')->sort()->values()->all();
    }

    public function isOwnerRole(): bool
    {
        return $this->scope === self::BUSINESS && $this->key === self::OWNER_KEY;
    }

    /** Name for screens: system role names are translated; names typed by a business are shown as typed. */
    public function label(): string
    {
        return $this->is_system ? __((string) $this->name) : (string) $this->name;
    }

    public function descriptionLabel(): string
    {
        return $this->is_system ? __((string) $this->description) : (string) $this->description;
    }

    public function isEditable(): bool
    {
        return ! $this->is_system;
    }
}
