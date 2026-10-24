<?php

use App\Models\Resource;
use App\Models\StudySession;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

it('creates a resource as text notes', function () {
    $studySession = StudySession::factory()->create();

    $response = $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Calculus Chapter 1 summary',
        'type' => 'text',
        'content' => 'Limits and continuity are foundational to differential calculus.',
    ]);

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $response->assertSessionHas('status', 'Text note added.');

    $this->assertDatabaseHas('resources', [
        'study_session_id' => $studySession->id,
        'title' => 'Calculus Chapter 1 summary',
        'type' => 'text',
        'content' => 'Limits and continuity are foundational to differential calculus.',
        'file_path' => null,
    ]);
});

it('uploads a valid PDF file', function () {
    $studySession = StudySession::factory()->create();
    $pdfFile = UploadedFile::fake()->create('biology_lecture.pdf', 250, 'application/pdf');

    $response = $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Biology Lecture Notes',
        'type' => 'pdf',
        'file' => $pdfFile,
    ]);

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $response->assertSessionHas('status', 'PDF document uploaded.');

    $resource = Resource::query()->firstOrFail();

    expect($resource->title)->toBe('Biology Lecture Notes')
        ->and($resource->type)->toBe('pdf')
        ->and($resource->original_filename)->toBe('biology_lecture.pdf')
        ->and($resource->file_path)->not->toBeNull();

    Storage::disk('local')->assertExists($resource->file_path);
});

it('uploads a valid TXT file and stores its content', function () {
    $studySession = StudySession::factory()->create();
    $txtContent = "1. First law of thermodynamics\n2. Second law of thermodynamics";
    $txtFile = UploadedFile::fake()->createWithContent('thermodynamics.txt', $txtContent);

    $response = $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Physics Laws',
        'type' => 'txt',
        'file' => $txtFile,
    ]);

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $response->assertSessionHas('status', 'Text file uploaded.');

    $resource = Resource::query()->firstOrFail();

    expect($resource->title)->toBe('Physics Laws')
        ->and($resource->type)->toBe('txt')
        ->and($resource->original_filename)->toBe('thermodynamics.txt')
        ->and($resource->content)->toBe($txtContent);

    Storage::disk('local')->assertExists($resource->file_path);
});

it('rejects invalid file types', function () {
    $studySession = StudySession::factory()->create();
    $imageFile = UploadedFile::fake()->create('diagram.png', 50, 'image/png');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Diagram Image',
        'type' => 'pdf',
        'file' => $imageFile,
    ])->assertSessionHasErrors('file');

    $executableFile = UploadedFile::fake()->create('program.exe', 100, 'application/octet-stream');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Exec File',
        'type' => 'txt',
        'file' => $executableFile,
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('resources', 0);
});

it('rejects oversized files exceeding 10MB', function () {
    $studySession = StudySession::factory()->create();
    $oversizedFile = UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Huge PDF',
        'type' => 'pdf',
        'file' => $oversizedFile,
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('resources', 0);
});

it('validates required fields and maximum lengths', function () {
    $studySession = StudySession::factory()->create();

    // Missing title and type
    $this->post(route('study-sessions.resources.store', $studySession), [])
        ->assertSessionHasErrors(['title', 'type']);

    // Text type missing content
    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Note without content',
        'type' => 'text',
        'content' => '',
    ])->assertSessionHasErrors('content');

    // PDF type missing file
    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'PDF without file',
        'type' => 'pdf',
    ])->assertSessionHasErrors('file');

    // Oversized title and content length
    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => str_repeat('a', 121),
        'type' => 'text',
        'content' => str_repeat('b', 60001),
    ])->assertSessionHasErrors(['title', 'content']);

    $this->assertDatabaseCount('resources', 0);
});

it('displays resources on the session detail page', function () {
    $studySession = StudySession::factory()->create(['title' => 'Machine Learning Intro']);

    Resource::factory()->create([
        'study_session_id' => $studySession->id,
        'title' => 'Gradient Descent Notes',
        'type' => 'text',
        'content' => 'Gradient descent minimizes the cost function iteratively.',
    ]);

    Resource::factory()->pdf()->create([
        'study_session_id' => $studySession->id,
        'title' => 'Neural Networks Slides',
    ]);

    $this->get(route('study-sessions.show', $studySession))
        ->assertOk()
        ->assertSee('Resources')
        ->assertSee('Gradient Descent Notes')
        ->assertSee('Neural Networks Slides')
        ->assertSee('Notes')
        ->assertSee('PDF');
});

it('shows empty state on session detail page when no resources exist', function () {
    $studySession = StudySession::factory()->create();

    $this->get(route('study-sessions.show', $studySession))
        ->assertOk()
        ->assertSee('No resources yet')
        ->assertSee('Add text notes or upload study materials');
});

it('displays resource details correctly on the resource show page', function () {
    $studySession = StudySession::factory()->create(['title' => 'European History']);

    $resource = Resource::factory()->create([
        'study_session_id' => $studySession->id,
        'title' => 'Treaty of Versailles Summary',
        'type' => 'text',
        'content' => 'The treaty was signed on June 28, 1919.',
    ]);

    $this->get(route('study-sessions.resources.show', [$studySession, $resource]))
        ->assertOk()
        ->assertSee('Treaty of Versailles Summary')
        ->assertSee('Notes')
        ->assertSee('The treaty was signed on June 28, 1919.')
        ->assertSee('Back to European History');
});

it('downloads uploaded files through the authorized route', function () {
    $studySession = StudySession::factory()->create();
    $pdfFile = UploadedFile::fake()->create('syllabus.pdf', 100, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Course Syllabus',
        'type' => 'pdf',
        'file' => $pdfFile,
    ]);

    $resource = Resource::query()->firstOrFail();

    $response = $this->get(route('study-sessions.resources.download', [$studySession, $resource]));

    $response->assertOk();
    $response->assertDownload('syllabus.pdf');
});

it('cannot access, download, or delete a resource belonging to another session', function () {
    $sessionOne = StudySession::factory()->create(['title' => 'Session 1']);
    $sessionTwo = StudySession::factory()->create(['title' => 'Session 2']);

    $pdfFile = UploadedFile::fake()->create('private_notes.pdf', 50, 'application/pdf');
    $this->post(route('study-sessions.resources.store', $sessionOne), [
        'title' => 'Private Session 1 Document',
        'type' => 'pdf',
        'file' => $pdfFile,
    ]);

    $resourceOne = Resource::query()->firstOrFail();

    // Access show route under sessionTwo -> 404
    $this->get(route('study-sessions.resources.show', [$sessionTwo, $resourceOne]))
        ->assertNotFound();

    // Access download route under sessionTwo -> 404
    $this->get(route('study-sessions.resources.download', [$sessionTwo, $resourceOne]))
        ->assertNotFound();

    // Attempt delete route under sessionTwo -> 404
    $this->delete(route('study-sessions.resources.destroy', [$sessionTwo, $resourceOne]))
        ->assertNotFound();

    // File and resource should remain untouched
    $this->assertDatabaseHas('resources', ['id' => $resourceOne->id]);
    Storage::disk('local')->assertExists($resourceOne->file_path);
});

it('deletes a resource and removes its stored file from storage', function () {
    $studySession = StudySession::factory()->create();
    $file = UploadedFile::fake()->create('lab_report.pdf', 150, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Lab Report',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();
    $filePath = $resource->file_path;

    Storage::disk('local')->assertExists($filePath);

    $response = $this->delete(route('study-sessions.resources.destroy', [$studySession, $resource]));

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $response->assertSessionHas('status', 'Resource deleted.');

    $this->assertDatabaseMissing('resources', ['id' => $resource->id]);
    Storage::disk('local')->assertMissing($filePath);
});

it('deletes child resource files when a study session is deleted', function () {
    $studySession = StudySession::factory()->create();
    $file = UploadedFile::fake()->create('exam_prep.pdf', 120, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Exam Prep',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $resource = Resource::query()->firstOrFail();
    $filePath = $resource->file_path;

    Storage::disk('local')->assertExists($filePath);

    // Deleting the study session should cascade and clean up resource files
    $this->delete(route('study-sessions.destroy', $studySession));

    $this->assertDatabaseMissing('study_sessions', ['id' => $studySession->id]);
    $this->assertDatabaseMissing('resources', ['id' => $resource->id]);
    Storage::disk('local')->assertMissing($filePath);
});

it('renders user provided text as escaped HTML', function () {
    $studySession = StudySession::factory()->create();

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => '<script>alert("hack")</script>',
        'type' => 'text',
        'content' => '<strong>Unsafe content</strong>',
    ]);

    $resource = Resource::query()->firstOrFail();

    $this->get(route('study-sessions.resources.show', [$studySession, $resource]))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(&quot;hack&quot;)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert("hack")</script>', false)
        ->assertSee('&lt;strong&gt;Unsafe content&lt;/strong&gt;', false)
        ->assertDontSee('<strong>Unsafe content</strong>', false);
});

it('preserves form input when validation fails', function () {
    $studySession = StudySession::factory()->create();

    $this->from(route('study-sessions.resources.create', $studySession))
        ->followingRedirects()
        ->post(route('study-sessions.resources.store', $studySession), [
            'title' => 'My Pending Note',
            'type' => 'text',
            'content' => '', // missing required content
        ])
        ->assertOk()
        ->assertSee('Please enter the content for your text note.')
        ->assertSee('value="My Pending Note"', false);

    $this->assertDatabaseCount('resources', 0);
});

it('returns 404 when downloading a text note resource with no file', function () {
    $studySession = StudySession::factory()->create();
    $resource = Resource::factory()->create([
        'study_session_id' => $studySession->id,
        'type' => 'text',
        'file_path' => null,
    ]);

    $this->get(route('study-sessions.resources.download', [$studySession, $resource]))
        ->assertNotFound();
});

it('returns 404 when downloading a resource whose file is missing from disk', function () {
    $studySession = StudySession::factory()->create();
    $resource = Resource::factory()->pdf('study-sessions/1/nonexistent.pdf')->create([
        'study_session_id' => $studySession->id,
    ]);

    $this->get(route('study-sessions.resources.download', [$studySession, $resource]))
        ->assertNotFound();
});

it('infers resource type from uploaded file when type is omitted or set to file', function () {
    $studySession = StudySession::factory()->create();
    $pdf = UploadedFile::fake()->create('lecture.pdf', 80, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Inferred PDF',
        'file' => $pdf,
    ])->assertRedirect(route('study-sessions.show', $studySession));

    $resource = Resource::query()->latest('id')->firstOrFail();
    expect($resource->type)->toBe('pdf');
});

it('confirms private files cannot be accessed via a public storage route', function () {
    $studySession = StudySession::factory()->create();
    $pdf = UploadedFile::fake()->create('secret.pdf', 50, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Secret Doc',
        'type' => 'pdf',
        'file' => $pdf,
    ]);

    $resource = Resource::query()->firstOrFail();

    // With serve disabled on the private local disk, the public route returns 404
    $this->get('/storage/'.$resource->file_path)
        ->assertNotFound();
});

it('rejects a fake PDF file whose content does not have a PDF header', function () {
    $studySession = StudySession::factory()->create();
    $fakePdf = UploadedFile::fake()->createWithContent('spoofed.pdf', 'This is plain text pretending to be a PDF.');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Spoofed PDF',
        'type' => 'pdf',
        'file' => $fakePdf,
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('resources', 0);
});

it('rejects a text file containing binary null bytes', function () {
    $studySession = StudySession::factory()->create();
    $binaryFile = UploadedFile::fake()->createWithContent('binary.txt', "Valid prefix\0binary\x00data");

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Binary Disguised as TXT',
        'type' => 'txt',
        'file' => $binaryFile,
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('resources', 0);
});

it('deletes the entire session storage directory when a study session is deleted', function () {
    $studySession = StudySession::factory()->create();
    $file = UploadedFile::fake()->create('lecture.pdf', 100, 'application/pdf');

    $this->post(route('study-sessions.resources.store', $studySession), [
        'title' => 'Lecture PDF',
        'type' => 'pdf',
        'file' => $file,
    ]);

    $sessionDir = "study-sessions/{$studySession->id}";
    Storage::disk('local')->assertExists($sessionDir);

    $this->delete(route('study-sessions.destroy', $studySession));

    Storage::disk('local')->assertMissing($sessionDir);
});
