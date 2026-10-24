<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudySessionRequest;
use App\Http\Requests\UpdateStudySessionRequest;
use App\Models\StudySession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class StudySessionController extends Controller
{
    public function dashboard(): View
    {
        $studySessions = StudySession::query()
            ->latest()
            ->take(3)
            ->get();

        return view('dashboard', ['studySessions' => $studySessions]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $studySessions = StudySession::query()
            ->latest()
            ->paginate(9);

        return view('study-sessions.index', ['studySessions' => $studySessions]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('study-sessions.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStudySessionRequest $request): RedirectResponse
    {
        $studySession = StudySession::query()->create($request->validated());

        return to_route('study-sessions.show', $studySession)
            ->with('status', 'Study session created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(StudySession $studySession): View
    {
        $studySession->load(['resources' => fn ($query) => $query->latest()]);

        return view('study-sessions.show', ['studySession' => $studySession]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(StudySession $studySession): View
    {
        return view('study-sessions.edit', ['studySession' => $studySession]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateStudySessionRequest $request, StudySession $studySession): RedirectResponse
    {
        $studySession->update($request->validated());

        return to_route('study-sessions.show', $studySession)
            ->with('status', 'Study session updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(StudySession $studySession): RedirectResponse
    {
        $studySession->delete();

        return to_route('study-sessions.index')
            ->with('status', 'Study session deleted.');
    }
}
