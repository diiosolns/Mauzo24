<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\SubscriptionEvent;
use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\Request;
use RuntimeException;

class SubscriptionController extends Controller
{
    public function __construct(private SubscriptionService $subs) {}

    public function index(Request $request)
    {
        $q = Sub::with(['plan', 'business']);
        $request->query('include_history') ? null : $q->where('status', '!=', Sub::CANCELLED);

        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($plan = $request->query('plan')) {
            $q->where('plan_id', $plan);
        }
        if ($request->boolean('expiring')) {
            $q->whereIn('status', [Sub::ACTIVE, Sub::TRIAL, Sub::GRACE])->whereNotNull('ends_at')->where('ends_at', '<=', now()->addDays(30));
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->whereIn('businessid', Business::where('name', 'like', "%$term%")->orWhere('businessid', 'like', "%$term%")->select('businessid'));
        }

        $order = $request->boolean('expiring') ? ['ends_at', 'asc'] : ['id', 'desc'];

        return view('platform.subscriptions.index', [
            'subscriptions' => $q->orderBy(...$order)->paginate(25)->withQueryString(),
            'plans' => SubscriptionPlan::orderBy('sort_order')->get(),
            'pendingCount' => Sub::where('status', Sub::PENDING)->count(),
        ]);
    }

    public function show(Sub $subscription)
    {
        return view('platform.subscriptions.show', [
            'sub' => $subscription->load(['plan.features', 'price', 'scheduledPrice.plan', 'business.owner']),
            'invoices' => $subscription->invoices()->latest('id')->get(),
            'events' => SubscriptionEvent::with(['actor', 'fromPlan', 'toPlan'])->where('business_subscription_id', $subscription->id)->latest('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'businessid' => 'required|string|exists:business,businessid',
            'plan_price_id' => 'required|integer|exists:subscription_plan_prices,id',
            'approve_now' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->subs->requestPlan($data['businessid'], SubscriptionPlanPrice::with('plan')->findOrFail($data['plan_price_id']),
                $request->user(), $request->boolean('approve_now'), $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = match ($result['outcome']) {
            'renewal' => 'Same plan already active — renewal invoice '.$result['invoice']?->invoice_number.' issued.',
            'downgrade_scheduled' => 'Downgrade scheduled for the next renewal.',
            default => 'Subscription '.($result['subscription']->status === Sub::ACTIVE ? 'activated' : 'created (pending payment/approval)')
                .($result['invoice'] ? '; invoice '.$result['invoice']->invoice_number.' issued.' : '.'),
        };

        return redirect()->route('platform.subscriptions.show', $result['subscription'])->with('success', $msg);
    }

    public function trial(Request $request)
    {
        $data = $request->validate(['businessid' => 'required|string|exists:business,businessid']);
        if ($this->subs->current($data['businessid'])) {
            return back()->with('error', __('This business already has a subscription.'));
        }
        $sub = $this->subs->startTrial($data['businessid'], $request->user());

        return redirect()->route('platform.subscriptions.show', $sub)->with('success', __('Free trial started.'));
    }

    public function approve(Request $request, Sub $subscription)
    {
        return $this->attempt(fn () => $this->subs->approve($subscription, $request->user()), __('Subscription approved and activated.'));
    }

    public function suspend(Request $request, Sub $subscription)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        return $this->attempt(fn () => $this->subs->suspend($subscription, $request->user(), $data['reason']), __('Subscription suspended.'));
    }

    public function reactivate(Request $request, Sub $subscription)
    {
        return $this->attempt(fn () => $this->subs->reactivate($subscription, $request->user()), __('Subscription reactivated.'));
    }

    public function cancel(Request $request, Sub $subscription)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        return $this->attempt(fn () => $this->subs->cancel($subscription, $request->user(), $data['reason']), __('Subscription cancelled; unpaid invoices voided.'));
    }

    public function extend(Request $request, Sub $subscription)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:366', 'reason' => 'required|string|max:500']);
        if (in_array($subscription->status, [Sub::PENDING, Sub::CANCELLED, Sub::SUSPENDED], true)) {
            return back()->with('error', __('Only trial, active, grace or expired subscriptions can be extended.'));
        }

        return $this->attempt(fn () => $this->subs->extend($subscription, (int) $data['days'], $request->user(), $data['reason']), __('Extended by :v1 day(s).', ['v1' => $data['days']]));
    }

    public function renewalInvoice(Request $request, Sub $subscription)
    {
        $invoice = $this->subs->issueRenewalInvoice($subscription, $request->user());

        return $invoice
            ? redirect()->route('platform.invoices.show', $invoice)->with('success', __('Renewal invoice :v1 ready.', ['v1' => $invoice->invoice_number]))
            : back()->with('error', __('This subscription has no paid price to renew (trial or grandfathered).'));
    }

    public function autoRenew(Request $request, Sub $subscription)
    {
        $subscription->update(['auto_renew' => ! $subscription->auto_renew]);
        $this->subs->event($subscription, $subscription->auto_renew ? 'auto_renew_on' : 'auto_renew_off', $subscription->status, $subscription->status, $request->user());

        return back()->with('success', __('Auto-renewal :v1.', ['v1' => ($subscription->auto_renew?'enabled':'disabled')]));
    }

    private function attempt(callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $ok);
    }
}
