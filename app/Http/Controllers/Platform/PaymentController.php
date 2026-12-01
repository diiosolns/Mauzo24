<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\RecordPaymentRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Platform\LegacySubscriptionPayment;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\Platform\SubscriptionInvoice;
use App\Services\Payments\PaymentService;
use App\Services\Platform\PlatformAccess;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private PlatformAccess $access) {}

    public function index(Request $request)
    {
        $q = Payment::with(['business', 'invoice']);
        foreach (['status', 'method', 'provider'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($request->boolean('unallocated')) {
            $q->whereNull('invoice_id')->whereIn('status', Payment::COLLECTED);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('reference', 'like', "%$term%")->orWhere('provider_reference', 'like', "%$term%")
                ->orWhere('receipt_number', 'like', "%$term%")->orWhere('payer_phone', 'like', "%$term%")->orWhere('businessid', 'like', "%$term%")
                ->orWhereIn('businessid', Business::where('name', 'like', "%$term%")->select('businessid')));
        }

        return view('platform.payments.index', [
            'payments' => $q->latest('id')->paginate(25)->withQueryString(),
            'pending' => Payment::where('status', Payment::PENDING)->count(),
            'unallocated' => Payment::whereNull('invoice_id')->whereIn('status', Payment::COLLECTED)->count(),
        ]);
    }

    public function create(Request $request)
    {
        $invoice = $request->query('invoice') ? SubscriptionInvoice::with('business')->find($request->query('invoice')) : null;

        return view('platform.payments.create', [
            'invoice' => $invoice,
            'businessid' => $invoice?->businessid ?? $request->query('businessid'),
            'openInvoices' => SubscriptionInvoice::with('business')->whereIn('status', SubscriptionInvoice::OUTSTANDING)->latest('id')->limit(200)->get(),
            'canVerify' => $this->access->can($request->user(), 'payments.verify'),
        ]);
    }

    public function store(RecordPaymentRequest $request)
    {
        abort_if($request->boolean('verify_now') && ! $this->access->can($request->user(), 'payments.verify'), 403);

        try {
            $payment = $this->payments->record($request->validated(), $request->user(), 'admin');
            if ($request->boolean('verify_now')) {
                $this->payments->verify($payment, $request->user(), 'Verified at recording');
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('platform.payments.show', $payment)->with('success', __('Payment :v1 recorded:v2', ['v1' => $payment->reference, 'v2' => ($request->boolean('verify_now')?' and verified.':' — awaiting verification.')]));
    }

    public function show(Payment $payment)
    {
        return view('platform.payments.show', [
            'payment' => $payment->load(['business', 'invoice', 'refunds', 'recorder', 'verifier']),
            'invoices' => SubscriptionInvoice::where('businessid', $payment->businessid)->where('status', '!=', SubscriptionInvoice::VOID)->latest('id')->get(),
            'trail' => AuditLog::where('auditable_type', Payment::class)->where('auditable_id', (string) $payment->id)->latest('id')->get(),
        ]);
    }

    public function verify(Request $request, Payment $payment)
    {
        $data = $request->validate(['note' => 'nullable|string|max:500']);

        return $this->attempt(fn () => $this->payments->verify($payment, $request->user(), $data['note'] ?? null), __('Payment verified; receipt issued.'));
    }

    public function reject(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        return $this->attempt(fn () => $this->payments->reject($payment, $request->user(), $data['reason']), __('Payment rejected; the business owner was notified.'));
    }

    public function refund(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
            'refund_reference' => 'nullable|string|max:100',
        ]);

        return $this->attempt(fn () => $this->payments->refund($payment, (float) $data['amount'], $data['reason'], $data['refund_reference'] ?? null, $request->user()), __('Refund recorded.'));
    }

    public function reconcile(Request $request, Payment $payment)
    {
        $data = $request->validate(['invoice_id' => 'required|integer|exists:subscription_invoices,id']);

        return $this->attempt(fn () => $this->payments->reconcile($payment, SubscriptionInvoice::findOrFail($data['invoice_id']), $request->user()), __('Payment reconciled to the invoice.'));
    }

    /** Read-only view of the legacy subscription_payment table. */
    public function legacy(Request $request)
    {
        $q = LegacySubscriptionPayment::with('user');
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('invoiceno', 'like', "%$term%")->orWhere('controlno', 'like', "%$term%")->orWhere('payno', 'like', "%$term%"));
        }
        if ($paid = $request->query('paid')) {
            $q->where('paid', $paid);
        }

        return view('platform.payments.legacy', [
            'records' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
            'totalPaid' => (float) LegacySubscriptionPayment::where('paid', 'Yes')->sum('amount'),
        ]);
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
