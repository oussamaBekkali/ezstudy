<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResourceRequest;
use App\Models\Resource;
use App\Models\StudySession;
use App\Services\ResourceProcessingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceController extends Controller
{
    public function __construct(
        protected ResourceProcessingService $processingService
    ) {}

    /**
     * Show the form for creating a new resource for a study session.
     */
    public function create(StudySession $studySession): View
    {
        return view('resources.create', [
            'studySession' => $studySession,
        ]);
    }

    /**
     * Store a newly created resource in storage and trigger processing.
     */
    public function store(StoreResourceRequest $request, StudySession $studySession): RedirectResponse
    {
        $validated = $request->validated();
        $type = $validated['type'];

        if ($type === 'text') {
            $resource = $studySession->resources()->create([
                'title' => $validated['title'],
                'type' => 'text',
                'content' => $validated['content'],
            ]);

            $this->processingService->process($resource);

            return to_route('study-sessions.show', $studySession)
                ->with('status', 'Text note added.');
        }

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $storedPath = $file->store("study-sessions/{$studySession->id}", 'local');

        try {
            $content = null;

            if ($type === 'txt') {
                $rawContent = file_get_contents($file->getRealPath());
                if ($rawContent !== false) {
                    $content = mb_check_encoding($rawContent, 'UTF-8')
                        ? $rawContent
                        : mb_convert_encoding($rawContent, 'UTF-8', 'auto');
                }
            }

            $resource = $studySession->resources()->create([
                'title' => $validated['title'],
                'type' => $type,
                'content' => $content,
                'file_path' => $storedPath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);

            $this->processingService->process($resource);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw $e;
        }

        $label = $type === 'pdf' ? 'PDF document' : 'Text file';

        return to_route('study-sessions.show', $studySession)
            ->with('status', "{$label} uploaded.");
    }

    /**
     * Display the specified resource.
     */
    public function show(StudySession $studySession, Resource $resource): View
    {
        abort_unless($resource->study_session_id === $studySession->id, 404);

        $resource->load(['chunks' => fn ($query) => $query->orderBy('sequence')]);

        return view('resources.show', [
            'studySession' => $studySession,
            'resource' => $resource,
        ]);
    }

    /**
     * Reprocess an existing resource.
     */
    public function process(StudySession $studySession, Resource $resource): RedirectResponse
    {
        abort_unless($resource->study_session_id === $studySession->id, 404);

        $this->processingService->process($resource);

        $message = $resource->isProcessed()
            ? 'Resource reprocessed successfully.'
            : 'Resource processing encountered an issue.';

        return to_route('study-sessions.resources.show', [$studySession, $resource])
            ->with('status', $message);
    }

    /**
     * Download the uploaded resource file.
     */
    public function download(StudySession $studySession, Resource $resource): StreamedResponse
    {
        abort_unless($resource->study_session_id === $studySession->id, 404);
        abort_unless($resource->file_path && Storage::disk('local')->exists($resource->file_path), 404);

        $downloadFilename = $resource->original_filename ?: basename($resource->file_path);

        return Storage::disk('local')->download($resource->file_path, $downloadFilename);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudySession $studySession, Resource $resource): RedirectResponse
    {
        abort_unless($resource->study_session_id === $studySession->id, 404);

        $resource->delete();

        return to_route('study-sessions.show', $studySession)
            ->with('status', 'Resource deleted.');
    }
}
