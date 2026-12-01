<?php

namespace App\Reports;

use App\Models\User;

/** All reports, by key. Classes are listed in config/reports.php. */
class ReportRegistry
{
    /** @var array<string, Report>|null */
    private ?array $reports = null;

    /** @return array<string, Report> */
    public function all(?string $scope = null): array
    {
        $this->reports ??= collect(config('reports.reports'))->mapWithKeys(function ($class) {
            $r = app($class);

            return [$r->scope.':'.$r->key => $r];
        })->all();

        return $scope ? array_filter($this->reports, fn (Report $r) => $r->scope === $scope) : $this->reports;
    }

    public function find(string $key, string $scope = 'business'): ?Report
    {
        return $this->all()[$scope.':'.$key] ?? null;
    }

    /** @return array<string, array<int, Report>> group => reports the user may run */
    public function grouped(User $user, ?string $businessid, string $scope = 'business'): array
    {
        $out = [];
        foreach ($this->all($scope) as $r) {
            if ($r->allowedFor($user, $businessid)) {
                $out[$r->group][] = $r;
            }
        }

        return array_replace(array_intersect_key(array_flip(array_keys(config('reports.groups'))), $out), $out);
    }
}
