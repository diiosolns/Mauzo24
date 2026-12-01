<?php

namespace App\Services\Documents;

use App\Models\Customer;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentRelation;
use App\Models\User;

/**
 * Everything a document template prints, as plain data. Built live for
 * drafts; frozen into documents.snapshot when the document is issued, so an
 * issued document always renders exactly as it was issued.
 */
class DocumentPayload
{
    public const VERSION = 1;

    public function __construct(private DocumentBranding $branding) {}

    public function build(Document $doc, ?User $issuer = null): array
    {
        $party = $doc->party_id ? Customer::where('businessid', $doc->businessid)->find($doc->party_id) : null;
        $issuer ??= $doc->issued_by ? User::find($doc->issued_by) : ($doc->created_by ? User::find($doc->created_by) : null);
        $related = DocumentRelation::where('to_document_id', $doc->id)->with('from:id,doc_type,number')->get()
            ->map(fn ($r) => ['relation' => $r->relation, 'type' => $r->from?->doc_type, 'number' => $r->from?->number])->filter(fn ($r) => $r['number'])->values()->all();

        return [
            'v' => self::VERSION,
            'type' => $doc->doc_type,
            'number' => $doc->number,
            'issue_date' => $doc->issue_date?->toDateString(),
            'due_date' => $doc->due_date?->toDateString(),
            'valid_until' => $doc->valid_until?->toDateString(),
            'period_from' => $doc->period_from?->toDateString(),
            'period_to' => $doc->period_to?->toDateString(),
            'currency' => $doc->currency ?: 'TZS',
            'language' => $doc->language ?: 'en',
            'reference' => $doc->reference,
            'transid' => $doc->transid,
            'notes' => $doc->notes,
            'terms' => $doc->terms,
            'footer' => $doc->footer,
            'tax' => ['enabled' => (bool) $doc->tax_enabled, 'name' => $doc->tax_name ?: 'VAT', 'rate' => (float) $doc->tax_rate, 'inclusive' => (bool) $doc->prices_include_tax],
            'business' => $this->branding->for($doc->businessid),
            'party' => $party ? [
                'name' => $party->name, 'phone' => $party->phone, 'email' => $party->email, 'address' => $party->location,
                'tin' => $party->tin ?? null, 'contact' => $party->contact_person ?? null,
            ] : ['name' => $doc->doc_type === 'sales_receipt' ? 'Walk-in customer' : '', 'phone' => null, 'email' => null, 'address' => null, 'tin' => null, 'contact' => null],
            'lines' => $doc->lines->map(fn ($l) => [
                'description' => $l->description, 'unit' => $l->unit, 'qty' => (float) $l->qty, 'unit_price' => (float) $l->unit_price,
                'discount' => round((float) $l->discount + (float) $l->discount_share, 2), 'tax' => (float) $l->tax_amount,
                'net' => (float) $l->net_amount, 'total' => (float) $l->total,
            ])->values()->all(),
            'totals' => [
                'subtotal' => (float) $doc->subtotal, 'discount' => (float) $doc->discount_total, 'tax' => (float) $doc->tax_total, 'total' => (float) $doc->total,
            ],
            'meta' => $doc->meta ?? [],
            'related' => $related,
            'issued_by' => $issuer?->name,
            'issued_at' => ($doc->issued_at ?? now())->toDateTimeString(),
            'received_by' => $doc->received_by,
            'fiscal' => ['status' => $doc->fiscal_status, 'reference' => $doc->fiscal_reference],
        ];
    }
}
