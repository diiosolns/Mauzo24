<?php

namespace App\Support\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Phase 9 — converts every exception on /api/* into {"message", "code", "errors"?}.
 * Internal errors return a reference id (logged with the full exception) and never a trace,
 * whatever APP_DEBUG says.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): JsonResponse
    {
        return match (true) {
            $e instanceof \App\Http\Controllers\Api\V1\ApiDomainException => $e->render(),
            $e instanceof ValidationException => ApiResponse::error('validation_failed', $e->getMessage(), 422, ['errors' => $e->errors()]),
            $e instanceof AuthenticationException => ApiResponse::error('unauthenticated', __('Unauthenticated. Sign in again (the token is missing, invalid, expired or revoked).'), 401),
            $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException
                => ApiResponse::error('forbidden', self::text($e, __('You do not have permission for this action.')), 403),
            $e instanceof ModelNotFoundException => ApiResponse::error('not_found', __('The requested record was not found.'), 404),
            $e instanceof NotFoundHttpException => ApiResponse::error('not_found', $e->getPrevious() instanceof ModelNotFoundException
                ? __('The requested record was not found.') : self::text($e, __('Not found.')), 404),
            $e instanceof MethodNotAllowedHttpException => ApiResponse::error('method_not_allowed', __('This method is not allowed for this endpoint.'), 405),
            $e instanceof ThrottleRequestsException => ApiResponse::error('rate_limited', __('Too many requests. Slow down and retry after the time in the Retry-After header.'), 429)
                ->withHeaders($e->getHeaders()),
            $e instanceof HttpExceptionInterface => ApiResponse::error(self::httpCode($e->getStatusCode()), self::text($e, __('Request failed.')), $e->getStatusCode())
                ->withHeaders($e->getHeaders()),
            default => self::internal($e),
        };
    }

    private static function internal(Throwable $e): JsonResponse
    {
        $ref = (string) Str::ulid();
        report($e);
        logger()->error('api.internal_error', ['reference' => $ref, 'exception' => get_class($e), 'path' => request()->path()]);

        return ApiResponse::error('server_error', __('Something went wrong on the server. Quote reference :v1 to support.', ['v1' => $ref]), 500, ['reference' => $ref]);
    }

    private static function text(Throwable $e, string $fallback): string
    {
        $m = trim($e->getMessage());

        return $m !== '' && ! str_contains($m, '\\') && ! str_contains($m, '/') ? $m : $fallback;
    }

    private static function httpCode(int $status): string
    {
        return match ($status) {
            400 => 'bad_request', 401 => 'unauthenticated', 402 => 'payment_required', 403 => 'forbidden', 404 => 'not_found',
            409 => 'conflict', 410 => 'gone', 413 => 'payload_too_large', 415 => 'unsupported_media_type', 419 => 'csrf_token_mismatch',
            422 => 'unprocessable', 428 => 'precondition_required', 429 => 'rate_limited', 503 => 'service_unavailable', default => 'http_error',
        };
    }
}
