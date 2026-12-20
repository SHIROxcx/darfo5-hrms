<?php

use App\Models\ApplicantProfile;
use App\Models\EmployeeProfile;
use App\Models\NewHireFile;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use App\Notifications\HiredNotification;
use App\Support\NewHireRequirements;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

// A hired applicant gets an email and a bell entry; the profile then says "hired" and lists the requirements to scan and upload.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }
    Storage::fake('local');
});

function nhUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(['is_approved' => true, 'email_verified_at' => now(), ...$attributes]);
    $user->assignRole($role);

    return $user;
}

/** An applicant who was hired through HR's Hire button, as a nonpermanent (or other) employee. */
function nhHired(string $type = 'cos'): User
{
    $user = nhUser('applicant', ['first_name' => 'Dina', 'last_name' => 'Lopez']);
    ApplicantProfile::create(['user_id' => $user->id, 'applicant_type' => 'new']);
    PdsPersonalInfo::create(['user_id' => $user->id, 'mobile_number' => '09171234567']);

    test()->actingAs(nhUser('admin'))->post(route('admin.applicants.hire', $user), [
        'employment_type' => $type, 'position' => 'Agriculturist I', 'division' => 'Planning Division',
        'section' => 'Planning Unit', 'salary_grade' => 11, 'date_hired' => '2027-01-04', 'employee_number' => null,
    ])->assertRedirect();
    auth()->logout();

    return $user->fresh();
}

function nhScan(string $name = 'scan.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($name, 100, 'application/pdf');
}

// ---- The email ---------------------------------------------------------------------------------------------------

it('emails and notifies the applicant when HR hires them, and points a nonpermanent hire to the requirements', function () {
    Notification::fake();

    $user = nhHired('cos');

    Notification::assertSentTo($user, HiredNotification::class, function ($notification) use ($user) {
        $mail = $notification->toMail($user);
        $bell = $notification->toDatabase($user);

        return $notification->via($user) === ['mail', 'database']
            && $mail->subject === 'You have been accepted - DA RFO 5 HRIS'
            && $mail->greeting === 'Congratulations, Dina!'
            && collect($mail->introLines)->contains(fn ($line) => str_contains($line, 'as Agriculturist I'))
            && collect($mail->introLines)->contains(fn ($line) => str_contains($line, 'requirements'))
            && $mail->actionUrl === url('/profile')
            && array_keys($bell) === ['message', 'url']
            && str_contains($bell['message'], 'requirements');
    });
});

it('says nothing about requirements to a permanent hire, and sends nothing when the hire is refused', function () {
    Notification::fake();

    $permanent = nhHired('permanent');
    Notification::assertSentTo($permanent, HiredNotification::class, function ($notification) use ($permanent) {
        return ! collect($notification->toMail($permanent)->introLines)->contains(fn ($line) => str_contains($line, 'requirements'))
            && ! str_contains($notification->toDatabase($permanent)['message'], 'requirements');
    });

    // Not confirmed their email: the hire is refused and nobody is told.
    $unconfirmed = nhUser('applicant', ['email_verified_at' => null]);
    ApplicantProfile::create(['user_id' => $unconfirmed->id, 'applicant_type' => 'new']);
    $this->actingAs(nhUser('admin'))->post(route('admin.applicants.hire', $unconfirmed), [
        'employment_type' => 'cos', 'position' => 'Agriculturist I', 'division' => 'Planning Division', 'date_hired' => '2027-01-04',
    ]);
    Notification::assertNotSentTo($unconfirmed, HiredNotification::class);
});

// ---- The profile -------------------------------------------------------------------------------------------------

it('shows a hired person the hired banner data and the requirements, without the forms HR provides', function () {
    $user = nhHired('jo');

    $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Profile/Show')
        ->where('newHire.position', 'Agriculturist I')
        ->where('newHire.hired_on', '2027-01-04')
        ->has('newHire.items', 14)
        ->where('newHire.required_total', 12)
        ->where('newHire.required_done', 0));

    $keys = collect(NewHireRequirements::ITEMS)->keys()->all();
    foreach (['letter_request', 'memorandum', 'bir_1901', 'bir_annex_a1', 'bir_1905'] as $excluded) {
        expect($keys)->not->toContain($excluded);
    }
    // The optional ones: the vaccination card and the TOR.
    expect(collect(NewHireRequirements::ITEMS)->filter(fn ($item) => ! $item[2])->keys()->all())->toBe(['vaccination_card', 'tor']);
});

it('has no requirements for a permanent hire, an ordinary employee or an applicant', function () {
    foreach ([nhHired('permanent'), nhUser('employee'), nhUser('applicant')] as $user) {
        expect(NewHireRequirements::forUser($user))->toBeNull();
    }

    $employee = nhUser('employee');
    EmployeeProfile::create(['user_id' => $employee->id, 'employment_type' => 'cos', 'position' => 'Aide', 'division' => 'X', 'date_hired' => '2020-01-01', 'is_active' => true]);
    $this->actingAs($employee)->get(route('profile.show'))->assertInertia(fn (Assert $page) => $page->where('newHire', null));
});

it('lets HR see the same list on the employee profile, with the files sent', function () {
    $user = nhHired();
    $this->actingAs($user)->post(route('new-hire-files.store', 'nbi'), ['file' => nhScan()])->assertRedirect();

    $this->actingAs(nhUser('admin'))->get(route('profile.show.user', $user->id))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('newHire.required_done', 1)
        ->where('newHire.items.13.key', 'nbi')
        ->where('newHire.items.13.file.original_name', 'scan.pdf'));
});

// ---- Uploading ---------------------------------------------------------------------------------------------------

it('lets the hired person upload a scan, and a new upload replaces the old file', function () {
    $user = nhHired();

    $this->actingAs($user)->post(route('new-hire-files.store', 'urinalysis'), ['file' => nhScan('first.pdf')])->assertRedirect();
    $first = NewHireFile::firstWhere(['user_id' => $user->id, 'requirement' => 'urinalysis']);
    Storage::disk('local')->assertExists($first->file_path);

    $this->actingAs($user)->post(route('new-hire-files.store', 'urinalysis'), ['file' => UploadedFile::fake()->image('second.png')])->assertRedirect();

    expect(NewHireFile::where('user_id', $user->id)->count())->toBe(1)
        ->and(NewHireFile::first()->original_name)->toBe('second.png');
    Storage::disk('local')->assertMissing($first->file_path);
    Storage::disk('local')->assertExists(NewHireFile::first()->file_path);
});

it('refuses a wrong file type, a big file, no file, an unknown requirement, and anyone who is not a nonpermanent new hire', function () {
    $user = nhHired();

    $this->actingAs($user)->post(route('new-hire-files.store', 'nbi'), ['file' => UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('file');
    $this->actingAs($user)->post(route('new-hire-files.store', 'nbi'), ['file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])->assertSessionHasErrors('file');
    $this->actingAs($user)->post(route('new-hire-files.store', 'nbi'), [])->assertSessionHasErrors('file');
    $this->actingAs($user)->post(route('new-hire-files.store', 'bir_1901'), ['file' => nhScan()])->assertNotFound();
    expect(NewHireFile::count())->toBe(0);

    foreach ([nhUser('employee'), nhUser('applicant'), nhHired('permanent')] as $other) {
        $this->actingAs($other)->post(route('new-hire-files.store', 'nbi'), ['file' => nhScan()])->assertForbidden();
    }
    auth()->logout();
    $this->post(route('new-hire-files.store', 'nbi'), ['file' => nhScan()])->assertRedirect(route('login'));
});

// ---- Opening and removing ----------------------------------------------------------------------------------------

it('lets only the owner and HR open a file, and only the owner remove it', function () {
    $user = nhHired();
    $this->actingAs($user)->post(route('new-hire-files.store', 'tin'), ['file' => nhScan('tin.pdf')]);
    $file = NewHireFile::first();

    $this->actingAs($user)->get(route('new-hire-files.show', $file))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->actingAs(nhUser('admin'))->get(route('new-hire-files.show', $file))->assertOk();
    $this->actingAs(nhUser('superadmin'))->get(route('new-hire-files.show', $file))->assertOk();
    $this->actingAs(nhUser('employee'))->get(route('new-hire-files.show', $file))->assertForbidden();
    $this->actingAs(nhHired())->get(route('new-hire-files.show', $file))->assertForbidden();
    $this->actingAs(nhUser('applicant'))->get(route('new-hire-files.show', $file))->assertForbidden();
    auth()->logout();
    $this->get(route('new-hire-files.show', $file))->assertRedirect(route('login'));

    $this->actingAs(nhUser('admin'))->delete(route('new-hire-files.destroy', $file))->assertForbidden();
    $this->actingAs(nhHired())->delete(route('new-hire-files.destroy', $file))->assertForbidden();
    expect(NewHireFile::count())->toBe(1);

    $this->actingAs($user)->delete(route('new-hire-files.destroy', $file))->assertRedirect();
    expect(NewHireFile::count())->toBe(0);
    Storage::disk('local')->assertMissing($file->file_path);
});

it('removes the scanned requirements from the disk when the account is deleted', function () {
    $user = nhHired();
    $this->actingAs($user)->post(route('new-hire-files.store', 'nbi'), ['file' => nhScan()])->assertRedirect();
    $path = NewHireFile::firstWhere('user_id', $user->id)->file_path;
    Storage::disk('local')->assertExists($path);

    $user->delete();

    Storage::disk('local')->assertMissing($path);
    expect(NewHireFile::count())->toBe(0);
});
