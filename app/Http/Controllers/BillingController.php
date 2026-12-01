<?php

namespace App\Http\Controllers;

use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Services\Payments\PaymentService;
use App\Services\Platform\PlatformSettings;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Business-owner billing portal (Owner of the ACTIVE business only):
 * current plan & limits, invoices, plan requests and payment-reference
 * submission. Submitted payments are PENDING until platform finance verifies them.
 */
class BillingController extends Controller
{
    public function __construct(private SubscriptionService $subs, private PlatformSettings $settings) {}

    public function index()
    {
        $this->guardPortal();
        $bid = $this->businessId();

        return view('billing.index', [
            'current' => $this->subs->current($bid),
            'pending' => $this->subs->pending($bid),
            'invoices' => SubscriptionInvoice::where('businessid', $bid)->with('plan')->latest('id')->limit(30)->get(),
            'payments' => PaymentTransaction::where('businessid', $bid)->latest('id')->limit(30)->get(),
            'plans' => SubscriptionPlan::with(['prices' => fn ($q) => $q->where('is_active', true), 'features'])
                ->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->get(),
            'settings' => $this->settings,
            'usage' => [
                'limit.users' => \App\Models\BusinessMembership::where('businessid', $bid)->where('status', 'Active')->count(),
                'limit.products' => \App\Models\Product::where('businessid', $bid)->count(),
                'limit.businesses' => \App\Models\Business::where('userid', auth()->id())->count(),
            ],
        ]);
    }

    public function requestPlan(Request $request)
    {
        $this->guardPortal();
        $data = $request->validate(['plan_price_id' => ['required', 'integer', Rule::exists('subscription_plan_prices', 'id')->where('is_active', true)]]);
        $price = SubscriptionPlanPrice::with('plan')->findOrFail($data['plan_price_id']);
        abort_unless($price->plan->is_public && $price->plan->is_active, 404);

        try {
            $result = $this->subs->requestPlan($this->businessId(), $price, $request->user(), false, 'Requested by owner');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('billing.index')->with('success', match ($result['outcome']) {
            'downgrade_scheduled' => "Your plan will change to {$price->plan->name} at your next renewal.",
            'renewal' => 'Renewal invoice '.$result['invoice']?->invoice_number.' is ready for payment.',
            default => $result['subscription']->status === 'active'
                ? "{$price->plan->name} is now active."
                : "Invoice {$result['invoice']?->invoice_number} created. Your {$price->plan->name} plan starts as soon as payment is confirmed.",
        });
    }

    public function submitPayment(Request $request, PaymentService $payments)
    {
        $this->guardPortal();
        abort_unless($this->settings->bool('flags.owner_payment_submission'), 403, __('Payment submission is disabled. Please contact support.'));
        $bid = $this->businessId();

        $data = $request->validate([
            'invoice_id' => ['required', 'integer', Rule::exists('subscription_invoices', 'id')->where('businessid', $bid)],
            'method' => ['required', Rule::in(['mobile_money', 'bank_transfer'])],
            'provider' => ['required', Rule::in(array_keys(config('platform.payment_providers')))],
            'provider_reference' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'payer_phone' => ['nullable', 'string', 'max:30'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
        ]);

        try {
            $payment = $payments->record($data + ['businessid' => $bid, 'payer_name' => $request->user()->name], $request->user(), 'owner');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('billing.index')->with('success', __('Payment reference submitted (:v1). We will confirm it after checking the statement.', ['v1' => $payment->reference]));
    }

    public function invoice(SubscriptionInvoice $invoice)
    {
        $this->guardPortal();
        abort_unless($invoice->businessid === $this->businessId(), 404);

        return view('billing.invoice', ['invoice' => $invoice->load(['business.owner', 'plan', 'payments']), 'settings' => $this->settings]);
    }

    private function guardPortal(): void
    {
        abort_unless($this->settings->bool('flags.owner_billing_portal'), 404);
    }
}
