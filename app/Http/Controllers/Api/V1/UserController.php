<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\UserResource;
use App\Models\BusinessMembership;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;

/** Phase 9 — people in the active business (members), with their roles. Read-only. */
class UserController extends Controller
{
    use Concerns;

    private function members()
    {
        return User::query()->whereIn('id', BusinessMembership::where('businessid', $this->businessId())->where('status', BusinessMembership::STATUS_ACTIVE)->select('user_id'));
    }

    public function index(Request $request, BusinessAuthorizer $authorizer)
    {
        $q = $this->members();
        ListQuery::apply($request, $q, ['name', 'phone', 'email'], ['name' => 'name', 'updated_at' => 'updated_at'], ['status' => 'status'], 'name');
        $page = ListQuery::paginate($request, $q);
        $bid = $this->businessId();
        $page->through(fn ($u) => (new UserResource($u))->resolve($request) + [
            'business_role' => $this->context()->roleIn($bid, $u),
            'roles' => $authorizer->effective($u, $bid)->roles,
        ]);

        return response()->json($page->toArray());
    }

    public function show(Request $request, int $id, BusinessAuthorizer $authorizer)
    {
        $u = $this->members()->findOrFail($id);
        $e = $authorizer->effective($u, $this->businessId());

        return ApiResponse::item((new UserResource($u))->resolve($request) + ['business_role' => $this->context()->roleIn($this->businessId(), $u),
            'access_source' => $e->source, 'roles' => $e->roles, 'permissions' => $e->keys]);
    }
}
