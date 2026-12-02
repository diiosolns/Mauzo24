<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessAnalytics;
use App\Services\Analytics\DashboardData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * Phase 4 business dashboard. The page itself is rendered by
 * DashboardController::index (for users with analytics.view); this controller
 * serves the in-page JSON refresh and the customer search used by the filters.
 */
class BusinessDashboardController extends Controller
{
    public function __construct(private DashboardData $dashboard) {}

    /** Full page payload + view. */
    public function page(Request $request)
    {
        $filter = $this->filter($request);
        $data = $this->dashboard->build($filter, $request->user());

        return view('backend.analytics.dashboard', [
            'd' => $data,
            'filter' => $filter,
            'businesses' => AnalyticsFilter::businessesFor($request->user()),
            'categories' => \App\Models\Product::where('businessid', $filter->businessid)->whereNotNull('type')->where('type', '<>', '')
                ->distinct()->orderBy('type')->pluck('type'),
            'selectedCustomer' => $filter->customerid ? Customer::where('businessid', $filter->businessid)->find($filter->customerid) : null,
            'isActiveBusiness' => $filter->businessid === $this->context()->id(),
            'guide' => ($biz = \App\Models\Business::where('businessid', $filter->businessid)->first())
                ? app(\App\Services\Onboarding\GettingStarted::class)->for($biz, $request->user(), $request->boolean('guide')) : null,
        ]);
    }

    /** Hide the "Getting started" guide for this business (it can be reopened with ?guide=1). */
    public function dismissGuide(Request $request)
    {
        $business = \App\Models\Business::where('businessid', $this->businessId())->firstOrFail();
        abort_unless((int) $business->userid === (int) $request->user()->id || app(\App\Services\Rbac\BusinessAuthorizer::class)->has($request->user(), 'settings.manage', $business->businessid), 403);
        app(\App\Services\Onboarding\GettingStarted::class)->dismiss($business->businessid, $request->user());

        return redirect()->route('dashboard')->with('success', __('The getting started guide is hidden. Open it again any time from My account → Getting started.'));
    }

    /** JSON for the in-page refresh (e.g. switching the trend granularity). */
    public function data(Request $request)
    {
        $filter = $this->filter($request);
        $only = array_values(array_intersect(explode(',', (string) $request->query('sections', '')), ['kpis', 'charts', 'insights', 'recent']));

        return response()->json($this->dashboard->build($filter, $request->user(), $only));
    }

    /** Trend series only, for the daily / weekly / monthly toggle. */
    public function trend(Request $request, BusinessAnalytics $analytics)
    {
        $filter = $this->filter($request);
        $can = $this->dashboard->permissions($filter, $request->user());
        abort_unless($can['sales'] && $can['charts'], 403);
        $grain = in_array($request->query('granularity'), ['day', 'week', 'month'], true) ? $request->query('granularity') : $filter->granularity;
        $trend = $analytics->trend($filter, $grain);
        if (! $can['expenses']) {
            unset($trend['expenses'], $trend['operating_profit'], $trend['expenditure']);
        }
        if (! $can['purchases']) {
            unset($trend['purchases'], $trend['expenditure']);
        }

        return response()->json($trend);
    }

    /** Customer search for the filters modal (customers and suppliers of the analysed business). */
    public function customers(Request $request)
    {
        $filter = $this->filter($request);
        $term = trim((string) $request->query('q'));
        $rows = Customer::where('businessid', $filter->businessid)
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")))
            ->orderBy('name')->limit(20)->get(['id', 'name', 'type', 'phone']);

        return response()->json(['results' => $rows->map(fn ($c) => ['id' => $c->id, 'text' => $c->name.' ('.$c->type.')'])]);
    }

    private function filter(Request $request): AnalyticsFilter
    {
        try {
            return AnalyticsFilter::fromRequest($request, $request->user(), $this->context()->id());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }
    }
}
