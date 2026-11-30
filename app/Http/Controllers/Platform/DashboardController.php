<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Services\Platform\PlatformMetrics;
use App\Support\Platform\Period;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, PlatformMetrics $metrics)
    {
        $period = Period::fromRequest($request);

        return view('platform.dashboard', [
            'period' => $period,
            'k' => $metrics->kpis($period),
            'charts' => $metrics->charts($period),
            'recentBusinesses' => Business::with('owner')->latest('id')->limit(6)->get(),
            'pendingPayments' => PaymentTransaction::with('business')->where('status', PaymentTransaction::PENDING)->latest('id')->limit(6)->get(),
            'expiring' => BusinessSubscription::with(['business', 'plan'])
                ->whereIn('id', $metrics->currentSubscriptionIds())
                ->whereIn('status', [BusinessSubscription::ACTIVE, BusinessSubscription::TRIAL, BusinessSubscription::GRACE])
                ->whereNotNull('ends_at')->where('ends_at', '<=', now()->addDays(30))->orderBy('ends_at')->limit(6)->get(),
        ]);
    }
}
