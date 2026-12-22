<?php

namespace App\Services\Export;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Thin, reusable Dompdf renderer for server-side Blade-to-PDF generation.
 */
class PdfRenderer
{
    /**
     * Render a Blade view into raw PDF bytes.
     *
     * @param  array<string, mixed>  $data
     */
    public function renderView(
        string $view,
        array $data,
        string $paper = 'a4',
        string $orientation = 'landscape'
    ): string {
        $html = view($view, $data)->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
