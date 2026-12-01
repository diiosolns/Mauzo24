<?php

namespace App\Services\Tenancy;

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for "which business is the current request acting on".
 *
 * Compatibility contract: legacy controllers read `Auth::user()->businessid`.
 * That column remains the persisted "active business" pointer, but it is now
 * only ever set to a business the user is authorised for. ResolveBusinessContext
 * middleware calls resolve() on every authenticated business route, so by the
 * time legacy code reads Auth::user()->businessid it has been verified.
 *
 * Authorisation = the user OWNS the business (business.userid) OR has an Active
 * row in business_user. Platform admins get no implicit tenant access.
 */
class BusinessContext
{
    private ?Business $business = null;

    private bool $resolved = false;

    /** @var array<int, Collection<int, string>> */
    private array $accessibleCache = [];

    public function __construct(private AuditLogger $audit) {}

    public function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public function isPlatformAdmin(?User $user = null): bool
    {
        $user ??= $this->user();

        // Phase 2: platform roles (platform_user_roles) + legacy users.role = admin.
        return app(\App\Services\Platform\PlatformAccess::class)->isPlatformUser($user);
    }

    /**
     * Business identifiers (legacy string `businessid`) the user may act on.
     *
     * @return Collection<int, string>
     */
    public function accessibleBusinessIds(?User $user = null): Collection
    {
        $user ??= $this->user();
        if (! $user) {
            return collect();
        }

        return $this->accessibleCache[$user->id] ??= Business::query()
            ->where(function ($q) use ($user) {
                $q->where('userid', $user->id)
                    ->orWhereIn('businessid', BusinessMembership::query()
                        ->select('businessid')
                        ->where('user_id', $user->id)
                        ->where('status', BusinessMembership::STATUS_ACTIVE));
            })
            ->orderByRaw('CASE WHEN userid = ? THEN 0 ELSE 1 END', [$user->id])
            ->orderBy('id')
            ->pluck('businessid')
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values();
    }

    /** @return Collection<int, Business> */
    public function accessibleBusinesses(?User $user = null): Collection
    {
        $ids = $this->accessibleBusinessIds($user);

        return Business::whereIn('businessid', $ids)->orderBy('name')->get();
    }

    public function canAccess(?string $businessid, ?User $user = null): bool
    {
        if ($businessid === null || $businessid === '') {
            return false;
        }

        return $this->accessibleBusinessIds($user)->contains((string) $businessid);
    }

    public function isOwner(?string $businessid = null, ?User $user = null): bool
    {
        $user ??= $this->user();
        $businessid ??= $this->id();
        if (! $user || ! $businessid) {
            return false;
        }

        return Business::where('businessid', $businessid)->where('userid', $user->id)->exists();
    }

    /**
     * Role inside the given (or current) business: Owner if the user owns it,
     * otherwise the membership role, falling back to users.role.
     */
    public function roleIn(?string $businessid = null, ?User $user = null): ?string
    {
        $user ??= $this->user();
        $businessid ??= $this->id();
        if (! $user || ! $businessid || ! $this->canAccess($businessid, $user)) {
            return null;
        }
        if ($this->isOwner($businessid, $user)) {
            return 'Owner';
        }

        return BusinessMembership::where('user_id', $user->id)
            ->where('businessid', $businessid)
            ->value('role') ?? $user->role;
    }

    /**
     * Phase 3: "manages the business" = may see billing/subscription
     * (permission subscriptions.view: owners, Business Administrators, or any
     * custom role holding it). Used for billing links and redirects.
     */
    public function canManage(?User $user = null): bool
    {
        $user ??= $this->user();

        return $user !== null && $this->id() !== null
            && app(\App\Services\Rbac\BusinessAuthorizer::class)->has($user, 'subscriptions.view');
    }

    /**
     * Verify / repair the active business for the authenticated user.
     */
    public function resolve(): ?Business
    {
        if ($this->resolved) {
            return $this->business;
        }

        $user = $this->user();
        $this->resolved = true;
        if (! $user) {
            return $this->business = null;
        }

        $current = (string) $user->businessid;

        if (! $this->canAccess($current, $user)) {
            $fallback = $this->accessibleBusinessIds($user)->first();

            if ($fallback === null) {
                if ($current !== '' && $current !== 'MB000000') {
                    $this->audit->log('tenancy.no_authorised_business', $user, ['businessid' => $current], meta: ['reason' => 'pointer not authorised']);
                }

                return $this->business = null;
            }

            $this->persistActive($user, $fallback);
            $this->audit->log('tenancy.active_business_reset', $user,
                ['businessid' => $current], ['businessid' => $fallback],
                meta: ['reason' => 'users.businessid pointed to a business the user is not authorised for'],
                businessid: $fallback);
        }

        $this->business = Business::where('businessid', $user->businessid)->first();
        $this->syncSession($this->business);

        return $this->business;
    }

    public function business(): ?Business
    {
        return $this->resolve();
    }

    public function id(): ?string
    {
        return $this->resolve()?->businessid;
    }

    public function idOrFail(): string
    {
        $id = $this->id();
        if ($id === null) {
            abort(403, __('No business is assigned to your account.'));
        }

        return $id;
    }

    /**
     * Phase 9 — use a business for THIS request only (an API token's selected business),
     * without touching users.businessid or the web session. Membership and status are
     * verified exactly as for a switch; a refusal is audited.
     *
     * @throws AuthorizationException
     */
    public function pinForRequest(string $businessid): Business
    {
        $user = $this->user();
        if (! $user || ! $this->canAccess($businessid, $user)) {
            $this->audit->log('api.business_denied', $user, new: ['businessid' => $businessid], businessid: $user?->businessid);
            throw new AuthorizationException(__('You are not authorised to access this business.'));
        }
        $target = Business::where('businessid', $businessid)->first();
        if (! $target || ! $target->isOperational()) {
            throw new AuthorizationException(__('This business is :v1.', ['v1' => $target?->status ?? 'unavailable']));
        }
        $this->business = $target;
        $this->resolved = true;

        return $target;
    }

    /**
     * Securely switch the active business.
     *
     * @throws AuthorizationException
     */
    public function switchTo(string $businessid): Business
    {
        $user = $this->user();
        if (! $user) {
            throw new AuthorizationException('Not authenticated.');
        }

        $previous = (string) $user->businessid;

        if (! $this->canAccess($businessid, $user)) {
            $this->audit->log('business.switch_denied', $user, ['businessid' => $previous], ['businessid' => $businessid], businessid: $previous);
            throw new AuthorizationException('You are not authorised to access this business.');
        }

        $target = Business::where('businessid', $businessid)->first();
        if ($target && ! $target->isOperational()) {
            $this->audit->log('business.switch_denied', $user, ['businessid' => $previous], ['businessid' => $businessid], ['reason' => 'business '.$target->status], businessid: $previous);
            throw new AuthorizationException("This business is {$target->status}.");
        }

        $this->persistActive($user, $businessid);
        $this->resolved = false;
        $business = $this->resolve();

        $this->audit->log('business.switched', $business, ['businessid' => $previous], ['businessid' => $businessid], businessid: $businessid);

        return $business;
    }

    /** Make sure a freshly created business is reachable by its owner. */
    public function grantMembership(string $businessid, User $user, string $role, string $source = 'created'): void
    {
        BusinessMembership::updateOrCreate(
            ['businessid' => $businessid, 'user_id' => $user->id],
            ['role' => $role, 'status' => BusinessMembership::STATUS_ACTIVE, 'source' => $source],
        );
        $this->forget();
    }

    public function revokeMembership(string $businessid, int $userId): void
    {
        BusinessMembership::where('businessid', $businessid)->where('user_id', $userId)->delete();
        $this->forget();
    }

    public function forget(): void
    {
        $this->accessibleCache = [];
        $this->resolved = false;
        $this->business = null;
    }

    /**
     * Legacy views read session('business'); keep it in sync with the verified business.
     */
    public function syncSession(?Business $business): void
    {
        if (! app()->bound('request') || ! request()->hasSession()) {
            return;
        }

        if (! $business) {
            request()->session()->forget('business');

            return;
        }

        request()->session()->put('business', [
            'id' => $business->id,
            'businessid' => $business->businessid,
            'name' => $business->name,
            'country' => $business->country,
            'city' => $business->city,
            'street' => $business->street,
            'website' => $business->website,
            'currency' => $business->currency,
            'type' => $business->type,
            'phone' => $business->phone,
            'email' => $business->email,
            'img' => $business->img,
            'status' => $business->status,
            'expdate' => $business->expdate,
        ]);
    }

    private function persistActive(User $user, string $businessid): void
    {
        // Query-builder update: does not touch other attributes or fire model events.
        DB::table('users')->where('id', $user->id)->update(['businessid' => $businessid]);
        $user->businessid = $businessid;
        $user->syncOriginalAttribute('businessid');
    }
}
