<?php

namespace App\Services\Rbac;

/**
 * The resolved permission set of one user inside one business.
 *
 * source: owner   – owner of the business (all permissions, cannot be reduced)
 *         rbac    – one or more active role assignments (legacy rights ignored)
 *         legacy  – no RBAC assignment yet; derived from users.role / access_rights
 *         none    – not a member of the business
 */
final class EffectivePermissions
{
    public const OWNER = 'owner';

    public const RBAC = 'rbac';

    public const LEGACY = 'legacy';

    public const NONE = 'none';

    /**
     * @param  array<int, string>  $keys
     * @param  array<int, string>  $roles  role names contributing
     * @param  array<string, int>  $legacyLevels
     */
    public function __construct(
        public readonly string $source,
        public readonly array $keys,
        public readonly array $roles = [],
        public readonly array $legacyLevels = [],
        public readonly ?string $legacyBasis = null,
    ) {}

    public function has(string $permission): bool
    {
        return in_array($permission, $this->keys, true);
    }
}
