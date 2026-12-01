<?php

namespace App\Reports;

/**
 * A report column. `key` is the row key (and the SQL alias for query-based
 * reports); `sql` is the expression used for sorting / totals when it differs.
 */
final class Column
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $type = 'text',      // text | money | number | qty | int | percent | date | datetime
        public readonly bool $total = false,
        public readonly bool $sortable = true,
        public readonly ?string $sql = null,
    ) {}

    public static function text(string $key, string $label, bool $sortable = true, ?string $sql = null): self
    {
        return new self($key, $label, 'text', false, $sortable, $sql);
    }

    public static function money(string $key, string $label, bool $total = true, ?string $sql = null): self
    {
        return new self($key, $label, 'money', $total, true, $sql);
    }

    public static function qty(string $key, string $label, bool $total = false, ?string $sql = null): self
    {
        return new self($key, $label, 'qty', $total, true, $sql);
    }

    public static function int(string $key, string $label, bool $total = true, ?string $sql = null): self
    {
        return new self($key, $label, 'int', $total, true, $sql);
    }

    public static function percent(string $key, string $label, ?string $sql = null): self
    {
        return new self($key, $label, 'percent', false, true, $sql);
    }

    public static function date(string $key, string $label, ?string $sql = null): self
    {
        return new self($key, $label, 'date', false, true, $sql);
    }

    public static function datetime(string $key, string $label, ?string $sql = null): self
    {
        return new self($key, $label, 'datetime', false, true, $sql);
    }

    public function isNumeric(): bool
    {
        return in_array($this->type, ['money', 'number', 'qty', 'int', 'percent'], true);
    }

    public function sortExpression(): string
    {
        return $this->sql ?? $this->key;
    }

    /** Value as shown on screen and in PDF. */
    public function format(mixed $v): string
    {
        if ($v === null || $v === '') {
            return $this->isNumeric() ? '' : '';
        }

        return match ($this->type) {
            'money' => number_format((float) $v, 2),
            'number' => number_format((float) $v, 2),
            'qty' => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.'),
            'int' => number_format((int) $v),
            'percent' => number_format((float) $v, 1).'%',
            'date' => self::toDate($v)?->format('d M Y') ?? (string) $v,
            'datetime' => self::toDate($v)?->format('d M Y H:i') ?? (string) $v,
            default => (string) $v,
        };
    }

    public static function toDate(mixed $v): ?\Carbon\CarbonImmutable
    {
        if ($v instanceof \DateTimeInterface) {
            return \Carbon\CarbonImmutable::instance($v);
        }
        if ($v === null || $v === '' || str_starts_with((string) $v, '0000')) {
            return null;
        }
        try {
            return \Carbon\CarbonImmutable::parse((string) $v);
        } catch (\Throwable) {
            return null;
        }
    }
}
