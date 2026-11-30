<?php

namespace App\Support\Platform;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Dashboard/report date filter: today, yesterday, last7, this_month,
 * last_month, this_year, custom (from/to).
 */
final class Period
{
    public const OPTIONS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last7' => 'Last 7 days',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year' => 'This year',
        'custom' => 'Custom range',
    ];

    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
    ) {}

    public static function fromRequest(Request $request, string $default = 'this_month'): self
    {
        $key = array_key_exists($request->query('period'), self::OPTIONS) ? $request->query('period') : $default;

        return self::make($key, $request->query('from'), $request->query('to'));
    }

    public static function make(string $key, ?string $from = null, ?string $to = null): self
    {
        $now = CarbonImmutable::now();

        [$start, $end] = match ($key) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'yesterday' => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            'last7' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$now->startOfYear(), $now->endOfYear()],
            'custom' => self::custom($from, $to, $now),
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };

        return new self($key, $start, $end);
    }

    private static function custom(?string $from, ?string $to, CarbonImmutable $now): array
    {
        try {
            $start = $from ? CarbonImmutable::parse($from)->startOfDay() : $now->startOfMonth();
            $end = $to ? CarbonImmutable::parse($to)->endOfDay() : $now->endOfDay();
        } catch (\Throwable) {
            return [$now->startOfMonth(), $now->endOfMonth()];
        }

        return $start->lte($end) ? [$start, $end] : [$end->startOfDay(), $start->endOfDay()];
    }

    public function label(): string
    {
        return $this->key === 'custom'
            ? $this->from->format('d M Y').' – '.$this->to->format('d M Y')
            : self::OPTIONS[$this->key];
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function query(): array
    {
        return ['period' => $this->key, 'from' => $this->from->toDateString(), 'to' => $this->to->toDateString()];
    }
}
