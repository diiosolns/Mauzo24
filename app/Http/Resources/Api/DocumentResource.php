<?php

namespace App\Http\Resources\Api;

use App\Support\DocLabels;

class DocumentResource extends ApiResource
{
    public function toArray($request): array
    {
        // Invoices / receipts: paid and balance come from the posted sale (payments, returns, credit notes), as on screen.
        $state = app(\App\Services\Documents\DocumentService::class)->paymentState($this->resource);

        return [
            'id' => $this->id,
            'doc_type' => $this->doc_type,
            'type_label' => DocLabels::get($this->doc_type),
            'number' => $this->number,
            'status' => $this->status,
            'party_type' => $this->party_type,
            'party_id' => $this->party_id,
            'issue_date' => self::date($this->issue_date),
            'due_date' => self::date($this->due_date),
            'valid_until' => self::date($this->valid_until),
            'currency' => $this->currency,
            'language' => $this->language,
            'subtotal' => self::num($this->subtotal),
            'discount_total' => self::num($this->discount_total),
            'tax_total' => self::num($this->tax_total),
            'total' => self::num($this->total),
            'amount_paid' => $state ? $state['paid'] : self::num($this->amount_paid),
            'balance' => $state ? $state['balance'] : round(max(0, (float) $this->total - (float) $this->amount_paid), 2),
            'payment_state' => $state['state'] ?? null,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'transid' => $this->transid,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'issued_at' => self::ts($this->issued_at),
            'cancelled_at' => self::ts($this->cancelled_at),
            'cancel_reason' => $this->cancel_reason,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($l) => [
                'id' => $l->id,
                'product_id' => $l->product_id,
                'description' => $l->description,
                'unit' => $l->unit,
                'qty' => self::num($l->qty),
                'unit_price' => self::num($l->unit_price),
                'discount' => self::num($l->discount),
                'tax' => self::num($l->tax_amount),
                'total' => self::num($l->total),
            ])->values()),
            'pdf_url' => route('api.documents.pdf', $this->id),
            'created_at' => self::ts($this->created_at),
            'updated_at' => self::ts($this->updated_at),
        ];
    }
}
