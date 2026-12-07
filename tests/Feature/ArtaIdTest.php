<?php

use App\Models\Division;
use App\Models\EmployeeProfile;
use App\Models\PdsGovernmentId;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use App\Services\IdCardPdfService;
use App\Services\IdCardService;
use Illuminate\Support\Facades\Storage;

/** An employee whose card has everything it prints. */
function artaEmployee(): User
{
    $user = pdsUser();
    $user->update(['first_name' => 'JUAN', 'last_name' => 'DELA CRUZ']);

    Division::firstOrCreate(['name' => 'Research Division'], ['abbreviation' => 'RD']);
    EmployeeProfile::create([
        'user_id' => $user->id, 'employee_number' => "DA-{$user->id}", 'employment_type' => 'permanent',
        'position' => 'Agriculturist I', 'division' => 'Research Division',
    ]);
    Storage::disk('public')->put("photos/{$user->id}.png", 'photo');
    $user->update(['photo' => "photos/{$user->id}.png"]);
    Storage::disk('local')->put("pds/{$user->id}/signature.png", 'signature');
    PdsGovernmentId::create(['user_id' => $user->id, 'signature' => "pds/{$user->id}/signature.png"]);

    return $user;
}

test('guests and employees cannot open the ARTA ID', function () {
    $employee = artaEmployee();

    $this->get("/admin/arta-id/preview/{$employee->public_token}")->assertRedirect('/login');
    $this->get("/admin/arta-id/download/{$employee->public_token}")->assertRedirect('/login');

    $this->actingAs(pdsUser())->get("/admin/arta-id/preview/{$employee->public_token}")->assertForbidden();
    $this->actingAs(pdsUser())->get("/admin/arta-id/download/{$employee->public_token}")->assertForbidden();
});

test('an unknown token is not found', function () {
    $this->actingAs(memoAdmin('admin'))
        ->get('/admin/arta-id/preview/not-a-real-token')
        ->assertNotFound();
});

test('a superadmin can open the card preview, on the 6.8 by 5.3 inch print sheet', function () {
    $employee = artaEmployee();

    $this->actingAs(memoAdmin('superadmin'))
        ->get("/admin/arta-id/preview/{$employee->public_token}")
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->assertSee("Employee No.: DA-{$employee->id}")
        ->assertSee('size: 6.8in 5.3in');
});

test('the card shrinks long text so it cannot run under the QR code', function () {
    // The shrinking itself needs a real browser; this keeps the card from losing it.
    $employee = artaEmployee();

    $this->actingAs(memoAdmin('admin'))
        ->get("/admin/arta-id/preview/{$employee->public_token}")
        ->assertSee('calc(16pt * var(--fit, 1))', false)
        ->assertSee('calc(10pt * var(--fit, 1))', false)
        ->assertSee('calc(12pt * var(--fit, 1))', false)
        ->assertSee("setProperty('--fit'", false);
});

test('an unfinished card cannot be downloaded or printed, and says what is missing', function () {
    $employee = artaEmployee();
    $admin = memoAdmin('admin');

    $this->actingAs($admin)->get("/admin/arta-id/preview/{$employee->public_token}")
        ->assertDontSee('Not ready to print');

    $employee->update(['photo' => null]);
    $this->partialMock(IdCardPdfService::class)->shouldNotReceive('pdf');

    $this->actingAs($admin)->get("/admin/arta-id/download/{$employee->public_token}")
        ->assertStatus(422)
        ->assertSee('Not ready to print. Add: Profile photo.');

    $this->actingAs($admin)->get("/admin/arta-id/preview/{$employee->public_token}")
        ->assertOk()
        ->assertSee('Not ready to print. Add: Profile photo.')
        ->assertSee('#id-card-wrapper { display: none !important; }', false);
});

test('the QR code opens the one configured address, whatever address HR used', function () {
    config(['app.id_qr_url' => 'https://hris.example.test/']);

    expect(app(IdCardService::class)->verifyUrl('DA-1'))->toBe('https://hris.example.test/employee/DA-1');
});

test('scanning a card whose employee number has a slash finds the person', function () {
    $employee = artaEmployee();
    $employee->employeeProfile()->update(['employee_number' => 'DA/5-001']);
    config(['app.id_qr_url' => 'http://localhost']);

    $this->get(app(IdCardService::class)->verifyUrl('DA/5-001'))
        ->assertInertia(fn ($page) => $page->where('found', true)->where('employee.name', 'JUAN DELA CRUZ'));
});

test('scanning a card shows the holder HR recorded, not someone who typed the same number in a PDS', function () {
    $other = pdsUser();
    PdsPersonalInfo::create(['user_id' => $other->id, 'agency_employee_no' => 'DA-77']);
    $holder = artaEmployee();
    $holder->employeeProfile()->update(['employee_number' => 'DA-77']);

    $this->get('/employee/DA-77')
        ->assertInertia(fn ($page) => $page->where('employee.name', 'JUAN DELA CRUZ'));
});

test('HR downloads the printable sheet as a PDF named after the employee', function () {
    $employee = artaEmployee();

    $this->mock(IdCardPdfService::class)
        ->shouldReceive('pdf')
        ->once()
        ->andReturn('%PDF-1.4 fake');

    $response = $this->actingAs(memoAdmin('admin'))
        ->get("/admin/arta-id/download/{$employee->public_token}");

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('DARFO5_JUAN_DELA_CRUZ_')
        ->toContain('.pdf');

    expect($response->getContent())->toStartWith('%PDF-1.4');
});
