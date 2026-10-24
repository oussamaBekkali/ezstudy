<x-app-layout title="Create a study session">
    <section class="mx-auto max-w-2xl" aria-labelledby="create-heading">
        <a href="{{ route('study-sessions.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            Study sessions
        </a>
        <div class="mt-6">
            <p class="text-sm font-semibold text-brand">Start learning</p>
            <h1 id="create-heading" class="mt-2 text-3xl font-semibold leading-tight sm:text-4xl">Create a study session</h1>
            <p class="mt-3 text-base leading-7 text-muted">Choose a topic and give this learning space a name.</p>
        </div>

        <div class="mt-8 rounded-lg border border-border bg-surface p-5 sm:p-8">
            <x-study-session-form
                :action="route('study-sessions.store')"
                :cancel-href="route('study-sessions.index')"
                submit-label="Create session" />
        </div>
    </section>
</x-app-layout>