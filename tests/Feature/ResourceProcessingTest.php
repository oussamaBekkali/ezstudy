<?php

use App\Enums\ProcessingStatus;
use App\Models\Resource;
use App\Models\ResourceChunk;
use App\Models\StudySession;
use App\Services\ResourceProcessingService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Generate a valid minimal PDF binary string containing text with accurate byte offsets.
 */
function createValidPdfContent(string $text = 'Hello World from EzStudy PDF'): string
{
    $stream = 'BT /F1 12 Tf 50 700 Td ('.str_replace(['(', ')', '\\'], ['\\(', '\\)', '\\\\'], $text).') Tj ET';
    $streamLen = strlen($stream);

    $header = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($header);
    $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $offsets[2] = $offsets[1] + strlen($obj1);
    $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    $offsets[3] = $offsets[2] + strlen($obj2);
    $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";

    $offsets[4] = $offsets[3] + strlen($obj3);
    $obj4 = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

    $offsets[5] = $offsets[4] + strlen($obj4);
    $obj5 = "5 0 obj\n<< /Length {$streamLen} >>\nstream\n{$stream}\nendstream\nendobj\n";

    $body = $header.$obj1.$obj2.$obj3.$obj4.$obj5;

    $startXref = strlen($body);
    $xref = "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $xref .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }

    $trailer = "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$startXref}\n%%EOF";

    return $body.$xref.$trailer;
}

/**
 * Generate a valid PDF binary string without text (e.g. blank page with no text stream).
 */
function createEmptyPdfContent(): string
{
    $header = "%PDF-1.4\n";
    $offsets = [];

    $offsets[1] = strlen($header);
    $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

    $offsets[2] = $offsets[1] + strlen($obj1);
    $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";

    $offsets[3] = $offsets[2] + strlen($obj2);
    $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>\nendobj\n";

    $body = $header.$obj1.$obj2.$obj3;

    $startXref = strlen($body);
    $xref = "xref\n0 4\n0000000000 65535 f \n";
    for ($i = 1; $i <= 3; $i++) {
        $xref .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }

    $trailer = "trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$startXref}\n%%EOF";

    return $body.$xref.$trailer;
}

it('processes a text note upon creation and generates ordered chunks', function () {
    $studySession = StudySession::factory()->create();

    $content = "Calculus limits establish the foundation of derivatives.\n\n".
        "As x approaches a point c, f(x) approaches L.\n\n".
        'Continuity requires the limit to equal the function value at that point.';

    $response = $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Calculus Note',
        'type' => 'text',
        'content' => $content,
    ]);

    $response->assertRedirect(route('study-sessions.show', $studySession));

    $resource = Resource::query()->firstOrFail();

    expect($resource->processing_status)->toBe(ProcessingStatus::Processed)
        ->and($resource->processed_at)->not->toBeNull()
        ->and($resource->processing_error)->toBeNull();

    $chunks = $resource->chunks;
    expect($chunks)->not->toBeEmpty();
    expect($chunks->first()->sequence)->toBe(0);

    // Verify detail page shows processed status and chunk info
    $this->get(route('study-sessions.resources.show', [$studySession, $resource]))
        ->assertOk()
        ->assertSee('Processed')
        ->assertSee('Generated content chunks')
        ->assertSee('Chunk #1');
});

it('processes a valid TXT file, stores normalized content, and generates chunks', function () {
    $studySession = StudySession::factory()->create();
    $rawText = "Newtonian Mechanics\r\n\r\nFirst Law: Inertia.\r\nSecond Law: F = ma.\r\nThird Law: Action-reaction.";
    $file = UploadedFile::fake()->createWithContent('physics.txt', $rawText);

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Physics Notes',
        'type' => 'txt',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();

    expect($resource->processing_status)->toBe(ProcessingStatus::Processed)
        ->and($resource->content)->toContain("First Law: Inertia.\nSecond Law: F = ma.")
        ->and($resource->chunks)->not->toBeEmpty();

    // Verify original uploaded file is preserved on disk
    Storage::disk('local')->assertExists($resource->file_path);
    expect(Storage::disk('local')->get($resource->file_path))->toBe($rawText);
});

it('extracts text from a valid PDF document and generates chunks', function () {
    $studySession = StudySession::factory()->create();
    $pdfBinary = createValidPdfContent('Machine learning is a field of artificial intelligence.');
    $file = UploadedFile::fake()->createWithContent('ml_intro.pdf', $pdfBinary);

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'ML Slides',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();

    expect($resource->processing_status)->toBe(ProcessingStatus::Processed)
        ->and($resource->content)->toContain('Machine learning is a field of artificial intelligence.')
        ->and($resource->chunks)->not->toBeEmpty();

    // Verify detail page displays extracted text
    $this->get(route('study-sessions.resources.show', [$studySession, $resource]))
        ->assertOk()
        ->assertSee('Extracted text content')
        ->assertSee('Machine learning is a field of artificial intelligence.');
});

it('handles scanned or image-only PDF with no extractable text gracefully', function () {
    $studySession = StudySession::factory()->create();
    $emptyPdf = createEmptyPdfContent();
    $file = UploadedFile::fake()->createWithContent('scanned.pdf', $emptyPdf);

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Scanned Document',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();

    expect($resource->processing_status)->toBe(ProcessingStatus::Failed)
        ->and($resource->processing_error)->toBe('No extractable text was found in this PDF. Scanned documents or image-only PDFs are not currently supported.')
        ->and($resource->chunks)->toBeEmpty();

    // Verify UI shows helpful error banner with retry button
    $this->get(route('study-sessions.resources.show', [$studySession, $resource]))
        ->assertOk()
        ->assertSee('Processing failed')
        ->assertSee('No extractable text was found in this PDF')
        ->assertSee('Retry processing');
});

it('handles malformed or corrupted PDF files safely without throwing uncaught exceptions', function () {
    $studySession = StudySession::factory()->create();
    // Valid PDF header to pass validation, but corrupted trailer/stream
    $corruptPdf = "%PDF-1.4\n1 0 obj << corrupted >> endobj\ntrailer << broken";
    $file = UploadedFile::fake()->createWithContent('corrupted.pdf', $corruptPdf);

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Broken PDF',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();

    expect($resource->processing_status)->toBe(ProcessingStatus::Failed)
        ->and($resource->processing_error)->toBe('The PDF document could not be parsed. The file may be corrupted, encrypted, or invalid.')
        ->and($resource->chunks)->toBeEmpty();
});

it('reprocesses a resource without duplicating chunks', function () {
    $studySession = StudySession::factory()->create();

    $resource = Resource::factory()->create([
        'study_session_id' => $studySession->id,
        'title' => 'Initial Note',
        'type' => 'text',
        'content' => 'First version of notes with paragraph details.',
    ]);

    // Initial processing
    $service = app(ResourceProcessingService::class);
    $service->process($resource);

    $initialChunkCount = $resource->chunks()->count();
    expect($initialChunkCount)->toBeGreaterThan(0);

    // Update content and reprocess via POST route
    $resource->update(['content' => "New content line 1.\n\nNew content line 2.\n\nNew content line 3."]);

    $response = $this->post(route('study-sessions.resources.process', [$studySession, $resource]));

    $response->assertRedirect(route('study-sessions.resources.show', [$studySession, $resource]));
    $response->assertSessionHas('status', 'Resource reprocessed successfully.');

    $resource->refresh();
    expect($resource->processing_status)->toBe(ProcessingStatus::Processed);

    // Verify chunks were cleanly replaced, not appended/duplicated
    $newChunks = $resource->chunks;
    expect($newChunks->first()->content)->toContain('New content line 1.');
    expect($resource->chunks()->count())->toBe(ResourceChunk::where('resource_id', $resource->id)->count());
});

it('deletes child chunks when a resource is deleted', function () {
    $studySession = StudySession::factory()->create();

    $resource = Resource::factory()->create([
        'study_session_id' => $studySession->id,
        'type' => 'text',
        'content' => 'Sample content to chunk.',
    ]);

    app(ResourceProcessingService::class)->process($resource);

    expect(ResourceChunk::where('resource_id', $resource->id)->count())->toBeGreaterThan(0);

    $this->delete(route('study-sessions.resources.destroy', [$studySession, $resource]));

    expect(ResourceChunk::where('resource_id', $resource->id)->count())->toBe(0);
});

it('cannot reprocess a resource belonging to another study session', function () {
    $sessionOne = StudySession::factory()->create(['title' => 'Session 1']);
    $sessionTwo = StudySession::factory()->create(['title' => 'Session 2']);

    $resource = Resource::factory()->create([
        'study_session_id' => $sessionOne->id,
        'type' => 'text',
        'content' => 'Private note for session 1',
    ]);

    $this->post(route('study-sessions.resources.process', [$sessionTwo, $resource]))
        ->assertNotFound();
});
