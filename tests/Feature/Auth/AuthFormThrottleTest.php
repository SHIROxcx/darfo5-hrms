<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

// Sign-up and "Forgot password" are limited per email (the office may share one IP address), with a loose per-IP
// ceiling that only stops floods. Login has its own limiter (FortifyServiceProvider).

/** True when the last response was refused by the limit: a "Too many tries..." message under the email box. */
function refusedAsTooMany(): bool
{
    return str_starts_with((string) session('errors')?->first('email'), 'Too many tries');
}

test('forgot password refuses the 4th try for one email, whatever its letter case', function () {
    User::factory()->create(['email' => 'a@example.com']);

    foreach (['a@example.com', 'A@Example.com', ' a@example.com '] as $email) {
        $this->post('/forgot-password', ['email' => $email]);
        expect(refusedAsTooMany())->toBeFalse();
    }

    $this->post('/forgot-password', ['email' => 'a@example.com']);
    expect(refusedAsTooMany())->toBeTrue();
});

test('sign-up refuses the 6th try for one email', function () {
    foreach (range(1, 5) as $try) {
        $this->post('/register', ['email' => 'b@example.com']);
        expect(refusedAsTooMany())->toBeFalse();
    }

    $this->post('/register', ['email' => 'b@example.com']);
    expect(refusedAsTooMany())->toBeTrue();
});

test('different emails from one address all pass', function () {
    foreach (range(1, 10) as $n) {
        $this->post('/forgot-password', ['email' => "person{$n}@example.com"]);
        expect(refusedAsTooMany())->toBeFalse();
    }
});

// The ceiling is loose on purpose: a whole office may reach the server from one address (everyone registering on the same day).
test('the address ceiling stops a flood of different emails, but only after a whole office could have used it', function (string $url, string $route, int $ceiling) {
    // Count the tries without sending that many requests.
    foreach (range(1, $ceiling - 1) as $try) {
        RateLimiter::hit("{$route}|ip|127.0.0.1", 3600);
    }

    $this->post($url, ['email' => 'first@example.com']);
    expect(refusedAsTooMany())->toBeFalse();

    $this->post($url, ['email' => 'second@example.com']);
    expect(refusedAsTooMany())->toBeTrue();
})->with([['/forgot-password', 'password.email', 100], ['/register', 'register.store', 2000]]);

test('an email that is not text does not crash the form', function () {
    $this->post('/forgot-password', ['email' => ['x']])
        ->assertStatus(302)
        ->assertSessionHasErrors('email');
});
