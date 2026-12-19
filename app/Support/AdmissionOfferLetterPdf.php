<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

final class AdmissionOfferLetterPdf
{
    /**
     * @param  array<string, mixed>  $letter
     * @return array{letter: array<string, mixed>, forPdf: bool, forDompdf: bool, hideToolbar: bool, logoSrc: string, signatureSrc: string}
     */
    public function viewData(array $letter, bool $forPdf = false, bool $hideToolbar = false, bool $forDompdf = false): array
    {
        return [
            'letter' => $letter,
            'forPdf' => $forPdf || $forDompdf,
            'forDompdf' => $forDompdf,
            'hideToolbar' => $hideToolbar || $forPdf || $forDompdf,
            'logoSrc' => $this->imageSrc('images/offer-letter/logo.png', $forPdf || $forDompdf),
            'signatureSrc' => $this->imageSrc('images/offer-letter/signature.png', $forPdf || $forDompdf),
        ];
    }

    /**
     * @param  array<string, mixed>  $letter
     */
    public function html(array $letter, bool $forPdf = false, bool $hideToolbar = false, bool $forDompdf = false): string
    {
        return view('lms.enquiries.offer-letter', $this->viewData($letter, $forPdf, $hideToolbar, $forDompdf))->render();
    }

    /**
     * @param  array<string, mixed>  $letter
     */
    public function bytes(array $letter): string
    {
        $html = $this->html($letter, true);
        $browserPdf = $this->renderWithBrowser($html);
        if ($browserPdf !== null) {
            return $browserPdf;
        }

        return Pdf::loadHTML($this->html($letter, true, true, true))
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('dpi', 96)
            ->output();
    }

    /**
     * @param  array<string, mixed>  $letter
     */
    public function filename(array $letter): string
    {
        $reference = Str::slug((string) ($letter['applicantId'] ?? 'offer-letter'));

        return 'offer-letter-'.$reference.'.pdf';
    }

    private function imageSrc(string $relativePublicPath, bool $forPdf): string
    {
        if (! $forPdf) {
            return asset($relativePublicPath);
        }

        return CollegeLogoForPdf::base64DataUrl(public_path($relativePublicPath))
            ?: asset($relativePublicPath);
    }

    private function renderWithBrowser(string $html): ?string
    {
        $browser = $this->browserBinary();
        if ($browser === null) {
            return null;
        }

        $dir = storage_path('app/temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $token = Str::uuid()->toString();
        $htmlPath = $dir.DIRECTORY_SEPARATOR.'offer-letter-'.$token.'.html';
        $pdfPath = $dir.DIRECTORY_SEPARATOR.'offer-letter-'.$token.'.pdf';

        try {
            file_put_contents($htmlPath, $html);

            $fileUrl = 'file:///'.ltrim(str_replace('\\', '/', $htmlPath), '/');
            $result = Process::timeout(60)->run([
                $browser,
                '--headless=new',
                '--disable-gpu',
                '--allow-file-access-from-files',
                '--no-pdf-header-footer',
                '--print-to-pdf='.$pdfPath,
                $fileUrl,
            ]);

            if (! $result->successful() || ! is_file($pdfPath)) {
                return null;
            }

            $bytes = file_get_contents($pdfPath);
            if ($bytes === false || $bytes === '' || ! str_starts_with($bytes, '%PDF')) {
                return null;
            }

            return $bytes;
        } catch (RuntimeException) {
            return null;
        } finally {
            if (is_file($htmlPath)) {
                @unlink($htmlPath);
            }
            if (is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    private function browserBinary(): ?string
    {
        $candidates = [
            env('LMS_CHROME_PATH'),
            env('CHROME_PATH'),
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        ];

        foreach ($candidates as $path) {
            if (filled($path) && is_file((string) $path)) {
                return (string) $path;
            }
        }

        return null;
    }
}
