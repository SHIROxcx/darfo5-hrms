<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;

/** The time HR chooses for a scheduled memo or announcement: typed and shown in the office's time zone, kept in UTC. */
final class PublishTime
{
    /** What <input type="datetime-local"> sends and reads. */
    private const FORMAT = 'Y-m-d\TH:i';

    public static function rules(): array
    {
        return ['bail', 'nullable', 'date_format:'.self::FORMAT, function (string $attribute, mixed $value, Closure $fail) {
            $at = self::parse($value);
            if (! $at->isFuture()) {
                $fail('Choose a time that is still ahead.');
            } elseif ($at->gt(now()->addYear())) {
                // A mistyped year. The live database also cannot keep a time past 2038.
                $fail('Choose a time within the next year.');
            }
        }];
    }

    public static function parse(?string $value): ?Carbon
    {
        return $value === null || $value === '' ? null : Carbon::createFromFormat('!'.self::FORMAT, $value, config('memos.timezone'))->utc();
    }

    public static function local(?CarbonInterface $at): ?string
    {
        return $at?->copy()->setTimezone(config('memos.timezone'))->format(self::FORMAT);
    }
}
