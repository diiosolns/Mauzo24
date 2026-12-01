<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\DocumentResource;
use App\Models\Documents\Document;
use App\Services\Documents\DocumentRenderer;
use App\Services\Documents\DocumentService;
use App\Services\Documents\SourceDocuments;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Phase 9 — business documents through the Phase 6 services: quotations, proforma invoices and
 * invoices (drafts → issue), conversions, payments (receipts), voiding and the PDF.
 * Credit notes, delivery notes and statements are created from the web app (they start from a sale).
 */
class DocumentController extends Controller
{
    use Concerns;

    private const ALIASES = ['receipt' => ['sales_receipt', 'payment_receipt'], 'invoice' => ['invoice'], 'quotation' => ['quotation'], 'proforma' => ['proforma']];

    public function __construct(private DocumentService $docs, private SourceDocuments $source) {}

    public function index(Request $request)
    {
        $visible = $this->visibleTypes();
        $types = isset(self::ALIASES[(string) $request->route('doc_type')]) ? self::ALIASES[$request->route('doc_type')] : $visible;
        $q = Document::where('businessid', $this->businessId())->whereIn('doc_type', array_values(array_intersect($types, $visible)));
        if ($request->filled('from') || $request->filled('to')) {
            $d = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
            $q->when($d['from'] ?? null, fn ($w, $v) => $w->whereDate('issue_date', '>=', $v))->when($d['to'] ?? null, fn ($w, $v) => $w->whereDate('issue_date', '<=', $v));
        }
        ListQuery::apply($request, $q, ['number', 'reference', 'notes'], ['issue_date' => 'issue_date', 'total' => 'total', 'number' => 'number',
            'created_at' => 'created_at', 'updated_at' => 'updated_at'], ['doc_type' => 'doc_type', 'status' => 'status', 'party_id' => 'party_id', 'transid' => 'transid'], '-id');

        return ApiResponse::list(ListQuery::paginate($request, $q), DocumentResource::class);
    }

    public function show(int $id)
    {
        return ApiResponse::item(new DocumentResource($this->document($id)->load('lines')));
    }

    public function store(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'doc_type' => ['required', Rule::in(['quotation', 'proforma', 'invoice'])],
            'party_id' => ['required', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)->where('type', 'Customer')],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'currency' => ['nullable', Rule::in(config('documents.currencies'))],
            'language' => ['nullable', Rule::in(array_keys(config('documents.languages')))],
            'template_id' => ['nullable', 'integer'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'invoice_discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer', Rule::exists('product', 'id')->where('businessid', $bid)],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.unit' => ['nullable', 'string', 'max:30'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'lines.*.discount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'issue' => ['nullable', 'boolean'],
        ]);
        $this->requirePermission(config('documents.types.'.$data['doc_type'].'.module', 'sales.view'));
        $data += ['currency' => $this->context()->business()?->currency ?: 'TZS', 'language' => app()->getLocale() === 'sw' ? 'sw' : 'en'];
        $doc = $this->domain(fn () => $this->docs->createDraft($bid, $data['doc_type'], $data, $request->user()));
        if ($request->boolean('issue')) {
            $this->requirePermission('documents.issue');
            $doc = $this->domain(fn () => $this->docs->issue($doc, $request->user()));
        }

        return $this->created(new DocumentResource($doc->fresh()->load('lines')));
    }

    public function issue(Request $request, int $id)
    {
        $doc = $this->domain(fn () => $this->docs->issue($this->document($id), $request->user()));

        return ApiResponse::item(new DocumentResource($doc->fresh()->load('lines')));
    }

    public function convert(Request $request, int $id)
    {
        $data = $request->validate(['target' => ['required', Rule::in(['proforma', 'invoice'])]]);
        $doc = $this->domain(fn () => $this->docs->convert($this->document($id), $data['target'], $request->user()));

        return $this->created(new DocumentResource($doc->fresh()->load('lines')));
    }

    /** Payment against an issued invoice; returns the payment receipt document. */
    public function pay(Request $request, int $id)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $this->businessId())],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $receipt = $this->domain(fn () => $this->source->recordPayment($this->document($id), $data, $request->user()));

        return $this->created(new DocumentResource($receipt->fresh()->load('lines')), ['invoice' => (new DocumentResource($this->document($id)))->resolve($request)]);
    }

    public function void(Request $request, int $id)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $doc = $this->domain(fn () => $this->docs->void($this->document($id), $request->user(), $data['reason']));

        return ApiResponse::item(new DocumentResource($doc->fresh()));
    }

    public function pdf(Request $request, int $id, DocumentRenderer $renderer)
    {
        $doc = $this->document($id);
        $bytes = $renderer->pdf($doc);
        app(\App\Services\Audit\AuditLogger::class)->log('document.downloaded', $doc, meta: ['via' => 'api']);

        return response($bytes)->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$renderer->filename($doc).'"')
            ->header('Cache-Control', 'private, no-store');
    }

    private function document(int $id): Document
    {
        $doc = Document::where('businessid', $this->businessId())->findOrFail($id);
        $this->requirePermission(config('documents.types.'.$doc->doc_type.'.module', 'sales.view'));

        return $doc;
    }

    private function visibleTypes(): array
    {
        return collect(config('documents.types'))->filter(fn ($c) => $this->can($c['module']))->keys()->all();
    }
}
