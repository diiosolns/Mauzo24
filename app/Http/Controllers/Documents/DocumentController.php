<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Operations\Concerns;
use App\Mail\DocumentMail;
use App\Models\Customer;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentDelivery;
use App\Models\Documents\DocumentRelation;
use App\Models\Documents\DocumentTemplate;
use App\Models\Documents\PaymentAllocation;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Documents\DocumentRenderer;
use App\Services\Documents\DocumentService;
use App\Services\Documents\SourceDocuments;
use App\Services\Operations\BusinessSettings;
use App\Support\Operations\DocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Business documents: list, create / edit drafts, issue, void, convert, pay, print, PDF, email, share. */
class DocumentController extends Controller
{
    use Concerns;

    public function __construct(private DocumentService $docs, private SourceDocuments $source, private DocumentRenderer $renderer, private BusinessSettings $settings) {}

    /** Load a document of the current business the user may see (type module permission). */
    private function document(string $id): Document
    {
        $doc = Document::where('businessid', $this->businessId())->findOrFail($id);
        $this->requirePermission(config('documents.types.'.$doc->doc_type.'.module', 'sales.view'));

        return $doc;
    }

    /** Document types this user can see. */
    private function visibleTypes(): array
    {
        return collect(config('documents.types'))->filter(fn ($c) => $this->can($c['module']))->keys()->all();
    }

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $types = $this->visibleTypes();
        $type = in_array($request->query('type'), $types, true) ? $request->query('type') : null;
        $q = Document::where('businessid', $bid)->whereIn('doc_type', $type ? [$type] : $types)->with('party:id,name')
            ->when($request->query('status'), fn ($w, $s) => $w->where('status', $s))
            ->when($request->query('party'), fn ($w, $p) => $w->where('party_id', $p))
            ->when($request->query('from'), fn ($w, $d) => $w->whereDate('issue_date', '>=', $d))
            ->when($request->query('to'), fn ($w, $d) => $w->whereDate('issue_date', '<=', $d))
            ->when(trim((string) $request->query('q')), function ($w, $term) {
                $w->where(fn ($x) => $x->where('number', 'like', "%$term%")->orWhere('reference', 'like', "%$term%")->orWhere('transid', $term)
                    ->orWhereHas('party', fn ($p) => $p->where('name', 'like', "%$term%")));
            })
            ->orderByDesc('issue_date')->orderByDesc('id');
        $documents = $q->paginate(25)->withQueryString();
        $counts = Document::where('businessid', $bid)->whereIn('doc_type', $types)->selectRaw('doc_type, COUNT(*) AS n')->groupBy('doc_type')->pluck('n', 'doc_type');

        return view('documents.index', [
            'documents' => $documents, 'types' => $types, 'type' => $type, 'counts' => $counts,
            'customers' => Customer::where('businessid', $bid)->where('type', 'Customer')->orderBy('name')->get(['id', 'name']),
            'states' => $documents->getCollection()->mapWithKeys(fn ($d) => [$d->id => $this->docs->paymentState($d)]),
        ]);
    }

    // ───────────────────────── create / edit ─────────────────────────

    public function create(Request $request, string $type)
    {
        $bid = $this->businessId();
        $sale = null;
        $doc = new Document(['doc_type' => $type, 'issue_date' => now(), 'currency' => $this->settings->get($bid, 'documents.currency'),
            'language' => $this->settings->get($bid, 'documents.language'), 'terms' => $type === 'delivery_note' ? null : $this->settings->get($bid, 'documents.terms'),
            'footer' => $this->settings->get($bid, 'documents.footer'), 'party_id' => $request->integer('customer') ?: null]);
        if (in_array($type, ['credit_note', 'delivery_note'], true)) {
            $sale = $this->saleFor($request->query('sale'));
            if (! $sale) {
                return redirect()->route('documents.index')->with('error', __('Open the invoice or sale first, then choose ":v1".', ['v1' => ($type==='credit_note'?'Credit note':'Delivery note')]));
            }
            $doc->source_id = $sale->transid;
            $doc->party_id = $sale->customerid;
            $doc->meta = ['mode' => $request->query('mode') === 'return' ? 'return' : 'adjustment', 'restock' => true];
        }

        return view('documents.form', $this->formData($doc, $sale));
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validated($request, $type);

        return $this->attempt(fn () => $this->docs->createDraft($this->businessId(), $type, $data, $request->user()),
            fn ($d) => __(':v1 draft saved.', ['v1' => ucfirst(str_replace('_',' ',$type))]), fn ($d) => route('documents.show', $d->id));
    }

    public function edit(string $document)
    {
        $doc = $this->document($document);
        if (! $doc->isDraft()) {
            return redirect()->route('documents.show', $doc->id)->with('error', __('Issued documents cannot be edited. Void it, duplicate it or issue a credit note.'));
        }
        $sale = $doc->source_type === 'sale' ? $this->saleFor($doc->source_id) : null;

        return view('documents.form', $this->formData($doc->load('lines'), $sale));
    }

    public function update(Request $request, string $document)
    {
        $doc = $this->document($document);
        $data = $this->validated($request, $doc->doc_type);

        return $this->attempt(fn () => $this->docs->updateDraft($doc, $data, $request->user()), __('Draft updated.'), route('documents.show', $doc->id));
    }

    private function validated(Request $request, string $type): array
    {
        $bid = $this->businessId();
        $priced = in_array($type, ['quotation', 'proforma', 'invoice'], true);

        return $request->validate([
            'party_id' => [in_array($type, ['credit_note', 'delivery_note'], true) ? 'nullable' : 'required', 'integer'],
            'source_transid' => [in_array($type, ['credit_note', 'delivery_note'], true) ? 'required' : 'nullable', 'string', 'max:50'],
            'issue_date' => ['required', 'date'], 'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'], 'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'currency' => ['required', Rule::in(config('documents.currencies'))], 'language' => ['required', Rule::in(array_keys(config('documents.languages')))],
            'template_id' => ['nullable', 'integer'], 'reference' => ['nullable', 'string', 'max:100'],
            'notes' => [$type === 'credit_note' ? 'required' : 'nullable', 'string', 'max:2000'], 'terms' => ['nullable', 'string', 'max:3000'], 'footer' => ['nullable', 'string', 'max:500'],
            'invoice_discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'mode' => ['nullable', Rule::in(['return', 'adjustment'])], 'restock' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => [$priced ? 'required' : 'nullable', 'integer', Rule::exists('product', 'id')->where('businessid', $bid)],
            'lines.*.description' => ['nullable', 'string', 'max:255'], 'lines.*.unit' => ['nullable', 'string', 'max:30'],
            'lines.*.qty' => ['nullable', 'numeric', 'min:0', 'max:999999999'], 'lines.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'], 'lines.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'lines.*.source_line_id' => ['nullable', 'integer'],
        ], ['lines.*.product_id.exists' => 'Choose products and services of this business.', 'notes.required' => 'Give the reason for the credit note.']) + ['restock' => $request->boolean('restock', true)];
    }

    private function saleFor(?string $transid): ?Transaction
    {
        if (! $transid) {
            return null;
        }
        $sale = Transaction::where('businessid', $this->businessId())->where('transid', $transid)->first();

        return $sale && $sale->category !== DocumentStatus::RETURN && DocumentStatus::isPosted($sale->status) ? $sale : null;
    }

    private function formData(Document $doc, ?Transaction $sale): array
    {
        $bid = $this->businessId();
        $extra = [];
        if ($sale) {
            $extra['saleLines'] = TransactionDetail::where('businessid', $bid)->where('transid', $sale->transid)->orderBy('id')->get();
            $extra['undelivered'] = $this->docs->undelivered($sale, $doc->id);
            $extra['creditable'] = round((float) $sale->amounttotal - app(\App\Services\Sales\SaleService::class)->creditedAmount($sale), 2);
            $extra['saleDoc'] = Document::where('businessid', $bid)->where('transid', $sale->transid)->whereNotIn('status', ['void', 'cancelled'])->first();
        }
        $s = $this->settings->all($bid);

        return $extra + [
            'doc' => $doc, 'sale' => $sale,
            'customers' => Customer::where('businessid', $bid)->where('type', 'Customer')->orderBy('name')->get(['id', 'name', 'payment_terms_days', 'discount_rate']),
            'products' => Product::where('businessid', $bid)->orderBy('name')->get(['id', 'name', 'cat', 'selling_price', 'unitprice', 'unit', 'tax_exempt', 'qnty']),
            'templates' => DocumentTemplate::availableTo($bid)->where('paper', 'a4')->orderBy('is_system', 'desc')->orderBy('name')->get(),
            'tax' => ['enabled' => (bool) $s['tax.enabled'], 'rate' => (float) $s['tax.rate'], 'inclusive' => (bool) $s['tax.prices_include_tax'], 'name' => $s['tax.name']],
            'settings' => $s,
        ];
    }

    /** Product picker data for the line editor. */
    public function products(Request $request)
    {
        $term = trim((string) $request->query('q'));

        return Product::where('businessid', $this->businessId())
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('barcode', $term)))
            ->orderBy('name')->limit(30)->get(['id', 'name', 'cat', 'selling_price', 'unitprice', 'unit', 'tax_exempt', 'qnty'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) ($p->selling_price ?: $p->unitprice), 'unit' => $p->unit, 'service' => $p->cat === 'Service', 'stock' => (float) $p->qnty]);
    }

    // ───────────────────────── show / lifecycle ─────────────────────────

    public function show(Request $request, string $document)
    {
        $doc = $this->docs->sync($this->document($document), $request->user());
        $doc->load('lines', 'party', 'creator');
        $bid = $this->businessId();
        $relations = DocumentRelation::where('from_document_id', $doc->id)->orWhere('to_document_id', $doc->id)->with('from', 'to')->get()
            ->map(fn ($r) => $r->from_document_id === $doc->id ? ['dir' => 'to', 'relation' => $r->relation, 'doc' => $r->to] : ['dir' => 'from', 'relation' => $r->relation, 'doc' => $r->from])
            ->filter(fn ($r) => $r['doc']);
        $sale = $doc->transid ? Transaction::where('businessid', $bid)->where('transid', $doc->transid)->first() : null;

        return view('documents.show', [
            'doc' => $doc, 'state' => $this->docs->paymentState($doc), 'relations' => $relations, 'sale' => $sale,
            'events' => $doc->events()->with('user:id,name')->limit(50)->get(), 'deliveries' => $doc->deliveries()->with('user:id,name')->limit(20)->get(),
            'allocations' => $doc->doc_type === 'payment_receipt' ? PaymentAllocation::where('receipt_document_id', $doc->id)->with('payment')->get() : collect(),
            'templates' => DocumentTemplate::availableTo($bid)->orderBy('is_system', 'desc')->orderBy('name')->get(),
            'template' => $this->renderer->template($doc), 'accounts' => $this->accounts(), 'methods' => config('operations.payment_methods'),
            'undelivered' => $sale && $doc->doc_type === 'invoice' ? collect($this->docs->undelivered($sale))->sum('remaining') : 0,
            'shareText' => $this->shareText($doc),
        ]);
    }

    public function issue(Request $request, string $document)
    {
        $doc = $this->document($document);

        return $this->attempt(fn () => $this->docs->issue($doc, $request->user()),
            fn ($d) => __(':v1 :v2 issued.:v3', ['v1' => ucfirst(str_replace('_',' ',$d->doc_type)), 'v2' => $d->number, 'v3' => ($d->doc_type==='invoice'&&$d->transaction()?->status===DocumentStatus::PENDING?' The sale is held for approval.':'')]));
    }

    public function void(Request $request, string $document)
    {
        $doc = $this->document($document);
        if (! $doc->isDraft()) {
            $this->requirePermission('documents.void');
        }
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->docs->void($doc, $request->user(), $data['reason']), $doc->isDraft() ? 'Draft cancelled.' : 'Document voided.');
    }

    public function duplicate(Request $request, string $document)
    {
        $doc = $this->document($document);

        return $this->attempt(fn () => $this->docs->duplicate($doc, $request->user()), __('Copied to a new draft.'), fn ($d) => route('documents.edit', $d->id));
    }

    public function convert(Request $request, string $document)
    {
        $doc = $this->document($document);
        $data = $request->validate(['target' => ['required', Rule::in(['proforma', 'invoice'])]]);

        return $this->attempt(fn () => $this->docs->convert($doc, $data['target'], $request->user()),
            fn ($d) => __('Converted to a :v1 draft. Review it and issue it.', ['v1' => str_replace('_',' ',$d->doc_type)]), fn ($d) => route('documents.show', $d->id));
    }

    public function payment(Request $request, string $document)
    {
        $doc = $this->document($document);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'], 'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => $this->accountRule(), 'reference' => ['nullable', 'string', 'max:100'], 'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        return $this->attempt(fn () => $this->source->recordPayment($doc, $data, $request->user()),
            fn ($r) => __('Payment recorded. Receipt :v1 issued.', ['v1' => $r->number]), fn ($r) => route('documents.show', $r->id));
    }

    public function delivered(Request $request, string $document)
    {
        $doc = $this->document($document);
        $data = $request->validate(['received_by' => ['required', 'string', 'max:150']]);

        return $this->attempt(fn () => $this->docs->markDelivered($doc, $data['received_by'], $request->user()), __('Marked as delivered.'));
    }

    // ───────────────────────── from existing records ─────────────────────────

    public function fromSale(Request $request, string $transid)
    {
        $this->requirePermission('sales.view');
        $sale = Transaction::where('businessid', $this->businessId())->where('transid', $transid)->firstOrFail();
        $data = $request->validate(['type' => ['nullable', Rule::in(['invoice', 'sales_receipt'])]]);

        return $this->attempt(fn () => $this->source->fromSale($sale, $request->user(), $data['type'] ?? null), fn ($d) => __(':v1 ready.', ['v1' => $d->number]), fn ($d) => route('documents.show', $d->id));
    }

    public function fromPayment(Request $request, string $payment)
    {
        $this->requirePermission('sales.view');
        $p = TransactionPayment::where('businessid', $this->businessId())->findOrFail($payment);

        return $this->attempt(fn () => $this->source->receiptFor([$p], $request->user()), fn ($d) => __('Receipt :v1 ready.', ['v1' => $d->number]), fn ($d) => route('documents.show', $d->id));
    }

    public function statement(Request $request)
    {
        $data = $request->validate(['customer_id' => ['required', 'integer'], 'from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $customer = Customer::where('businessid', $this->businessId())->where('type', 'Customer')->findOrFail($data['customer_id']);

        return $this->attempt(fn () => $this->source->statement($this->businessId(), $customer, CarbonImmutable::parse($data['from']), CarbonImmutable::parse($data['to']), $request->user()),
            fn ($d) => __('Statement :v1 issued.', ['v1' => $d->number]), fn ($d) => route('documents.show', $d->id));
    }

    public function fromPurchaseOrder(Request $request, string $po)
    {
        $order = PurchaseOrder::where('businessid', $this->businessId())->findOrFail($po);

        return $this->attempt(fn () => $this->source->fromPurchaseOrder($order, $request->user()), fn ($d) => __('Purchase order document :v1 ready.', ['v1' => $d->number]), fn ($d) => route('documents.show', $d->id));
    }

    // ───────────────────────── output ─────────────────────────

    private function chosenTemplate(Request $request, Document $doc): DocumentTemplate
    {
        return $this->renderer->template($doc, $request->query('template') ? (string) $request->query('template') : null);
    }

    /** Rendered HTML (preview frame / browser print). */
    public function preview(Request $request, string $document)
    {
        $doc = $this->document($document);
        $html = $this->renderer->html($doc, $this->chosenTemplate($request, $doc), 'screen');
        if ($request->boolean('print')) {
            $html = str_replace('</body>', '<script>window.addEventListener("load",function(){window.print()})</script></body>', $html);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8')->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('Content-Security-Policy', "default-src 'none'; img-src data:; style-src 'unsafe-inline'; script-src 'unsafe-inline'; frame-ancestors 'self'");
    }

    public function pdf(Request $request, string $document)
    {
        $doc = $this->document($document);
        $template = $this->chosenTemplate($request, $doc);
        $bytes = $this->renderer->pdf($doc, $template);
        $this->logDelivery($doc, $request->boolean('download') ? 'download' : 'print', null);

        return response($bytes)->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$this->renderer->filename($doc).'"')
            ->header('Cache-Control', 'private, no-store');
    }

    public function printed(Request $request, string $document)
    {
        $doc = $this->document($document);
        $this->logDelivery($doc, 'print', null);

        return response()->noContent();
    }

    public function email(Request $request, string $document)
    {
        $doc = $this->document($document);
        if ($doc->isDraft()) {
            return back()->with('error', __('Issue the document before emailing it.'));
        }
        $data = $request->validate(['to' => ['required', 'email:rfc', 'max:200'], 'cc' => ['nullable', 'email:rfc', 'max:200'],
            'subject' => ['required', 'string', 'max:200'], 'message' => ['nullable', 'string', 'max:3000'], 'attach' => ['nullable', 'boolean']]);
        $link = $this->renderer->downloadUrl($doc);
        $days = (int) $this->settings->get($doc->businessid, 'documents.link_expiry_days', 14);
        try {
            $mail = new DocumentMail($doc, $data['subject'], (string) ($data['message'] ?? ''), $link, $request->boolean('attach', true) ? $this->renderer->pdf($doc) : null,
                $this->renderer->filename($doc), $this->renderer->payload($doc)['business']['name'] ?? '');
            Mail::to($data['to'])->cc($data['cc'] ?? [])->send($mail);
        } catch (\Throwable $e) {
            report($e);
            $this->logDelivery($doc, 'email', $data['to'], $data['subject'], 'failed', $e->getMessage());

            return back()->withInput()->with('error', __('The email could not be sent: :v1', ['v1' => $e->getMessage()]));
        }
        $this->logDelivery($doc, 'email', $data['to'].(! empty($data['cc']) ? ', '.$data['cc'] : ''), $data['subject'], 'sent', null, now()->addDays($days));
        $this->docs->event($doc, 'emailed', $doc->status, $doc->status, $request->user(), ['to' => $data['to']]);

        return back()->with('success', __('Emailed to :v1.', ['v1' => $data['to']]));
    }

    /** Secure link for WhatsApp / copy: logged, then sent to wa.me (WhatsApp) or shown. */
    public function share(Request $request, string $document)
    {
        $doc = $this->document($document);
        if ($doc->isDraft()) {
            return back()->with('error', __('Issue the document before sharing it.'));
        }
        $data = $request->validate(['channel' => ['required', Rule::in(['whatsapp', 'link'])], 'phone' => ['nullable', 'string', 'max:30']]);
        $link = $this->renderer->downloadUrl($doc);
        $days = (int) $this->settings->get($doc->businessid, 'documents.link_expiry_days', 14);
        if ($data['channel'] === 'whatsapp') {
            $phone = $this->msisdn($data['phone'] ?? $doc->party?->phone);
            $this->logDelivery($doc, 'whatsapp', $phone, null, 'sent', null, now()->addDays($days));
            $this->docs->event($doc, 'shared', $doc->status, $doc->status, $request->user(), ['channel' => 'whatsapp']);

            return redirect()->away('https://wa.me/'.($phone ?? '').'?text='.rawurlencode($this->shareText($doc)."\n".$link));
        }
        $this->logDelivery($doc, 'link', null, null, 'sent', null, now()->addDays($days));

        return back()->with('success', __('Secure link (valid :v1 days): :v2', ['v1' => $days, 'v2' => $link]))->with('share_link', $link);
    }

    /** Tanzanian numbers to international format for wa.me (0712… → 255712…). */
    private function msisdn(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '255'.substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $digits = '255'.$digits;
        }

        return $digits;
    }

    private function shareText(Document $doc): string
    {
        $p = $this->renderer->payload($doc);
        $label = config('documents.labels.'.($p['language'] ?? 'en').'.'.$doc->doc_type, ucfirst(str_replace('_', ' ', $doc->doc_type)));
        $hello = ($p['language'] ?? 'en') === 'sw' ? 'Habari' : 'Hello';
        $from = ($p['language'] ?? 'en') === 'sw' ? 'kutoka' : 'from';

        return trim($hello.' '.($p['party']['name'] ?? '').', '.$label.' '.$doc->displayNumber().' '.$from.' '.($p['business']['name'] ?? '')
            .(config('documents.types.'.$doc->doc_type.'.priced') ? ': '.($p['currency'] ?? 'TZS').' '.number_format((float) $p['totals']['total'], 2) : '').'.');
    }

    private function logDelivery(Document $doc, string $channel, ?string $recipient, ?string $subject = null, string $status = 'sent', ?string $error = null, $expires = null): void
    {
        DocumentDelivery::create(['businessid' => $doc->businessid, 'document_id' => $doc->id, 'channel' => $channel, 'recipient' => $recipient ? mb_substr($recipient, 0, 200) : null,
            'subject' => $subject, 'status' => $status, 'error' => $error ? mb_substr($error, 0, 2000) : null, 'link_expires_at' => $expires, 'user_id' => auth()->id()]);
    }
}
