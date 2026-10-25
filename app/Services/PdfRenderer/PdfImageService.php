<?php

namespace App\Services\PdfRenderer;

use App\Exceptions\InvalidPageSelectionException;
use App\Exceptions\PdfRendererUnavailableException;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PdfImageService
{
    /**
     * Maximum allowed pages per request based on Groq vision model limits.
     */
    public const MAX_PAGES = 3;

    public function __construct(
        protected ?PdfRendererInterface $renderer = null
    ) {
        $this->renderer ??= app(PdfRendererInterface::class);
    }

    /**
     * Get the active renderer.
     */
    public function getRenderer(): PdfRendererInterface
    {
        return $this->renderer;
    }

    /**
     * Get total page count for a PDF file.
     */
    public function getPageCount(string $absolutePdfPath): int
    {
        $this->assertPdfExists($absolutePdfPath);

        if (! $this->renderer->isAvailable()) {
            throw new PdfRendererUnavailableException;
        }

        return $this->renderer->getPageCount($absolutePdfPath);
    }

    /**
     * Parse and validate page selection string against document length and limits.
     *
     * @param  string|null  $pagesInput  e.g. "1", "1,2", "1-3"
     * @param  int  $totalDocumentPages  Total number of pages in the PDF.
     * @param  int  $maxPages  Maximum pages allowed in a single question.
     * @return array<int> Sorted, deduplicated array of 1-based page numbers.
     */
    public function parsePageSelection(?string $pagesInput, int $totalDocumentPages, int $maxPages = self::MAX_PAGES): array
    {
        if ($totalDocumentPages < 1) {
            throw new InvalidPageSelectionException('The PDF document contains no readable pages.');
        }

        $trimmed = trim((string) $pagesInput);

        // Default to page 1 if not specified
        if ($trimmed === '') {
            return [1];
        }

        // Validate characters: only digits, commas, hyphens, and whitespace allowed
        if (! preg_match('/^[0-9\s,\-]+$/', $trimmed)) {
            throw new InvalidPageSelectionException("Invalid page format '{$trimmed}'. Please use single numbers, comma-separated lists, or ranges (e.g., '1', '1,2', '1-3').");
        }

        $pages = [];
        $parts = explode(',', $trimmed);

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (str_contains($part, '-')) {
                $range = explode('-', $part);
                if (count($range) !== 2) {
                    throw new InvalidPageSelectionException("Invalid page range '{$part}'. Use format 'start-end' like '1-3'.");
                }

                $start = (int) trim($range[0]);
                $end = (int) trim($range[1]);

                if ($start < 1 || $end < 1) {
                    throw new InvalidPageSelectionException('Page numbers must be 1 or greater.');
                }

                if ($start > $end) {
                    throw new InvalidPageSelectionException("Invalid range '{$part}': start page cannot be greater than end page.");
                }

                for ($p = $start; $p <= $end; $p++) {
                    $pages[] = $p;
                }
            } else {
                $p = (int) $part;
                if ($p < 1) {
                    throw new InvalidPageSelectionException('Page numbers must be 1 or greater.');
                }
                $pages[] = $p;
            }
        }

        $pages = array_values(array_unique($pages));
        sort($pages);

        if (empty($pages)) {
            return [1];
        }

        if (count($pages) > $maxPages) {
            throw new InvalidPageSelectionException("You may only select up to {$maxPages} pages per question (selected ".count($pages).').');
        }

        foreach ($pages as $page) {
            if ($page > $totalDocumentPages) {
                throw new InvalidPageSelectionException("Selected page {$page} exceeds document length ({$totalDocumentPages} ".($totalDocumentPages === 1 ? 'page' : 'pages').').');
            }
        }

        return $pages;
    }

    /**
     * Render selected PDF pages to base64 data URLs, cleaning up all temporary files reliably.
     *
     * @param  string  $absolutePdfPath  Path to the PDF file.
     * @param  array<int>  $pages  1-based page numbers to render.
     * @param  float  $scale  Resolution scale factor.
     * @return array<int, string> Map of pageNumber => base64DataUrl
     */
    public function renderPagesToBase64(string $absolutePdfPath, array $pages, float $scale = 1.5): array
    {
        $this->assertPdfExists($absolutePdfPath);

        if (empty($pages)) {
            throw new InvalidArgumentException('At least one page must be specified for rendering.');
        }

        if (count($pages) > self::MAX_PAGES) {
            throw new InvalidPageSelectionException('Exceeded maximum allowed pages per request ('.self::MAX_PAGES.').');
        }

        if (! $this->renderer->isAvailable()) {
            throw new PdfRendererUnavailableException;
        }

        $tempDir = storage_path('app/temp/pdf_vision_'.uniqid('', true));
        File::ensureDirectoryExists($tempDir);

        $results = [];

        try {
            foreach ($pages as $pageNumber) {
                $outputPath = $tempDir."/page_{$pageNumber}.png";

                $this->renderer->renderPageToImage($absolutePdfPath, $pageNumber, $outputPath, $scale);

                if (! file_exists($outputPath)) {
                    throw new RuntimeException("Expected rendered image for page {$pageNumber} does not exist.");
                }

                $fileSize = filesize($outputPath);
                // Groq base64 limit is 4MB per image
                if ($fileSize > 4 * 1024 * 1024) {
                    throw new RuntimeException("Rendered image for page {$pageNumber} exceeds the 4MB payload limit.");
                }

                $imageData = file_get_contents($outputPath);
                if ($imageData === false) {
                    throw new RuntimeException("Failed to read rendered image for page {$pageNumber}.");
                }

                $base64 = base64_encode($imageData);
                $results[$pageNumber] = 'data:image/png;base64,'.$base64;
            }

            return $results;
        } finally {
            $this->cleanupDirectory($tempDir);
        }
    }

    /**
     * Ensure a directory and all its contents are removed.
     */
    public function cleanupDirectory(string $dir): void
    {
        try {
            if (File::isDirectory($dir)) {
                File::deleteDirectory($dir);
            }
        } catch (Throwable) {
            // Suppress cleanup exceptions to avoid masking primary exceptions
        }
    }

    /**
     * Assert PDF file exists and is readable.
     */
    protected function assertPdfExists(string $path): void
    {
        if (! file_exists($path) || ! is_file($path)) {
            throw new RuntimeException("PDF file does not exist at {$path}.");
        }
    }
}
