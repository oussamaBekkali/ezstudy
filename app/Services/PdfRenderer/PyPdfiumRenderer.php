<?php

namespace App\Services\PdfRenderer;

use App\Exceptions\PdfRendererUnavailableException;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class PyPdfiumRenderer implements PdfRendererInterface
{
    protected string $scriptPath;

    public function __construct(
        protected ?string $pythonBinary = null,
        ?string $scriptPath = null
    ) {
        $this->pythonBinary ??= config('services.pdf_renderer.python_path', 'python');
        $this->scriptPath = $scriptPath ?? __DIR__.'/render_pdf_page.py';
    }

    public function renderPageToImage(string $absolutePdfPath, int $pageNumber, string $outputPath, float $scale = 1.5): string
    {
        if (! $this->isAvailable()) {
            throw new PdfRendererUnavailableException('Python pypdfium2 renderer is not available.');
        }

        $result = Process::timeout(30)->run([
            $this->pythonBinary,
            $this->scriptPath,
            '--pdf',
            $absolutePdfPath,
            '--page',
            (string) $pageNumber,
            '--output',
            $outputPath,
            '--scale',
            (string) $scale,
        ]);

        if (! $result->successful()) {
            $error = trim($result->errorOutput() ?: $result->output());
            throw new RuntimeException("Failed to render PDF page {$pageNumber}: {$error}");
        }

        if (! file_exists($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException("Rendered image file was not created or is empty at {$outputPath}.");
        }

        return $outputPath;
    }

    public function getPageCount(string $absolutePdfPath): int
    {
        if (! $this->isAvailable()) {
            throw new PdfRendererUnavailableException('Python pypdfium2 renderer is not available.');
        }

        $result = Process::timeout(15)->run([
            $this->pythonBinary,
            $this->scriptPath,
            '--pdf',
            $absolutePdfPath,
            '--info',
        ]);

        if (! $result->successful()) {
            $error = trim($result->errorOutput() ?: $result->output());
            throw new RuntimeException("Failed to inspect PDF: {$error}");
        }

        $data = json_decode($result->output(), true);

        if (! is_array($data) || ! isset($data['page_count'])) {
            throw new RuntimeException('Malformed output from PDF inspector.');
        }

        return (int) $data['page_count'];
    }

    public function isAvailable(): bool
    {
        try {
            $result = Process::timeout(5)->run([
                $this->pythonBinary,
                $this->scriptPath,
                '--check',
            ]);

            return $result->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function getToolName(): string
    {
        return 'pypdfium2';
    }
}
