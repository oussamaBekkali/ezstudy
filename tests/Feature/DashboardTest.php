<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('the dashboard welcomes a learner and shows its empty states', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('Welcome to EzStudy');
    $response->assertSee('Create Study Session');
    $response->assertSee(route('study-sessions.create'));
    $response->assertSee('Your first study session starts here');
    $response->assertSee('Learning progress');
    $response->assertSee('Progress will appear after you complete your first lesson.');
    $response->assertSee('Recent activity');
    $response->assertSee('No recent activity yet');
});

test('the create study session page shows the session form', function () {
    $response = $this->get('/study-sessions/create');

    $response->assertOk();
    $response->assertSee('Create a study session');
    $response->assertSee('Session title');
    $response->assertSee('Topic');
    $response->assertSee('Description');
    $response->assertSee('Study sessions');
});
