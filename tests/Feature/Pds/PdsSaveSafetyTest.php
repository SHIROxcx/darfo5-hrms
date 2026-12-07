<?php

use App\Models\EmployeeProfile;
use App\Models\PdsChild;
use App\Models\PdsEducation;
use App\Models\PdsEligibility;
use App\Models\PdsPersonalInfo;
use App\Models\PdsReference;
use App\Models\PdsTraining;
use App\Models\PdsVoluntaryWork;
use App\Models\PdsWorkExperience;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// A PDS save replaces a whole list of rows. If it stops halfway (a database error, a full disk) the employee must
// still have the rows and files they had before, and nothing may be left half-saved.

dataset('pds list sections', [
    'family' => ['family', PdsChild::class, ['full_name' => 'Old Child', 'sort_order' => 0]],
    'education' => ['education', PdsEducation::class, ['level' => 'College', 'school_name' => 'Old School']],
    'eligibility' => ['eligibility', PdsEligibility::class, ['career_service' => 'Old CSP', 'sort_order' => 0]],
    'work experience' => ['work_experience', PdsWorkExperience::class, ['position_title' => 'Old job', 'sort_order' => 0]],
    'voluntary work' => ['voluntary_work', PdsVoluntaryWork::class, ['organization_name' => 'Old org', 'sort_order' => 0]],
    'trainings' => ['trainings', PdsTraining::class, ['title' => 'Old training', 'sort_order' => 0]],
    'references' => ['references', PdsReference::class, ['name' => 'Old Ref', 'address' => 'Naga', 'telephone' => '09171234567', 'sort_order' => 0]],
]);

test('a save that fails halfway keeps the rows the employee already had', function (string $section, string $model, array $old) {
    $user = pdsUser();
    $model::create($old + ['user_id' => $user->id]);

    $model::creating(fn () => throw new RuntimeException('the database went away'));

    $this->actingAs($user)->post("/pds/save/{$section}", pdsSectionPayload($section))->assertStatus(500);

    expect($model::where('user_id', $user->id)->count())->toBe(1);
})->with('pds list sections');

test('files stored by a save that fails are removed again', function (string $label) {
    Storage::fake('local');
    [$model] = pdsAttachmentSections()[$label];
    $section = pdsAttachmentRoute($label);
    $model::creating(fn () => throw new RuntimeException('the database went away'));

    $payload = pdsSectionPayload($section) + ['attachments' => [UploadedFile::fake()->create('certificate.pdf', 50, 'application/pdf')]];

    $this->actingAs(pdsUser())->post("/pds/save/{$section}", $payload)->assertStatus(500);

    expect(Storage::disk('local')->allFiles())->toBe([]);
})->with('pds attachment sections');

test('removing every row of a section clears it instead of crashing', function (string $label) {
    [$model] = pdsAttachmentSections()[$label];
    $section = pdsAttachmentRoute($label);
    $user = pdsUser();
    pdsAttachedRow($label, $user->id, "pds/{$user->id}/{$section}/old.pdf");

    $this->actingAs($user)->post("/pds/save/{$section}", [])->assertSessionHasNoErrors()->assertRedirect();

    expect($model::where('user_id', $user->id)->count())->toBe(0);
})->with('pds attachment sections');

test('an employee number that another employee already has is refused with a message', function () {
    EmployeeProfile::create(['user_id' => pdsUser()->id, 'employee_number' => 'DA-0001']);
    $user = pdsUser();
    EmployeeProfile::create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post('/pds/save/personal', ['agency_employee_no' => 'DA-0001'] + pdsSectionPayload('personal'))
        ->assertSessionHasErrors('agency_employee_no');

    // Refused before anything was written: not even the name was saved.
    expect(User::find($user->id)->last_name)->not->toBe('Cruz');
});

test('an employee can save their own employee number again', function () {
    $user = pdsUser();
    EmployeeProfile::create(['user_id' => $user->id, 'employee_number' => 'DA-0002']);

    $this->actingAs($user)
        ->post('/pds/save/personal', ['agency_employee_no' => 'DA-0002'] + pdsSectionPayload('personal'))
        ->assertSessionHasNoErrors();

    expect(PdsPersonalInfo::where('user_id', $user->id)->value('agency_employee_no'))->toBe('DA-0002');
});

test('a personal save that fails halfway does not change the name', function () {
    $user = pdsUser();
    PdsPersonalInfo::saving(fn () => throw new RuntimeException('the database went away'));

    $this->actingAs($user)->post('/pds/save/personal', pdsSectionPayload('personal'))->assertStatus(500);

    expect(User::find($user->id)->last_name)->not->toBe('Cruz');
});
