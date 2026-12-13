<?php

namespace App\Services;

use Illuminate\Http\Response;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PdfDocumentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function download(string $view, array $data, string $filename, string $orientation = 'P'): Response
    {
        $mpdf = $this->make($orientation);
        $mpdf->WriteHTML(view($view, $data)->render());

        $binary = $mpdf->Output($filename, Destination::STRING_RETURN);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    private function make(string $orientation = 'P'): Mpdf
    {
        $defaultConfig = (new ConfigVariables)->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables)->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        // FreeSerif ships with mPDF and shapes Bangla correctly.
        // FreeSerifBold / Noto Sans Bengali Bold often lack Bangla glyphs → □□□ boxes.
        $fontData['freeserif'] = [
            'R' => 'FreeSerif.ttf',
            'B' => 'FreeSerif.ttf',
            'I' => 'FreeSerif.ttf',
            'BI' => 'FreeSerif.ttf',
            'useOTL' => 0xFF,
            'useKashida' => 75,
        ];

        $customFontDir = resource_path('fonts');
        $hasSolaiman = is_file($customFontDir.DIRECTORY_SEPARATOR.'SolaimanLipi.ttf');
        $pdfFont = 'freeserif';

        if ($hasSolaiman) {
            $fontDirs[] = $customFontDir;
            $bold = is_file($customFontDir.DIRECTORY_SEPARATOR.'SolaimanLipi_Bold.ttf')
                ? 'SolaimanLipi_Bold.ttf'
                : 'SolaimanLipi.ttf';
            $fontData['solaimanlipi'] = [
                'R' => 'SolaimanLipi.ttf',
                'B' => $bold,
                'I' => 'SolaimanLipi.ttf',
                'BI' => $bold,
                'useOTL' => 0xFF,
            ];
            $pdfFont = 'solaimanlipi';
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientation,
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'margin_header' => 0,
            'margin_footer' => 7,
            'tempDir' => storage_path('app/mpdf-temp'),
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => $pdfFont,
            'default_font_size' => 8.5,
            // Keep Bangla on the configured font; auto font switching often
            // picks a Latin bold face and Bangla turns into □□□ boxes.
            'autoScriptToLang' => false,
            'autoLangToFont' => false,
            'shrink_tables_to_fit' => 1,
        ]);

        $mpdf->SetDisplayMode('fullpage');
        $mpdf->SetTitle(config('app.name').' Report');
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        $mpdf->SetHTMLFooter('
            <table width="100%" style="border-top:1px solid #d7e3db; font-size:8px; color:#6b7c90; font-family:'.$pdfFont.', dejavusans, sans-serif;">
                <tr>
                    <td width="50%">'.e(config('app.name')).'</td>
                    <td width="50%" align="right">{PAGENO} / {nbpg}</td>
                </tr>
            </table>
        ');

        return $mpdf;
    }
}
