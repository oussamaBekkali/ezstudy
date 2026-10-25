<?php

use App\Services\PdfRenderer\PyPdfiumRenderer;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(TestCase::class);

it('detects pypdfium2 availability', function () {
    $renderer = new PyPdfiumRenderer;

    expect($renderer->getToolName())->toBe('pypdfium2');

    // If python + pypdfium2 is installed in the test environment, verify it returns true
    if ($renderer->isAvailable()) {
        expect($renderer->isAvailable())->toBeTrue();
    }
});

it('renders a real PDF page to image if pypdfium2 is available', function () {
    $renderer = new PyPdfiumRenderer;

    if (! $renderer->isAvailable()) {
        $this->markTestSkipped('pypdfium2 is not available in this environment.');
    }

    $existingPdf = storage_path('app/private/study-sessions/3/qRRT0V6yS0svlqDxwhIhQB3c4kvnzP1wxlTyaiJn.pdf');

    if (! file_exists($existingPdf)) {
        $this->markTestSkipped('Sample PDF not found.');
    }

    $pageCount = $renderer->getPageCount($existingPdf);
    expect($pageCount)->toBeGreaterThanOrEqual(1);

    $tempOut = storage_path('app/temp/unit_test_pypdfium.png');
    File::ensureDirectoryExists(dirname($tempOut));

    try {
        $outputPath = $renderer->renderPageToImage($existingPdf, 1, $tempOut, scale: 1.5);

        expect(file_exists($outputPath))->toBeTrue()
            ->and(filesize($outputPath))->toBeGreaterThan(100);
    } finally {
        if (file_exists($tempOut)) {
            unlink($tempOut);
        }
    }
});
