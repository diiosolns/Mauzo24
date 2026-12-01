<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Rbac\Permission;
use App\Models\Rbac\Role;
use App\Services\Rbac\BusinessAuthorizer;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/** Phase 9 — roles and permissions of the active business (read-only; roles are edited in the web app). */
class RoleController extends Controller
{
    use Concerns;

    private function row(Role $r, bool $withPermissions = false): array
    {
        return ['id' => $r->id, 'key' => $r->key, 'name' => $r->label(), 'description' => $r->descriptionLabel(), 'is_system' => (bool) $r->is_system,
            'is_active' => (bool) $r->is_active, 'members' => $r->assignments()->where('businessid', $this->businessId())->count()]
            + ($withPermissions ? ['permissions' => $r->permissionKeys()] : []);
    }

    public function index()
    {
        return ApiResponse::item(Role::availableToBusiness($this->businessId())->orderByDesc('is_system')->orderBy('name')->get()->map(fn ($r) => $this->row($r))->values());
    }

    public function show(int $id)
    {
        return ApiResponse::item($this->row(Role::availableToBusiness($this->businessId())->findOrFail($id), true));
    }

    /** The permission catalogue, and what the signed-in user holds in this business. */
    public function permissions(Request $request, BusinessAuthorizer $authorizer)
    {
        $e = $authorizer->effective($request->user(), $this->businessId());

        return ApiResponse::item([
            'mine' => ['source' => $e->source, 'roles' => $e->roles, 'permissions' => $e->keys],
            'catalog' => Permission::where('scope', 'business')->orderBy('sort_order')->get()->groupBy('module')
                ->map(fn ($rows, $module) => ['module' => __($module), 'permissions' => $rows->map(fn ($p) => ['key' => $p->key, 'label' => __($p->label)])->values()])->values(),
        ]);
    }
}
