<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DeviceResource;
use App\Http\Resources\Api\TokenResource;
use App\Models\Api\ApiDevice;
use App\Models\Api\PersonalAccessToken;
use App\Services\Api\TokenService;
use App\Services\Audit\AuditLogger;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/** Phase 9 — the user's own tokens and devices (list, sign out one device, revoke one token). */
class SessionController extends Controller
{
    public function __construct(private TokenService $tokens, private AuditLogger $audit) {}

    public function tokens(Request $request)
    {
        $user = $request->user();
        $rows = PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByDesc('id')->get();

        return ApiResponse::item(TokenResource::collection($rows)->resolve($request));
    }

    public function revokeToken(Request $request, int $token)
    {
        $user = $request->user();
        $row = PersonalAccessToken::where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->findOrFail($token);
        $row->delete();
        $this->audit->log('api.token_revoked', $user, meta: ['token' => $token]);

        return ApiResponse::message(__('Token revoked.'));
    }

    public function devices(Request $request)
    {
        $rows = ApiDevice::where('user_id', $request->user()->id)->withCount('tokens')->orderByDesc('last_seen_at')->orderByDesc('id')->get();

        return ApiResponse::item(DeviceResource::collection($rows)->resolve($request));
    }

    public function revokeDevice(Request $request, int $device)
    {
        $row = ApiDevice::where('user_id', $request->user()->id)->findOrFail($device);
        $n = $this->tokens->revokeDevice($request->user(), $row, 'user_request');

        return ApiResponse::message(__('Device signed out.'), 200, ['revoked_tokens' => $n]);
    }
}
