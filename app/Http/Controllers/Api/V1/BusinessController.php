<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\BusinessResource;
use App\Models\Api\PersonalAccessToken;
use App\Models\Business;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessContext;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — the user's businesses, selecting one for a token, and the business profile. */
class BusinessController extends Controller
{
    use Concerns;

    public function __construct(private AuditLogger $audit) {}

    /** Businesses the user may use, with their role in each (memberships). */
    public function memberships(User $user): array
    {
        $ctx = app(BusinessContext::class);
        $active = request()->user() ? $this->activeBusinessFor(request())?->businessid : null;

        return $ctx->accessibleBusinesses($user)->map(function (Business $b) use ($ctx, $user, $active) {
            $b->m24_role = $ctx->roleIn($b->businessid, $user);
            $b->m24_active = $b->businessid === $active;

            return (new BusinessResource($b))->resolve(request());
        })->values()->all();
    }

    public function index(Request $request)
    {
        return ApiResponse::item($this->memberships($request->user()));
    }

    /**
     * Select the business used by this token (mobile) or this session (browser).
     * Membership and status are verified; refusals are audited.
     */
    public function select(Request $request)
    {
        $data = $request->validate(['businessid' => ['required', 'string', 'max:100']]);
        $user = $request->user();
        $ctx = app(BusinessContext::class);
        $token = $user->currentAccessToken();

        try {
            if ($token instanceof PersonalAccessToken) {
                $business = $ctx->pinForRequest($data['businessid']);
                $previous = $token->businessid;
                $token->forceFill(['businessid' => $business->businessid])->save();
                $this->audit->log('business.switched', $business, ['businessid' => $previous], ['businessid' => $business->businessid], meta: ['via' => 'api', 'token' => $token->id], businessid: $business->businessid);
            } else {
                $business = $ctx->switchTo($data['businessid']);
            }
        } catch (AuthorizationException $e) {
            return ApiResponse::error('business_forbidden', $e->getMessage(), 403);
        }

        return ApiResponse::item($this->profile($request));
    }

    public function show()
    {
        return ApiResponse::item(new BusinessResource($this->context()->business()));
    }

    public function update(Request $request)
    {
        $business = $this->context()->business();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:100'],
            'website' => ['sometimes', 'nullable', 'string', 'max:150'],
            'country' => ['sometimes', 'nullable', 'string', 'max:50'],
            'city' => ['sometimes', 'nullable', 'string', 'max:50'],
            'street' => ['sometimes', 'nullable', 'string', 'max:100'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', Rule::in(config('documents.currencies', ['TZS']))],
        ]);
        $this->guardConflict($request, $business->updated_at);
        $old = $business->only(array_keys($data));
        $business->fill($data)->save();
        $this->audit->log('business.updated', $business, $old, $business->only(array_keys($data)), meta: ['via' => 'api']);

        return ApiResponse::item(new BusinessResource($business->fresh()));
    }
}
