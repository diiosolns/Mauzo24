<?php

namespace App\Mail;

use App\Models\Documents\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A business document sent to a customer or supplier: PDF attached + secure download link. Sent synchronously (cPanel has no queue worker). */
class DocumentMail extends Mailable
{
    use Queueable;

    public function __construct(
        public Document $document,
        public string $subjectLine,
        public string $body,
        public string $link,
        private ?string $pdf,
        private string $filename,
        public string $businessName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'documents.mail.document');
    }

    public function attachments(): array
    {
        return $this->pdf ? [Attachment::fromData(fn () => $this->pdf, $this->filename)->withMime('application/pdf')] : [];
    }
}
