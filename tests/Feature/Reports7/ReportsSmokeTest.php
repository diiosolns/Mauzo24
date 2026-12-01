<?php

use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Reports\ReportRunner;
use Illuminate\Http\Request;

require_once __DIR__.'/Seed.php';

test('every business report runs through screen, totals, summary, chart and streaming with every sort', function () {
    $s = seedReporting();
    $registry = app(ReportRegistry::class);
    $runner = app(ReportRunner::class);
    foreach ($registry->all('business') as $report) {
        $params = ['period' => 'this_month', 'customer' => $s['customer']->id];
        $c = ReportContext::fromRequest(Request::create('/r', 'GET', $params), $report, $s['owner'], $s['bid']);
        try {
            $page = $runner->page($report, $c);
            $runner->totals($report, $c);
            $runner->count($report, $c);
            $report->summary($c);
            $report->chart($c);
            $report->options($c);
            $report->describe($c);
            iterator_to_array($runner->each($report, $c), false);
            foreach ($report->columns($c) as $col) {
                if ($col->sortable) {
                    foreach (['asc', 'desc'] as $dir) {
                        $sc = ReportContext::fromRequest(Request::create('/r', 'GET', $params + ['sort' => $col->key, 'dir' => $dir, 'q' => 'a']), $report, $s['owner'], $s['bid']);
                        $runner->page($report, $sc);
                    }
                }
            }
            foreach (array_keys(ReportContext::GRANULARITIES) as $g) {
                if (in_array('granularity', $report->filters, true)) {
                    $runner->page($report, ReportContext::fromRequest(Request::create('/r', 'GET', $params + ['granularity' => $g, 'period' => 'this_year']), $report, $s['owner'], $s['bid']));
                }
            }
        } catch (\Throwable $e) {
            throw new RuntimeException("Report {$report->key} failed: ".$e->getMessage(), 0, $e);
        }
        expect($page->total())->toBeGreaterThanOrEqual(0);
    }
    expect(count($registry->all('business')))->toBe(41);
});

test('every platform report runs', function () {
    seedPlans();
    $admin = platformUser('super_admin');
    [, $biz] = ownerWithBusiness();
    activePaidSubscription($biz);
    $runner = app(ReportRunner::class);
    foreach (app(ReportRegistry::class)->all('platform') as $report) {
        $c = ReportContext::fromRequest(Request::create('/r', 'GET', ['period' => 'this_year']), $report, $admin, null);
        try {
            $runner->page($report, $c);
            $runner->totals($report, $c);
            $report->summary($c);
            $report->chart($c);
            iterator_to_array($runner->each($report, $c), false);
        } catch (\Throwable $e) {
            throw new RuntimeException("Platform report {$report->key} failed: ".$e->getMessage(), 0, $e);
        }
    }
    expect(count(app(ReportRegistry::class)->all('platform')))->toBe(9);
});
