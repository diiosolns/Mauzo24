<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\DashboardData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/** GET /api/v1/analytics — the dashboard payload, same filters and permissions as the web page. */
class AnalyticsController extends Controller
{
    public function show(Request $request, DashboardData $dashboard)
    {
        try {
            $filter = AnalyticsFilter::fromRequest($request, $request->user(), $this->context()->id());
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage(), 'required_permission' => ['analytics.view']], 403);
        }
        $only = array_values(array_intersect(explode(',', (string) $request->query('sections', '')), ['kpis', 'charts', 'insights', 'recent']));

        return response()->json($dashboard->build($filter, $request->user(), $only));
    }
}
