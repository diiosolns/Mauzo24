<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Platform\SubscriptionInvoice;
use App\Services\Audit\AuditLogger;
use App\Services\Subscriptions\InvoiceService;
use Illuminate\Http\Request;
use RuntimeException;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices, private AuditLogger $audit) {}

    public function index(Request $request)
    {
        $q = SubscriptionInvoice::with(['business', 'plan']);
        $status = $request->query('status');
        if ($status === 'outstanding') {
            $q->whereIn('status', SubscriptionInvoice::OUTSTANDING);
        } elseif ($status) {
            $q->where('status', $status);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('invoice_number', 'like', "%$term%")->orWhere('businessid', 'like', "%$term%")
                ->orWhereIn('businessid', Business::where('name', 'like', "%$term%")->select('businessid')));
        }

        return view('platform.invoices.index', [
            'invoices' => $q->latest('id')->paginate(25)->withQueryString(),
            'outstanding' => (float) SubscriptionInvoice::whereIn('status', SubscriptionInvoice::OUTSTANDING)->selectRaw('COALESCE(SUM(amount - amount_paid),0) as d')->value('d'),
        ]);
    }

    public function show(SubscriptionInvoice $invoice)
    {
        return view('platform.invoices.show', [
            'invoice' => $invoice->load(['business.owner', 'plan', 'subscription', 'payments']),
            'settings' => app(\App\Services\Platform\PlatformSettings::class),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'businessid' => 'required|string|exists:business,businessid',
            'amount' => 'required|numeric|min:1|max:100000000',
            'description' => 'required|string|max:500',
            'due_at' => 'nullable|date|after_or_equal:today',
        ]);
        $invoice = $this->invoices->create([
            'businessid' => $data['businessid'], 'kind' => 'manual', 'subtotal' => $data['amount'], 'amount' => $data['amount'],
            'notes' => $data['description'], 'due_at' => $data['due_at'] ?? now()->addDays(7),
        ], $request->user());
        $this->audit->log('platform.invoice_created', $invoice, new: $invoice->only(['invoice_number', 'amount', 'kind']), businessid: $invoice->businessid);

        return redirect()->route('platform.invoices.show', $invoice)->with('success', __('Invoice :v1 created.', ['v1' => $invoice->invoice_number]));
    }

    public function void(Request $request, SubscriptionInvoice $invoice)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);
        try {
            $this->invoices->void($invoice, $data['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->audit->log('platform.invoice_voided', $invoice, meta: ['reason' => $data['reason']], businessid: $invoice->businessid);

        return back()->with('success', __('Invoice voided.'));
    }
}
