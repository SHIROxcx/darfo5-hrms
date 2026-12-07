<?php

use App\Models\EmployeeProfile;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use Spatie\Permission\Models\Role;

// Sign-up writes the account, the employment profile and the PDS record. If it stops after the first of them, the
// person must not be left with an account that has no profile (and an email that can no longer be registered).

beforeEach(fn () => Role::findOrCreate('employee'));

test('an account whose sign-up fails halfway is not left behind', function (string $model) {
    $model::creating(fn () => throw new RuntimeException('the database went away'));

    $this->post(route('register.store'), [
        'first_name' => 'Maria', 'middle_name' => '', 'last_name' => 'Dela Cruz', 'name_ext' => '',
        'email' => 'half.done@example.com', 'mobile_number' => '09171234567',
        'agency' => 'DA RFO 5', 'division' => 'Operations Division', 'section_unit' => 'Agribusiness Section',
        'position' => 'Agriculturist I', 'salary_grade' => 11, 'employment_type' => 'permanent', 'employee_number' => '',
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026',
    ])->assertStatus(500);

    expect(User::where('email', 'half.done@example.com')->exists())->toBeFalse()
        ->and(EmployeeProfile::count())->toBe(0)
        ->and(PdsPersonalInfo::count())->toBe(0);
})->with([
    'the profile fails' => [EmployeeProfile::class],
    'the PDS record fails' => [PdsPersonalInfo::class],
]);
