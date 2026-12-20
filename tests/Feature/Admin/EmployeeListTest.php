<?php

use App\Models\EmployeeProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// HR's Employees list sends every employee at once, so each row carries only what the list shows (a thousand people made the
// page over a megabyte when it sent whole rows).

it('lists employees with only the fields the page shows, and no applicant', function () {
    foreach (['admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
    $hr = User::factory()->create(['is_approved' => true, 'email_verified_at' => now()]);
    $hr->assignRole('admin');
    $employee = User::factory()->create(['is_approved' => true, 'email_verified_at' => now()]);
    $employee->assignRole('employee');
    EmployeeProfile::create(['user_id' => $employee->id, 'employee_number' => 'DA-0001', 'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'ORD']);
    User::factory()->create(['is_approved' => true, 'email_verified_at' => now()])->assignRole('applicant');

    $this->actingAs($hr)->get(route('admin.employees.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Employees/Index')
        ->has('employees', 1)
        ->where('employees.0.id', $employee->id)
        ->where('employees.0.employee_profile.employee_number', 'DA-0001')
        ->where('employees.0.employee_profile.position', 'Agriculturist I')
        ->where('employees.0.employee_profile.is_active', true)
        ->where('employees.0', fn ($row) => collect($row)->keys()->sort()->values()->all() === collect([
            'id', 'public_token', 'first_name', 'last_name', 'name_ext', 'email', 'photo', 'is_approved', 'access_revoked_at',
            'email_verified_at', 'created_at', 'employee_profile',
        ])->sort()->values()->all()));
});
