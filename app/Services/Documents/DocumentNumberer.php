<?php

namespace App\Services\Documents;

use App\Models\Documents\Document;
use App\Models\Documents\DocumentSequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Gap-free, unique numbers per business and document type, assigned only
 * when a document is issued (drafts have no number). The sequence row is
 * locked for the duration of the issuing transaction, and the unique index
 * on documents (businessid, doc_type, number) is the final guarantee.
 */
class DocumentNumberer
{
    public function sequence(string $businessid, string $type): DocumentSequence
    {
        $seq = DocumentSequence::where('businessid', $businessid)->where('doc_type', $type)->first();
        if ($seq) {
            return $seq;
        }
        try {
            return DocumentSequence::create(['businessid' => $businessid, 'doc_type' => $type,
                'prefix' => config('documents.types.'.$type.'.prefix', strtoupper($type).'-'), 'next_number' => 1, 'padding' => 5, 'reset_yearly' => true]);
        } catch (QueryException) {
            return DocumentSequence::where('businessid', $businessid)->where('doc_type', $type)->firstOrFail();   // created concurrently
        }
    }

    /** Reserve the next number. Must be called inside the issuing DB transaction. */
    public function next(string $businessid, string $type, ?\DateTimeInterface $date = null): string
    {
        $this->sequence($businessid, $type);
        $seq = DocumentSequence::where('businessid', $businessid)->where('doc_type', $type)->lockForUpdate()->firstOrFail();
        $year = (int) ($date ? $date->format('Y') : now()->format('Y'));
        if ($seq->reset_yearly && $seq->current_year !== $year) {
            $seq->next_number = 1;
            $seq->current_year = $year;
        }
        for ($guard = 0; $guard < 1000; $guard++) {
            $number = str_replace(['{YYYY}', '{YY}'], [(string) $year, substr((string) $year, 2)], $seq->prefix)
                .str_pad((string) $seq->next_number, $seq->padding, '0', STR_PAD_LEFT);
            $seq->next_number++;
            // A prefix change can make an older number reappear; skip numbers already used.
            if (! Document::where('businessid', $businessid)->where('doc_type', $type)->where('number', $number)->exists()) {
                $seq->save();

                return $number;
            }
        }
        throw new \RuntimeException(__('Could not allocate a document number; check the numbering settings.'));
    }

    /** Update prefix / padding / next number (only forward, never to a used number). */
    public function configure(string $businessid, string $type, string $prefix, int $padding, int $nextNumber, bool $resetYearly): DocumentSequence
    {
        return DB::transaction(function () use ($businessid, $type, $prefix, $padding, $nextNumber, $resetYearly) {
            $this->sequence($businessid, $type);
            $seq = DocumentSequence::where('businessid', $businessid)->where('doc_type', $type)->lockForUpdate()->firstOrFail();
            $seq->fill(['prefix' => $prefix, 'padding' => max(1, min(10, $padding)), 'reset_yearly' => $resetYearly,
                'next_number' => max(1, $nextNumber), 'current_year' => $seq->current_year ?? (int) now()->format('Y')])->save();

            return $seq;
        });
    }
}
