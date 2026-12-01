<?php

namespace App\Http\Middleware\Api;

use App\Models\Api\PersonalAccessToken;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Tenancy\BusinessContext;
use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 9 — business context for business-specific API routes.
 *
 * The business is, in order: the X-Business-Id header (must be one of the user's businesses),
 * the business selected for this token (POST /auth/business), or the user's active business.
 * It is checked on every request (membership and status); a client-supplied id is never trusted
 * on its own, and the user's web session pointer is not changed.
 */
class ApiBusiness
{
    public function __construct(private BusinessContext $context, private BusinessAuthorizer $authorizer) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->forget();
        $this->authorizer->forget();
        $user = $request->user();
        $token = $user?->currentAccessToken();

        $wanted = trim((string) $request->header('X-Business-Id', ''));
        if ($wanted === '' && $token instanceof PersonalAccessToken && $token->businessid) {
            $wanted = (string) $token->businessid;
        }

        try {
            if ($wanted !== '') {
                $this->context->pinForRequest($wanted);
            } else {
                $business = $this->context->resolve();
                if (! $business) {
                    return ApiResponse::error('no_business', __('No business is assigned to your account. Please contact the business owner.'), 403);
                }
                if (! $business->isOperational()) {
                    return ApiResponse::error('business_unavailable', __('This business is :v1.', ['v1' => $business->status]), 403);
                }
            }
        } catch (AuthorizationException $e) {
            return ApiResponse::error('business_forbidden', $e->getMessage(), 403);
        }

        $response = $next($request);
        $response->headers->set('X-Business-Id', (string) $this->context->id());

        return $response;
    }
}
