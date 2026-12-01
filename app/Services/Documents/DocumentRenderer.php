<?php

namespace App\Services\Documents;

use App\Models\Documents\Document;
use App\Models\Documents\DocumentTemplate;
use App\Services\Operations\BusinessSettings;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\URL;

/**
 * Renders a document with its template: HTML (preview / print) and PDF
 * (dompdf, pure PHP — works on shared cPanel hosting). Issued documents
 * render from their frozen snapshot; drafts from live data with a DRAFT mark.
 */
class DocumentRenderer
{
    /** Thermal paper widths in points (1 mm = 2.8346 pt). */
    public const THERMAL_WIDTH = ['thermal80' => 226.77, 'thermal58' => 164.41];

    public function __construct(private DocumentPayload $payloads, private DocumentBranding $branding, private BusinessSettings $settings, private DocumentService $documents) {}

    public function payload(Document $doc): array
    {
        return $doc->isDraft() || ! $doc->frozen() ? $this->payloads->build($doc->loadMissing('lines')) : $doc->frozen();
    }

    /** Template to use: explicit choice → document's template → business default for the paper group. */
    public function template(Document $doc, ?string $choice = null): DocumentTemplate
    {
        $q = fn () => DocumentTemplate::availableTo($doc->businessid);
        if ($choice) {
            $t = is_numeric($choice) ? $q()->find($choice) : $q()->where('code', $choice)->orderByRaw('businessid IS NULL')->first();
            if ($t) {
                return $t;
            }
        }
        if ($doc->template_id && ($t = $q()->find($doc->template_id))) {
            return $t;
        }
        $s = $this->settings->all($doc->businessid);
        $code = $doc->typeConfig('paper') === 'receipt' ? $s['documents.receipt_template'] : $s['documents.template'];

        return $q()->where('code', $code)->orderByRaw('businessid IS NULL')->first()
            ?? DocumentTemplate::whereNull('businessid')->where('code', 'classic')->firstOrFail();
    }

    public function verifyUrl(Document $doc): string
    {
        return route('documents.public.verify', $doc->public_token);
    }

    /** Time-limited signed link to the PDF (emails, WhatsApp). */
    public function downloadUrl(Document $doc, ?int $days = null): string
    {
        $days ??= (int) $this->settings->get($doc->businessid, 'documents.link_expiry_days', 14);

        return URL::temporarySignedRoute('documents.public.pdf', now()->addDays(max(1, $days)), ['token' => $doc->public_token]);
    }

    public function qrDataUri(string $text, int $scale = 4): string
    {
        $options = new QROptions(['outputInterface' => QRGdImagePNG::class, 'eccLevel' => EccLevel::M, 'scale' => $scale, 'outputBase64' => true, 'quietzoneSize' => 2]);

        return (new QRCode($options))->render($text);
    }

    /** @return array<string, mixed> data for resources/views/documents/render/* */
    public function viewData(Document $doc, ?DocumentTemplate $template = null, string $mode = 'screen'): array
    {
        $p = $this->payload($doc);
        $template ??= $this->template($doc);
        $lang = $p['language'] ?? 'en';
        $labels = config('documents.labels.'.$lang, config('documents.labels.en')) + config('documents.labels.en');
        $title = $labels[$p['type']] ?? ucfirst(str_replace('_', ' ', $p['type']));
        if ($p['type'] === 'invoice' && ($p['tax']['enabled'] ?? false) && ! empty($p['business']['vrn'])) {
            $title = $labels['tax_invoice'];
        }
        $verify = $doc->isDraft() ? null : $this->verifyUrl($doc);

        return [
            'doc' => $doc, 'p' => $p, 't' => $labels, 'title' => $title, 'template' => $template, 'mode' => $mode,
            'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) $template->accent_color) ? $template->accent_color : '#1f3a68',
            'logo' => $template->show_logo ? $this->branding->dataUri($p['business']['logo_path'] ?? null, $doc->businessid) : null,
            'signature' => $template->show_signature ? $this->branding->dataUri($p['business']['signature_path'] ?? null, $doc->businessid) : null,
            'qr' => $template->show_qr && $verify ? $this->qrDataUri($verify, $template->isThermal() ? 3 : 4) : null,
            'verifyUrl' => $verify,
            'state' => $this->documents->paymentState($doc),
            'watermark' => $doc->isDraft() ? $labels['draft'] : ($doc->isVoid() ? $labels['void'] : null),
            'money' => fn ($v) => number_format((float) $v, 2),
            'qty' => fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ','), '0'), '.'),
            'date' => fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '',
        ];
    }

    public function html(Document $doc, ?DocumentTemplate $template = null, string $mode = 'screen'): string
    {
        $template ??= $this->template($doc);
        $view = $template->isThermal() ? 'documents.render.thermal' : 'documents.render.a4';

        return view($view, $this->viewData($doc, $template, $mode))->render();
    }

    /** PDF bytes. */
    public function pdf(Document $doc, ?DocumentTemplate $template = null): string
    {
        $template ??= $this->template($doc);
        $html = $this->html($doc, $template, 'pdf');
        if (! $template->isThermal()) {
            return $this->dompdf($html, 'A4')->output();
        }
        // Thermal roll: render once on a long page, measure the content, render again at that height.
        $width = self::THERMAL_WIDTH[$template->paper] ?? self::THERMAL_WIDTH['thermal80'];
        $bottom = 0.0;
        $this->dompdf($html, [0, 0, $width, 5000], function ($frame) use (&$bottom) {
            $box = $frame->get_border_box();
            $bottom = max($bottom, (float) $box['y'] + (float) $box['h']);
        });
        $height = max(160.0, min(5000.0, $bottom + 14));   // + bottom page margin

        return $this->dompdf($html, [0, 0, $width, $height])->output();
    }

    private function dompdf(string $html, string|array $paper, ?callable $measure = null): Dompdf
    {
        $dir = config('documents.pdf.font_dir');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $options = new Options([
            'isRemoteEnabled' => false, 'isHtml5ParserEnabled' => true, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'defaultFont' => config('documents.pdf.default_font'), 'fontDir' => $dir, 'fontCache' => $dir, 'tempDir' => sys_get_temp_dir(),
            'chroot' => base_path(), 'dpi' => config('documents.pdf.dpi', 96), 'defaultPaperSize' => 'a4',
        ]);
        $pdf = new Dompdf($options);
        if ($measure) {
            // Frame positions are only available while rendering.
            $pdf->setCallbacks([['event' => 'end_frame', 'f' => $measure]]);
        }
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper($paper, 'portrait');
        $pdf->render();

        return $pdf;
    }

    public function filename(Document $doc): string
    {
        $p = $this->payload($doc);

        return preg_replace('/[^A-Za-z0-9._-]+/', '-', str_replace('_', '-', $doc->doc_type).'-'.($p['number'] ?? $doc->displayNumber())).'.pdf';
    }
}
