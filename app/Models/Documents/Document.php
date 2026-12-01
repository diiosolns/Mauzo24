<?php

namespace App\Models\Documents;

use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * A business document (quotation, proforma, invoice, receipt, credit note,
 * delivery note, statement, purchase order).
 *
 * Drafts are edited freely. Once issued the content is frozen in `snapshot`
 * (with a SHA-256 `content_hash`) and rendered from there, so later changes
 * to the business profile, customer or products never alter an issued
 * document. Changes after issue go through void / credit note / duplicate.
 */
class Document extends Model
{
    protected $table = 'documents';

    protected $fillable = [
        'businessid', 'doc_type', 'number', 'status', 'party_type', 'party_id', 'issue_date', 'due_date', 'valid_until', 'period_from', 'period_to',
        'currency', 'language', 'template_id', 'subtotal', 'invoice_discount', 'discount_total', 'tax_total', 'total', 'amount_paid',
        'tax_enabled', 'tax_name', 'tax_rate', 'prices_include_tax', 'reference', 'notes', 'terms', 'footer', 'transid', 'source_type', 'source_id',
        'meta', 'snapshot', 'content_hash', 'public_token', 'fiscal_status', 'fiscal_reference', 'fiscal_payload', 'received_by', 'delivered_at',
        'issued_at', 'issued_by', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'issue_date' => 'date', 'due_date' => 'date', 'valid_until' => 'date', 'period_from' => 'date', 'period_to' => 'date',
        'subtotal' => 'float', 'invoice_discount' => 'float', 'discount_total' => 'float', 'tax_total' => 'float', 'total' => 'float', 'amount_paid' => 'float',
        'tax_enabled' => 'bool', 'tax_rate' => 'float', 'prices_include_tax' => 'bool', 'meta' => 'array',
        'issued_at' => 'datetime', 'cancelled_at' => 'datetime', 'delivered_at' => 'datetime',
    ];

    public function lines()
    {
        return $this->hasMany(DocumentLine::class)->orderBy('sort')->orderBy('id');
    }

    public function events()
    {
        return $this->hasMany(DocumentEvent::class)->orderByDesc('id');
    }

    public function deliveries()
    {
        return $this->hasMany(DocumentDelivery::class)->orderByDesc('id');
    }

    public function party()
    {
        return $this->belongsTo(Customer::class, 'party_id');
    }

    public function template()
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transaction(): ?Transaction
    {
        return $this->transid ? Transaction::where('businessid', $this->businessid)->where('transid', $this->transid)->first() : null;
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isIssued(): bool
    {
        return in_array($this->status, ['issued', 'converted', 'delivered'], true);
    }

    public function isVoid(): bool
    {
        return in_array($this->status, ['void', 'cancelled'], true);
    }

    public function typeConfig(?string $key = null): mixed
    {
        $cfg = config('documents.types.'.$this->doc_type, []);

        return $key ? ($cfg[$key] ?? null) : $cfg;
    }

    /** The frozen content of an issued document (null for drafts). */
    public function frozen(): ?array
    {
        return $this->snapshot ? json_decode($this->snapshot, true) : null;
    }

    /** Display number: the issued number, or DRAFT-<id>. */
    public function displayNumber(): string
    {
        return $this->number ?: 'DRAFT-'.$this->id;
    }

    public function isExpired(): bool
    {
        return $this->doc_type === 'quotation' && $this->status === 'issued' && $this->valid_until && $this->valid_until->lt(now()->startOfDay());
    }
}
