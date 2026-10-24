<x-app-layout title="Dashboard">
    <section class="flex flex-col gap-6 border-b border-border pb-8 sm:pb-10 lg:flex-row lg:items-end lg:justify-between" aria-labelledby="welcome-heading">
        <div class="max-w-2xl">
            <p class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-brand">
                <span class="size-2 rounded-full bg-marigold" aria-hidden="true"></span>
                Your learning space
            </p>
            <h1 id="welcome-heading" class="text-3xl font-semibold leading-tight sm:text-4xl">Welcome to EzStudy</h1>
            <p class="mt-3 max-w-xl text-base leading-7 text-muted">Make progress one small step at a time. Bring a topic you care about and start learning at your own pace.</p>
        </div>

        <a href="{{ route('study-sessions.create') }}" class="inline-flex min-h-12 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-brand px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4 sm:w-auto">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
            </svg>
            Create Study Session
        </a>
    </section>

    <div class="mt-8 grid gap-8 xl:grid-cols-[minmax(0,1.4fr)_minmax(280px,0.8fr)] xl:gap-10">
        <section aria-labelledby="sessions-heading">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="sessions-heading" class="text-xl font-semibold">Study sessions</h2>
                    <p class="mt-1 text-sm text-muted">Your topics and learning paths, all in one place.</p>
                </div>
            </div>

            @if ($studySessions->isNotEmpty())
                <div class="mt-5 grid gap-4">
                    @foreach ($studySessions as $studySession)
                        <x-study-session-card :study-session="$studySession" />
                    @endforeach
                </div>
                <a href="{{ route('study-sessions.index') }}" class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-brand transition-colors hover:bg-progress focus-visible:outline-offset-4">
                    View all study sessions
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>
            @else
                <div class="mt-5 rounded-lg border border-border bg-surface p-5 sm:p-7">
                    <x-empty-state
                        title="Your first study session starts here"
                        description="Choose a topic or bring a study resource. Your learning path will live here once you create a session."
                        action-label="Create Study Session"
                        action-href="{{ route('study-sessions.create') }}" />
                </div>
            @endif
        </section>

        <div class="space-y-8">
            <section aria-labelledby="progress-heading">
                <h2 id="progress-heading" class="text-xl font-semibold">Learning progress</h2>
                <div class="mt-5 rounded-lg border border-border bg-surface p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-lg bg-marigold/30 text-ink" aria-hidden="true">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 19.5h16" />
                                <path d="M6.5 16V11" />
                                <path d="M12 16V6.5" />
                                <path d="M17.5 16V9" />
                            </svg>
                        </span>
                        <h3 class="text-base font-semibold">Your progress starts with a lesson</h3>
                    </div>
                    <p class="mt-4 text-sm leading-6 text-muted">Progress will appear after you complete your first lesson. There are no stats to show yet.</p>
                </div>
            </section>

            <section aria-labelledby="activity-heading">
                <h2 id="activity-heading" class="text-xl font-semibold">Recent activity</h2>
                <div class="mt-5 rounded-lg border border-border bg-surface p-5 sm:p-6">
                    <x-empty-state
                        title="No recent activity yet"
                        description="Your completed lessons and new milestones will show up here."
                        icon="activity" />
                </div>
            </section>
        </div>
    </div>
</x-app-layout>