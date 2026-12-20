<?php

use App\Models\ApplicantDocument;
use App\Models\ApplicantPosition;
use App\Models\Position;
use App\Models\User;
use App\Services\ApplicantApplicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

// What an applicant tells HR: new or past DA employee, the COS/JO survey answers, positions held and wanted, and
// trainings and certificates with files. Sign-up and the My Application page share one set of rules.

beforeEach(function () {
    foreach (['superadmin', 'admin', 'employee', 'applicant'] as $role) {
        Role::findOrCreate($role);
    }

    foreach (['Administrative Aide III' => 4, 'Agriculturist I' => 11, 'Information Systems Analyst' => 15] as $title => $grade) {
        Position::create(['title' => $title, 'salary_grade' => $grade]);
    }

    Storage::fake('local');
});

/** The account boxes every sign-up has. */
function signUpBase(array $overrides = []): array
{
    return array_merge([
        'account_type' => 'applicant', 'applicant_type' => 'new',
        'first_name' => 'Maria', 'middle_name' => '', 'last_name' => 'Santos', 'name_ext' => '',
        'email' => 'maria.santos@example.com', 'mobile_number' => '09171234567',
        'password' => 'Str0ng!Passw0rd#2026', 'password_confirmation' => 'Str0ng!Passw0rd#2026',
    ], $overrides);
}

/** The survey answers of a past employee, as the page posts them (one blank past-position row included). */
function surveyAnswers(array $overrides = []): array
{
    return array_merge([
        'applicant_type' => 'past_employee',
        'employment_status' => 'COS', 'present_division' => 'Finance Division', 'present_unit' => 'Accounting Unit',
        'present_position' => 'Administrative Aide III', 'monthly_rate' => '14500', 'first_hired_on' => '2021-03',
        'stay_preference' => 'change',
        'desired_positions' => ['Agriculturist I', ''],
        'past_positions' => [
            ['position' => 'Administrative Aide III', 'division' => 'Finance Division', 'unit' => 'Accounting Unit', 'year_from' => '2021', 'year_to' => '2023'],
            ['position' => '', 'division' => '', 'unit' => '', 'year_from' => '', 'year_to' => ''],
        ],
    ], $overrides);
}

function makeApplicant(string $type = 'new', array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_approved' => true, 'email_verified_at' => now()], $attributes));
    $user->assignRole('applicant');
    $user->applicantProfile()->create(['applicant_type' => $type]);

    return $user;
}

test('a past employee\'s survey answers are saved at sign-up, and a blank row is dropped', function () {
    $this->post(route('register.store'), signUpBase(surveyAnswers()))->assertSessionHasNoErrors();

    $user = User::where('email', 'maria.santos@example.com')->firstOrFail();
    $profile = $user->applicantProfile;

    expect($profile->applicant_type)->toBe('past_employee')
        ->and($profile->employment_status)->toBe('COS')
        ->and($profile->present_division)->toBe('Finance Division')
        ->and($profile->present_unit)->toBe('Accounting Unit')
        ->and($profile->present_position)->toBe('Administrative Aide III')
        ->and((float) $profile->monthly_rate)->toBe(14500.0)
        ->and($profile->first_hired_on->format('Y-m-d'))->toBe('2021-03-01')
        ->and($profile->stay_preference)->toBe('change')
        ->and($user->applicantPositions()->where('kind', ApplicantPosition::PAST)->count())->toBe(1)
        ->and($user->applicantPositions()->where('kind', ApplicantPosition::DESIRED)->pluck('position')->all())->toBe(['Agriculturist I']);
});

test('a new applicant is asked nothing more, and past-employee answers sent with it are ignored', function () {
    $this->post(route('register.store'), signUpBase(surveyAnswers(['applicant_type' => 'new'])))->assertSessionHasNoErrors();

    $user = User::where('email', 'maria.santos@example.com')->firstOrFail();

    expect($user->applicantProfile->applicant_type)->toBe('new')
        ->and($user->applicantProfile->employment_status)->toBeNull()
        ->and($user->applicantPositions()->count())->toBe(0);
});

test('someone who wants to stay is not asked for, and does not keep, positions they want', function () {
    $this->post(route('register.store'), signUpBase(surveyAnswers(['stay_preference' => 'stay'])))->assertSessionHasNoErrors();

    $user = User::where('email', 'maria.santos@example.com')->firstOrFail();

    expect($user->applicantPositions()->where('kind', ApplicantPosition::DESIRED)->count())->toBe(0);
});

test('someone open to both may choose no position', function () {
    $this->post(route('register.store'), signUpBase(surveyAnswers(['stay_preference' => 'open', 'desired_positions' => []])))
        ->assertSessionHasNoErrors();
});

test('a past employee\'s answers are checked', function (array $overrides, string $field) {
    $this->post(route('register.store'), signUpBase(surveyAnswers($overrides)))->assertSessionHasErrors($field);

    expect(User::where('email', 'maria.santos@example.com')->exists())->toBeFalse();
})->with([
    'no employment status' => [['employment_status' => ''], 'employment_status'],
    'no present position' => [['present_position' => ''], 'present_position'],
    'no month first hired' => [['first_hired_on' => ''], 'first_hired_on'],
    'first hired in the future' => [['first_hired_on' => '2999-01'], 'first_hired_on'],
    'first hired before 1950' => [['first_hired_on' => '1900-01'], 'first_hired_on'],
    'first hired is not a month' => [['first_hired_on' => '2021-13'], 'first_hired_on'],
    'no stay answer' => [['stay_preference' => ''], 'stay_preference'],
    'unknown stay answer' => [['stay_preference' => 'maybe'], 'stay_preference'],
    'wants a different position but chose none' => [['desired_positions' => ['', '']], 'desired_positions'],
    'three wanted positions' => [['desired_positions' => ['Agriculturist I', 'Administrative Aide III', 'Information Systems Analyst']], 'desired_positions'],
    'a wanted position that is not on the list' => [['desired_positions' => ['Chief Wizard']], 'desired_positions.0'],
    'the same wanted position twice' => [['desired_positions' => ['Agriculturist I', 'Agriculturist I']], 'desired_positions.0'],
    'a past position with no title' => [['past_positions' => [['position' => '', 'division' => 'Finance', 'unit' => '', 'year_from' => '2020', 'year_to' => '2021']]], 'past_positions.0.position'],
    'years the wrong way round' => [['past_positions' => [['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '2023', 'year_to' => '2021']]], 'past_positions.0.year_to'],
    'a year before 1950' => [['past_positions' => [['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '1900', 'year_to' => '']]], 'past_positions.0.year_from'],
    'a year in the future' => [['past_positions' => [['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '', 'year_to' => '2999']]], 'past_positions.0.year_to'],
    'a rate that is not a number' => [['monthly_rate' => 'abc'], 'monthly_rate'],
    'a negative rate' => [['monthly_rate' => '-5'], 'monthly_rate'],
    'too many past positions' => [['past_positions' => array_fill(0, ApplicantApplicationService::MAX_PAST + 1, ['position' => 'Aide'])], 'past_positions'],
]);

test('an error in a past-position row names the row the person typed in, even after a blank row above it', function () {
    $rows = [
        ['position' => '', 'division' => '', 'unit' => '', 'year_from' => '', 'year_to' => ''],
        ['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '2023', 'year_to' => '2021'],
    ];

    $this->post(route('register.store'), signUpBase(surveyAnswers(['past_positions' => $rows])))
        ->assertSessionHasErrors('past_positions.1.year_to');
});

test('a person still working in a past position may leave the end year empty', function () {
    $rows = [['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '2022', 'year_to' => '']];

    $this->post(route('register.store'), signUpBase(surveyAnswers(['past_positions' => $rows])))->assertSessionHasNoErrors();

    expect(ApplicantPosition::where('position', 'Aide')->value('year_to'))->toBeNull();
});

test('the sign-up page offers the divisions with their units, and the positions', function () {
    $division = \App\Models\Division::create(['name' => 'Finance Division', 'abbreviation' => 'FD']);
    $division->sections()->create(['name' => 'Accounting Unit', 'abbreviation' => 'AU']);

    $this->get(route('register'))->assertInertia(fn ($page) => $page
        ->where('divisions.0.name', 'Finance Division')
        ->where('divisions.0.units', ['Accounting Unit'])
        ->has('positions', 3));
});

// ---- My Application -------------------------------------------------------------------------------------------

test('an applicant opens My Application with what they saved', function () {
    $applicant = makeApplicant('past_employee');
    $this->actingAs($applicant)->put(route('applicant.application.update'), surveyAnswers())->assertSessionHasNoErrors();

    $this->get(route('applicant.application.edit'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('Applicant/Application/Index')
        ->where('application.applicant_type', 'past_employee')
        ->where('application.employment_status', 'COS')
        ->where('application.first_hired_on', '2021-03')
        ->where('application.desired_positions', ['Agriculturist I'])
        ->has('application.past_positions', 1)
        ->has('positions', 3)
        ->where('limits.documents', ApplicantApplicationService::MAX_DOCUMENTS));
});

test('what a past employee answered at sign-up is already filled in on My Application', function () {
    $this->post(route('register.store'), signUpBase(surveyAnswers()))->assertSessionHasNoErrors();
    $user = User::where('email', 'maria.santos@example.com')->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)->get(route('applicant.application.edit'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('application.applicant_type', 'past_employee')
        ->where('application.employment_status', 'COS')
        ->where('application.present_division', 'Finance Division')
        ->where('application.present_unit', 'Accounting Unit')
        ->where('application.present_position', 'Administrative Aide III')
        ->where('application.monthly_rate', fn ($rate) => (float) $rate === 14500.0)
        ->where('application.first_hired_on', '2021-03')
        ->where('application.stay_preference', 'change')
        ->where('application.desired_positions', ['Agriculturist I'])
        ->has('application.past_positions', 1)
        ->where('application.past_positions.0.position', 'Administrative Aide III')
        ->where('application.past_positions.0.year_to', 2023));
});

test('only an applicant may open or save My Application', function () {
    $this->get(route('applicant.application.edit'))->assertRedirect(route('login'));

    foreach ([pdsUser('employee'), memoAdmin(), memoAdmin('superadmin')] as $other) {
        $this->actingAs($other)->get(route('applicant.application.edit'))->assertForbidden();
        $this->actingAs($other)->put(route('applicant.application.update'), surveyAnswers())->assertForbidden();
    }
});

test('saving My Application replaces the positions held and keeps them when the person switches to new applicant', function () {
    $applicant = makeApplicant('past_employee');
    $this->actingAs($applicant);

    $two = [
        ['position' => 'Aide', 'division' => 'Finance', 'unit' => '', 'year_from' => '2018', 'year_to' => '2020'],
        ['position' => 'Clerk', 'division' => 'Finance', 'unit' => '', 'year_from' => '2020', 'year_to' => '2022'],
    ];
    $this->put(route('applicant.application.update'), surveyAnswers(['past_positions' => $two]))->assertSessionHasNoErrors();
    expect($applicant->applicantPositions()->where('kind', 'past')->count())->toBe(2);

    $one = [['position' => 'Aide', 'division' => '', 'unit' => '', 'year_from' => '2018', 'year_to' => '2020']];
    $this->put(route('applicant.application.update'), surveyAnswers(['past_positions' => $one]))->assertSessionHasNoErrors();
    expect($applicant->applicantPositions()->where('kind', 'past')->count())->toBe(1);

    $this->put(route('applicant.application.update'), ['applicant_type' => 'new'])->assertSessionHasNoErrors();
    expect($applicant->applicantProfile->fresh()->applicant_type)->toBe('new')
        ->and($applicant->applicantProfile->fresh()->employment_status)->toBe('COS')
        ->and($applicant->applicantPositions()->where('kind', 'past')->count())->toBe(1);
});

test('My Application refuses bad answers and changes nothing', function () {
    $applicant = makeApplicant('new');

    $this->actingAs($applicant)->put(route('applicant.application.update'), surveyAnswers(['present_position' => '']))
        ->assertSessionHasErrors('present_position');

    expect($applicant->applicantProfile->fresh()->applicant_type)->toBe('new');
});

test('saving My Application never touches another applicant', function () {
    $mine = makeApplicant('new');
    $other = makeApplicant('new');

    $this->actingAs($mine)->put(route('applicant.application.update'), surveyAnswers())->assertSessionHasNoErrors();

    expect($other->applicantProfile->fresh()->applicant_type)->toBe('new')
        ->and($other->applicantPositions()->count())->toBe(0);
});

// ---- Trainings and certificates --------------------------------------------------------------------------------

function certificate(array $overrides = []): array
{
    return array_merge([
        'title' => 'Data Privacy Competency Framework', 'type' => 'certificate', 'issuer' => 'DICT',
        'issued_on' => '2025-06-16', 'hours' => '4',
        'file' => UploadedFile::fake()->create('certificate.pdf', 200, 'application/pdf'),
    ], $overrides);
}

test('an applicant adds a certificate with its file, kept on the private disk', function () {
    $applicant = makeApplicant();

    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate())->assertSessionHasNoErrors();

    $document = ApplicantDocument::firstOrFail();

    expect($document->user_id)->toBe($applicant->id)
        ->and($document->title)->toBe('Data Privacy Competency Framework')
        ->and($document->hours)->toBe(4)
        ->and($document->original_name)->toBe('certificate.pdf')
        ->and($document->file_path)->toStartWith("applicant/{$applicant->id}/")
        ->and($document->file_path)->not->toContain('certificate');

    Storage::disk('local')->assertExists($document->file_path);
});

test('a training can be listed without a file', function () {
    $this->actingAs(makeApplicant())->post(route('applicant.documents.store'), certificate(['file' => null]))->assertSessionHasNoErrors();

    expect(ApplicantDocument::firstOrFail()->file_path)->toBeNull();
});

test('a bad certificate is refused', function (array $overrides, string $field) {
    $this->actingAs(makeApplicant())->post(route('applicant.documents.store'), certificate($overrides))->assertSessionHasErrors($field);

    expect(ApplicantDocument::count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'unknown kind' => [['type' => 'diploma'], 'type'],
    'a date in the future' => [['issued_on' => '2999-01-01'], 'issued_on'],
    'zero hours' => [['hours' => '0'], 'hours'],
    'a text file' => [['file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], 'file'],
    'a program file' => [['file' => UploadedFile::fake()->create('setup.exe', 10, 'application/octet-stream')], 'file'],
    'a file over 5 MB' => [['file' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')], 'file'],
]);

test('an applicant can keep only so many items', function () {
    $applicant = makeApplicant();

    for ($i = 0; $i < ApplicantApplicationService::MAX_DOCUMENTS; $i++) {
        $applicant->applicantDocuments()->create(['title' => "Item {$i}", 'type' => 'training']);
    }

    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate(['file' => null]))->assertSessionHasErrors('title');

    expect($applicant->applicantDocuments()->count())->toBe(ApplicantApplicationService::MAX_DOCUMENTS);
});

test('an applicant opens their own file; another applicant gets nothing', function () {
    $owner = makeApplicant();
    $this->actingAs($owner)->post(route('applicant.documents.store'), certificate());
    $document = ApplicantDocument::firstOrFail();

    $this->get(route('applicant.documents.show', $document))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(makeApplicant())->get(route('applicant.documents.show', $document))->assertNotFound();
    $this->actingAs(makeApplicant())->delete(route('applicant.documents.destroy', $document))->assertNotFound();

    expect(ApplicantDocument::count())->toBe(1);
});

test('removing an item deletes its file', function () {
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate());
    $document = ApplicantDocument::firstOrFail();

    $this->delete(route('applicant.documents.destroy', $document))->assertRedirect();

    expect(ApplicantDocument::count())->toBe(0);
    Storage::disk('local')->assertMissing($document->file_path);
});

test('deleting an applicant\'s account deletes their uploaded files', function () {
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate());
    $path = ApplicantDocument::firstOrFail()->file_path;

    $applicant->delete();

    Storage::disk('local')->assertMissing($path);
    expect(ApplicantDocument::count())->toBe(0);
});

// ---- What HR sees ----------------------------------------------------------------------------------------------

test('HR opens an applicant and sees the answers and the certificate', function () {
    $this->travelTo('2026-12-17');
    $applicant = makeApplicant('past_employee');
    $this->actingAs($applicant)->put(route('applicant.application.update'), surveyAnswers());
    $this->post(route('applicant.documents.store'), certificate());
    $document = ApplicantDocument::firstOrFail();

    $this->actingAs(memoAdmin())->get(route('admin.applicants.show', $applicant))->assertOk()->assertInertia(fn ($page) => $page
        ->component('Admin/Applicants/Show')
        ->where('applicant.email', $applicant->email)
        ->where('application.applicant_type', 'past_employee')
        ->where('application.present_position', 'Administrative Aide III')
        ->where('application.years_in_da', 5)
        ->where('application.desired_positions', ['Agriculturist I'])
        ->has('documents', 1)
        ->where('documents.0.has_file', true));

    $this->get(route('admin.applicants.documents.show', [$applicant, $document]))->assertOk();
});

test('HR cannot open an employee as an applicant, or a file under the wrong applicant', function () {
    $hr = memoAdmin();
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate());
    $document = ApplicantDocument::firstOrFail();

    $this->actingAs($hr)->get(route('admin.applicants.show', pdsUser('employee')))->assertNotFound();
    $this->get(route('admin.applicants.documents.show', [makeApplicant(), $document]))->assertNotFound();
});

test('only HR may open an applicant or an applicant\'s file', function () {
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate());
    $document = ApplicantDocument::firstOrFail();

    foreach ([pdsUser('employee'), memoAdmin('superadmin'), makeApplicant()] as $other) {
        $this->actingAs($other)->get(route('admin.applicants.show', $applicant))->assertForbidden();
        $this->actingAs($other)->get(route('admin.applicants.documents.show', [$applicant, $document]))->assertForbidden();
    }
});

// ---- Resume and letter of intent ---------------------------------------------------------------------------------

function mainFile(string $type, string $name = 'resume.pdf'): array
{
    return ['type' => $type, 'file' => UploadedFile::fake()->create($name, 100, 'application/pdf')];
}

test('an applicant uploads a resume and a letter of intent, titled automatically', function () {
    $applicant = makeApplicant();

    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('resume'))->assertSessionHasNoErrors();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('letter_of_intent', 'letter.pdf'))->assertSessionHasNoErrors();

    expect(ApplicantDocument::where('user_id', $applicant->id)->orderBy('id')->pluck('title', 'type')->all())
        ->toBe(['resume' => 'Resume', 'letter_of_intent' => 'Letter of intent']);
});

test('a new resume replaces the old one and deletes its file', function () {
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('resume', 'old.pdf'));
    $oldPath = ApplicantDocument::where('type', 'resume')->value('file_path');

    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('resume', 'new.pdf'))->assertSessionHasNoErrors();

    $resumes = ApplicantDocument::where('user_id', $applicant->id)->where('type', 'resume')->get();
    expect($resumes)->toHaveCount(1)
        ->and($resumes->first()->original_name)->toBe('new.pdf');
    Storage::disk(\App\Support\PdsFiles::DISK)->assertMissing($oldPath);
    Storage::disk(\App\Support\PdsFiles::DISK)->assertExists($resumes->first()->file_path);
});

test('a resume needs a file, and only a PDF, JPG or PNG is accepted', function () {
    $applicant = makeApplicant();

    $this->actingAs($applicant)->post(route('applicant.documents.store'), ['type' => 'resume'])->assertSessionHasErrors('file');
    $this->actingAs($applicant)->post(route('applicant.documents.store'), ['type' => 'resume', 'file' => UploadedFile::fake()->create('resume.exe', 10)])->assertSessionHasErrors('file');

    expect(ApplicantDocument::count())->toBe(0);
});

test('the resume and letter of intent do not count toward the limit of trainings and certificates', function () {
    $applicant = makeApplicant();
    foreach (range(1, ApplicantApplicationService::MAX_DOCUMENTS) as $i) {
        ApplicantDocument::create(['user_id' => $applicant->id, 'title' => "Training {$i}", 'type' => 'training']);
    }

    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('resume'))->assertSessionHasNoErrors();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), certificate())->assertSessionHasErrors('title');
});

test('HR sees the resume and letter of intent among the applicant documents and can open the file', function () {
    $applicant = makeApplicant();
    $this->actingAs($applicant)->post(route('applicant.documents.store'), mainFile('resume'));
    $document = ApplicantDocument::where('type', 'resume')->firstOrFail();

    $hr = User::factory()->create(['is_approved' => true, 'email_verified_at' => now()]);
    $hr->assignRole('admin');

    $this->actingAs($hr)->get(route('admin.applicants.show', $applicant))->assertInertia(fn ($page) => $page
        ->where('documents.0.type', 'resume')->where('documents.0.has_file', true));
    $this->actingAs($hr)->get(route('admin.applicants.documents.show', [$applicant, $document]))->assertOk();
});
