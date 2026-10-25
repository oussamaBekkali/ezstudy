<x-app-layout title="Study session">
    <article class="mx-auto max-w-3xl" aria-labelledby="session-heading">
        <a href="{{ route('study-sessions.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            All study sessions
        </a>

        <div class="mt-6 rounded-lg border border-border bg-surface p-5 sm:p-8">
            <p class="inline-flex rounded-md bg-progress px-3 py-1.5 text-sm font-semibold text-brand">{{ $studySession->topic }}</p>
            <h1 id="session-heading" class="mt-4 break-words text-3xl font-semibold leading-tight sm:text-4xl">{{ $studySession->title }}</h1>
            @if ($studySession->description)
                <p class="mt-4 whitespace-pre-line text-base leading-7 text-muted">{{ $studySession->description }}</p>
            @else
                <p class="mt-4 text-base leading-7 text-muted">No description added.</p>
            @endif

            <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-border pt-6">
                <a href="{{ route('study-sessions.edit', $studySession) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 5 4 4M4 20l4.5-1 10.8-10.8a2.1 2.1 0 0 0-3-3L5.5 16z" />
                    </svg>
                    Edit session
                </a>
                <x-delete-study-session-button :study-session="$studySession" />
            </div>
        </div>

        <section class="mt-10" aria-labelledby="resources-heading">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="resources-heading" class="text-xl font-semibold text-ink sm:text-2xl">
                        Resources
                        <span class="ml-2 inline-flex items-center rounded-full bg-progress px-2.5 py-0.5 text-xs font-semibold text-brand">
                            {{ $studySession->resources->count() }}
                        </span>
                    </h2>
                    <p class="mt-1 text-sm text-muted">Notes, documents, and reference materials for this session.</p>
                </div>
                <a href="{{ route('study-sessions.resources.create', $studySession) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Add resource
                </a>
            </div>

            @if ($studySession->resources->isEmpty())
                <div class="mt-5 rounded-lg border border-border bg-surface p-5 sm:p-8">
                    <x-empty-state
                        title="No resources yet"
                        description="Add text notes or upload study materials (PDF, TXT) to organize your learning."
                        action-label="Add resource"
                        action-href="{{ route('study-sessions.resources.create', $studySession) }}" />
                </div>
            @else
                <div class="mt-5 space-y-3">
                    @foreach ($studySession->resources as $resource)
                        <article class="rounded-lg border border-border bg-surface p-5 transition-shadow hover:shadow-sm">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold {{ $resource->badgeClasses() }}">
                                            {{ $resource->typeLabel() }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $resource->processing_status->badgeClasses() }}">
                                            {{ $resource->processing_status->label() }}
                                        </span>
                                        @if ($resource->isFile() && $resource->humanFileSize())
                                            <span class="text-xs text-muted">{{ $resource->humanFileSize() }}</span>
                                        @endif
                                        <span class="text-xs text-muted" title="{{ $resource->created_at->toIso8601String() }}">
                                            • {{ $resource->created_at->format('M j, Y') }}
                                        </span>
                                    </div>
                                    <h3 class="mt-2.5 break-words text-lg font-semibold leading-snug">
                                        <a href="{{ route('study-sessions.resources.show', [$studySession, $resource]) }}" class="rounded-sm hover:text-brand focus-visible:outline-offset-4">
                                            {{ $resource->title }}
                                        </a>
                                    </h3>
                                    @if ($resource->content)
                                        <p class="mt-2 line-clamp-2 whitespace-pre-line text-sm leading-6 text-muted">
                                            {{ $resource->content }}
                                        </p>
                                    @elseif ($resource->isPdf())
                                        <p class="mt-2 text-sm text-muted">
                                            {{ $resource->original_filename }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-border pt-3">
                                <a href="{{ route('study-sessions.resources.show', [$studySession, $resource]) }}" class="inline-flex min-h-9 items-center rounded-md px-3 py-1.5 text-sm font-semibold text-brand transition-colors hover:bg-progress focus-visible:outline-offset-4">
                                    View
                                </a>
                                @if ($resource->isFile())
                                    <a href="{{ route('study-sessions.resources.download', [$studySession, $resource]) }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                            <polyline points="7 10 12 15 17 10" />
                                            <line x1="12" y1="15" x2="12" y2="3" />
                                        </svg>
                                        Download
                                    </a>
                                @endif
                                <x-delete-resource-button :study-session="$studySession" :resource="$resource" />
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </article>
</x-app-layout>
