<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Phase 9 — one response shape for the whole API.
 *
 *   single record   {"data": {...}, "meta": {...}?}
 *   list (paged)    Laravel paginator JSON: {"data": [...], "current_page", "per_page", "total", "last_page", "next_page_url", ...}
 *                   (the shape the original /api/v1 endpoints already returned, so older clients keep working)
 *   list (cursor)   {"data": [...], "per_page", "next_cursor", "prev_cursor", "next_page_url", ...}
 *   error           {"message": "...", "code": "validation_failed", "errors": {...}?}
 */
final class ApiResponse
{
    public static function item(mixed $data, int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['data' => match (true) {
            $data instanceof JsonResource => $data->resolve(request()),
            $data instanceof \Illuminate\Contracts\Support\Arrayable => $data->toArray(),
            default => $data,
        }];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /** @param  class-string<JsonResource>  $resource */
    public static function list(LengthAwarePaginator|CursorPaginator $page, string $resource, array $meta = []): JsonResponse
    {
        $page->through(fn ($row) => (new $resource($row))->resolve(request()));
        $payload = $page->toArray();
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload);
    }

    public static function message(string $message, int $status = 200, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message] + $extra, $status);
    }

    public static function error(string $code, string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code] + $extra, $status);
    }
}
