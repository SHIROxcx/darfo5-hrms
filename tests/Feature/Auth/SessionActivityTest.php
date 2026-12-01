<?php

// The idle-timeout warning: the page pings "keep-alive" while the person is active and calls "idle-logout" when they are not.

test('keep-alive answers 204 to a signed-in person', function () {
    $this->actingAs(pdsUser())->post(route('session.keep-alive'))->assertNoContent();
});

test('keep-alive sends a guest to the login page', function () {
    $this->post(route('session.keep-alive'))->assertRedirect(route('login'));
});

test('idle logout signs the person out and explains why on the login page', function () {
    $this->actingAs(pdsUser())->post(route('session.idle-logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'You were signed out because you were inactive. Please log in again.');

    $this->assertGuest();
});

test('idle logout sends a guest to the login page', function () {
    $this->post(route('session.idle-logout'))->assertRedirect(route('login'));
});
