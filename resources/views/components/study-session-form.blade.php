@props([
    'action',
    'cancelHref',
    'submitLabel',
    'studySession' => null,
    'method' => 'POST',
])

<form action="{{ $action }}" method="POST" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-coral/30 bg-coral/5 p-4 text-sm text-ink" role="alert" aria-labelledby="form-error-heading">
            <h2 id="form-error-heading" class="font-semibold">Please review the highlighted fields.</h2>
            <ul class="mt-2 list-inside list-disc space-y-1 text-coral">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div>
        <label for="title" class="block text-sm font-semibold text-ink">
            Session title <span class="text-coral" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        </label>
        <input
            id="title"
            name="title"
            type="text"
            value="{{ old('title', $studySession?->title) }}"
            required
            maxlength="120"
            autocomplete="off"
            @if ($errors->has('title')) aria-invalid="true" aria-describedby="title-error" @endif
            class="mt-2 min-h-12 w-full rounded-lg border border-border bg-surface px-4 py-3 text-base text-ink placeholder:text-muted/75 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
            placeholder="e.g. Algebra foundations">
        @error('title')
            <p id="title-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="topic" class="block text-sm font-semibold text-ink">
            Topic <span class="text-coral" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        </label>
        <input
            id="topic"
            name="topic"
            type="text"
            value="{{ old('topic', $studySession?->topic) }}"
            required
            maxlength="120"
            autocomplete="off"
            @if ($errors->has('topic')) aria-invalid="true" aria-describedby="topic-error" @endif
            class="mt-2 min-h-12 w-full rounded-lg border border-border bg-surface px-4 py-3 text-base text-ink placeholder:text-muted/75 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
            placeholder="e.g. Mathematics">
        @error('topic')
            <p id="topic-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-ink">Description <span class="font-normal text-muted">(optional)</span></label>
        <textarea
            id="description"
            name="description"
            rows="5"
            maxlength="2000"
            @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif
            class="mt-2 w-full rounded-lg border border-border bg-surface px-4 py-3 text-base leading-6 text-ink placeholder:text-muted/75 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
            placeholder="What would you like to focus on?">{{ old('description', $studySession?->description) }}</textarea>
        @error('description')
            <p id="description-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-border pt-5 sm:flex-row sm:justify-end">
        <a href="{{ $cancelHref }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-page focus-visible:outline-offset-4">Cancel</a>
        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">{{ $submitLabel }}</button>
    </div>
</form>