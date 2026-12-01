<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\DashboardData;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/** Phase 9 — dashboard KPIs and analytics (same calculations and filters as the web dashboard). */
class DashboardController extends Controller
{
    use Concerns;

    public function show(Request $request, DashboardData $dashboard)
    {
        return $this->build($request, $dashboard, array_values(array_intersect(explode(',', (string) $request->query('sections', 'kpis,charts,insights,recent')),
            ['kpis', 'charts', 'insights', 'recent'])));
    }

    public function kpis(Request $request, DashboardData $dashboard)
    {
        return $this->build($request, $dashboard, ['kpis']);
    }

    private function build(Request $request, DashboardData $dashboard, array $only)
    {
        try {
            $filter = AnalyticsFilter::fromRequest($request, $request->user(), $this->businessId());
        } catch (AuthorizationException $e) {
            return ApiResponse::error('forbidden', $e->getMessage(), 403);
        }

        return ApiResponse::item($dashboard->build($filter, $request->user(), $only));
    }
}
