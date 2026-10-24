<?php

use App\Models\StudySession;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('creates a study session and displays it on the dashboard', function () {
    $attributes = [
        'title' => 'Algebra foundations',
        'topic' => 'Mathematics',
        'description' => 'Build confidence with equations.',
    ];

    $response = $this->post(route('study-sessions.store'), $attributes);
    $studySession = StudySession::query()->firstOrFail();

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $this->assertDatabaseHas('study_sessions', $attributes);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Algebra foundations')
        ->assertSee('Mathematics');
});

it('allows a study session without a description', function () {
    $response = $this->post(route('study-sessions.store'), [
        'title' => 'Cell structure',
        'topic' => 'Biology',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('study_sessions', [
        'title' => 'Cell structure',
        'topic' => 'Biology',
        'description' => null,
    ]);
});

it('lists saved study sessions', function () {
    StudySession::factory()->create([
        'title' => 'World history',
        'topic' => 'History',
    ]);

    $this->get(route('study-sessions.index'))
        ->assertOk()
        ->assertSee('World history')
        ->assertSee('History');
});

it('shows a helpful empty state when no sessions have been created', function () {
    $this->get(route('study-sessions.index'))
        ->assertOk()
        ->assertSee('No study sessions yet')
        ->assertSee('Create Study Session');
});

it('shows a study session', function () {
    $studySession = StudySession::factory()->create([
        'title' => 'Intro to circuits',
        'topic' => 'Physics',
        'description' => 'Review current and voltage.',
    ]);

    $this->get(route('study-sessions.show', $studySession))
        ->assertOk()
        ->assertSee('Intro to circuits')
        ->assertSee('Physics')
        ->assertSee('Review current and voltage.');
});

it('renders session text as escaped HTML', function () {
    $studySession = StudySession::factory()->create([
        'title' => '<script>alert("unsafe")</script>',
    ]);

    $this->get(route('study-sessions.show', $studySession))
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>', false);
});

it('shows a study session edit form with its current values', function () {
    $studySession = StudySession::factory()->create([
        'title' => 'Linear algebra',
        'topic' => 'Mathematics',
    ]);

    $this->get(route('study-sessions.edit', $studySession))
        ->assertOk()
        ->assertSee('value="Linear algebra"', false)
        ->assertSee('value="Mathematics"', false);
});

it('updates a study session', function () {
    $studySession = StudySession::factory()->create([
        'title' => 'Chemistry basics',
        'topic' => 'Chemistry',
    ]);

    $response = $this->put(route('study-sessions.update', $studySession), [
        'title' => 'Organic chemistry',
        'topic' => 'Chemistry',
        'description' => 'Start with carbon compounds.',
    ]);

    $response->assertRedirect(route('study-sessions.show', $studySession));
    $this->assertDatabaseHas('study_sessions', [
        'id' => $studySession->id,
        'title' => 'Organic chemistry',
        'topic' => 'Chemistry',
        'description' => 'Start with carbon compounds.',
    ]);
});

it('does not update a study session when validation fails', function () {
    $studySession = StudySession::factory()->create([
        'title' => 'Chemistry basics',
        'topic' => 'Chemistry',
    ]);

    $this->put(route('study-sessions.update', $studySession), [
        'title' => '',
        'topic' => 'Chemistry',
    ])->assertSessionHasErrors('title');

    $this->assertDatabaseHas('study_sessions', [
        'id' => $studySession->id,
        'title' => 'Chemistry basics',
        'topic' => 'Chemistry',
    ]);
});

it('deletes a study session', function () {
    $studySession = StudySession::factory()->create();

    $response = $this->delete(route('study-sessions.destroy', $studySession));

    $response->assertRedirect(route('study-sessions.index'));
    $this->assertDatabaseMissing('study_sessions', ['id' => $studySession->id]);
});

it('requires a title and topic', function (array $attributes, array $errors) {
    $this->post(route('study-sessions.store'), $attributes)
        ->assertSessionHasErrors($errors);
})->with([
    'title is required' => [['topic' => 'Mathematics'], ['title' => 'The title field is required.']],
    'topic is required' => [['title' => 'Algebra'], ['topic' => 'The topic field is required.']],
]);

it('preserves submitted values when validation fails', function () {
    $this->from(route('study-sessions.create'))
        ->followingRedirects()
        ->post(route('study-sessions.store'), [
            'title' => 'Geometry basics',
            'topic' => '',
            'description' => 'A description to keep.',
        ])
        ->assertOk()
        ->assertSee('The topic field is required.')
        ->assertSee('value="Geometry basics"', false)
        ->assertSee('>A description to keep.</textarea>', false);

    $this->assertDatabaseCount('study_sessions', 0);
});

it('rejects study session fields that exceed their maximum lengths', function () {
    $this->post(route('study-sessions.store'), [
        'title' => str_repeat('a', 121),
        'topic' => str_repeat('t', 121),
        'description' => str_repeat('a', 2001),
    ])->assertSessionHasErrors(['title', 'topic', 'description']);

    $this->assertDatabaseCount('study_sessions', 0);
});
