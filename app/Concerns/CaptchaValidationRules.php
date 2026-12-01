<?php

namespace App\Concerns;

use App\Support\Captcha;
use Closure;

/** The validation of the security check, shared by the login and account creation. Empty when the captcha is switched off. */
trait CaptchaValidationRules
{
    /** @return array<int, mixed> */
    protected function captchaRules(): array
    {
        if (! Captcha::enabled()) {
            return [];
        }

        return [
            'bail',
            'required',
            'string',
            function (string $attribute, mixed $value, Closure $fail): void {
                $google = Captcha::recaptchaSiteKey() !== null;

                // A filled trap box gets the same message as a wrong answer, so a bot learns nothing from it.
                if (request()->filled(Captcha::TRAP_FIELD) || ! ($google ? Captcha::passesRecaptcha($value) : Captcha::check($value))) {
                    $fail($google
                        ? 'The "I\'m not a robot" check did not pass. Tick the box again.'
                        : 'The security code is wrong or has expired. Type the letters and numbers in the picture, or get a new picture.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    protected function captchaMessages(): array
    {
        $empty = Captcha::recaptchaSiteKey() !== null
            ? 'Tick the "I\'m not a robot" box.'
            : 'Type the security code shown in the picture.';

        return [
            'captcha.required' => $empty,
            'captcha.string' => $empty,
        ];
    }
}
