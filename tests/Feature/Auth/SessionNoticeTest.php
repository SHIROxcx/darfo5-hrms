<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

// Messages about the session (expired, signed out for inactivity, access ended) reach the login page as shared props.

test('the login page receives the error flashed by an earlier request', function () {
    $this->withSession(['error' => 'Your session has expired. Please log in again.'])
        ->get('/login')
        ->assertInertia(fn (Assert $page) => $page->where('flash.error', 'Your session has expired. Please log in again.'));
});

// The real thing: a form sent with an expired token. (The tests skip the token check itself, so a route throws what it throws.)
test('a form sent after the session expired goes to the login page with a message', function (array $headers) {
    Route::post('/test-expired-form', fn () => throw new TokenMismatchException('CSRF token mismatch.'))->middleware('web');

    $this->post('/test-expired-form', [], $headers)
        ->assertStatus(303)
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Your session has expired. Please log in again.');
})->with([
    'a plain form' => [[]],
    'a form sent by the app (Inertia)' => [['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html, application/xhtml+xml']],
]);

test('a background request after the session expired still gets 419', function () {
    Route::post('/test-expired-form', fn () => throw new TokenMismatchException('CSRF token mismatch.'))->middleware('web');

    $this->postJson('/test-expired-form')->assertStatus(419)->assertJson(['message' => 'Session expired.']);
});

test('there is no flash error when nothing was flashed', function () {
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('flash.error', null));
});

test('the session lifetime is shared in minutes', function () {
    config(['session.lifetime' => 90]);

    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('sessionLifetime', 90));
});
