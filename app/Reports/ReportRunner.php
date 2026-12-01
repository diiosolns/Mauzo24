<?php

namespace App\Reports;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The single place a report is executed. The screen, the exporters and the
 * scheduled e-mails all go through here, so search, sorting, totals and row
 * mapping are identical everywhere.
 */
class ReportRunner
{
    /** Per-request memo: the KPI cards, the table footer and exports reuse one count / totals query. */
    private array $memo = [];

    private function memo(string $kind, Report $r, ReportContext $c, callable $fn): mixed
    {
        $key = $kind.'|'.$r->scope.':'.$r->key.'|'.spl_object_id($c);

        return array_key_exists($key, $this->memo) ? $this->memo[$key] : ($this->memo[$key] = $fn());
    }

    /** The report's query with search and sorting applied (null for computed reports). */
    public function prepared(Report $r, ReportContext $c)
    {
        if ($r->inMemory) {
            return null;
        }
        $q = $r->query($c);
        if ($q === null) {
            return null;
        }
        if ($c->search !== '' && $r->searchColumns) {
            $like = $c->like();
            $q->where(function ($w) use ($r, $like) {
                foreach ($r->searchColumns as $expr) {
                    $w->orWhereRaw("$expr LIKE ?", [$like]);
                }
            });
        }
        $col = $this->sortColumn($r, $c);
        $dir = $c->dir === 'asc' ? 'asc' : 'desc';
        if ($col && $col->sql === null && $q instanceof \Illuminate\Database\Query\Builder) {
            // Sort on the output alias from a derived table: unambiguous on every database.
            return DB::query()->fromSub($q->reorder(), 'r')->orderBy('r.'.$col->key, $dir);
        }
        if ($col) {
            $q->reorder()->orderByRaw($col->sortExpression().' '.$dir);
        }

        return $q;
    }

    private function sortColumn(Report $r, ReportContext $c): ?Column
    {
        $key = $c->sort ?? $r->defaultSort;

        return $key ? collect($r->columns($c))->first(fn (Column $col) => $col->key === $key) : null;
    }

    /** Mapped rows of a computed report, searched and sorted in PHP (these sets are small). */
    private function computed(Report $r, ReportContext $c): Collection
    {
        $columns = collect($r->columns($c));
        $rows = collect($r->rows($c))->map(fn ($row) => $r->map($row, $c));
        if ($c->search !== '' && ! $r->inMemory) {
            $needle = mb_strtolower($c->search);
            $text = $columns->reject->isNumeric()->pluck('key');
            $rows = $rows->filter(fn ($row) => $text->contains(fn ($k) => str_contains(mb_strtolower((string) ($row[$k] ?? '')), $needle)));
        }
        $sortKey = $c->sort ?? ($r->inMemory ? $r->defaultSort : null);
        if ($sortKey) {
            $col = $columns->firstWhere('key', $sortKey);
            $rows = $rows->sortBy(fn ($row) => $col && $col->isNumeric() ? (float) ($row[$sortKey] ?? 0) : mb_strtolower((string) ($row[$sortKey] ?? '')),
                SORT_REGULAR, $c->dir === 'desc');
        }

        return $rows->values();
    }

    /** One page for the screen. */
    public function page(Report $r, ReportContext $c, int $page = 1, int $perPage = 25): LengthAwarePaginator
    {
        $q = $this->prepared($r, $c);
        if ($q !== null) {
            $total = $this->count($r, $c);   // shared with the totals query (one scan for both)
            $items = $total > 0 ? (clone $q)->forPage($page, $perPage)->get()->map(fn ($row) => $r->map($row, $c)) : collect();

            return new LengthAwarePaginator($items, $total, $perPage, $page);
        }
        $rows = $this->computed($r, $c);

        return new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);
    }

    /**
     * Every row, mapped, without holding the whole result in memory
     * (chunks of 1000 for query reports).
     *
     * @return \Generator<int, array>
     */
    public function each(Report $r, ReportContext $c): \Generator
    {
        $q = $this->prepared($r, $c);
        if ($q === null) {
            foreach ($this->computed($r, $c) as $row) {
                yield $row;
            }

            return;
        }
        if (! $this->hasOrder($q)) {
            $q->orderByRaw('1');
        }
        foreach ($q->lazy(1000) as $row) {
            yield $r->map($row, $c);
        }
    }

    public function count(Report $r, ReportContext $c): int
    {
        return $this->memo('count', $r, $c, fn () => $this->prepared($r, $c) !== null ? $this->aggregate($r, $c)['__count'] : $this->countNow($r, $c));
    }

    /** COUNT(*) and the column totals of a query report in one scan. */
    private function aggregate(Report $r, ReportContext $c): array
    {
        return $this->memo('aggregate', $r, $c, function () use ($r, $c) {
            $q = $this->prepared($r, $c);
            $base = $q instanceof EloquentBuilder ? $q->toBase() : $q;
            $cols = collect($r->columns($c))->filter(fn (Column $col) => $col->total);
            $select = collect(['COUNT(*) AS __count'])->merge($cols->map(fn (Column $col) => 'COALESCE(SUM(t.'.$col->key.'), 0) AS '.$col->key))->implode(', ');
            $row = (array) DB::query()->fromSub((clone $base)->reorder(), 't')->selectRaw($select)->first();

            return ['__count' => (int) ($row['__count'] ?? 0)] + $cols->mapWithKeys(fn (Column $col) => [$col->key => round((float) ($row[$col->key] ?? 0), 2)])->all();
        });
    }

    private function countNow(Report $r, ReportContext $c): int
    {
        $q = $this->prepared($r, $c);
        if ($q === null) {
            return $this->computed($r, $c)->count();
        }
        $base = $q instanceof EloquentBuilder ? $q->toBase() : $q;

        return (int) DB::query()->fromSub((clone $base)->reorder(), 'cnt')->count();
    }

    /** Totals of the whole filtered result (columns marked total). */
    public function totals(Report $r, ReportContext $c): array
    {
        return $this->memo('totals', $r, $c, fn () => $this->totalsNow($r, $c));
    }

    private function totalsNow(Report $r, ReportContext $c): array
    {
        $cols = collect($r->columns($c))->filter(fn (Column $col) => $col->total);
        if ($cols->isEmpty()) {
            return [];
        }
        if ($this->prepared($r, $c) === null) {
            $rows = $this->computed($r, $c);

            return $cols->mapWithKeys(fn (Column $col) => [$col->key => round($rows->sum(fn ($row) => (float) ($row[$col->key] ?? 0)), 2)])->all();
        }

        return array_diff_key($this->aggregate($r, $c), ['__count' => true]);
    }

    private function hasOrder($q): bool
    {
        $base = $q instanceof EloquentBuilder ? $q->getQuery() : $q;

        return ! empty($base->orders);
    }
}
