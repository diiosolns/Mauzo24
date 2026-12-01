<?php

namespace App\Reports\Platform;

use App\Reports\Column;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Services\Platform\PlatformReports;
use App\Support\Platform\Period;

/**
 * Wraps the Phase 2 platform reports (PlatformReports::build) so they get the
 * shared report page, XLSX / PDF exports and history, without changing their
 * figures. `$types` gives numeric columns a proper type for Excel.
 */
abstract class LegacyPlatformReport extends Report
{
    public string $scope = 'platform';

    public string $group = 'platform';

    public array $permissions = ['reports.view'];

    public array $filters = ['period'];

    /** Column key => Column type (money / int …); everything else is text. */
    protected array $types = [];

    /** ReportContext filter key => PlatformReports filter key. */
    protected array $filterMap = ['status' => 'status', 'method' => 'method', 'type' => 'event', 'business_filter' => 'businessid', 'employee' => 'user_id'];

    private array $memo = [];

    protected function built(ReportContext $c): array
    {
        return $this->memo[spl_object_id($c)] ??= app(PlatformReports::class)->build($this->key,
            Period::make('custom', $c->from->toDateString(), $c->to->toDateString()),
            collect($this->filterMap)->mapWithKeys(fn ($to, $from) => [$to => $c->filter($from)])->filter()->all());
    }

    public function columns(ReportContext $c): array
    {
        return collect($this->built($c)['columns'])->map(fn ($label, $key) => new Column($key, $label, $this->types[$key] ?? 'text', false, false))->values()->all();
    }

    public function query(ReportContext $c)
    {
        return $this->built($c)['query'];
    }

    public function rows(ReportContext $c): iterable
    {
        return $this->built($c)['rows'] ?? [];
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = ($this->built($c)['map'])($row);
        foreach ($this->types as $k => $t) {
            if (isset($r[$k]) && is_numeric($r[$k])) {
                $r[$k] = in_array($t, ['int'], true) ? (int) $r[$k] : (float) $r[$k];
            }
        }

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        return collect($this->built($c)['summary'] ?? [])->map(fn ($v, $label) => ['label' => $label, 'value' => $v, 'type' => is_int($v) ? 'int' : 'text'])->values()->all();
    }
}
