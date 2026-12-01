<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Phase 9 — pagination, search, sorting and filtering shared by every list endpoint.
 *
 *   ?q=text                       search across the endpoint's searchable columns
 *   ?sort=name | -created_at      sort (minus = descending); only whitelisted columns
 *   ?filter[status]=Active        exact-match filters on whitelisted columns (comma = any of)
 *   ?updated_since=ISO-8601       records changed after this moment (for simple refreshes; full sync uses /sync)
 *   ?per_page=25&page=2           page numbers (default)
 *   ?cursor=...                   cursor pagination (stable when rows are added while paging)
 */
final class ListQuery
{
    /**
     * @param  array<int, string>  $searchable  columns searched by ?q
     * @param  array<string, string>  $sortable  public sort name => column
     * @param  array<string, string>  $filterable  public filter name => column
     */
    public static function apply(Request $request, EloquentBuilder|QueryBuilder $query, array $searchable = [], array $sortable = [], array $filterable = [],
        string $defaultSort = '-id', ?string $updatedColumn = 'updated_at'): EloquentBuilder|QueryBuilder
    {
        $q = trim((string) $request->query('q', ''));
        if ($q !== '' && $searchable !== []) {
            $like = '%'.addcslashes(mb_substr($q, 0, 100), '%_\\').'%';
            $query->where(function ($w) use ($searchable, $like) {
                foreach ($searchable as $col) {
                    $w->orWhere($col, 'like', $like);
                }
            });
        }

        $filters = $request->query('filter', []);
        if (! is_array($filters)) {
            throw ValidationException::withMessages(['filter' => __('Use filter[name]=value.')]);
        }
        foreach ($filters as $name => $value) {
            if (! isset($filterable[$name])) {
                throw ValidationException::withMessages(['filter' => __('Unknown filter ":v1". Allowed: :v2.', ['v1' => $name, 'v2' => implode(', ', array_keys($filterable)) ?: '—'])]);
            }
            $values = array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn ($v) => $v !== ''));
            if ($values !== []) {
                $query->whereIn($filterable[$name], $values);
            }
        }

        if ($updatedColumn && $request->filled('updated_since')) {
            try {
                $since = \Carbon\CarbonImmutable::parse((string) $request->query('updated_since'))->utc();
            } catch (\Throwable) {
                throw ValidationException::withMessages(['updated_since' => __('Use an ISO-8601 date and time.')]);
            }
            $query->where($updatedColumn, '>', $since->format('Y-m-d H:i:s'));
        }

        $sort = (string) $request->query('sort', $defaultSort);
        $desc = str_starts_with($sort, '-');
        $name = ltrim($sort, '-');
        $sortable += ['id' => self::qualify($query, 'id')];
        if (! isset($sortable[$name])) {
            throw ValidationException::withMessages(['sort' => __('Unknown sort ":v1". Allowed: :v2.', ['v1' => $name, 'v2' => implode(', ', array_keys($sortable))])]);
        }
        $query->orderBy($sortable[$name], $desc ? 'desc' : 'asc');
        if ($name !== 'id') {
            $query->orderBy($sortable['id'], $desc ? 'desc' : 'asc'); // stable order for paging
        }

        return $query;
    }

    public static function paginate(Request $request, EloquentBuilder|QueryBuilder $query): LengthAwarePaginator|CursorPaginator
    {
        $per = self::perPage($request);
        if ($request->has('cursor')) {
            return $query->cursorPaginate($per)->withQueryString();
        }

        return $query->paginate($per)->withQueryString();
    }

    public static function perPage(Request $request, ?int $max = null): int
    {
        $max ??= (int) config('api.pagination.max', 100);
        $per = (int) $request->query('per_page', config('api.pagination.default', 25));
        if ($per < 1 || $per > $max) {
            throw ValidationException::withMessages(['per_page' => __('per_page must be between 1 and :v1.', ['v1' => $max])]);
        }

        return $per;
    }

    private static function qualify(EloquentBuilder|QueryBuilder $query, string $col): string
    {
        $from = $query instanceof EloquentBuilder ? $query->getQuery()->from : $query->from;
        $table = is_string($from) ? preg_split('/\s+as\s+/i', $from) : [null];

        return isset($table[1]) ? $table[1].'.'.$col : (($table[0] ?? null) ? $table[0].'.'.$col : $col);
    }
}
