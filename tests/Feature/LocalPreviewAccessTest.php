<?php

use Illuminate\Support\Facades\Route;

// The browser previews of the printed forms exist only on developer computers, where the database may still hold real
// people. Only the owner or HR may open someone's.

beforeEach(function () {
    // routes/web.php registers the previews only when the app says it is local.
    app()->detectEnvironment(fn () => 'local');
    Route::middleware('web')->group(base_path('routes/web.php'));
});

test('an employee cannot preview another employee\'s service record', function () {
    $other = pdsUser();

    $this->actingAs(pdsUser())->get("/service-records/html-preview/{$other->id}")->assertForbidden();
});

test('the owner can preview their own service record', function () {
    $owner = pdsUser();

    $this->actingAs($owner)->get('/service-records/html-preview')->assertOk();
    $this->actingAs($owner)->get("/service-records/html-preview/{$owner->id}")->assertOk();
});

test('HR and the superadmin can preview an employee\'s service record', function (string $role) {
    $owner = pdsUser();

    $this->actingAs(memoAdmin($role))->get("/service-records/html-preview/{$owner->id}")->assertOk();
})->with(['admin', 'superadmin']);
