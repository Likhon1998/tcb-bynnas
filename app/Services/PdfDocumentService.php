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

        $customFontDir = resource_path('fonts');
        $hasBangla = is_file($customFontDir.DIRECTORY_SEPARATOR.'NotoSansBengali-Regular.ttf');

        if ($hasBangla) {
            $fontDirs[] = $customFontDir;
            $fontData['notosansbengali'] = [
                'R' => 'NotoSansBengali-Regular.ttf',
                'B' => is_file($customFontDir.DIRECTORY_SEPARATOR.'NotoSansBengali-Bold.ttf')
                    ? 'NotoSansBengali-Bold.ttf'
                    : 'NotoSansBengali-Regular.ttf',
                // Noto GPOS tables trip mPDF; keep glyph coverage without full OTL.
                'useOTL' => 0x00,
            ];
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientation,
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 16,
            'margin_header' => 0,
            'margin_footer' => 8,
            'tempDir' => storage_path('app/mpdf-temp'),
            'fontDir' => $fontDirs,
            'fontdata' => $fontData,
            'default_font' => $hasBangla ? 'notosansbengali' : 'dejavusans',
            'default_font_size' => 9,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDisplayMode('fullpage');
        $mpdf->SetTitle(config('app.name').' Report');
        $mpdf->SetAuthor(config('app.name'));
        $mpdf->SetCreator(config('app.name'));

        $mpdf->SetHTMLFooter('
            <table width="100%" style="border-top:1px solid #d7e3db; font-size:8px; color:#6b7c90;">
                <tr>
                    <td width="50%">'.e(config('app.name')).'</td>
                    <td width="50%" align="right">{PAGENO} / {nbpg}</td>
                </tr>
            </table>
        ');

        return $mpdf;
    }
}
