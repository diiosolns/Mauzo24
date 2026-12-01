<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentDelivery;
use App\Services\Documents\DocumentRenderer;
use App\Services\Documents\DocumentService;

/**
 * Public, unauthenticated access by unguessable token:
 *   /d/{token}        verification page behind the QR code (minimal details only)
 *   /d/{token}/pdf    PDF download — additionally requires a valid, unexpired signature
 * Drafts are never exposed.
 */
class PublicDocumentController extends Controller
{
    public function __construct(private DocumentRenderer $renderer, private DocumentService $docs) {}

    private function find(string $token): Document
    {
        $doc = Document::where('public_token', $token)->whereNotIn('status', ['draft', 'cancelled'])->firstOrFail();

        return $this->docs->sync($doc);
    }

    public function verify(string $token)
    {
        $doc = $this->find($token);
        $p = $this->renderer->payload($doc);
        $intact = $doc->snapshot && hash_equals((string) $doc->content_hash, hash('sha256', $doc->snapshot));

        return response()->view('documents.public.verify', [
            'doc' => $doc, 'p' => $p, 'intact' => $intact, 'state' => $this->docs->paymentState($doc),
            'label' => config('documents.labels.en.'.$doc->doc_type, ucfirst(str_replace('_', ' ', $doc->doc_type))),
        ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }

    public function pdf(string $token)
    {
        $doc = $this->find($token);
        DocumentDelivery::create(['businessid' => $doc->businessid, 'document_id' => $doc->id, 'channel' => 'download', 'recipient' => 'public link',
            'status' => 'sent', 'user_id' => null]);

        return response($this->renderer->pdf($doc))->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="'.$this->renderer->filename($doc).'"')
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
