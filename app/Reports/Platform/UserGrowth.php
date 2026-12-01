<?php

namespace App\Reports\Platform;

class UserGrowth extends LegacyPlatformReport
{
    public string $key = 'user-growth';

    public string $title = 'User growth';

    public string $description = 'New owners and workers per day or month and the running total.';

    public string $defaultPeriod = 'this_year';

    protected array $types = ['new' => 'int', 'owners' => 'int', 'workers' => 'int', 'cumulative' => 'int'];

    public function chart(\App\Reports\ReportContext $c): ?array
    {
        $rows = collect($this->rows($c))->map(fn ($r) => (array) $r)->reverse()->values();

        return ['type' => 'line', 'labels' => $rows->pluck('bucket')->all(), 'datasets' => [['label' => 'Total users', 'data' => $rows->pluck('cumulative')->all()],
            ['label' => 'New users', 'data' => $rows->pluck('new')->all(), 'type' => 'bar']]];
    }
}
