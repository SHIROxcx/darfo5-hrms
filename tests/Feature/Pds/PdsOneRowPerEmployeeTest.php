<?php

use App\Models\EmployeeProfile;
use App\Models\PdsFamilyBackground;
use App\Models\PdsGovernmentId;
use App\Models\PdsOtherInfo;
use App\Models\PdsPersonalInfo;
use App\Models\PdsQuestion;
use Illuminate\Database\QueryException;

// These tables hold one row per employee and the app reads them with first(). The database itself must refuse a
// second row: a double click or two open tabs saving at once can otherwise create one.

test('the migration stops and names the rows, deleting nothing, when duplicates already exist', function () {
    $migration = require database_path('migrations/2026_12_01_150000_allow_one_row_per_employee.php');
    $migration->down();

    $user = pdsUser();
    PdsQuestion::create(['user_id' => $user->id]);
    PdsQuestion::create(['user_id' => $user->id]);

    expect(fn () => $migration->up())->toThrow(RuntimeException::class, "pds_questions (user_id {$user->id})")
        ->and(PdsQuestion::where('user_id', $user->id)->count())->toBe(2);
});

test('the database refuses a second row for the same employee', function (string $model) {
    $user = pdsUser();
    $model::create(['user_id' => $user->id]);

    expect(fn () => $model::create(['user_id' => $user->id]))->toThrow(QueryException::class);
})->with([
    EmployeeProfile::class,
    PdsPersonalInfo::class,
    PdsFamilyBackground::class,
    PdsOtherInfo::class,
    PdsQuestion::class,
    PdsGovernmentId::class,
]);
