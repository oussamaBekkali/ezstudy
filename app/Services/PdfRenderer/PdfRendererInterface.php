<?php

namespace App\Services\PdfRenderer;

interface PdfRendererInterface
{
    /**
     * Render a single 1-based PDF page to an image file.
     *
     * @param  string  $absolutePdfPath  Path to the source PDF.
     * @param  int  $pageNumber  1-based page number.
     * @param  string  $outputPath  Absolute destination path for the rendered image.
     * @param  float  $scale  Resolution scale factor (default 2.0 for ~144-150 DPI readability).
     * @return string Path to the rendered image.
     */
    public function renderPageToImage(string $absolutePdfPath, int $pageNumber, string $outputPath, float $scale = 1.5): string;

    /**
     * Get the total number of pages in the PDF.
     */
    public function getPageCount(string $absolutePdfPath): int;

    /**
     * Check if the rendering tool is available in the current environment.
     */
    public function isAvailable(): bool;

    /**
     * Name of the renderer for diagnostics.
     */
    public function getToolName(): string;
}
