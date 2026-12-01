<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The security code on the login and sign-up pages: a few letters and numbers drawn into a picture that a person types back.
 *
 * The session keeps only a HASH of the answer, when it was made and when it stops being good, never the letters. Every
 * picture can be tried once (a wrong try uses it up), so guessing costs one picture request each, and those are limited per
 * address. The letters touch, the lines share their colours and the whole picture is bent, to slow down programs that read
 * pictures; modern AI can still read it, so it is one lock among several (rate limits, HR approval, two-factor).
 * Drawn with PHP's GD library; if the server's PHP has no GD it falls back to an SVG, a weaker picture (the letters are
 * readable in the file) that still keeps the page working.
 */
final class Captcha
{
    public const SESSION_KEY = 'captcha';

    /** The name of a box on the forms that people never see or reach. A program that fills every box gives itself away. */
    public const TRAP_FIELD = 'hris_hp';

    /** The picture's background colour. */
    private const PAPER = [238, 244, 238];

    public static function enabled(): bool
    {
        return (bool) config('captcha.enabled');
    }

    /** The public reCAPTCHA key when Google's check is chosen and set up, else null: then the picture is used. */
    public static function recaptchaSiteKey(): ?string
    {
        $site = config('captcha.recaptcha.site_key');

        return config('captcha.driver') === 'recaptcha' && filled($site) && filled(config('captcha.recaptcha.secret_key'))
            ? (string) $site
            : null;
    }

    /**
     * Ask Google whether the "I'm not a robot" answer is genuine. Each answer works once, for two minutes. Not reaching
     * Google counts as "no": a check that cannot run must not let everyone through (switch CAPTCHA_DRIVER back instead).
     */
    public static function passesRecaptcha(mixed $answer): bool
    {
        if (! is_string($answer) || $answer === '' || strlen($answer) > 4000) {
            return false;
        }

        try {
            return Http::asForm()->timeout(8)->withOptions(self::googleHttpOptions())->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('captcha.recaptcha.secret_key'),
                'response' => $answer,
            ])->json('success') === true;
        } catch (ConnectionException $exception) {
            Log::warning('Captcha: Google could not be reached to check reCAPTCHA. If this goes on, set CAPTCHA_DRIVER=picture in .env. '.$exception->getMessage());

            return false;
        }
    }

    /**
     * Extra settings for the call to Google. PHP on Windows (WAMP in particular) often has no list of trusted
     * certificates and then refuses every secure connection (cURL error 60), so this has it use Windows' own list.
     * The certificate is still checked.
     *
     * @return array<string, mixed>
     */
    public static function googleHttpOptions(): array
    {
        return PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')
            ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]
            : [];
    }

    /** What the session stores for an answer: a keyed hash, so the letters themselves are never written anywhere. */
    public static function hash(string $code): string
    {
        return hash_hmac('sha256', self::normalize($code), (string) config('app.key'));
    }

    /** Make a new code, remember its hash and when it stops being good, and return the code so it can be drawn. */
    public static function issue(): string
    {
        $alphabet = (string) config('captcha.alphabet');
        $code = '';
        for ($i = 0; $i < (int) config('captcha.length'); $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        session()->put(self::SESSION_KEY, [
            'hash' => self::hash($code),
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinutes((int) config('captcha.minutes_valid'))->timestamp,
        ]);

        return $code;
    }

    /** True only for the right answer to the picture last issued in this session. Every call uses that picture up. */
    public static function check(mixed $answer): bool
    {
        $stored = session()->pull(self::SESSION_KEY);

        if (! is_array($stored) || ! is_string($answer) || trim($answer) === '' || mb_strlen($answer) > 20) {
            return false;
        }

        if (($stored['expires_at'] ?? 0) < now()->timestamp) {
            return false;
        }

        // Answered sooner than a person can read and type.
        if (($stored['issued_at'] ?? 0) > now()->timestamp - (int) config('captcha.min_seconds')) {
            return false;
        }

        return hash_equals((string) ($stored['hash'] ?? ''), self::hash($answer));
    }

    /**
     * The picture for a code.
     *
     * @return array{body: string, mime: string}
     */
    public static function render(string $code, bool $forceSvg = false): array
    {
        if (! $forceSvg && function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            return ['body' => self::png($code), 'mime' => 'image/png'];
        }

        if (! $forceSvg) {
            Log::warning('Captcha: the PHP "gd" extension is not enabled, so the security code is drawn as a weaker SVG. Turn on extension=gd in php.ini.');
        }

        return ['body' => self::svg($code), 'mime' => 'image/svg+xml'];
    }

    private static function normalize(string $text): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $text));
    }

    private static function png(string $code): string
    {
        $width = (int) config('captcha.width');
        $height = (int) config('captcha.height');
        $image = imagecreatetruecolor($width, $height);

        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, ...self::PAPER));

        // Letters: GD's built-in font, enlarged, tilted, nudged, and placed so close that tilted neighbours touch. Each is
        // stamped twice, a little apart, so it is bolder than the lines and a person can still follow it. Transparent
        // background, so none cuts a corner off another.
        $length = strlen($code);
        $advance = 30;
        $left = intdiv($width - $advance * $length, 2) - 4;
        for ($i = 0; $i < $length; $i++) {
            $x = $left + $i * $advance + random_int(-2, 2);
            $y = random_int(7, 11);
            $angle = random_int(-16, 16);
            $ink = self::ink();
            self::glyph($image, $code[$i], $x, $y, $angle, $ink);
            self::glyph($image, $code[$i], $x + 2, $y, $angle, $ink);
        }

        // Noise in the SAME inks as the letters, so no brightness or colour filter can remove it.
        imagealphablending($image, true);
        imagesetthickness($image, 2);
        // One line across the upper part and one across the lower: two lines on the same path read as one thick bar.
        foreach ([[18, 28], [$height - 28, $height - 18]] as [$top, $bottom]) {
            imageline($image, 0, random_int($top, $bottom), $width - 1, random_int($top, $bottom), imagecolorallocate($image, ...self::ink()));
        }
        for ($i = 0; $i < 100; $i++) {
            imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), imagecolorallocate($image, ...self::ink()));
        }

        ob_start();
        imagepng(self::bend($image));

        return (string) ob_get_clean();
    }

    /** @return array{int, int, int} a random dark colour, used for letters and noise alike */
    private static function ink(): array
    {
        return [random_int(10, 80), random_int(10, 80), random_int(10, 80)];
    }

    /** The picture bent along a random wave: every column of pixels moves a little up or down. */
    private static function bend(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $bent = imagecreatetruecolor($width, $height);
        imagefilledrectangle($bent, 0, 0, $width, $height, imagecolorallocate($bent, ...self::PAPER));

        $amplitude = random_int(2, 4);
        $length = random_int(55, 90);
        $start = random_int(0, 628) / 100;
        for ($x = 0; $x < $width; $x++) {
            imagecopy($bent, $source, $x, (int) round($amplitude * sin($x / $length * 2 * M_PI + $start)), $x, 0, 1, $height);
        }

        return $bent;
    }

    /** One enlarged, tilted letter drawn onto the picture at x, y. */
    private static function glyph(GdImage $target, string $char, int $x, int $y, int $angle, array $rgb): void
    {
        $font = 5;
        $scale = 3;
        $glyphWidth = imagefontwidth($font);
        $glyphHeight = imagefontheight($font);

        $small = self::transparentImage($glyphWidth, $glyphHeight);
        imagechar($small, $font, 0, 0, $char, imagecolorallocate($small, ...$rgb));

        $big = self::transparentImage($glyphWidth * $scale, $glyphHeight * $scale);
        imagecopyresized($big, $small, 0, 0, 0, 0, $glyphWidth * $scale, $glyphHeight * $scale, $glyphWidth, $glyphHeight);

        $tilted = imagerotate($big, $angle, imagecolorallocatealpha($big, 0, 0, 0, 127));
        imagealphablending($target, true);
        imagecopy($target, $tilted, $x, $y, 0, 0, imagesx($tilted), imagesy($tilted));
    }

    private static function transparentImage(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }

    private static function svg(string $code): string
    {
        $width = (int) config('captcha.width');
        $height = (int) config('captcha.height');
        $length = strlen($code);
        $slot = ($width - 24) / $length;

        $parts = ["<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$width}\" height=\"{$height}\" viewBox=\"0 0 {$width} {$height}\">", '<rect width="100%" height="100%" fill="#eef4ee"/>'];

        for ($i = 0; $i < 4; $i++) {
            $parts[] = sprintf('<line x1="0" y1="%d" x2="%d" y2="%d" stroke="rgb(%d,%d,%d)" stroke-width="1.5"/>',
                random_int(16, $height - 16), $width, random_int(16, $height - 16), ...self::ink());
        }

        for ($i = 0; $i < $length; $i++) {
            $x = (int) (12 + $slot * $i + $slot / 2);
            $y = (int) ($height * 0.68) + random_int(-5, 5);
            $parts[] = sprintf('<text x="%d" y="%d" transform="rotate(%d %d %d)" font-family="monospace" font-size="38" font-weight="bold" text-anchor="middle" fill="rgb(%d,%d,%d)">%s</text>',
                $x, $y, random_int(-18, 18), $x, $y, ...[...self::ink(), htmlspecialchars($code[$i], ENT_XML1)]);
        }

        $parts[] = '</svg>';

        return implode('', $parts);
    }
}
