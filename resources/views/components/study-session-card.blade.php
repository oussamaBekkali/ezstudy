@props(['studySession'])

<article class="min-w-0 rounded-lg border border-border bg-surface p-5 transition-shadow hover:shadow-sm sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="inline-flex max-w-full rounded-md bg-progress px-3 py-1 text-xs font-semibold text-brand">{{ $studySession->topic }}</p>
            <h3 class="mt-3 break-words text-lg font-semibold leading-snug">
                <a href="{{ route('study-sessions.show', $studySession) }}" class="rounded-sm hover:text-brand focus-visible:outline-offset-4">{{ $studySession->title }}</a>
            </h3>
            @if ($studySession->description)
                <p class="mt-2 line-clamp-2 whitespace-pre-line text-sm leading-6 text-muted">{{ $studySession->description }}</p>
            @endif
        </div>
        <span class="shrink-0 text-xs text-muted">{{ $studySession->created_at->format('M j, Y') }}</span>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-border pt-4">
        <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-sm font-semibold text-brand transition-colors hover:bg-progress focus-visible:outline-offset-4">Open</a>
        <a href="{{ route('study-sessions.edit', $studySession) }}" class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">Edit</a>
        <x-delete-study-session-button :study-session="$studySession" />
    </div>
</article>