<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Api\PersonalAccessToken;
use App\Models\Business;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Tenancy\BusinessContext;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Helpers shared by the v1 controllers. */
trait Concerns
{
    /** Run a domain operation; business-rule failures (RuntimeException etc.) become 422 business_rule. */
    protected function domain(callable $fn): mixed
    {
        try {
            return $fn();
        } catch (\App\Services\Inventory\InsufficientStock $e) {
            throw new ApiDomainException('insufficient_stock', $e->getMessage());
        } catch (\App\Services\Finance\InsufficientBalance $e) {
            throw new ApiDomainException('insufficient_balance', $e->getMessage());
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            throw $e;
        } catch (\RuntimeException|\InvalidArgumentException|\DomainException $e) {
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface || $e instanceof \Illuminate\Database\QueryException) {
                throw $e;
            }
            throw new ApiDomainException('business_rule', $e->getMessage());
        }
    }

    /** The business the token (or session) would use, without pinning it. */
    protected function activeBusinessFor(Request $request): ?Business
    {
        $ctx = app(BusinessContext::class);
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken && $token->businessid && $ctx->canAccess($token->businessid, $request->user())) {
            return Business::where('businessid', $token->businessid)->first();
        }

        return $ctx->resolve();
    }

    protected function profile(Request $request, ?User $user = null): array
    {
        $user ??= $request->user();
        $business = $this->activeBusinessFor($request);
        $effective = $business ? app(BusinessAuthorizer::class)->effective($user, $business->businessid) : null;
        $token = $user->currentAccessToken();

        return [
            'user' => (new \App\Http\Resources\Api\UserResource($user))->resolve($request),
            'preferences' => \App\Support\Prefs::get($user),
            'business' => $business ? (new \App\Http\Resources\Api\BusinessResource($business))->resolve($request) : null,
            'role' => $business ? app(BusinessContext::class)->roleIn($business->businessid, $user) : null,
            'roles' => $effective?->roles ?? [],
            'permissions' => $effective?->keys ?? [],
            'platform_staff' => $user->isPlatformAdmin(),
            'token' => $token instanceof PersonalAccessToken ? [
                'id' => $token->id, 'expires_at' => optional($token->expires_at)->utc()->toIso8601ZuluString(), 'device_id' => $token->device_id,
            ] : null,
        ];
    }

    /**
     * Optimistic concurrency for updates from offline devices. The client sends the version it edited
     * (header If-Unmodified-Since, or field "expected_updated_at", ISO-8601). If the server copy changed
     * after that, the update is refused with 409 "conflict" and the current server version.
     */
    protected function guardConflict(Request $request, mixed $serverUpdatedAt, ?callable $current = null): void
    {
        $expected = $request->header('If-Unmodified-Since') ?: $request->input('expected_updated_at');
        if (! $expected || ! $serverUpdatedAt) {
            return;
        }
        try {
            $client = \Carbon\CarbonImmutable::parse((string) $expected)->utc();
        } catch (\Throwable) {
            throw \Illuminate\Validation\ValidationException::withMessages(['expected_updated_at' => __('Use an ISO-8601 date and time.')]);
        }
        $server = \Carbon\CarbonImmutable::parse((string) $serverUpdatedAt)->utc();
        if ($server->greaterThan($client->startOfSecond())) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(ApiResponse::error('conflict',
                __('This record was changed on the server after your copy. Review the current version and try again.'), 409,
                ['server_updated_at' => $server->toIso8601ZuluString(), 'current' => $current ? $current() : null]));
        }
    }

    protected function created(mixed $data, array $meta = []): JsonResponse
    {
        return ApiResponse::item($data, 201, $meta);
    }
}
