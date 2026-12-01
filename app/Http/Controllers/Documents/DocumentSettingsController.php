<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentLine;
use App\Models\Documents\DocumentTemplate;
use App\Services\Audit\AuditLogger;
use App\Services\Documents\DocumentBranding;
use App\Services\Documents\DocumentNumberer;
use App\Services\Documents\DocumentRenderer;
use App\Services\Operations\BusinessSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Document branding, payment details, defaults, numbering and templates (per business). */
class DocumentSettingsController extends Controller
{
    /** Types with their own number sequence (purchase orders use the purchase order number). */
    public const NUMBERED = ['quotation', 'proforma', 'invoice', 'sales_receipt', 'payment_receipt', 'credit_note', 'delivery_note', 'statement'];

    public function __construct(private BusinessSettings $settings, private DocumentBranding $branding, private DocumentNumberer $numbers, private AuditLogger $audit) {}

    public function edit()
    {
        $bid = $this->businessId();
        $sequences = collect(self::NUMBERED)->mapWithKeys(fn ($t) => [$t => $this->numbers->sequence($bid, $t)]);

        return view('documents.settings', [
            's' => $this->settings->all($bid), 'brand' => $this->branding->for($bid), 'sequences' => $sequences,
            'templates' => DocumentTemplate::availableTo($bid)->orderBy('is_system', 'desc')->orderBy('name')->get(),
            'logo' => $this->branding->dataUri($this->settings->get($bid, 'documents.logo_path'), $bid),
            'signature' => $this->branding->dataUri($this->settings->get($bid, 'documents.signature_path'), $bid),
        ]);
    }

    public function update(Request $request)
    {
        $bid = $this->businessId();
        $codes = DocumentTemplate::availableTo($bid)->pluck('code')->all();
        $data = $request->validate([
            'business_name' => ['nullable', 'string', 'max:200'], 'address' => ['nullable', 'string', 'max:300'], 'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:200'], 'tin' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\- ]*$/'], 'vrn' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\- ]*$/'],
            'bank_details' => ['nullable', 'string', 'max:500'], 'mobile_money_details' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', Rule::in(config('documents.currencies'))], 'language' => ['required', Rule::in(array_keys(config('documents.languages')))],
            'payment_terms_days' => ['required', 'integer', 'min:0', 'max:365'], 'quote_validity_days' => ['required', 'integer', 'min:1', 'max:365'],
            'link_expiry_days' => ['required', 'integer', 'min:1', 'max:90'],
            'terms' => ['nullable', 'string', 'max:3000'], 'footer' => ['nullable', 'string', 'max:500'],
            'template' => ['required', Rule::in($codes)], 'receipt_template' => ['required', Rule::in($codes)],
            'signatory_name' => ['nullable', 'string', 'max:100'], 'signatory_title' => ['nullable', 'string', 'max:100'],
        ]);
        $old = $this->settings->all($bid);
        $values = [];
        foreach ($data as $k => $v) {
            $values['documents.'.$k] = $v ?? '';
        }
        $this->settings->set($bid, $values, $request->user()->id);
        $this->audit->log('documents.settings_updated', null, array_intersect_key($old, $values), $values, businessid: $bid);

        return back()->with('success', __('Document settings saved. Documents issued from now on use them; issued documents keep what they were issued with.'));
    }

    public function uploadImage(Request $request)
    {
        $data = $request->validate(['kind' => ['required', Rule::in(['logo', 'signature'])], 'image' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:max_width=3000,max_height=3000']]);
        $this->branding->storeImage($this->businessId(), $data['kind'], $request->file('image'));

        return back()->with('success', __(':v1 uploaded.', ['v1' => ucfirst($data['kind'])]));
    }

    public function removeImage(string $kind)
    {
        $this->branding->removeImage($this->businessId(), $kind);

        return back()->with('success', __(':v1 removed from new documents.', ['v1' => ucfirst($kind)]));
    }

    public function numbering(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'seq' => ['required', 'array'],
            'seq.*.prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-\/_.{}]*$/'],
            'seq.*.padding' => ['required', 'integer', 'min:1', 'max:10'],
            'seq.*.next_number' => ['required', 'integer', 'min:1', 'max:999999999'],
            'seq.*.reset_yearly' => ['nullable', 'boolean'],
        ], ['seq.*.prefix.regex' => 'Prefixes may contain letters, digits, - / _ . and the {YYYY} / {YY} year codes.']);
        foreach ($data['seq'] as $type => $row) {
            if (! in_array($type, self::NUMBERED, true)) {
                continue;
            }
            $this->numbers->configure($bid, $type, $row['prefix'], (int) $row['padding'], (int) $row['next_number'], (bool) ($row['reset_yearly'] ?? false));
        }
        $this->audit->log('documents.numbering_updated', null, [], $data['seq'], businessid: $bid);

        return back()->with('success', __('Numbering saved. Numbers already used are never issued again.'));
    }

    private function templateRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'], 'base' => ['required', Rule::in(['classic', 'modern', 'thermal80', 'thermal58'])],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'show_logo' => ['nullable', 'boolean'], 'show_signature' => ['nullable', 'boolean'],
            'show_qr' => ['nullable', 'boolean'], 'header_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function templateAttrs(array $data, Request $request): array
    {
        [$layout, $paper] = match ($data['base']) {
            'modern' => ['modern', 'a4'], 'thermal80' => ['thermal', 'thermal80'], 'thermal58' => ['thermal', 'thermal58'], default => ['classic', 'a4']
        };

        return ['name' => $data['name'], 'layout' => $layout, 'paper' => $paper, 'accent_color' => $data['accent_color'], 'header_note' => $data['header_note'] ?? null,
            'show_logo' => $request->boolean('show_logo'), 'show_signature' => $request->boolean('show_signature'), 'show_qr' => $request->boolean('show_qr')];
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate($this->templateRules());
        $tpl = DocumentTemplate::create($this->templateAttrs($data, $request) + ['businessid' => $this->businessId(), 'code' => 'custom-'.Str::lower(Str::random(8)), 'is_system' => false]);

        return back()->with('success', __('Template ":v1" added. Choose it as the default above, or per document.', ['v1' => $tpl->name]));
    }

    private function ownTemplate(string $id): DocumentTemplate
    {
        return DocumentTemplate::where('businessid', $this->businessId())->where('is_system', false)->findOrFail($id);
    }

    public function updateTemplate(Request $request, string $template)
    {
        $tpl = $this->ownTemplate($template);
        $data = $request->validate($this->templateRules());
        $tpl->update($this->templateAttrs($data, $request));

        return back()->with('success', __('Template updated.'));
    }

    public function destroyTemplate(string $template)
    {
        $tpl = $this->ownTemplate($template);
        $bid = $this->businessId();
        if (Document::where('businessid', $bid)->where('template_id', $tpl->id)->exists()) {
            return back()->with('error', __('This template is used by documents; it is kept so they keep their look.'));
        }
        if (in_array($tpl->code, [$this->settings->get($bid, 'documents.template'), $this->settings->get($bid, 'documents.receipt_template')], true)) {
            return back()->with('error', __('This template is a default; choose another default first.'));
        }
        $tpl->delete();

        return back()->with('success', __('Template deleted.'));
    }

    /** Sample invoice rendered with a template (not saved). */
    public function previewTemplate(string $template, DocumentRenderer $renderer)
    {
        $bid = $this->businessId();
        $tpl = DocumentTemplate::availableTo($bid)->findOrFail($template);
        $sample = new Document(['businessid' => $bid, 'doc_type' => $tpl->isThermal() ? 'sales_receipt' : 'invoice', 'status' => 'draft', 'issue_date' => now(),
            'due_date' => now()->addDays(30), 'currency' => $this->settings->get($bid, 'documents.currency'), 'language' => $this->settings->get($bid, 'documents.language'),
            'subtotal' => 118000, 'discount_total' => 0, 'tax_total' => 18000, 'total' => 118000, 'tax_enabled' => true, 'tax_name' => 'VAT', 'tax_rate' => 18,
            'prices_include_tax' => true, 'terms' => $this->settings->get($bid, 'documents.terms'), 'footer' => $this->settings->get($bid, 'documents.footer'), 'public_token' => 'sample']);
        $sample->id = 0;
        $sample->setRelation('lines', collect([
            new DocumentLine(['description' => 'Sample product', 'qty' => 2, 'unit' => 'pcs', 'unit_price' => 50000, 'discount' => 0, 'discount_share' => 0, 'tax_amount' => 15254.24, 'net_amount' => 84745.76, 'total' => 100000]),
            new DocumentLine(['description' => 'Delivery service', 'qty' => 1, 'unit_price' => 18000, 'discount' => 0, 'discount_share' => 0, 'tax_amount' => 2745.76, 'net_amount' => 15254.24, 'total' => 18000]),
        ]));

        return response($renderer->html($sample, $tpl, 'screen'))->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Security-Policy', "default-src 'none'; img-src data:; style-src 'unsafe-inline'; frame-ancestors 'self'");
    }
}
