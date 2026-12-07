<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

// The employee screen is for employees. HR must not be able to revoke, deactivate or delete an HR or superadmin
// account (or their own) by calling the same routes with another id.

test('HR cannot change, revoke or delete an HR or superadmin account', function (string $method, string $suffix, string $targetRole) {
    $hr = memoAdmin('admin');
    $target = memoAdmin($targetRole);

    $this->actingAs($hr)->{$method}("/admin/employees/{$target->id}{$suffix}")->assertForbidden();

    expect(User::find($target->id))->not->toBeNull()
        ->and(User::find($target->id)->is_approved)->toBeTrue();
})->with([
    'delete a superadmin' => ['delete', '', 'superadmin'],
    'delete another HR' => ['delete', '', 'admin'],
    'revoke a superadmin' => ['post', '/toggle-approval', 'superadmin'],
    'revoke another HR' => ['post', '/toggle-approval', 'admin'],
    'deactivate another HR' => ['post', '/toggle-active', 'admin'],
    'approve another HR' => ['post', '/approve', 'admin'],
]);

test('HR cannot delete or revoke their own account from the employee screen', function (string $method, string $suffix) {
    $hr = memoAdmin('admin');

    $this->actingAs($hr)->{$method}("/admin/employees/{$hr->id}{$suffix}")->assertForbidden();

    expect(User::find($hr->id)->is_approved)->toBeTrue();
})->with([
    'delete' => ['delete', ''],
    'revoke' => ['post', '/toggle-approval'],
]);

test('deleting an employee removes their uploaded PDS files and leaves other people\'s alone', function () {
    $employee = pdsUser();
    $other = pdsUser();
    Storage::disk('local')->put("pds/{$employee->id}/trainings/certificate.pdf", 'x');
    Storage::disk('local')->put("pds/{$other->id}/trainings/certificate.pdf", 'x');

    $this->actingAs(memoAdmin('admin'))->delete("/admin/employees/{$employee->id}")->assertRedirect();

    expect(User::find($employee->id))->toBeNull();
    Storage::disk('local')->assertMissing("pds/{$employee->id}/trainings/certificate.pdf");
    Storage::disk('local')->assertExists("pds/{$other->id}/trainings/certificate.pdf");
});
