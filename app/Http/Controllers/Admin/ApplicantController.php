<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HireApplicantRequest;
use App\Models\ApplicantDocument;
use App\Models\ApplicantProfile;
use App\Models\Division;
use App\Models\JobApplication;
use App\Models\PdsPersonalInfo;
use App\Models\Position;
use App\Models\User;
use App\Notifications\HiredNotification;
use App\Services\ApplicantApplicationService;
use App\Services\PdsPdfService;
use App\Services\ProfileSummaryPdfService;
use App\Support\NewHireRequirements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantController extends Controller
{
    /** The same agency name the employee sign-up form starts with (resources/js/pages/auth/register.tsx). */
    private const AGENCY = 'Department of Agriculture Regional Field Office 5';

    /** People who signed up at /apply, newest first. Paged, because there may be a thousand or more. */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $type = (string) $request->query('type', '');

        $applicants = User::role('applicant')
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'name_ext', 'email', 'email_verified_at', 'created_at'])
            ->with(['pdsPersonalInfo:user_id,mobile_number', 'applicantProfile:user_id,applicant_type'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($q) => $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
            ))
            ->when(in_array($type, ApplicantProfile::TYPES, true), fn ($query) => $query->whereHas(
                'applicantProfile', fn ($q) => $q->where('applicant_type', $type)
            ))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $applicant) => [
                'id' => $applicant->id,
                'name' => $applicant->full_name,
                'email' => $applicant->email,
                'mobile' => $applicant->pdsPersonalInfo?->mobile_number,
                'type' => $applicant->applicantProfile?->applicant_type,
                'verified' => $applicant->email_verified_at !== null,
                'registered_at' => $applicant->created_at->toIso8601String(),
            ]);

        return Inertia::render('Admin/Applicants/Index', [
            'applicants' => $applicants,
            'filters' => ['search' => $search, 'type' => in_array($type, ApplicantProfile::TYPES, true) ? $type : ''],
        ]);
    }

    /** One applicant: who they are, what they answered, and their trainings and certificates. */
    public function show(User $applicant, ApplicantApplicationService $applications)
    {
        abort_unless($this->signedUpAsApplicant($applicant), 404);

        $hired = ! $applicant->hasRole('applicant');

        return Inertia::render('Admin/Applicants/Show', [
            'hired' => $hired,
            // What the Hire window starts with: the job they applied to (a shortlisted one first, then the latest).
            'jobs' => $hired ? [] : $this->appliedJobs($applicant),
            'positions' => $hired ? [] : Position::orderBy('title')->get(['title', 'salary_grade']),
            'divisions' => $hired ? [] : Division::orderBy('name')->pluck('name'),
            'applicant' => [
                'id' => $applicant->id,
                'name' => $applicant->full_name,
                'email' => $applicant->email,
                'mobile' => $applicant->pdsPersonalInfo?->mobile_number,
                'verified' => $applicant->email_verified_at !== null,
                'registered_at' => $applicant->created_at->toIso8601String(),
            ],
            'application' => $applications->details($applicant),
            'documents' => $applications->documents($applicant),
            'job_applications' => JobApplication::where('user_id', $applicant->id)->with('jobPosting:id,title')->latest()->get()
                ->map(fn (JobApplication $application) => [
                    'id' => $application->id,
                    'job_id' => $application->job_posting_id,
                    'title' => $application->jobPosting->title,
                    'status' => $application->status,
                    'applied_at' => $application->created_at->toIso8601String(),
                ])->all(),
        ]);
    }

    /** The applicant's PDS as a PDF, shown inline for HR's preview. Opening one builds the PDF, so it is throttled. */
    public function pds(User $applicant, PdsPdfService $pdf)
    {
        abort_unless($this->signedUpAsApplicant($applicant), 404);

        return response($pdf->buildPdf($applicant), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pds-preview.pdf"',
        ]);
    }

    /** The applicant's one-page profile summary as a PDF, inline for HR's preview (throttled like the PDS). */
    public function summary(User $applicant, ProfileSummaryPdfService $summary)
    {
        abort_unless($this->signedUpAsApplicant($applicant), 404);

        return response($summary->buildPdf($applicant), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="profile-summary-preview.pdf"',
        ]);
    }

    /** Opens one uploaded file of an applicant. HR only (route group), and the file must belong to that applicant. */
    public function document(User $applicant, ApplicantDocument $document, ApplicantApplicationService $applications): StreamedResponse
    {
        abort_unless($this->signedUpAsApplicant($applicant) && $document->user_id === $applicant->id, 404);

        return $applications->fileResponse($document);
    }

    /**
     * HR hires an applicant: the account becomes an employee account. The PDS, answers, certificates and job
     * applications stay as they are; the only new thing is the employee record, which is what the Employees list,
     * leave and ID features run on. HR only (route group); the request checks the role again.
     */
    public function hire(HireApplicantRequest $request, User $applicant)
    {
        abort_unless($this->signedUpAsApplicant($applicant), 404);

        $data = $request->validated();
        $number = $data['employee_number'] ?? null;

        $error = DB::transaction(function () use ($applicant, $data, $number) {
            // Locked so two clicks (or two HR staff) cannot hire the same person twice.
            $user = User::whereKey($applicant->id)->lockForUpdate()->firstOrFail();

            if (! $user->hasRole('applicant')) {
                return 'This person is already an employee.';
            }

            // An employee must have confirmed their email, the same rule as approving an employee.
            if (! $user->hasVerifiedEmail()) {
                return 'This person has not confirmed their email yet.';
            }

            $user->employeeProfile()->updateOrCreate([], [
                'employment_type' => $data['employment_type'],
                'employee_number' => $number,
                'position' => $data['position'],
                'salary_grade' => $data['salary_grade'] ?? null,
                'division' => $data['division'],
                'section' => $data['section'] ?? null,
                'place_assign' => self::AGENCY,
                'date_hired' => $data['date_hired'],
                'is_active' => true,
            ]);

            // Kept equal to employee_profiles.employee_number, as everywhere else (PdsController, UserProfileController).
            if ($number !== null) {
                PdsPersonalInfo::where('user_id', $user->id)->update(['agency_employee_no' => $number]);
            }

            $user->syncRoles(['employee']);
            $user->update(['is_approved' => true, 'access_revoked_at' => null]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['hire' => $error]);
        }

        // After the commit, so the email never goes out for a hire that was rolled back.
        $hired = $applicant->fresh(['employeeProfile', 'applicantProfile']);
        $hired->notify(new HiredNotification($data['position'], NewHireRequirements::applies($hired)));

        return back()->with('success', "{$applicant->first_name} {$applicant->last_name} is now an employee.");
    }

    /** True for an applicant and for someone hired from the applicants (who keeps an applicant record). */
    private function signedUpAsApplicant(User $user): bool
    {
        return $user->hasRole('applicant') || $user->applicantProfile()->exists();
    }

    /** The jobs the person applied to, shortlisted first, then newest, ready to fill the Hire window. */
    private function appliedJobs(User $applicant): array
    {
        return JobApplication::where('user_id', $applicant->id)
            ->with('jobPosting:id,title,division,unit,salary_grade')
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->status === JobApplication::SHORTLISTED) <=> ($a->status === JobApplication::SHORTLISTED),
                fn ($a, $b) => $b->created_at <=> $a->created_at,
            ])
            ->map(fn (JobApplication $application) => [
                'id' => $application->job_posting_id,
                'title' => $application->jobPosting->title,
                'division' => $application->jobPosting->division,
                'unit' => $application->jobPosting->unit,
                'salary_grade' => $application->jobPosting->salary_grade,
            ])
            ->values()
            ->all();
    }
}
