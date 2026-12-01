<?php

namespace App\Http\Middleware\Api;

use App\Services\Tenancy\BusinessContext;
use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Phase 9 — safe retries for writes. Usage: ->middleware('idempotent') (key optional) or
 * ->middleware('idempotent:required') (financial writes: the Idempotency-Key header is mandatory).
 *
 *  - First request with a key runs and its response is stored.
 *  - A retry with the same key and the same request gets the stored response back
 *    (header Idempotent-Replayed: true) — nothing is recorded twice.
 *  - The same key with a different request body, user or endpoint → 409 idempotency_key_reused.
 *  - A retry while the first request is still running → 409 idempotency_in_progress (Retry-After).
 *  - Only successful (2xx) responses are stored. Refusals (validation, insufficient stock or balance,
 *    permissions, 5xx …) wrote nothing, so the same key can be retried — e.g. after the stock arrives.
 *
 * The key is also passed to the domain layer (App\Services\Operations\Idempotency) by the
 * controllers, so two parallel requests can never both post.
 */
class Idempotent
{
    public function __construct(private BusinessContext $context) {}

    public function handle(Request $request, Closure $next, string $mode = 'optional'): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }
        $key = trim((string) $request->header('Idempotency-Key', ''));
        if ($key === '') {
            if ($mode === 'required') {
                return ApiResponse::error('idempotency_key_required', __('Send a unique Idempotency-Key header with this request so it can be retried safely.'), 428);
            }

            return $next($request);
        }
        if (! preg_match('/^[A-Za-z0-9_\-:.]{8,100}$/', $key)) {
            return ApiResponse::error('idempotency_key_invalid', __('The Idempotency-Key must be 8–100 letters, digits, dashes or underscores (a UUID is recommended).'), 400);
        }

        $user = $request->user();
        $bid = $this->context->id();
        $hash = hash('sha256', implode('|', [$request->method(), $request->path(), $bid, $this->canonical($request->all())]));

        $existing = DB::table('api_idempotency_records')->where('user_id', $user->id)->where('idem_key', $key)->first();
        if ($existing && $existing->expires_at && now()->gt($existing->expires_at)) {
            DB::table('api_idempotency_records')->where('id', $existing->id)->delete();
            $existing = null;
        }
        if ($existing) {
            return $this->replayOrConflict($existing, $hash);
        }

        try {
            $id = DB::table('api_idempotency_records')->insertGetId([
                'user_id' => $user->id, 'businessid' => $bid, 'idem_key' => $key, 'method' => $request->method(),
                'path' => substr($request->path(), 0, 255), 'request_hash' => $hash, 'status' => 'processing',
                'expires_at' => now()->addHours((int) config('api.idempotency_ttl_hours', 72)), 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (QueryException) {
            $row = DB::table('api_idempotency_records')->where('user_id', $user->id)->where('idem_key', $key)->first();

            return $row ? $this->replayOrConflict($row, $hash) : ApiResponse::error('idempotency_in_progress', __('This request is already being processed. Retry shortly.'), 409);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            DB::table('api_idempotency_records')->where('id', $id)->delete();
            throw $e;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300 || ! $response instanceof JsonResponse) {
            DB::table('api_idempotency_records')->where('id', $id)->delete();
        } else {
            DB::table('api_idempotency_records')->where('id', $id)->update([
                'status' => 'completed', 'response_status' => $status, 'response_body' => $response->getContent(), 'updated_at' => now(),
            ]);
        }

        return $response;
    }

    private function replayOrConflict(object $row, string $hash): Response
    {
        if (! hash_equals($row->request_hash, $hash)) {
            return ApiResponse::error('idempotency_key_reused', __('This Idempotency-Key was already used for a different request. Use a new key for a new operation.'), 409);
        }
        if ($row->status !== 'completed') {
            return ApiResponse::error('idempotency_in_progress', __('This request is already being processed. Retry shortly.'), 409)->header('Retry-After', '2');
        }

        return response($row->response_body, (int) $row->response_status, ['Content-Type' => 'application/json', 'Idempotent-Replayed' => 'true']);
    }

    private function canonical(array $data): string
    {
        $sort = function (&$a) use (&$sort) {
            if (is_array($a)) {
                ksort($a);
                foreach ($a as &$v) {
                    $sort($v);
                }
            }
        };
        $sort($data);

        return json_encode($data);
    }
}
