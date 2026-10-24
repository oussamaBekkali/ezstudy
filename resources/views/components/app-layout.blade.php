@props(['title' => 'Dashboard'])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F5F7F2">
    <title>{{ $title }} | EzStudy</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-page font-sans text-ink antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-3 focus:text-ink focus:shadow-lg">
        Skip to main content
    </a>

    <aside class="fixed inset-y-0 left-0 z-30 hidden w-[248px] flex-col border-r border-border bg-surface px-5 py-6 md:flex" aria-label="Primary navigation">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg focus-visible:outline-offset-4">
            <span class="grid size-10 place-items-center rounded-lg bg-brand text-lg font-semibold text-white" aria-hidden="true">E</span>
            <span class="flex flex-col">
                <span class="text-base font-semibold leading-tight">EzStudy</span>
                <span class="mt-1 text-xs text-muted">Your learning space</span>
            </span>
        </a>

        <nav class="mt-10 space-y-1" aria-label="Main">
            <x-app-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" icon="dashboard">
                Dashboard
            </x-app-nav-link>
            <x-app-nav-link href="{{ route('study-sessions.index') }}" :active="request()->routeIs('study-sessions.*')" icon="book">
                Study sessions
            </x-app-nav-link>
            <x-app-nav-link :disabled="true" icon="progress">
                Progress
            </x-app-nav-link>
            <x-app-nav-link :disabled="true" icon="tutor">
                AI tutor
            </x-app-nav-link>
        </nav>

        <div class="mt-auto rounded-lg border border-border bg-page p-4">
            <p class="text-sm font-semibold">Small steps add up.</p>
            <p class="mt-1 text-xs leading-5 text-muted">Build a learning habit at your own pace.</p>
        </div>
    </aside>

    <div class="md:pl-[248px]">
        <header class="sticky top-0 z-20 border-b border-border bg-page/95 backdrop-blur md:hidden">
            <div class="mx-auto flex h-16 max-w-screen-xl items-center justify-between px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 rounded-md font-semibold focus-visible:outline-offset-4">
                    <span class="grid size-8 place-items-center rounded-md bg-brand text-sm text-white" aria-hidden="true">E</span>
                    EzStudy
                </a>
                <span class="text-sm text-muted">{{ $title }}</span>
            </div>
        </header>

        <main id="main-content" class="mx-auto min-h-screen w-full max-w-[1440px] px-5 pb-28 pt-8 sm:px-8 md:px-10 md:pb-10 md:pt-10">
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-brand/20 bg-progress px-4 py-3 text-sm font-medium text-brand" role="status" aria-live="polite">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface/95 px-2 pb-[max(env(safe-area-inset-bottom),0.5rem)] pt-2 backdrop-blur md:hidden" aria-label="Mobile navigation">
        <div class="mx-auto flex max-w-screen-sm items-stretch gap-1">
            <x-app-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')" icon="dashboard" variant="mobile">
                Dashboard
            </x-app-nav-link>
            <x-app-nav-link href="{{ route('study-sessions.index') }}" :active="request()->routeIs('study-sessions.*')" icon="book" variant="mobile">
                Sessions
            </x-app-nav-link>
            <x-app-nav-link :disabled="true" icon="progress" variant="mobile">
                Progress
            </x-app-nav-link>
            <x-app-nav-link :disabled="true" icon="tutor" variant="mobile">
                Tutor
            </x-app-nav-link>
        </div>
    </nav>
</body>

</html>