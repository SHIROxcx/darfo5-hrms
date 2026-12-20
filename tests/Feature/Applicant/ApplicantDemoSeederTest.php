<?php

use App\Models\ApplicantDocument;
use App\Models\PdsReference;
use App\Models\PdsTraining;
use App\Models\User;
use Database\Seeders\ApplicantDemoSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

// The sample applicants for showing HR the Recruitment screens: 5 new and 5 past employees, each with a full PDS and two PDF files.

it('makes 5 new applicants and 5 past employees, each with a PDS, a resume and a letter of intent, and can run again', function () {
    Storage::fake('local');

    $this->seed(ApplicantDemoSeeder::class);
    $this->seed(ApplicantDemoSeeder::class);

    $applicants = User::role('applicant')->get();
    expect($applicants)->toHaveCount(10)
        ->and($applicants->filter(fn ($u) => $u->applicantProfile->applicant_type === 'new'))->toHaveCount(5)
        ->and($applicants->filter(fn ($u) => $u->applicantProfile->applicant_type === 'past_employee'))->toHaveCount(5);

    foreach ($applicants as $user) {
        expect($user->hasVerifiedEmail())->toBeTrue()
            ->and(Hash::check(ApplicantDemoSeeder::PASSWORD, $user->password))->toBeTrue()
            ->and($user->employeeProfile)->toBeNull()
            ->and($user->pdsPersonalInfo->date_of_birth)->not->toBeNull()
            ->and($user->pdsEducation()->count())->toBe(3)
            ->and(PdsTraining::where('user_id', $user->id)->count())->toBe(3)
            ->and(PdsReference::where('user_id', $user->id)->count())->toBe(3);

        // Running twice left one resume and one letter each, and the files are real PDFs on the private disk.
        foreach (['resume', 'letter_of_intent'] as $type) {
            $docs = $user->applicantDocuments()->where('type', $type)->get();
            expect($docs)->toHaveCount(1);
            Storage::disk('local')->assertExists($docs[0]->file_path);
            expect(str_starts_with(Storage::disk('local')->get($docs[0]->file_path), '%PDF'))->toBeTrue();
        }
        expect($user->applicantDocuments()->whereIn('type', ApplicantDocument::TYPES)->count())->toBe(3);
    }

    // Past employees carry the survey answers and their positions held.
    $past = User::where('email', 'past.employee1@example.com')->firstOrFail();
    expect($past->applicantProfile->employment_status)->toBe('COS')
        ->and($past->applicantPositions()->where('kind', 'past')->count())->toBe(2);
});

it('is never run on the live server', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new ApplicantDemoSeeder)->run())->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
});
