<?php

namespace App\Models\Documents;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $table = 'document_sequences';

    protected $fillable = ['businessid', 'doc_type', 'prefix', 'next_number', 'padding', 'reset_yearly', 'current_year'];

    protected $casts = ['next_number' => 'int', 'padding' => 'int', 'reset_yearly' => 'bool', 'current_year' => 'int'];

    /** What the next number will look like (no reservation). */
    public function preview(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $n = $this->reset_yearly && $this->current_year !== $year ? 1 : $this->next_number;

        return str_replace(['{YYYY}', '{YY}'], [(string) $year, substr((string) $year, 2)], $this->prefix).str_pad((string) $n, $this->padding, '0', STR_PAD_LEFT);
    }
}
