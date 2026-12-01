<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\PreferencesRequest;
use App\Http\Requests\Api\ProfileRequest;
use App\Models\Api\PersonalAccessToken;
use App\Services\Api\TokenService;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\LoginGuard;
use App\Services\Tenancy\BusinessContext;
use App\Support\Api\ApiResponse;
use App\Support\Prefs;
use Illuminate\Http\Request;

/** Phase 9 — sign-in, profile and token lifecycle. */
class AuthController extends Controller
{
    use Concerns;

    public function __construct(private TokenService $tokens, private AuditLogger $audit) {}

    public function login(LoginRequest $request, LoginGuard $guard)
    {
        [$result, $user, $seconds] = $guard->check($request->input('phone'), $request->input('password'), $request->ip(), 'api');

        if ($result === LoginGuard::LOCKED) {
            return ApiResponse::error('too_many_attempts', trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]), 429)
                ->header('Retry-After', (string) $seconds);
        }
        if ($result === LoginGuard::INVALID) {
            return ApiResponse::error('invalid_credentials', __('The provided credentials do not match our records.'), 401);
        }
        if ($result === LoginGuard::SUSPENDED) {
            return ApiResponse::error('account_suspended', __('Your account has been suspended. Please contact support.'), 403);
        }

        // Business for this token: the one requested (if the user belongs to it), else the user's active business.
        $ctx = app(BusinessContext::class);
        $ctx->forget();
        auth()->setUser($user);
        $businessid = null;
        if ($request->filled('businessid')) {
            if (! $ctx->canAccess($request->input('businessid'), $user)) {
                return ApiResponse::error('business_forbidden', __('You are not authorised to access this business.'), 403);
            }
            $businessid = (string) $request->input('businessid');
        } else {
            $businessid = $ctx->resolve()?->businessid;
        }

        [$plain, $token, $device] = $this->tokens->issue($user, $request->only(['device_id', 'device_name', 'platform', 'app_version', 'os_version']), $businessid);
        $guard->recordLogin($user, $request->ip(), $businessid, 'api');
        $this->audit->log('api.token_issued', $user, meta: ['token' => $token->id, 'device' => $device?->id, 'platform' => $device?->platform], userId: $user->id, businessid: $businessid);

        $user->withAccessToken($token);

        return ApiResponse::item([
            'token' => $plain,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires_at->utc()->toIso8601ZuluString(),
            'device' => $device ? (new \App\Http\Resources\Api\DeviceResource($device))->resolve($request) : null,
        ] + $this->profile($request, $user) + [
            'businesses' => app(BusinessController::class)->memberships($user),
        ], 201);
    }

    public function me(Request $request)
    {
        return ApiResponse::item($this->profile($request) + ['businesses' => app(BusinessController::class)->memberships($request->user())]);
    }

    public function updateProfile(ProfileRequest $request)
    {
        $user = $request->user();
        $old = $user->only(['name', 'email']);
        $user->fill($request->validated())->save();
        $this->audit->log('profile.updated', $user, $old, $user->only(['name', 'email']), meta: ['via' => 'api']);

        return ApiResponse::item($this->profile($request));
    }

    public function updatePreferences(PreferencesRequest $request)
    {
        Prefs::save($request->user(), $request->validated());
        Prefs::reset();

        return ApiResponse::item(Prefs::get($request->user()));
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $this->audit->log('api.logout', $request->user(), meta: ['token' => $token->id]);
            $token->delete();
        } else {
            auth()->guard('web')->logout();
        }

        return ApiResponse::message(__('Signed out.'));
    }

    public function logoutAll(Request $request)
    {
        $n = $this->tokens->revokeAll($request->user(), 'logout_all');

        return ApiResponse::message(__('Signed out of :v1 device(s).', ['v1' => $n]), 200, ['revoked' => $n]);
    }

    public function refresh(Request $request)
    {
        $old = $request->user()->currentAccessToken();
        if (! $old instanceof PersonalAccessToken) {
            return ApiResponse::error('token_required', __('Only API tokens can be refreshed.'), 400);
        }
        [$plain, $token] = $this->tokens->rotate($request->user(), $old);

        return ApiResponse::item(['token' => $plain, 'token_type' => 'Bearer', 'expires_at' => $token->expires_at->utc()->toIso8601ZuluString()]);
    }
}
