<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Platform\PlatformUserRole;
use App\Models\User;
use App\Services\Platform\PlatformAccess;
use App\Services\Platform\UserAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(private UserAdministration $admin, private PlatformAccess $access) {}

    public function index(Request $request)
    {
        $q = User::query();
        if ($term = trim((string) $request->query('q'))) {
            $like = '%'.$term.'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like)->orWhere('username', 'like', $like)->orWhere('businessid', 'like', $like));
        }
        if ($role = $request->query('role')) {
            $q->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($platform = $request->query('platform_role')) {
            $platform === 'any'
                ? $q->where(fn ($w) => $w->whereIn('id', PlatformUserRole::select('user_id'))->orWhereIn('role', config('platform.legacy_admin_roles')))
                : $q->whereIn('id', PlatformUserRole::where('role', $platform)->select('user_id'));
        }

        $users = $q->orderByDesc('id')->paginate(25)->withQueryString();
        $roles = PlatformUserRole::whereIn('user_id', $users->pluck('id'))->get()->groupBy('user_id');

        return view('platform.users.index', compact('users', 'roles'));
    }

    public function show(User $user)
    {
        return view('platform.users.show', [
            'user' => $user,
            'platformRoles' => $this->access->roles($user),
            'explicitRoles' => PlatformUserRole::with('grantor')->where('user_id', $user->id)->get(),
            'memberships' => BusinessMembership::with('business')->where('user_id', $user->id)->get(),
            'owned' => Business::where('userid', $user->id)->get(),
            'logins' => AuditLog::where('user_id', $user->id)->where('event', 'like', 'auth.%')->latest('id')->limit(25)->get(),
            'activity' => AuditLog::where('user_id', $user->id)->where('event', 'not like', 'auth.%')->latest('id')->paginate(15)->withQueryString(),
            'subjectEvents' => AuditLog::where('auditable_type', User::class)->where('auditable_id', (string) $user->id)
                ->where(fn ($q) => $q->where('event', 'like', 'platform.%')->orWhere('event', 'like', 'security.%'))->latest('id')->limit(20)->get(),
            // Phase 3: system + custom platform roles (enabled), excluding the owner role for non-owners
            // and roles with abilities the current admin does not hold (subset rule).
            'assignableRoles' => \App\Models\Rbac\Role::where('scope', 'platform')->whereNull('businessid')->where('is_active', true)->with('permissions')->get()
                ->filter(fn ($r) => $this->access->isSuperAdmin(auth()->user())
                    || ($r->key !== PlatformAccess::SUPER_ADMIN && array_diff($r->permissionKeys(), $this->access->abilities(auth()->user())) === []))
                ->mapWithKeys(fn ($r) => [$r->key => ['label' => $r->name]]),
        ]);
    }

    public function suspend(Request $request, User $user)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        try {
            $this->admin->suspend($user, $data['reason'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __(':v1 has been suspended and signed out.', ['v1' => $user->name]));
    }

    public function reactivate(Request $request, User $user)
    {
        $this->admin->reactivate($user, $request->user());

        return back()->with('success', __(':v1 has been reactivated.', ['v1' => $user->name]));
    }

    public function grantRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', 'string', 'max:80']]);
        try {
            $this->access->grant($user, $data['role'], $request->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Granted :v1.', ['v1' => $this->access->roleLabel($data['role'])]));
    }

    public function revokeRole(Request $request, User $user, string $role)
    {
        try {
            $this->access->revoke($user, $role, $request->user());
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Revoked :v1.', ['v1' => $this->access->roleLabel($role)]));
    }

    public function resetAccess(Request $request, User $user)
    {
        try {
            $link = $this->admin->issueAccessReset($user, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('reset_link', $link)->with('success', __('Access reset link generated. Previous unused links were invalidated.'));
    }
}
