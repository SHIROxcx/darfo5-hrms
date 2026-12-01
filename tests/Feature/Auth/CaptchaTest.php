<?php

use App\Models\User;
use App\Support\Captcha;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// The security-code ("captcha") check on login and account creation. It is self-hosted (no Google or other outside
// service), because the office server may have no internet access and a captcha that cannot load would lock everyone out.
// phpunit.xml switches it off for the rest of the suite; these tests switch it on.

beforeEach(function () {
    config(['captcha.enabled' => true]);
    foreach (['superadmin', 'admin', 'employee'] as $role) {
        Role::findOrCreate($role);
    }
});

/** What /captcha puts in the session for a known answer. */
function captchaSession(string $code = 'K7M2Q', ?int $expiresAt = null): array
{
    return ['captcha' => ['hash' => Captcha::hash($code), 'expires_at' => $expiresAt ?? now()->addMinutes(5)->timestamp]];
}

function loginUser(): User
{
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => bcrypt('Str0ng!Passw0rd#2026'), 'is_approved' => true, 'email_verified_at' => now()]);
    $user->assignRole('employee');

    return $user;
}

function loginInput(array $overrides = []): array
{
    return array_merge(['email' => 'maria@example.com', 'password' => 'Str0ng!Passw0rd#2026', 'captcha' => 'K7M2Q'], $overrides);
}

function signUpInput(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Dela Cruz', 'name_ext' => '',
        'email' => 'maria.new@example.com', 'mobile_number' => '09171234567',
        'agency' => 'DA RFO 5', 'division' => 'Operations Division', 'section_unit' => 'Agribusiness Section',
        'position' => 'Agriculturist I', 'salary_grade' => 11, 'employment_type' => 'permanent', 'employee_number' => '',
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026', 'captcha' => 'K7M2Q',
    ], $overrides);
}

// ---- the image ----

test('the captcha image is a PNG that is never cached, and it puts a fresh answer in the session', function () {
    $first = $this->get(route('captcha'))->assertOk();
    $hash = session('captcha.hash');

    expect($first->headers->get('Content-Type'))->toBe('image/png')
        ->and($first->headers->get('Cache-Control'))->toContain('no-store')
        ->and($first->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    [$width, $height] = getimagesizefromstring($first->getContent());
    expect([$width, $height])->toBe([config('captcha.width'), config('captcha.height')]);

    $this->get(route('captcha'))->assertOk();
    expect(session('captcha.hash'))->not->toBe($hash);
});

test('the session keeps only a hash of the answer, never the letters, and the page never receives it', function () {
    $this->get(route('captcha'))->assertOk();

    expect(session('captcha.hash'))->toMatch('/^[a-f0-9]{64}$/')
        ->and(session('captcha.expires_at'))->toBeGreaterThan(now()->timestamp);
});

test('without the image library the answer is drawn as an SVG instead, so login is never locked out', function () {
    $drawn = Captcha::render('K7M2Q', forceSvg: true);

    expect($drawn['mime'])->toBe('image/svg+xml')
        ->and($drawn['body'])->toContain('<svg')->toContain('</svg>');
});

test('the image address is limited to 120 a minute and does not exist when the captcha is switched off', function () {
    foreach (range(1, 120) as $i) {
        $this->get(route('captcha'))->assertOk();
    }
    $this->get(route('captcha'))->assertStatus(429);

    $this->flushSession();
    config(['captcha.enabled' => false]);
    $this->app['cache']->flush();
    $this->get(route('captcha'))->assertNotFound();
});

// ---- the check itself ----

test('a right answer passes once, in any case and with spaces around it, and is then used up', function () {
    $this->withSession(captchaSession('K7M2Q'));

    expect(Captcha::check(' k7m2q '))->toBeTrue()
        ->and(Captcha::check('K7M2Q'))->toBeFalse();
});

test('a wrong answer fails and also uses up the image, so it cannot be guessed again', function () {
    $this->withSession(captchaSession('K7M2Q'));

    expect(Captcha::check('AAAAA'))->toBeFalse()
        ->and(Captcha::check('K7M2Q'))->toBeFalse();
});

test('an answer after the time limit, with no image asked for, or in the wrong shape fails', function () {
    $this->withSession(captchaSession('K7M2Q', now()->subMinute()->timestamp));
    expect(Captcha::check('K7M2Q'))->toBeFalse();

    $this->flushSession();
    expect(Captcha::check('K7M2Q'))->toBeFalse();

    foreach ([null, '', '   ', ['K7M2Q'], 12345] as $odd) {
        $this->withSession(captchaSession('K7M2Q'));
        expect(Captcha::check($odd))->toBeFalse();
    }
});

// ---- against bots ----

test('a right answer that arrives faster than a person can type is refused, and a normal one passes', function () {
    $code = Captcha::issue();
    expect(Captcha::check($code))->toBeFalse();

    $code = Captcha::issue();
    $this->travel(2)->seconds();
    expect(Captcha::check($code))->toBeTrue();
});

test('a filled trap box, which only a bot sees, refuses login and sign-up even with the right code', function () {
    loginUser();

    $this->withSession(captchaSession())->post(route('login.store'), loginInput(['hris_hp' => 'http://spam.example']))
        ->assertSessionHasErrors('captcha');
    $this->assertGuest();

    $this->withSession(captchaSession())->post(route('register.store'), signUpInput(['hris_hp' => 'x']))
        ->assertSessionHasErrors('captcha');
    expect(User::where('email', 'maria.new@example.com')->exists())->toBeFalse();
});

/** How many pixels in these columns are dark (the brightness a script would keep as "ink"). */
function captchaDarkPixels(GdImage $image, array $columns): int
{
    $dark = 0;
    foreach ($columns as $x) {
        for ($y = 0; $y < imagesy($image); $y++) {
            $rgb = imagecolorat($image, $x, $y);
            $dark += ((($rgb >> 16) & 255) + (($rgb >> 8) & 255) + ($rgb & 255)) / 3 < 95 ? 1 : 0;
        }
    }

    return $dark;
}

test('the lines are as dark as the letters, so a brightness filter cannot wipe them away', function () {
    foreach (range(1, 10) as $try) {
        $image = imagecreatefromstring(Captcha::render('K7M2Q')['body']);
        $width = imagesx($image);

        // The letters keep away from both edges, so anything dark there is noise drawn in the letters' own colours.
        expect(captchaDarkPixels($image, range(0, 2)))->toBeGreaterThan(0)
            ->and(captchaDarkPixels($image, range($width - 3, $width - 1)))->toBeGreaterThan(0);
    }
});

// ---- login ----

test('login needs the captcha: left empty or wrong it is refused in plain words and nobody is logged in', function () {
    loginUser();

    foreach ([null, '', 'WRONG'] as $answer) {
        $this->withSession(captchaSession())
            ->post(route('login.store'), loginInput(['captcha' => $answer]))
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();
    }

    expect(session('errors')->first('captcha'))->toContain('security code');
});

test('login works with the right captcha and the right password', function () {
    loginUser();

    $this->withSession(captchaSession())->post(route('login.store'), loginInput())->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

test('the captcha is checked before the password, so a wrong password reveals nothing without it', function () {
    loginUser();

    $this->post(route('login.store'), loginInput(['password' => 'not the password', 'captcha' => '']))
        ->assertSessionHasErrors('captcha')
        ->assertSessionDoesntHaveErrors(['email', 'password']);
});

test('one captcha serves one login attempt: after a wrong password the same code is no good', function () {
    loginUser();

    $this->withSession(captchaSession())->post(route('login.store'), loginInput(['password' => 'not the password']))
        ->assertSessionHasErrors('email');

    $this->post(route('login.store'), loginInput())->assertSessionHasErrors('captcha');
    $this->assertGuest();
});

// ---- account creation ----

test('creating an account needs the captcha, and no account is made without it', function () {
    foreach ([null, '', 'WRONG'] as $answer) {
        $this->withSession(captchaSession())
            ->post(route('register.store'), signUpInput(['captcha' => $answer]))
            ->assertSessionHasErrors('captcha');
    }

    expect(User::where('email', 'maria.new@example.com')->exists())->toBeFalse();
});

test('creating an account works with the right captcha', function () {
    $this->withSession(captchaSession())->post(route('register.store'), signUpInput())->assertSessionHasNoErrors();

    expect(User::where('email', 'maria.new@example.com')->exists())->toBeTrue();
});

test('the captcha is checked first when creating an account, so "this email is registered" cannot be probed without it', function () {
    loginUser();

    $this->post(route('register.store'), signUpInput(['email' => 'maria@example.com', 'captcha' => '']))
        ->assertSessionHasErrors('captcha')
        ->assertSessionDoesntHaveErrors('email');
});

// ---- Google reCAPTCHA (CAPTCHA_DRIVER=recaptcha) ----

function useRecaptcha(): void
{
    config([
        'captcha.driver' => 'recaptcha',
        'captcha.recaptcha.site_key' => 'test-site-key',
        'captcha.recaptcha.secret_key' => 'test-secret-key',
    ]);
}

test('with reCAPTCHA, login passes when Google says the answer is genuine, asking once with the secret key', function () {
    useRecaptcha();
    loginUser();
    Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);

    $this->post(route('login.store'), loginInput(['captcha' => 'token-from-the-box']))->assertSessionHasNoErrors();

    $this->assertAuthenticated();
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['secret'] === 'test-secret-key' && $request['response'] === 'token-from-the-box');
});

test('with reCAPTCHA, login and sign-up are refused when Google says no or cannot be reached', function (string $case) {
    useRecaptcha();
    loginUser();
    Http::fake(['www.google.com/*' => $case === 'says-no'
        ? Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])
        : fn () => throw new ConnectionException('no internet')]);

    $this->post(route('login.store'), loginInput(['captcha' => 'a-token']))->assertSessionHasErrors('captcha');
    $this->assertGuest();

    $this->post(route('register.store'), signUpInput(['captcha' => 'a-token']))->assertSessionHasErrors('captcha');
    expect(User::where('email', 'maria.new@example.com')->exists())->toBeFalse();
})->with(['Google says no' => ['says-no'], 'Google cannot be reached' => ['unreachable']]);

test('with reCAPTCHA, an unticked box or a filled trap box is refused without asking Google', function () {
    useRecaptcha();
    loginUser();
    Http::fake();

    $this->post(route('login.store'), loginInput(['captcha' => '']))->assertSessionHasErrors('captcha');
    $this->post(route('login.store'), loginInput(['captcha' => 'a-token', 'hris_hp' => 'bot']))->assertSessionHasErrors('captcha');

    expect(session('errors')->first('captcha'))->toContain('not a robot');
    Http::assertNothingSent();
});

test('with reCAPTCHA, the pages get the public site key and never the secret', function () {
    useRecaptcha();

    foreach (['login', 'register'] as $page) {
        $this->get(route($page))
            ->assertInertia(fn (Assert $props) => $props->where('recaptchaSiteKey', 'test-site-key')->etc())
            ->assertDontSee('test-secret-key');
    }
});

test('with a reCAPTCHA key missing, the picture code is used so nobody is locked out', function () {
    useRecaptcha();
    config(['captcha.recaptcha.secret_key' => null]);
    loginUser();

    $this->get(route('login'))->assertInertia(fn (Assert $props) => $props->where('recaptchaSiteKey', null)->etc());

    $this->withSession(captchaSession())->post(route('login.store'), loginInput())->assertSessionHasNoErrors();
    $this->assertAuthenticated();
});

// WAMP's PHP often has no list of trusted certificates, so on Windows the call must use Windows' own list.
test('on Windows the call to Google trusts the Windows certificate list, and never switches checking off', function () {
    $options = Captcha::googleHttpOptions();

    expect($options)->not->toHaveKey('verify')
        ->and($options['curl'][CURLOPT_SSL_OPTIONS] ?? null)->toBe(PHP_OS_FAMILY === 'Windows' ? CURLSSLOPT_NATIVE_CA : null);
});

// ---- switched off, and what the pages are told ----

test('with the captcha switched off, login and sign-up work without it', function () {
    config(['captcha.enabled' => false]);
    loginUser();

    $this->post(route('login.store'), loginInput(['captcha' => '']))->assertSessionHasNoErrors();
    $this->assertAuthenticated();

    auth()->logout();
    $this->post(route('register.store'), signUpInput(['captcha' => '']))->assertSessionHasNoErrors();
});

test('the login and sign-up pages are told whether to show the captcha', function () {
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->component('auth/login')->where('captchaEnabled', true)->etc());
    $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->component('auth/register')->where('captchaEnabled', true)->etc());

    config(['captcha.enabled' => false]);
    $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('captchaEnabled', false)->etc());
    $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('captchaEnabled', false)->etc());
});
