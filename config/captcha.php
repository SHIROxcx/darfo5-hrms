<?php

/*
|--------------------------------------------------------------------------
| Security code ("captcha") on login and account creation
|--------------------------------------------------------------------------
|
| The default is our own picture code: no Google or other outside service, because the office server may have no internet
| access and a captcha that cannot load would lock everyone out. Google reCAPTCHA can be chosen instead (CAPTCHA_DRIVER).
| See App\Support\Captcha.
|
| Switch it off with CAPTCHA_ENABLED=false in .env (for example while testing the login with a script).
|
*/

return [

    'enabled' => env('CAPTCHA_ENABLED', true),

    // 'picture' (our own, works without internet) or 'recaptcha' (Google's "I'm not a robot" box, version 2: the browser
    // AND the server need internet, and both keys below must be set). With a key missing, the picture is used.
    'driver' => env('CAPTCHA_DRIVER', 'picture'),

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    // How many characters are drawn, and which ones. Look-alikes are left out so people can read it: 0 O 1 I L, and
    // B G S Z (they look like 8 6 5 2). 27 characters in 5 places is still about 14 million combinations.
    'length' => 5,
    'alphabet' => 'ACDEFHJKMNPQRTUVWXY23456789',

    // How long a picture stays good. Each picture can be tried once, right or wrong.
    'minutes_valid' => 5,

    // An answer sooner than this after the picture was made is refused: a person cannot read and type that fast.
    'min_seconds' => 2,

    // The picture is drawn this size; resources/js/components/captcha-field.tsx reserves the same space for it.
    'width' => 220,
    'height' => 70,

];
