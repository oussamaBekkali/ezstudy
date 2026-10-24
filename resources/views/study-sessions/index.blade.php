<x-app-layout title="Study sessions">
    <section aria-labelledby="sessions-heading">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-brand">Your learning library</p>
                <h1 id="sessions-heading" class="mt-2 text-3xl font-semibold leading-tight sm:text-4xl">Study sessions</h1>
                <p class="mt-3 text-base leading-7 text-muted">Pick up where you left off or start a new topic.</p>
            </div>
            <a href="{{ route('study-sessions.create') }}" class="inline-flex min-h-12 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-brand px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4 sm:w-auto">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Create Study Session
            </a>
        </div>

        @if ($studySessions->isNotEmpty())
            <div class="mt-8 grid gap-4 lg:grid-cols-2">
                @foreach ($studySessions as $studySession)
                    <x-study-session-card :study-session="$studySession" />
                @endforeach
            </div>
            <div class="mt-8">{{ $studySessions->links() }}</div>
        @else
            <div class="mt-8 rounded-lg border border-border bg-surface p-5 sm:p-8">
                <x-empty-state
                    title="No study sessions yet"
                    description="Create your first session to organize a topic and begin learning."
                    action-label="Create Study Session"
                    action-href="{{ route('study-sessions.create') }}" />
            </div>
        @endif
    </section>
</x-app-layout>