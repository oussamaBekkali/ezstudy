@props(['studySession'])

<form action="{{ route('study-sessions.destroy', $studySession) }}" method="POST" onsubmit="return confirm('Delete this study session? This action cannot be undone.')">
    @csrf
    @method('DELETE')
    <button type="submit" class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-sm font-medium text-coral transition-colors hover:bg-coral/5 focus-visible:outline-offset-4" aria-label="Delete {{ $studySession->title }}">
        Delete
    </button>
</form>