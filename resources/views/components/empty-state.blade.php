@props([
'title',
'description',
'actionLabel' => null,
'actionHref' => null,
'icon' => 'book',
])

<div class="flex flex-col items-start gap-4 sm:flex-row sm:items-start">
    <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-progress text-brand" aria-hidden="true">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            @if ($icon === 'activity')
            <path d="M3 12h4l2.2-6 4.1 12 2.2-6H21" />
            @else
            <path d="M12 7v13" />
            <path d="M3.5 5.5A2.5 2.5 0 0 1 6 3h6v17H6a2.5 2.5 0 0 0-2.5 2.5z" />
            <path d="M20.5 5.5A2.5 2.5 0 0 0 18 3h-6v17h6a2.5 2.5 0 0 1 2.5 2.5z" />
            @endif
        </svg>
    </span>

    <div class="min-w-0">
        <h3 class="text-base font-semibold">{{ $title }}</h3>
        <p class="mt-1 max-w-xl text-sm leading-6 text-muted">{{ $description }}</p>

        @if ($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
            {{ $actionLabel }}
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </a>
        @endif
    </div>
</div>