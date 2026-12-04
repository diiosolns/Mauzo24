<?php

namespace App\Http\Middleware;

use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Services\Platform\PlatformSettings;
use App\Services\Subscriptions\FeatureGate;
use App\Services\Tenancy\BusinessContext;
use App\Support\Prefs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Subscription state enforcement for tenant routes (runs after `business`).
 *
 * Setting subscriptions.enforcement:
 *   off     – no effect
 *   warn    – banner only (default; nothing is blocked)
 *   enforce – expired / suspended subscriptions become READ-ONLY: GET pages
 *             still work, any write redirects to the billing page.
 * Businesses without a subscription row are treated as legacy (unrestricted).
 * Paying, choosing a plan and switching business always stay possible, otherwise an
 * expired business could never renew.
 */
class EnsureSubscriptionAllows
{
    /** Writes that remain allowed on a read-only (expired / suspended) account. */
    public const ALWAYS_ALLOWED = ['billing.request', 'billing.payments.store', 'dashboard.switch', 'dashboard.guide.dismiss'];

    public function __construct(
        private BusinessContext $context,
        private FeatureGate $features,
        private PlatformSettings $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $businessid = $this->context->id();
        $sub = $businessid ? $this->features->subscription($businessid) : null;
        $mode = $this->settings->get('subscriptions.enforcement', 'warn');
        View::share('subscriptionNotice', null); // shared view data outlives a request in long-running processes

        if ($sub && $mode !== 'off') {
            View::share('subscriptionNotice', $this->notice($sub, $mode));

            if ($mode === 'enforce' && ! $sub->isUsable() && ! $request->isMethodSafe()
                && ! in_array($request->route()?->getName(), self::ALWAYS_ALLOWED, true)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => __('Your subscription is :v1. The account is read-only until the subscription is renewed.', ['v1' => $sub->status]),
                        'code' => 'subscription_read_only', 'subscription_status' => $sub->status], 402);
                }
                $target = $this->context->canManage() ? route('billing.index') : route('dashboard');

                return redirect($target)->with('error', __('Your subscription is :v1. The account is read-only until the subscription is renewed.', ['v1' => $sub->status]));
            }
        }

        return $next($request);
    }

    private function notice(BusinessSubscription $sub, string $mode): ?array
    {
        $days = $sub->daysRemaining();

        return match (true) {
            $sub->status === BusinessSubscription::TRIAL && $days !== null && $days <= 7 => ['level' => 'info', 'text' => __('Free trial: :v1 day(s) left.', ['v1' => $days])],
            $sub->status === BusinessSubscription::ACTIVE => $this->renewalNotice($sub, $days),
            $sub->status === BusinessSubscription::GRACE => ['level' => 'warning', 'text' => __('Subscription ended — grace period: :v1 day(s) left to pay.', ['v1' => $days])],
            $sub->status === BusinessSubscription::EXPIRED => ['level' => 'danger', 'text' => __('Subscription expired.').' '.($mode === 'enforce' ? __('Account is read-only.') : __('Please renew.'))],
            $sub->status === BusinessSubscription::SUSPENDED => ['level' => 'danger', 'text' => trim(__('Subscription suspended by the platform.').' '.($mode === 'enforce' ? __('Account is read-only.') : ''))],
            default => null,
        };
    }

    /**
     * Paid plan close to its end: shown to the owner and managers only, from the renewal
     * reminder day (Platform setting notifications.renewal_reminder_days, default 7).
     */
    private function renewalNotice(BusinessSubscription $sub, ?int $days): ?array
    {
        $window = max(1, (int) $this->settings->get('notifications.renewal_reminder_days', 7));
        if ($days === null || $days > $window || (float) $sub->amount <= 0 || ! $this->context->canManage()) {
            return null;
        }
        $when = $days === 0 ? __('Your plan ends today.') : __('Your plan ends in :v1 day(s), on :v2.', ['v1' => $days, 'v2' => Prefs::date($sub->ends_at)]);

        $awaiting = PaymentTransaction::where('businessid', $sub->businessid)->where('status', PaymentTransaction::PENDING)->exists();
        if ($awaiting) {
            return ['level' => 'info', 'text' => $when.' '.__('Your payment has been received and is waiting for verification.')];
        }
        $invoice = SubscriptionInvoice::where('businessid', $sub->businessid)->whereIn('status', SubscriptionInvoice::OUTSTANDING)->latest('id')->first();

        return ['level' => 'warning', 'text' => $when.' '.($invoice
            ? __('Pay invoice :v1 to avoid interruption.', ['v1' => $invoice->invoice_number])
            : __('Renew from Billing to avoid interruption.'))];
    }
}
