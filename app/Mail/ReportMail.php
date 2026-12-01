<?php

namespace App\Mail;

use App\Models\Reports\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A scheduled report: key figures in the body, the export attached when small enough. */
class ReportMail extends Mailable
{
    use Queueable;

    public function __construct(public ReportExport $export, public array $kpis, public array $filters, private ?string $path, public string $organisation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->organisation.' — '.__($this->export->report_title).' ('.($this->filters['Period'] ?? $this->filters['As of'] ?? '').')');
    }

    public function content(): Content
    {
        return new Content(view: 'reports.mail', with: ['attached' => $this->path !== null]);
    }

    public function attachments(): array
    {
        return $this->path ? [Attachment::fromPath($this->path)->as($this->export->filename())] : [];
    }
}
