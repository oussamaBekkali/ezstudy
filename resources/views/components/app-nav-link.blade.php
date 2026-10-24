@props([
'href' => null,
'active' => false,
'disabled' => false,
'icon' => 'dashboard',
'variant' => 'sidebar',
])

@php
$baseClasses = $variant === 'mobile'
? 'flex min-h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-lg px-1 py-2 text-center text-[11px] font-medium leading-tight transition-colors'
: 'flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors';
$stateClasses = $disabled
? 'cursor-not-allowed text-muted/75'
: ($active ? 'bg-progress text-brand' : 'text-muted hover:bg-progress/70 hover:text-ink');
@endphp

@if ($disabled)
<span aria-disabled="true" class="{{ $baseClasses }} {{ $stateClasses }}">
    @else
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif class="{{ $baseClasses }} {{ $stateClasses }}">
        @endif
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @if ($icon === 'dashboard')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
            @elseif ($icon === 'book')
            <path d="M12 7v13" />
            <path d="M3.5 5.5A2.5 2.5 0 0 1 6 3h6v17H6a2.5 2.5 0 0 0-2.5 2.5z" />
            <path d="M20.5 5.5A2.5 2.5 0 0 0 18 3h-6v17h6a2.5 2.5 0 0 1 2.5 2.5z" />
            @elseif ($icon === 'progress')
            <path d="M4 19.5h16" />
            <path d="M6.5 16V11" />
            <path d="M12 16V6.5" />
            <path d="M17.5 16V9" />
            @elseif ($icon === 'tutor')
            <path d="M20.5 11.5a7.5 7.5 0 0 1-7.5 7.5H8l-4.5 2v-6A7.5 7.5 0 1 1 20.5 11.5Z" />
            <path d="M8 11h.01M12 11h.01M16 11h.01" />
            @endif
        </svg>
        <span class="{{ $variant === 'mobile' ? 'max-w-full truncate' : 'min-w-0 flex-1' }}">{{ $slot }}</span>
        @if ($disabled && $variant !== 'mobile')
        <span class="ml-auto text-[10px] font-medium uppercase tracking-wide text-muted/75">Soon</span>
        @endif
        @if ($disabled)
</span>
@else
</a>
@endif