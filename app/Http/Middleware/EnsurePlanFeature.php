<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Subscriptions\FeatureGate;
use App\Services\Tenancy\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('plan.feature:module.wakala') */
class EnsurePlanFeature
{
    public function __construct(private BusinessContext $context, private FeatureGate $features, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $businessid = $this->context->id();
        if ($businessid && ! $this->features->allows($businessid, $feature)) {
            $this->audit->log('subscription.feature_blocked', meta: ['feature' => $feature, 'route' => $request->route()?->getName()]);
            $label = config("platform.features.$feature.label", $feature);
            if ($request->expectsJson()) {
                return response()->json(['message' => __(':v1 is not included in your current plan.', ['v1' => __($label)]), 'code' => 'feature_not_in_plan', 'feature' => $feature], 403);
            }
            $target = $this->context->canManage() ? route('billing.index') : route('dashboard');

            return redirect($target)->with('error', __(':v1 is not included in your current plan.', ['v1' => $label]));
        }

        return $next($request);
    }
}
