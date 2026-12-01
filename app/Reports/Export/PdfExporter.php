<?php

namespace App\Reports\Export;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRunner;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PDF for reading and printing: header with logo and organisation, report
 * title, period and applied filters, KPIs, the table with subtotals and totals,
 * "generated on … by …" and page numbers. Very large results are cut at
 * config('reports.exports.pdf_max_rows') with a visible notice (Excel and CSV
 * always contain every row).
 */
class PdfExporter
{
    public function __construct(private ReportRunner $runner) {}

    public function write(Report $r, ReportContext $c, User $user, string $path): int
    {
        $max = (int) config('reports.exports.pdf_max_rows', 500);
        $columns = $r->columns($c);
        $rows = [];
        foreach ($this->runner->each($r, $c) as $row) {
            if (count($rows) >= $max) {
                break;   // stop reading: the total comes from the shared count query
            }
            $rows[] = $row;
        }
        $n = max(count($rows), $this->runner->count($r, $c));
        // dompdf lays out whole tables in memory; give it room where the host allows it.
        if ($this->bytes((string) ini_get('memory_limit')) < $this->bytes((string) config('reports.exports.pdf_memory', '512M'))) {
            @ini_set('memory_limit', (string) config('reports.exports.pdf_memory', '512M'));
        }
        $html = view('reports.export.pdf', [
            'h' => ExportHeader::for($r, $c, $user), 'report' => $r, 'columns' => $columns, 'rows' => $rows, 'total' => $n, 'truncated' => $n > $max, 'max' => $max,
            'totals' => $this->runner->totals($r, $c), 'kpis' => $r->summary($c), 'sub' => $r->subtotalBy($c),
        ])->render();

        $dir = config('documents.pdf.font_dir', storage_path('fonts'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $pdf = new Dompdf(new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false, 'defaultFont' => 'DejaVu Sans',
            'fontDir' => $dir, 'fontCache' => $dir, 'tempDir' => sys_get_temp_dir(), 'chroot' => base_path()]));
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', $r->orientation === 'landscape' ? 'landscape' : 'portrait');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $w = $canvas->get_width();
        $h = $canvas->get_height();
        $canvas->page_text($w - 110, $h - 24, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.4, 0.43, 0.5]);
        file_put_contents($path, $pdf->output());

        return $n;
    }

    private function bytes(string $v): int
    {
        if ($v === '-1') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;

        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n
        };
    }
}
