<x-app-layout title="{{ $resource->title }}">
    <article class="mx-auto max-w-3xl" aria-labelledby="resource-heading">
        <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            Back to {{ $studySession->title }}
        </a>

        <div class="mt-6 rounded-lg border border-border bg-surface p-5 sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md px-3 py-1 text-xs font-semibold {{ $resource->badgeClasses() }}">
                    {{ $resource->typeLabel() }}
                </span>
                <span class="inline-flex rounded-md bg-progress px-3 py-1 text-xs font-semibold text-brand">
                    {{ $studySession->topic }}
                </span>
            </div>

            <h1 id="resource-heading" class="mt-4 break-words text-3xl font-semibold leading-tight sm:text-4xl">
                {{ $resource->title }}
            </h1>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                <span>Added {{ $resource->created_at->format('M j, Y \a\t g:i A') }}</span>
                @if ($resource->isFile())
                    @if ($resource->original_filename)
                        <span>• File: {{ $resource->original_filename }}</span>
                    @endif
                    @if ($resource->humanFileSize())
                        <span>• Size: {{ $resource->humanFileSize() }}</span>
                    @endif
                @endif
            </div>

            @if ($resource->isText() || $resource->isTxt())
                <div class="mt-8">
                    <h2 class="text-sm font-semibold text-ink">Resource content</h2>
                    <div class="mt-3 rounded-lg border border-border bg-page p-5 sm:p-6">
                        @if ($resource->content)
                            <div class="whitespace-pre-wrap break-words font-sans text-base leading-7 text-ink">
                                {{ $resource->content }}
                            </div>
                        @else
                            <p class="text-sm text-muted">No content available for this resource.</p>
                        @endif
                    </div>
                </div>
            @elseif ($resource->isPdf())
                <div class="mt-8 rounded-lg border border-border bg-page p-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-coral/10 text-coral" aria-hidden="true">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                                <polyline points="10 9 9 9 8 9" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="break-words text-base font-semibold text-ink">{{ $resource->original_filename }}</h2>
                            <p class="mt-1 text-sm text-muted">
                                PDF Document • {{ $resource->humanFileSize() ?? 'Original file' }}
                            </p>
                            <p class="mt-3 text-xs leading-5 text-muted">
                                Stored securely in private storage. PDF text extraction is reserved for future AI processing.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-border pt-6">
                @if ($resource->isFile())
                    <a href="{{ route('study-sessions.resources.download', [$studySession, $resource]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        Download file
                    </a>
                @endif
                <x-delete-resource-button :study-session="$studySession" :resource="$resource" />
            </div>
        </div>
    </article>
</x-app-layout>
