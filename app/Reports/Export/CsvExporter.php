<?php

namespace App\Reports\Export;

use App\Models\User;
use App\Reports\Column;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRunner;

/** Plain CSV (UTF-8 with BOM for Excel), streamed row by row. */
class CsvExporter
{
    public function __construct(private ReportRunner $runner) {}

    /** @param resource $out */
    public function write(Report $r, ReportContext $c, User $user, $out): int
    {
        $columns = $r->columns($c);
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map(fn (Column $col) => __($col->label), $columns));
        $n = 0;
        foreach ($this->runner->each($r, $c) as $row) {
            fputcsv($out, array_map(fn (Column $col) => self::cell($col, $row[$col->key] ?? null), $columns));
            $n++;
        }
        $totals = $this->runner->totals($r, $c);
        if ($totals) {
            fputcsv($out, array_map(fn (Column $col, $i) => $i === 0 ? __('Total') : (array_key_exists($col->key, $totals) ? $totals[$col->key] : ''), $columns, array_keys($columns)));
        }

        return $n;
    }

    public static function cell(Column $col, mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        if ($col->type === 'date') {
            return Column::toDate($v)?->format('Y-m-d') ?? (string) $v;
        }
        if ($col->type === 'datetime') {
            return Column::toDate($v)?->format('Y-m-d H:i') ?? (string) $v;
        }
        if ($col->isNumeric()) {
            return is_numeric($v) ? (string) round((float) $v, 4) : (string) $v;
        }
        $v = (string) $v;

        // Neutralise spreadsheet formula injection (=, +, -, @ at the start of a text cell).
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($v) ? "'".$v : $v;
    }
}
