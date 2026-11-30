<?php

namespace App\Services\Tenancy;

use App\Models\AccessRight;
use App\Models\User;

/**
 * Reads the legacy `access_rights` table.
 * Levels: 0 = No Access, 1 = View Only, 2 = View & Add, 3 = Full Access.
 */
class AccessRights
{
    public const NONE = 0;
    public const VIEW = 1;
    public const ADD = 2;
    public const FULL = 3;

    public const MODULES = [
        'store', 'production', 'sales', 'expenses', 'banking',
        'assets', 'settings', 'dashboard', 'wakala', 'income',
    ];

    public function __construct(private BusinessContext $context) {}

    /**
     * Effective level for a module in the current business.
     * Owners and users without an access_rights row get FULL (legacy behaviour).
     */
    public function level(string $module, ?User $user = null): int
    {
        $user ??= $this->context->user();
        $businessid = $this->context->id();
        if (! $user || ! $businessid || ! in_array($module, self::MODULES, true)) {
            return self::NONE;
        }

        if ($this->context->isOwner($businessid, $user)) {
            return self::FULL;
        }

        $row = AccessRight::where('businessid', $businessid)->where('userid', $user->id)->first();

        return $row === null ? self::FULL : max(self::NONE, min(self::FULL, (int) $row->{$module}));
    }

    public function allows(string $module, int $required, ?User $user = null): bool
    {
        return $this->level($module, $user) >= $required;
    }

    public static function requiredForMethod(string $method): int
    {
        return match (strtoupper($method)) {
            'GET', 'HEAD', 'OPTIONS' => self::VIEW,
            'POST' => self::ADD,
            default => self::FULL, // PUT, PATCH, DELETE
        };
    }
}
