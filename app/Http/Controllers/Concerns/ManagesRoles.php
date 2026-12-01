<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\RoleRequest;
use App\Models\Rbac\Permission;
use App\Models\Rbac\PermissionChange;
use App\Models\Rbac\Role;
use App\Services\Rbac\RoleManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Role CRUD shared by the business (/roles) and platform (/platform/roles)
 * screens. The using controller supplies scope, business id, layout, route
 * names and member counting. All rules live in RoleManager.
 */
trait ManagesRoles
{
    abstract protected function scope(): string;

    abstract protected function scopeBusinessId(): ?string;

    abstract protected function layout(): string;

    abstract protected function routeName(string $action): string;

    /** @return array<int, int> role id => member count */
    abstract protected function memberCounts(): array;

    abstract protected function members(Role $role): iterable;

    protected function roleQuery(): Builder
    {
        $q = Role::where('scope', $this->scope());

        return $this->scopeBusinessId() === null
            ? $q->whereNull('businessid')
            : $q->where(fn ($w) => $w->whereNull('businessid')->orWhere('businessid', $this->scopeBusinessId()));
    }

    protected function findRole(int|string $id): Role
    {
        return $this->roleQuery()->with('permissions')->findOrFail($id);
    }

    protected function viewData(array $extra = []): array
    {
        $grantable = app(RoleManager::class)->grantable($this->scope(), $this->scopeBusinessId(), auth()->user());

        return array_merge([
            'layout' => $this->layout(),
            'scope' => $this->scope(),
            'r' => fn (string $a, $params = []) => route($this->routeName($a), $params),
            'modules' => Permission::where('scope', $this->scope())->orderBy('sort_order')->get()->groupBy('module'),
            'grantable' => $grantable,
        ], $extra);
    }

    public function index(Request $request)
    {
        $q = $this->roleQuery()->withCount('permissions');
        if ($request->query('status') === 'active') {
            $q->where('is_active', true);
        } elseif ($request->query('status') === 'disabled') {
            $q->where('is_active', false);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('description', 'like', "%$term%"));
        }

        return view('rbac.index', $this->viewData([
            'roles' => $q->orderByDesc('is_system')->orderBy('name')->get(),
            'counts' => $this->memberCounts(),
            'total' => Permission::where('scope', $this->scope())->count(),
        ]));
    }

    public function show($role)
    {
        $role = $this->findRole($role);

        return view('rbac.show', $this->viewData(['role' => $role, 'members' => $this->members($role)]));
    }

    public function create(Request $request)
    {
        $source = $request->query('copy') ? $this->findRole($request->query('copy')) : null;

        return view('rbac.form', $this->viewData([
            'role' => new Role(['name' => $source ? 'Copy of '.$source->name : '', 'description' => $source?->description]),
            'selected' => $source?->permissionKeys() ?? old('permissions', []),
        ]));
    }

    public function store(RoleRequest $request)
    {
        try {
            $role = app(RoleManager::class)->create($this->scope(), $this->scopeBusinessId(), $request->validated(), $request->user());
        } catch (AuthorizationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route($this->routeName('show'), $role))->with('success', __('Role ":v1" created.', ['v1' => $role->name]));
    }

    public function edit($role)
    {
        $role = $this->findRole($role);
        if ($role->is_system) {
            return redirect()->to(route($this->routeName('show'), $role))->with('error', __('System roles cannot be edited. Use "Copy" to create an editable version.'));
        }

        return view('rbac.form', $this->viewData(['role' => $role, 'selected' => old('permissions', $role->permissionKeys())]));
    }

    public function update(RoleRequest $request, $role)
    {
        $role = $this->findRole($role);
        try {
            app(RoleManager::class)->update($role, $request->validated(), $request->user());
        } catch (AuthorizationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route($this->routeName('show'), $role))->with('success', __('Role updated.'));
    }

    public function copy(Request $request, $role)
    {
        $role = $this->findRole($role);
        $data = $request->validate(['name' => 'required|string|max:100']);
        try {
            $copy = app(RoleManager::class)->copy($role, $data['name'], $this->scope(), $this->scopeBusinessId(), $request->user());
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->to(route($this->routeName('edit'), $copy))->with('success', __('Copied to ":v1". Adjust its permissions below.', ['v1' => $copy->name]));
    }

    public function toggle(Request $request, $role)
    {
        $role = $this->findRole($role);
        try {
            app(RoleManager::class)->setActive($role, ! $role->is_active, $request->user());
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Role :v1.', ['v1' => ($role->is_active?'enabled':'disabled')]));
    }

    public function destroy(Request $request, $role)
    {
        $role = $this->findRole($role);
        try {
            app(RoleManager::class)->delete($role, $request->user());
        } catch (AuthorizationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->to(route($this->routeName('index')))->with('success', __('Role ":v1" deleted.', ['v1' => $role->name]));
    }

    public function history(Request $request)
    {
        $q = PermissionChange::with('actor')->where('scope', $this->scope());
        $this->scopeBusinessId() === null ? $q->whereNull('businessid') : $q->where('businessid', $this->scopeBusinessId());
        if ($action = $request->query('action')) {
            $q->where('action', $action);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where('summary', 'like', "%$term%");
        }

        return view('rbac.history', $this->viewData(['changes' => $q->latest('id')->paginate(25)->withQueryString()]));
    }
}
