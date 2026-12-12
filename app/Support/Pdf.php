<?php

namespace App\Support;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * mPDF wrapper with Bangla fonts (Tiro Bangla / Hind Siliguri, OTL shaping enabled).
 */
class Pdf
{
    public static function mpdf(string $orientation = 'P', string $format = 'A4', array $extra = []): Mpdf
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $dirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $fontData = (new FontVariables)->getDefaults()['fontdata'];

        return new Mpdf(array_merge([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $orientation,
            'tempDir' => $tmp,
            'fontDir' => array_merge($dirs, [resource_path('fonts')]),
            'fontdata' => $fontData + [
                'tirobangla' => ['R' => 'TiroBangla-Regular.ttf', 'B' => 'TiroBangla-Regular.ttf', 'useOTL' => 0xFF],
                'hindsiliguri' => ['R' => 'HindSiliguri-400.ttf', 'B' => 'HindSiliguri-600.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'tirobangla',
            'useSubstitutions' => true,
            'backupSubsFont' => ['hindsiliguri', 'dejavusanscondensed'],
            'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 10, 'margin_bottom' => 12,
        ], $extra));
    }

    /** Render a Blade view to PDF and return an inline response. */
    public static function view(string $view, array $data, string $filename, string $orientation = 'P', string $format = 'A4', bool $download = false)
    {
        $html = view($view, $data)->render();
        $m = static::mpdf($orientation, $format);
        $m->SetTitle($filename);
        $m->setFooter('{PAGENO} / {nbpg}');
        $m->WriteHTML($html);
        $content = $m->Output('', 'S');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.\Illuminate\Support\Str::finish($filename, '.pdf').'"',
        ]);
    }

    public static function raw(string $view, array $data, string $orientation = 'P', string $format = 'A4'): string
    {
        $m = static::mpdf($orientation, $format);
        $m->WriteHTML(view($view, $data)->render());

        return $m->Output('', 'S');
    }
}
