<x-app-layout title="{{ $resource->title }}">
    <article class="mx-auto max-w-3xl" aria-labelledby="resource-heading">
        <a href="{{ route('study-sessions.show', $studySession) }}" class="inline-flex min-h-10 items-center gap-2 rounded-md px-2 text-sm font-medium text-muted transition-colors hover:bg-progress hover:text-ink focus-visible:outline-offset-4">
            <svg class="size-4 rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14M13 6l6-6-6 6" />
            </svg>
            Back to {{ $studySession->title }}
        </a>

        <div class="mt-6 rounded-lg border border-border bg-surface p-5 sm:p-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md px-3 py-1 text-xs font-semibold {{ $resource->badgeClasses() }}">
                    {{ $resource->typeLabel() }}
                </span>
                <span class="inline-flex rounded-md bg-progress px-3 py-1 text-xs font-semibold text-brand">
                    {{ $studySession->topic }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold {{ $resource->processing_status->badgeClasses() }}">
                    @if ($resource->isProcessed())
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                    @elseif ($resource->isFailed())
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg>
                    @elseif ($resource->isProcessing())
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-marigold opacity-75"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-[#B8860B]"></span>
                        </span>
                    @endif
                    {{ $resource->processing_status->label() }}
                </span>
            </div>

            <h1 id="resource-heading" class="mt-4 break-words text-3xl font-semibold leading-tight sm:text-4xl">
                {{ $resource->title }}
            </h1>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                <span>Added {{ $resource->created_at->format('M j, Y \a\t g:i A') }}</span>
                @if ($resource->processed_at)
                    <span>• Processed {{ $resource->processed_at->format('M j, Y \a\t g:i A') }}</span>
                @endif
                @if ($resource->isProcessed())
                    <span>• {{ $resource->chunks->count() }} {{ \Illuminate\Support\Str::plural('chunk', $resource->chunks->count()) }}</span>
                @endif
                @if ($resource->isFile())
                    @if ($resource->original_filename)
                        <span>• File: {{ $resource->original_filename }}</span>
                    @endif
                    @if ($resource->humanFileSize())
                        <span>• Size: {{ $resource->humanFileSize() }}</span>
                    @endif
                @endif
            </div>

            @if ($resource->isFailed())
                <div class="mt-6 rounded-lg border border-coral/30 bg-coral/5 p-5" role="alert">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-coral">Processing could not be completed</h2>
                            <p class="mt-1 text-sm text-ink">{{ $resource->processing_error }}</p>
                        </div>
                        <form action="{{ route('study-sessions.resources.process', [$studySession, $resource]) }}" method="POST">
                            @csrf
                            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-coral px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-coral/90 focus-visible:outline-offset-4">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 2v6h-6M3 12a9 9 0 0 1 15-6.7L21 8M3 22v-6h6M21 12a9 9 0 0 1-15 6.7L3 16" />
                                </svg>
                                Retry processing
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($resource->content)
                <div class="mt-8">
                    <h2 class="text-sm font-semibold text-ink">
                        {{ $resource->isPdf() ? 'Extracted text content' : 'Resource content' }}
                    </h2>
                    <div class="mt-3 rounded-lg border border-border bg-page p-5 sm:p-6">
                        <div class="whitespace-pre-wrap break-words font-sans text-base leading-7 text-ink">
                            {{ $resource->content }}
                        </div>
                    </div>
                </div>
            @elseif ($resource->isPdf() && ! $resource->isFailed())
                <div class="mt-8 rounded-lg border border-border bg-page p-5 sm:p-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-coral/10 text-coral" aria-hidden="true">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <polyline points="14 2 14 8 20 8" />
                                <line x1="16" y1="13" x2="8" y2="13" />
                                <line x1="16" y1="17" x2="8" y2="17" />
                                <polyline points="10 9 9 9 8 9" />
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="break-words text-base font-semibold text-ink">{{ $resource->original_filename }}</h2>
                            <p class="mt-1 text-sm text-muted">
                                PDF Document • {{ $resource->humanFileSize() ?? 'Original file' }}
                            </p>
                            <p class="mt-3 text-xs leading-5 text-muted">
                                Stored securely in private storage.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            @if ($resource->isProcessed() && $resource->chunks->isNotEmpty())
                <section class="mt-8 border-t border-border pt-6" aria-labelledby="chunks-heading">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 id="chunks-heading" class="text-base font-semibold text-ink">
                                Generated content chunks
                                <span class="ml-2 inline-flex items-center rounded-full bg-progress px-2.5 py-0.5 text-xs font-semibold text-brand">
                                    {{ $resource->chunks->count() }}
                                </span>
                            </h2>
                            <p class="mt-1 text-xs text-muted">
                                Prepared text segments with contextual overlap, ready for future AI lesson generation.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach ($resource->chunks as $chunk)
                            <div class="rounded-lg border border-border bg-page p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border/60 pb-2">
                                    <span class="text-xs font-semibold text-brand">Chunk #{{ $chunk->sequence + 1 }}</span>
                                    <span class="text-xs text-muted">
                                        {{ $chunk->character_count }} characters • {{ $chunk->word_count }} words
                                    </span>
                                </div>
                                <div class="mt-2.5 whitespace-pre-wrap break-words font-sans text-sm leading-6 text-ink">
                                    {{ $chunk->content }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($resource->isPdf())
                <section class="mt-8 border-t border-border pt-6" aria-labelledby="vision-qa-heading">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 id="vision-qa-heading" class="flex items-center gap-2 text-base font-semibold text-ink">
                                <svg class="size-5 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                Ask Questions (Groq Vision)
                            </h2>
                            <p class="mt-1 text-xs text-muted">
                                Renders and analyzes your original PDF pages with Groq Vision to improve comprehension of Arabic, French, and English documents.
                            </p>
                        </div>
                    </div>

                    @if ($errors->has('vision'))
                        <div class="mt-4 rounded-lg border border-coral/30 bg-coral/5 p-4 text-sm text-coral" role="alert">
                            {{ $errors->first('vision') }}
                        </div>
                    @endif

                    <form id="vision-qa-form" action="{{ route('study-sessions.resources.ask', [$studySession, $resource]) }}" method="POST" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <label for="question" class="block text-xs font-semibold uppercase tracking-wider text-muted">
                                Question <span class="text-coral">*</span>
                            </label>
                            <textarea
                                id="question"
                                name="question"
                                rows="3"
                                required
                                placeholder="e.g. What are the main concepts in these pages? Or ask in Arabic: ما هي النقاط الرئيسية في هذا المستند؟"
                                class="mt-1.5 w-full rounded-lg border border-border bg-page px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand @error('question') border-coral @enderror"
                            >{{ old('question', session('vision_question')) }}</textarea>
                            @error('question')
                                <p class="mt-1 text-xs text-coral">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="answer_language" class="block text-xs font-semibold uppercase tracking-wider text-muted">
                                    Answer Language
                                </label>
                                <select
                                    id="answer_language"
                                    name="answer_language"
                                    class="mt-1.5 w-full rounded-lg border border-border bg-page px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                                >
                                    <option value="source" @selected(old('answer_language', session('vision_language', 'source')) === 'source')>
                                        Follow document's language (default)
                                    </option>
                                    <option value="en" @selected(old('answer_language', session('vision_language')) === 'en')>
                                        English
                                    </option>
                                    <option value="fr" @selected(old('answer_language', session('vision_language')) === 'fr')>
                                        French
                                    </option>
                                    <option value="ar" @selected(old('answer_language', session('vision_language')) === 'ar')>
                                        Arabic (العربية)
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label for="pages" class="block text-xs font-semibold uppercase tracking-wider text-muted">
                                    Pages to Analyze (Max 3)
                                </label>
                                <input
                                    type="text"
                                    id="pages"
                                    name="pages"
                                    value="{{ old('pages', session('vision_pages', '1')) }}"
                                    placeholder="e.g. 1 or 1,2 or 1-3"
                                    class="mt-1.5 w-full rounded-lg border border-border bg-page px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand @error('pages') border-coral @enderror"
                                />
                                <p class="mt-1 text-[11px] text-muted">
                                    Up to 3 pages per question. Default is page 1.
                                </p>
                                @error('pages')
                                    <p class="mt-1 text-xs text-coral">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button
                                type="submit"
                                id="vision-submit-button"
                                class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4 disabled:opacity-50"
                            >
                                <svg id="vision-submit-spinner" class="hidden size-4 animate-spin text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                                </svg>
                                <span id="vision-submit-text">Ask Groq Vision</span>
                            </button>
                        </div>
                    </form>

                    @if (session('vision_answer'))
                        <div class="mt-6 rounded-lg border border-border bg-page p-5 sm:p-6" id="vision-answer-block">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border/60 pb-3">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center rounded-md bg-progress px-2.5 py-1 text-xs font-semibold text-brand">
                                        AI Answer
                                    </span>
                                    @if (session('vision_selected_pages'))
                                        <span class="text-xs text-muted">
                                            Pages examined: {{ implode(', ', (array) session('vision_selected_pages')) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @php
                                $answer = session('vision_answer');
                                $isArabic = (bool) preg_match('/\p{Arabic}/u', $answer);
                            @endphp

                            <div
                                class="mt-4 whitespace-pre-wrap break-words font-sans text-base leading-7 text-ink {{ $isArabic ? 'text-right' : 'text-left' }}"
                                dir="{{ $isArabic ? 'rtl' : 'ltr' }}"
                                lang="{{ $isArabic ? 'ar' : 'en' }}"
                                style="unicode-bidi: plaintext;"
                            >{{ $answer }}</div>
                        </div>
                    @endif

                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            const form = document.getElementById('vision-qa-form');
                            const button = document.getElementById('vision-submit-button');
                            const spinner = document.getElementById('vision-submit-spinner');
                            const text = document.getElementById('vision-submit-text');

                            if (form && button) {
                                form.addEventListener('submit', function () {
                                    button.disabled = true;
                                    if (spinner) spinner.classList.remove('hidden');
                                    if (text) text.textContent = 'Analyzing with Groq Vision...';
                                });
                            }
                        });
                    </script>
                </section>
            @endif

            <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-border pt-6">
                @if ($resource->isFile())
                    <a href="{{ route('study-sessions.resources.download', [$studySession, $resource]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-hover focus-visible:outline-offset-4">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" y1="15" x2="12" y2="3" />
                        </svg>
                        Download file
                    </a>
                @endif

                <form action="{{ route('study-sessions.resources.process', [$studySession, $resource]) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink transition-colors hover:bg-page focus-visible:outline-offset-4">
                        <svg class="size-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 2v6h-6M3 12a9 9 0 0 1 15-6.7L21 8M3 22v-6h6M21 12a9 9 0 0 1-15 6.7L3 16" />
                        </svg>
                        Reprocess
                    </button>
                </form>

                <x-delete-resource-button :study-session="$studySession" :resource="$resource" />
            </div>
        </div>
    </article>
</x-app-layout>
