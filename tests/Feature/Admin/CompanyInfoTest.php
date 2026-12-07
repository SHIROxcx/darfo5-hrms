<?php

use App\Models\EmployeeProfile;
use Spatie\Permission\Models\Permission;

// The HR "company information" form writes employment_type (which the leave rules read), the employee number (which
// the public QR page and the PDS use) and free-text boxes. A bad value must be refused with a message, not crash the
// save or quietly lock the employee out of leave.

function companyHr(): App\Models\User
{
    $hr = memoAdmin('admin');
    $hr->givePermissionTo(Permission::findOrCreate('manage employees'));

    return $hr;
}

function companyPost($test, App\Models\User $employee, array $fields)
{
    return $test->actingAs(companyHr())->post("/profile/{$employee->id}/company", $fields);
}

test('HR can update an employee\'s company information', function () {
    $employee = pdsUser();
    EmployeeProfile::create(['user_id' => $employee->id]);

    companyPost($this, $employee, [
        'employee_number' => 'DA-0100', 'employment_type' => 'Permanent', 'position' => 'Agriculturist I',
        'salary_grade' => '11', 'division' => 'Operations Division', 'section' => 'Agribusiness Section', 'date_hired' => '2020-01-06',
    ])->assertSessionHasNoErrors();

    $profile = EmployeeProfile::where('user_id', $employee->id)->first();
    expect($profile->employee_number)->toBe('DA-0100')->and($profile->employment_type)->toBe('permanent');
});

test('an employment type the leave rules do not know is refused', function () {
    $employee = pdsUser();
    EmployeeProfile::create(['user_id' => $employee->id, 'employment_type' => 'permanent']);

    companyPost($this, $employee, ['employment_type' => 'regular'])->assertSessionHasErrors('employment_type');

    expect(EmployeeProfile::where('user_id', $employee->id)->value('employment_type'))->toBe('permanent');
});

test('an employee number that another employee has is refused, and one\'s own number is accepted', function () {
    EmployeeProfile::create(['user_id' => pdsUser()->id, 'employee_number' => 'DA-0001']);
    $employee = pdsUser();
    EmployeeProfile::create(['user_id' => $employee->id, 'employee_number' => 'DA-0002']);

    companyPost($this, $employee, ['employee_number' => 'DA-0001'])->assertSessionHasErrors('employee_number');
    companyPost($this, $employee, ['employee_number' => 'DA-0002'])->assertSessionHasNoErrors();
});

test('text longer than its box is refused instead of crashing', function (string $field, int $max) {
    $employee = pdsUser();
    EmployeeProfile::create(['user_id' => $employee->id]);

    companyPost($this, $employee, [$field => str_repeat('a', $max + 1)])->assertSessionHasErrors($field);
})->with([
    'employee number (same limit as the PDS box)' => ['employee_number', 30],
    'position' => ['position', 255],
    'division' => ['division', 255],
    'section' => ['section', 255],
    'salary grade' => ['salary_grade', 10],
]);

test('an employee cannot edit company information, not even their own', function () {
    $employee = pdsUser();
    EmployeeProfile::create(['user_id' => $employee->id]);

    $this->actingAs($employee)->post("/profile/{$employee->id}/company", ['position' => 'Director'])->assertForbidden();
});
