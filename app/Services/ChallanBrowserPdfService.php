<?php

namespace App\Services;

use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Renders the browser print challan HTML to PDF via Chrome/Edge + Puppeteer
 * so the download matches the Print page closely.
 */
final class ChallanBrowserPdfService
{
    /**
     * @param  array{
     *     student: mixed,
     *     enrollment: mixed,
     *     batch: mixed,
     *     challan_no: string,
     *     lines: list<array<string, mixed>>,
     *     total_amount: float|int,
     *     due_on: mixed
     * }  $print
     */
    public function render(array $print): string
    {
        $logo = CollegeLogoForPdf::base64DataUrl(InstituteBranding::challanSheetLogoAbsolutePath())
            ?: InstituteBranding::challanSheetLogoUrl();
        $stamp = CollegeLogoForPdf::base64DataUrl(InstituteBranding::challanSheetStampAbsolutePath())
            ?: InstituteBranding::challanSheetStampUrl();

        $html = view('lms.fees.challan-print', [
            'print' => $print,
            'showToolbar' => false,
            'forBrowserPdf' => true,
            'challanLogoDataUrl' => $logo,
            'challanStampDataUrl' => $stamp,
        ])->render();

        $dir = storage_path('app/temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $token = Str::uuid()->toString();
        $htmlPath = $dir.DIRECTORY_SEPARATOR.'challan-'.$token.'.html';
        $pdfPath = $dir.DIRECTORY_SEPARATOR.'challan-'.$token.'.pdf';

        try {
            file_put_contents($htmlPath, $html);

            $browser = $this->browserBinary();
            if ($browser === null) {
                throw new RuntimeException('No Chrome/Edge binary found for PDF export.');
            }

            $this->renderWithPuppeteer($htmlPath, $pdfPath, $browser);

            $bytes = file_get_contents($pdfPath);
            if ($bytes === false || $bytes === '' || ! str_starts_with($bytes, '%PDF')) {
                throw new RuntimeException('Browser PDF export produced an invalid file.');
            }

            return $bytes;
        } finally {
            if (is_file($htmlPath)) {
                @unlink($htmlPath);
            }
            if (is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    public function isAvailable(): bool
    {
        return $this->browserBinary() !== null
            && is_file(base_path('scripts/challan-to-pdf.mjs'))
            && is_dir(base_path('node_modules/puppeteer-core'));
    }

    private function renderWithPuppeteer(string $htmlPath, string $pdfPath, string $browser): void
    {
        $node = $this->nodeBinary();
        $script = base_path('scripts/challan-to-pdf.mjs');

        $result = Process::timeout(90)->run([
            $node,
            $script,
            $htmlPath,
            $pdfPath,
            $browser,
        ]);

        if (! $result->successful() || ! is_file($pdfPath) || filesize($pdfPath) < 100) {
            // Fallback: Chrome CLI print-to-pdf (less control, but better than nothing).
            $this->renderWithChromeCli($htmlPath, $pdfPath, $browser, $result->errorOutput() ?: $result->output());
        }
    }

    private function renderWithChromeCli(string $htmlPath, string $pdfPath, string $browser, string $previousError): void
    {
        $fileUrl = 'file:///'.ltrim(str_replace('\\', '/', $htmlPath), '/');
        if (! str_starts_with($fileUrl, 'file:///')) {
            $fileUrl = 'file:///'.str_replace('\\', '/', $htmlPath);
        }

        $result = Process::timeout(60)->run([
            $browser,
            '--headless=new',
            '--disable-gpu',
            '--allow-file-access-from-files',
            '--no-pdf-header-footer',
            '--print-to-pdf='.$pdfPath,
            $fileUrl,
        ]);

        if (! $result->successful() || ! is_file($pdfPath) || filesize($pdfPath) < 100) {
            throw new RuntimeException(
                'Browser PDF export failed: '.trim(($previousError.' '.($result->errorOutput() ?: $result->output())))
            );
        }
    }

    private function nodeBinary(): string
    {
        $candidates = [
            env('LMS_NODE_PATH'),
            'node',
        ];

        foreach ($candidates as $binary) {
            if (! filled($binary)) {
                continue;
            }
            $check = Process::timeout(10)->run([$binary, '-v']);
            if ($check->successful()) {
                return (string) $binary;
            }
        }

        throw new RuntimeException('Node.js is required for challan PDF export.');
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
