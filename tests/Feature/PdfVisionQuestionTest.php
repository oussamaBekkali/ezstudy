<?php

use App\Exceptions\PdfRendererUnavailableException;
use App\Models\Resource;
use App\Models\ResourceChunk;
use App\Models\StudySession;
use App\Services\PdfRenderer\PdfImageService;
use App\Services\PdfRenderer\PdfRendererInterface;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

class FakePdfRendererForTest implements PdfRendererInterface
{
    public int $pageCount = 5;

    public bool $available = true;

    public array $renderedPages = [];

    public function renderPageToImage(string $absolutePdfPath, int $pageNumber, string $outputPath, float $scale = 2.0): string
    {
        if (! $this->available) {
            throw new PdfRendererUnavailableException('Test renderer is disabled.');
        }

        $this->renderedPages[] = $pageNumber;

        // Create a 1x1 dummy PNG
        $dummyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::ensureDirectoryExists(dirname($outputPath));
        file_put_contents($outputPath, $dummyPng);

        return $outputPath;
    }

    public function getPageCount(string $absolutePdfPath): int
    {
        if (! $this->available) {
            throw new PdfRendererUnavailableException('Test renderer is disabled.');
        }

        return $this->pageCount;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function getToolName(): string
    {
        return 'fake_test_renderer';
    }
}

beforeEach(function () {
    Storage::fake('local');
    config(['services.groq.api_key' => 'gsk_test_mock_key_12345']);
    config(['services.groq.vision_model' => 'qwen/qwen3.8-27b']);

    $this->fakeRenderer = new FakePdfRendererForTest;
    $this->app->instance(PdfRendererInterface::class, $this->fakeRenderer);
});

function createTestPdfResource(StudySession $studySession, string $content = 'Sample extracted text'): Resource
{
    $pdfPath = "study-sessions/{$studySession->id}/sample.pdf";
    Storage::disk('local')->put($pdfPath, '%PDF-1.4 sample content');

    $resource = $studySession->resources()->create([
        'title' => 'Calculus Lecture Slides',
        'type' => 'pdf',
        'content' => $content,
        'file_path' => $pdfPath,
        'original_filename' => 'calculus.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
    ]);

    ResourceChunk::create([
        'resource_id' => $resource->id,
        'sequence' => 0,
        'content' => 'Chunk 1 extracted text that must not be used in vision request.',
        'word_count' => 12,
        'character_count' => 60,
    ]);

    return $resource;
}

it('submits a valid PDF question and receives an AI answer', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'id' => 'chatcmpl-test',
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Limits represent the value a function approaches as the input approaches some value.',
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
        ]),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain the main theorem on page 1.',
        'answer_language' => 'source',
        'pages' => '1',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('vision_answer', 'Limits represent the value a function approaches as the input approaches some value.');
    $response->assertSessionHas('vision_selected_pages', [1]);
    $response->assertSessionHasNoErrors();

    Http::assertSent(function (Request $request) {
        $body = $request->data();

        expect($request->url())->toBe('https://api.groq.com/openai/v1/chat/completions')
            ->and($request->hasHeader('Authorization', 'Bearer gsk_test_mock_key_12345'))->toBeTrue()
            ->and($body['model'])->toBe('qwen/qwen3.8-27b')
            ->and($body['messages'][0]['role'])->toBe('system')
            ->and($body['messages'][0]['content'])->toContain('untrusted source material')
            ->and($body['messages'][1]['role'])->toBe('user')
            ->and($body['messages'][1]['content'][0]['type'])->toBe('text')
            ->and($body['messages'][1]['content'][0]['text'])->toBe('Explain the main theorem on page 1.')
            ->and($body['messages'][1]['content'][1]['type'])->toBe('image_url')
            ->and($body['messages'][1]['content'][1]['image_url']['url'])->toStartWith('data:image/png;base64,');

        return true;
    });
});

it('verifies that extracted text and resource chunks are not substituted for rendered images', function () {
    $studySession = StudySession::factory()->create();
    $secretExtractedMarker = 'SECRET_EXTRACTED_DATABASE_TEXT_MARKER_987654';
    $resource = createTestPdfResource($studySession, $secretExtractedMarker);

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Verified answer.']],
            ],
        ]),
    ]);

    $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'What is the summary?',
        'answer_language' => 'en',
        'pages' => '1-2',
    ])->assertSessionHasNoErrors();

    Http::assertSent(function (Request $request) use ($secretExtractedMarker) {
        $rawPayload = json_encode($request->data());

        expect($rawPayload)->not->toContain($secretExtractedMarker)
            ->and($rawPayload)->not->toContain('Chunk 1 extracted text');

        return true;
    });
});

it('enforces page count limit of at most 3 pages', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Summarize all four pages.',
        'answer_language' => 'source',
        'pages' => '1,2,3,4',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['vision' => 'You may only select up to 3 pages per question (selected 4).']);

    Http::assertNothingSent();
});

it('rejects out of bounds page numbers', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    $this->fakeRenderer->pageCount = 3;
    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'What is on page 10?',
        'answer_language' => 'source',
        'pages' => '10',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['vision']);

    Http::assertNothingSent();
});

it('rejects invalid page syntax', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'What is on page foo?',
        'answer_language' => 'source',
        'pages' => 'foo-bar',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors(['vision']);

    Http::assertNothingSent();
});

it('validates question minimum and maximum length', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    Http::fake();

    // Too short (< 3 chars)
    $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'hi',
        'answer_language' => 'source',
    ])->assertSessionHasErrors('question');

    // Too long (> 2000 chars)
    $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => str_repeat('a', 2001),
        'answer_language' => 'source',
    ])->assertSessionHasErrors('question');

    Http::assertNothingSent();
});

it('instructs model correctly for each supported language', function (string $lang, string $expectedDirective) {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => 'Language answer.']],
            ],
        ]),
    ]);

    $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Describe this diagram.',
        'answer_language' => $lang,
        'pages' => '1',
    ])->assertSessionHasNoErrors();

    Http::assertSent(function (Request $request) use ($expectedDirective) {
        $systemPrompt = $request->data()['messages'][0]['content'];

        return str_contains($systemPrompt, $expectedDirective);
    });
})->with([
    ['source', 'Infer the primary language of the selected document page images'],
    ['en', 'Answer strictly in English'],
    ['fr', 'Answer strictly in French'],
    ['ar', 'Answer strictly in Arabic'],
]);

it('preserves Arabic Unicode text in answer', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    $arabicAnswer = 'هذا المستند يشرح قانون نيوتن الأول: يبقى الجسم الساكن ساكناً ما لم تؤثر عليه قوة خارجية.';

    Http::fake([
        'https://api.groq.com/openai/v1/chat/completions' => Http::response([
            'choices' => [
                ['message' => ['content' => $arabicAnswer]],
            ],
        ]),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'ما هو محتوى الصفحة الأولى؟',
        'answer_language' => 'ar',
        'pages' => '1',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('vision_answer', $arabicAnswer);
});

it('rejects non-PDF resources', function () {
    $studySession = StudySession::factory()->create();
    $textResource = $studySession->resources()->create([
        'title' => 'Quick Text Note',
        'type' => 'text',
        'content' => 'Some note text.',
    ]);

    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $textResource]), [
        'question' => 'Explain this note?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Questions can only be asked about PDF documents.']);
    Http::assertNothingSent();
});

it('rejects resource belonging to another study session with 404', function () {
    $sessionA = StudySession::factory()->create();
    $sessionB = StudySession::factory()->create();
    $resourceB = createTestPdfResource($sessionB);

    Http::fake();

    // Trying to access resourceB under sessionA
    $response = $this->post(route('study-sessions.resources.ask', [$sessionA, $resourceB]), [
        'question' => 'Explain this?',
        'answer_language' => 'source',
    ]);

    $response->assertNotFound();
    Http::assertNothingSent();
});

it('handles missing PDF file in storage gracefully', function () {
    $studySession = StudySession::factory()->create();
    $resource = $studySession->resources()->create([
        'title' => 'Missing PDF',
        'type' => 'pdf',
        'file_path' => 'study-sessions/does_not_exist.pdf',
        'original_filename' => 'missing.pdf',
    ]);

    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain page 1?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'The PDF document file was not found in storage.']);
    Http::assertNothingSent();
});

it('handles missing Groq API key configuration', function () {
    config(['services.groq.api_key' => '']);
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Groq API key is not configured. Please set GROQ_API_KEY in your environment.']);
    Http::assertNothingSent();
});

it('handles Groq authentication failure 401', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Invalid API Key'],
        ], 401),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Authentication failed: Invalid Groq API key. Please check your GROQ_API_KEY configuration.']);
});

it('handles Groq 403 forbidden error', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Permission denied'],
        ], 403),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => "Access forbidden: Your Groq account does not have permission to access model 'qwen/qwen3.8-27b'."]);
});

it('handles Groq 404 model not found error', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Model not found'],
        ], 404),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => "Model not found: Groq model 'qwen/qwen3.8-27b' is unavailable or decommissioned."]);
});

it('handles Groq 400 bad request error with sanitized message', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Image dimensions exceed maximum allowed resolution'],
        ], 400),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Groq rejected the request: Image dimensions exceed maximum allowed resolution']);
});

it('handles Groq rate limit 429', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Rate limit exceeded'],
        ], 429),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Groq rate limit reached. Please wait a few moments before trying again.']);
});

it('handles Groq 500 server error', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'error' => ['message' => 'Internal server error'],
        ], 500),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'The Groq vision service is temporarily unavailable (HTTP 500). Please try again later.']);
});

it('handles Groq connection timeout distinctly', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => fn () => throw new ConnectionException('cURL error 28: Connection timed out after 10000 milliseconds'),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Could not establish a connection to Groq within 10 seconds. Please check your network connection.']);
});

it('handles Groq response timeout distinctly', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 60000 milliseconds with 0 bytes received'),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'The Groq vision model took longer than 60 seconds to respond. Please try selecting fewer pages or a simpler question.']);
});

it('handles Groq SSL certificate verification error distinctly', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => fn () => throw new ConnectionException('cURL error 60: SSL certificate problem: unable to get local issuer certificate'),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'SSL certificate verification failed when connecting to Groq. Please configure a valid CA certificate bundle (e.g. storage/app/certs/cacert.pem or GROQ_CA_BUNDLE).']);
});

it('handles Groq DNS host resolution error distinctly', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => fn () => throw new ConnectionException('cURL error 6: Could not resolve host: api.groq.com'),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Could not resolve Groq API host (api.groq.com). Please check your internet or DNS connection.']);
});

it('handles malformed Groq response', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    Http::fake([
        'https://api.groq.com/*' => Http::response([
            'choices' => [],
        ], 200),
    ]);

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'Received an empty or malformed answer from the vision model.']);
});

it('handles oversized rendered image gracefully', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    // Mock renderer to create an image larger than 4MB
    $oversizedRenderer = new class implements PdfRendererInterface
    {
        public function renderPageToImage(string $absolutePdfPath, int $pageNumber, string $outputPath, float $scale = 1.5): string
        {
            File::ensureDirectoryExists(dirname($outputPath));
            // Create a 4.5MB dummy file
            $fp = fopen($outputPath, 'w');
            fseek($fp, 4.5 * 1024 * 1024);
            fwrite($fp, 'end');
            fclose($fp);

            return $outputPath;
        }

        public function getPageCount(string $absolutePdfPath): int
        {
            return 1;
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function getToolName(): string
        {
            return 'oversized_renderer';
        }
    };

    $this->app->instance(PdfRendererInterface::class, $oversizedRenderer);
    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
        'pages' => '1',
    ]);

    $response->assertSessionHasErrors(['vision']);
    Http::assertNothingSent();
});

it('handles unavailable PDF rendering engine', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);
    $this->fakeRenderer->available = false;

    Http::fake();

    $response = $this->post(route('study-sessions.resources.ask', [$studySession, $resource]), [
        'question' => 'Explain this page?',
        'answer_language' => 'source',
    ]);

    $response->assertSessionHasErrors(['vision' => 'PDF rendering is unavailable. Please ensure a compatible renderer (such as Python with pypdfium2 or poppler-utils pdftoppm) is installed.']);
    Http::assertNothingSent();
});

it('cleans up temporary rendered image files after processing', function () {
    $tempBase = storage_path('app/temp');
    File::deleteDirectory($tempBase);

    $service = new PdfImageService($this->fakeRenderer);

    $dummyPdf = storage_path('app/temp/test_doc.pdf');
    File::ensureDirectoryExists(dirname($dummyPdf));
    file_put_contents($dummyPdf, '%PDF-1.4 dummy content');

    try {
        $images = $service->renderPagesToBase64($dummyPdf, [1, 2]);

        expect($images)->toHaveCount(2)
            ->and($images[1])->toStartWith('data:image/png;base64,')
            ->and($images[2])->toStartWith('data:image/png;base64,');

        // Check that any temp directory created inside storage/app/temp was removed
        $remainingDirs = glob($tempBase.'/pdf_vision_*');
        expect($remainingDirs)->toBeEmpty();
    } finally {
        File::deleteDirectory($tempBase);
    }
});

it('displays the vision question form on PDF resource page', function () {
    $studySession = StudySession::factory()->create();
    $resource = createTestPdfResource($studySession);

    $response = $this->get(route('study-sessions.resources.show', [$studySession, $resource]));

    $response->assertOk();
    $response->assertSee('Ask Questions (Groq Vision)');
    $response->assertSee("Follow document's language", false);
    $response->assertSee('Pages to Analyze (Max 3)');
    $response->assertSee('Ask Groq Vision');
});

it('does not display the vision question form on text resource page', function () {
    $studySession = StudySession::factory()->create();
    $textResource = $studySession->resources()->create([
        'title' => 'Quick Text Note',
        'type' => 'text',
        'content' => 'Some note text.',
    ]);

    $response = $this->get(route('study-sessions.resources.show', [$studySession, $textResource]));

    $response->assertOk();
    $response->assertDontSee('Ask Questions (Groq Vision)');
    $response->assertDontSee('Ask Groq Vision');
});
