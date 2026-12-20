<?php

use App\Services\PdsPdfService;

// Every PDF is drawn by a headless browser, a few seconds of the server's time each. One signed-in person must not
// be able to ask for them faster than the server can draw them, and one bulk download is capped.

test('PDS previews are limited to 20 a minute for each person', function () {
    $this->mock(PdsPdfService::class, function ($mock) {
        $mock->shouldReceive('buildPdf')->andReturn('%PDF-1.4');
    });
    $user = pdsUser();

    foreach (range(1, 20) as $request) {
        $this->actingAs($user)->get('/pds/preview')->assertOk();
    }

    $this->actingAs($user)->get('/pds/preview')->assertStatus(429);
});

test('every employee-facing PDF route is throttled', function (string $name) {
    expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('throttle:20,1');
})->with([
    'pds.preview', 'pds.download', 'pds.wes.preview', 'pds.wes.download',
    'service-records.pdf.preview', 'service-records.pdf.download',
    'profile-summary.preview', 'profile-summary.download',
]);

test('a bulk Service Record download is capped at 20 employees', function () {
    $tokens = array_map(fn () => (string) Illuminate\Support\Str::uuid(), range(1, 21));

    $this->actingAs(memoAdmin('admin'))
        ->post('/admin/service-records/pdf/bulk', ['user_tokens' => $tokens])
        ->assertSessionHasErrors('user_tokens');
});
