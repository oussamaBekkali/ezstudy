<x-app-layout title="Edit study session">
    <section class="mx-auto max-w-2xl" aria-labelledby="edit-heading">
        <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            Back to session
        </a>
        <div class="mt-6">
            <p class="text-sm font-semibold text-brand">Update your learning space</p>
            <h1 id="edit-heading" class="mt-2 text-3xl font-semibold leading-tight sm:text-4xl">Edit study session</h1>
        </div>

        <div class="mt-8 rounded-lg border border-border bg-surface p-5 sm:p-8">
            <x-study-session-form
                :study-session="$studySession"
                :action="route('study-sessions.update', $studySession)"
                :cancel-href="route('study-sessions.show', $studySession)"
                method="PUT"
                submit-label="Save changes" />
        </div>
    </section>
</x-app-layout>