<?php

use App\Support\PublishTime;

test('a Manila time is stored as UTC and shown as Manila again', function () {
    $at = PublishTime::parse('2026-12-10T08:00');

    expect($at->toIso8601String())->toBe('2026-12-10T00:00:00+00:00')
        ->and(PublishTime::local($at))->toBe('2026-12-10T08:00')
        ->and(PublishTime::parse(''))->toBeNull()
        ->and(PublishTime::parse(null))->toBeNull();
});
