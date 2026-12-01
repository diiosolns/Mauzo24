<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;

/** System templates have businessid NULL; businesses add their own variants (colour, notes, toggles). */
class DocumentTemplate extends Model
{
    protected $table = 'document_templates';

    protected $fillable = ['businessid', 'code', 'name', 'layout', 'paper', 'accent_color', 'show_logo', 'show_signature', 'show_qr', 'header_note', 'is_system'];

    protected $casts = ['show_logo' => 'bool', 'show_signature' => 'bool', 'show_qr' => 'bool', 'is_system' => 'bool'];

    public function scopeAvailableTo($q, string $businessid)
    {
        return $q->where(fn ($w) => $w->whereNull('businessid')->orWhere('businessid', $businessid));
    }

    public function isThermal(): bool
    {
        return $this->layout === 'thermal';
    }
}
