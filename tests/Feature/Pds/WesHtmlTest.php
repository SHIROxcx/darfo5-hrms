<?php

use App\Models\PdsWorkExperience;

// The Work Experience Sheet, the attachment to CS Form 212: each job's dates must print as the employee entered them.

/** The "Duration: ..." lines of a sheet holding these jobs. */
function wesDurations(array ...$jobs): array
{
    $user = pdsUser();
    foreach ($jobs as $order => $job) {
        PdsWorkExperience::create(['user_id' => $user->id, 'sort_order' => $order, 'position_title' => 'Agriculturist I'] + $job);
    }
    $rows = PdsWorkExperience::where('user_id', $user->id)->orderBy('sort_order')->get();
    $html = view('pds.wes', ['user' => $user, 'workExperiences' => $rows, 'govId' => null])->render();

    preg_match_all('#<li>Duration:(.*?)</li>#s', $html, $found);

    return array_map(fn (string $line) => trim(preg_replace('/\s+/', ' ', $line)), $found[1]);
}

test('the duration prints the full dates the employee entered', function () {
    expect(wesDurations(['date_from' => '2015-03-17', 'date_to' => '2016-08-24', 'is_present' => false]))
        ->toBe(['17 March 2015 – 24 August 2016']);
});

test('a current job ends in Present', function () {
    expect(wesDurations(['date_from' => '2015-03-17', 'date_to' => null, 'is_present' => true]))
        ->toBe(['17 March 2015 – Present']);
});

test('a blank date prints as blank, never as today', function () {
    $this->travelTo('2026-11-30');

    expect(wesDurations(
        ['date_from' => '2015-03-17', 'date_to' => null, 'is_present' => false],
        ['date_from' => null, 'date_to' => '2016-08-24', 'is_present' => false],
    ))->toBe(['17 March 2015 –', '– 24 August 2016']);
});
