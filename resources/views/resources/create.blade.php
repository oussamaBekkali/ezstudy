<x-app-layout title="Add resource">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            Back to {{ $studySession->title }}
        </a>

        <div class="mt-6 rounded-lg border border-border bg-surface p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Study session resource</p>
            <h1 class="mt-2 text-2xl font-semibold leading-tight text-ink sm:text-3xl">Add a resource</h1>
            <p class="mt-2 text-sm leading-6 text-muted">Add personal notes or upload study materials to prepare for future lessons.</p>

            <form action="{{ route('study-sessions.resources.store', $studySession) }}" method="POST" enctype="multipart/form-data" class="mt-8 space-y-6">
                @csrf

                @if ($errors->any())
                    <div class="rounded-lg border border-coral/30 bg-coral/5 p-4 text-sm text-ink" role="alert" aria-labelledby="form-error-heading">
                        <h2 id="form-error-heading" class="font-semibold text-coral">Please review the highlighted fields.</h2>
                        <ul class="mt-2 list-inside list-disc space-y-1 text-coral">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <fieldset>
                    <legend class="block text-sm font-semibold text-ink">
                        Resource type <span class="text-coral" aria-hidden="true">*</span>
                        <span class="sr-only">(required)</span>
                    </legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        @php
                            $currentType = old('type', 'text');
                        @endphp

                        <label class="resource-type-label relative flex cursor-pointer flex-col rounded-lg border p-4 transition-colors hover:border-brand/40 focus-within:ring-2 focus-within:ring-brand/20 {{ $currentType === 'text' ? 'border-brand bg-progress/50' : 'border-border bg-surface' }}">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="type" value="text" {{ $currentType === 'text' ? 'checked' : '' }} class="size-4 text-brand focus:ring-brand">
                                <span class="text-sm font-semibold text-ink">Notes</span>
                            </div>
                            <span class="mt-2 text-xs leading-5 text-muted">Write or paste text notes directly.</span>
                        </label>

                        <label class="resource-type-label relative flex cursor-pointer flex-col rounded-lg border p-4 transition-colors hover:border-brand/40 focus-within:ring-2 focus-within:ring-brand/20 {{ $currentType === 'pdf' ? 'border-brand bg-progress/50' : 'border-border bg-surface' }}">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="type" value="pdf" {{ $currentType === 'pdf' ? 'checked' : '' }} class="size-4 text-brand focus:ring-brand">
                                <span class="text-sm font-semibold text-ink">PDF document</span>
                            </div>
                            <span class="mt-2 text-xs leading-5 text-muted">Upload a PDF document (.pdf).</span>
                        </label>

                        <label class="resource-type-label relative flex cursor-pointer flex-col rounded-lg border p-4 transition-colors hover:border-brand/40 focus-within:ring-2 focus-within:ring-brand/20 {{ $currentType === 'txt' ? 'border-brand bg-progress/50' : 'border-border bg-surface' }}">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="type" value="txt" {{ $currentType === 'txt' ? 'checked' : '' }} class="size-4 text-brand focus:ring-brand">
                                <span class="text-sm font-semibold text-ink">Text file</span>
                            </div>
                            <span class="mt-2 text-xs leading-5 text-muted">Upload a plain text (.txt) file.</span>
                        </label>
                    </div>
                    @error('type')
                        <p class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="title" class="block text-sm font-semibold text-ink">
                        Resource title <span class="text-coral" aria-hidden="true">*</span>
                        <span class="sr-only">(required)</span>
                    </label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        maxlength="120"
                        autocomplete="off"
                        @if ($errors->has('title')) aria-invalid="true" aria-describedby="title-error" @endif
                        class="mt-2 min-h-12 w-full rounded-lg border border-border bg-surface px-4 py-3 text-base text-ink placeholder:text-muted/75 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        placeholder="e.g. Chapter 4 Key Concepts">
                    @error('title')
                        <p id="title-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
                    @enderror
                </div>

                <div id="content-section" class="{{ $currentType === 'text' ? '' : 'hidden' }}">
                    <label for="content" class="block text-sm font-semibold text-ink">
                        Notes content <span class="text-coral" aria-hidden="true">*</span>
                        <span class="sr-only">(required for notes)</span>
                    </label>
                    <textarea
                        id="content"
                        name="content"
                        rows="8"
                        maxlength="60000"
                        @if ($errors->has('content')) aria-invalid="true" aria-describedby="content-error" @endif
                        class="mt-2 w-full rounded-lg border border-border bg-surface px-4 py-3 text-base leading-6 text-ink placeholder:text-muted/75 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        placeholder="Type or paste your notes here...">{{ old('content') }}</textarea>
                    <p class="mt-2 text-xs text-muted">Supports up to 60,000 characters.</p>
                    @error('content')
                        <p id="content-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
                    @enderror
                </div>

                <div id="file-section" class="{{ in_array($currentType, ['pdf', 'txt'], true) ? '' : 'hidden' }}">
                    <label for="file" class="block text-sm font-semibold text-ink">
                        File <span class="text-coral" aria-hidden="true">*</span>
                        <span class="sr-only">(required for file upload)</span>
                    </label>
                    <input
                        id="file"
                        name="file"
                        type="file"
                        accept="{{ $currentType === 'pdf' ? '.pdf' : ($currentType === 'txt' ? '.txt,text/plain' : '.pdf,.txt,text/plain') }}"
                        @if ($errors->has('file')) aria-invalid="true" aria-describedby="file-error" @endif
                        class="mt-2 block w-full rounded-lg border border-border bg-surface px-3 py-2.5 text-sm text-ink file:mr-4 file:rounded-md file:border-0 file:bg-progress file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand hover:file:bg-brand hover:file:text-white focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                    <p id="file-helper" class="mt-2 text-xs text-muted">
                        {{ $currentType === 'pdf' ? 'Accepted format: PDF (.pdf). Maximum file size: 10 MB.' : 'Accepted format: Plain text (.txt). Maximum file size: 10 MB.' }}
                    </p>
                    @error('file')
                        <p id="file-error" class="mt-2 text-sm font-medium text-coral">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-border pt-5 sm:flex-row sm:justify-end">
                    <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-page focus-visible:outline-offset-4">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
                        Add resource
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const radioButtons = document.querySelectorAll('input[name="type"]');
            const contentSection = document.getElementById('content-section');
            const fileSection = document.getElementById('file-section');
            const fileInput = document.getElementById('file');
            const fileHelper = document.getElementById('file-helper');
            const labels = document.querySelectorAll('.resource-type-label');

            function syncType(type) {
                labels.forEach(label => {
                    const input = label.querySelector('input[name="type"]');
                    if (input && input.value === type) {
                        label.classList.add('border-brand', 'bg-progress/50');
                        label.classList.remove('border-border', 'bg-surface');
                    } else {
                        label.classList.remove('border-brand', 'bg-progress/50');
                        label.classList.add('border-border', 'bg-surface');
                    }
                });

                if (type === 'text') {
                    contentSection.classList.remove('hidden');
                    fileSection.classList.add('hidden');
                    fileInput.removeAttribute('required');
                } else {
                    contentSection.classList.add('hidden');
                    fileSection.classList.remove('hidden');

                    if (type === 'pdf') {
                        fileInput.setAttribute('accept', '.pdf,application/pdf');
                        fileHelper.textContent = 'Accepted format: PDF (.pdf). Maximum file size: 10 MB.';
                    } else if (type === 'txt') {
                        fileInput.setAttribute('accept', '.txt,text/plain');
                        fileHelper.textContent = 'Accepted format: Plain text (.txt). Maximum file size: 10 MB.';
                    }
                }
            }

            radioButtons.forEach(radio => {
                radio.addEventListener('change', function () {
                    syncType(this.value);
                });
            });

            const checked = document.querySelector('input[name="type"]:checked');
            if (checked) {
                syncType(checked.value);
            }
        });
    </script>
</x-app-layout>
