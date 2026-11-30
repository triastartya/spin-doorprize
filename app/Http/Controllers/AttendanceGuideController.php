<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Symfony\Component\Process\Process;

class AttendanceGuideController extends Controller
{
    private const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

    public function pdf(): Response
    {
        return $this->renderGuidePdf('participant.panduan-absensi-pdf', 'panduan-absensi.pdf', 'panduan-absensi-pt-ast-indonesia.pdf');
    }

    public function penyerahanPdf(): Response
    {
        return $this->renderGuidePdf('panitia.panduan-penyerahan-pdf', 'panduan-penyerahan.pdf', 'panduan-penyerahan-hadiah-panitia.pdf');
    }

    private function renderGuidePdf(string $view, string $staticFile, string $downloadName): Response
    {
        $htmlPath = tempnam(sys_get_temp_dir(), 'attendance-guide-').'.html';
        file_put_contents($htmlPath, view($view)->render());

        $output = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $pdfPath = tempnam(sys_get_temp_dir(), 'attendance-guide-').'.pdf';
            @unlink($pdfPath);

            $process = new Process([self::CHROME, '--headless', '--disable-gpu', '--no-sandbox', '--no-pdf-header-footer', '--print-to-pdf='.$pdfPath, 'file://'.$htmlPath]);
            $process->run();

            $output = is_file($pdfPath) ? file_get_contents($pdfPath) : null;
            @unlink($pdfPath);

            if ($process->isSuccessful() && $output !== null && strlen($output) > 10000 && str_contains($output, '%%EOF')) {
                break;
            }
        }

        @unlink($htmlPath);
        if ($output === null || strlen($output) < 10000) {
            $static = public_path($staticFile);
            $output = is_file($static) ? file_get_contents($static) : null;
        }
        abort_if($output === null || strlen($output) < 10000, 500, 'PDF renderer unavailable, silakan coba lagi.');

        return response($output, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$downloadName.'"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
