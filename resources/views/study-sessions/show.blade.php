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
    </article>
</x-app-layout>