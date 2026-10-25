<?php

namespace App\Services\PdfRenderer;

use App\Exceptions\PdfRendererUnavailableException;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class PdftoppmRenderer implements PdfRendererInterface
{
    public function __construct(
        protected ?string $binary = null,
        protected ?string $pdfinfoBinary = null
    ) {
        $this->binary ??= config('services.pdf_renderer.pdftoppm_path', 'pdftoppm');
        $this->pdfinfoBinary ??= config('services.pdf_renderer.pdfinfo_path', 'pdfinfo');
    }

    public function renderPageToImage(string $absolutePdfPath, int $pageNumber, string $outputPath, float $scale = 1.5): string
    {
        if (! $this->isAvailable()) {
            throw new PdfRendererUnavailableException('pdftoppm renderer is not available.');
        }

        $dpi = (int) round($scale * 72);
        $tempPrefix = dirname($outputPath).'/ppm_'.uniqid();

        $result = Process::timeout(30)->run([
            $this->binary,
            '-png',
            '-r',
            (string) $dpi,
            '-f',
            (string) $pageNumber,
            '-l',
            (string) $pageNumber,
            $absolutePdfPath,
            $tempPrefix,
        ]);

        if (! $result->successful()) {
            $error = trim($result->errorOutput() ?: $result->output());
            throw new RuntimeException("pdftoppm failed to render page {$pageNumber}: {$error}");
        }

        // pdftoppm names output files like prefix-01.png or prefix-1.png
        $matching = glob($tempPrefix.'*');
        if (empty($matching) || ! file_exists($matching[0])) {
            throw new RuntimeException("pdftoppm did not produce an image for page {$pageNumber}.");
        }

        rename($matching[0], $outputPath);

        return $outputPath;
    }

    public function getPageCount(string $absolutePdfPath): int
    {
        if (! $this->isAvailable()) {
            throw new PdfRendererUnavailableException('pdftoppm/pdfinfo renderer is not available.');
        }

        $result = Process::timeout(10)->run([
            $this->pdfinfoBinary,
            $absolutePdfPath,
        ]);

        if ($result->successful()) {
            if (preg_match('/Pages:\s+(\d+)/i', $result->output(), $matches)) {
                return (int) $matches[1];
            }
        }

        throw new RuntimeException('Unable to determine page count using pdfinfo.');
    }

    public function isAvailable(): bool
    {
        try {
            $result = Process::timeout(5)->run([
                $this->binary,
                '-v',
            ]);

            return $result->successful() || str_contains($result->errorOutput(), 'pdftoppm');
        } catch (\Throwable) {
            return false;
        }
    }

    public function getToolName(): string
    {
        return 'pdftoppm';
    }
}
