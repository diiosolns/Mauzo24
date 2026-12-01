<?php

namespace App\Http\Middleware\Api;

use App\Models\Api\PersonalAccessToken;
use App\Support\Api\ApiResponse;
use App\Support\Prefs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 9 — runs after auth:sanctum on every signed-in API request.
 *
 *  - Suspended accounts are refused and the presented token is revoked.
 *  - A token bound to a device only works with that device's X-Device-Id (a copied token
 *    used from another device is refused), and devices that were signed out are refused.
 *  - Language: Accept-Language (sw / en) for this request, else the user's saved preference.
 *  - Last-seen data for the token and device is updated at most once a minute.
 */
class ApiContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($user && ($user->status ?? 'Active') !== 'Active') {
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return ApiResponse::error('account_suspended', __('Your account has been suspended. Please contact support.'), 403);
        }

        if ($token instanceof PersonalAccessToken && $token->device_id) {
            $device = $token->device;
            if (! $device || $device->revoked_at) {
                $token->delete();

                return ApiResponse::error('device_revoked', __('This device has been signed out. Sign in again.'), 401);
            }
            $header = trim((string) $request->header('X-Device-Id', ''));
            if ($header !== '' && ! hash_equals($device->device_uid, $header)) {
                return ApiResponse::error('device_mismatch', __('This token belongs to another device.'), 401);
            }
            if (! $device->last_seen_at || $device->last_seen_at->lt(now()->subMinute())) {
                $device->forceFill(['last_seen_at' => now(), 'last_ip' => $request->ip()])->saveQuietly();
            }
        }
        if ($token instanceof PersonalAccessToken && $token->last_used_ip !== $request->ip()) {
            $token->forceFill(['last_used_ip' => $request->ip()])->saveQuietly();
        }

        Prefs::reset();
        $locale = $this->locale($request) ?? ($user ? Prefs::get($user)['locale'] : null) ?? config('preferences.default_locale', 'sw');
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);
        \App\Support\TranslatedConfig::apply();

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    private function locale(Request $request): ?string
    {
        $header = strtolower((string) $request->header('Accept-Language', ''));
        foreach (explode(',', $header) as $part) {
            $code = substr(trim(explode(';', $part)[0]), 0, 2);
            if (array_key_exists($code, config('preferences.locales'))) {
                return $code;
            }
        }

        return null;
    }
}
