<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveJobPostingRequest;
use App\Models\ApplicantProfile;
use App\Models\Division;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Position;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** HR posts job openings and sees who applied. Applicants see the open ones in Applicant\JobController. */
class JobPostingController extends Controller
{
    public function index()
    {
        $postings = JobPosting::withCount('applications')->latest()->get()->map(fn (JobPosting $job) => [
            ...$this->summary($job),
            'applications_count' => $job->applications_count,
            'accepting' => $job->isAcceptingApplications(),
        ]);

        return Inertia::render('Admin/Jobs/Index', [
            'postings' => $postings,
            'positions' => Position::orderBy('title')->get(['title', 'salary_grade']),
            'divisions' => Division::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(SaveJobPostingRequest $request)
    {
        JobPosting::create([...$request->validated(), 'status' => JobPosting::OPEN, 'created_by' => $request->user()->id]);

        return back()->with('success', 'The job is posted. Applicants can see it now.');
    }

    public function update(SaveJobPostingRequest $request, JobPosting $jobPosting)
    {
        $jobPosting->update($request->validated());

        return back()->with('success', 'The job was updated.');
    }

    /** Only a posting nobody applied to can be deleted; otherwise close it and the record is kept. */
    public function destroy(JobPosting $jobPosting)
    {
        if ($jobPosting->applications()->exists()) {
            return back()->withErrors(['delete' => 'People already applied to this job. Close it instead of deleting it.']);
        }

        $jobPosting->delete();

        return back()->with('success', 'The job was deleted.');
    }

    /** One opening and the people who applied to it, newest first. */
    public function show(JobPosting $jobPosting)
    {
        $applications = $jobPosting->applications()
            ->with(['user:id,first_name,middle_name,last_name,name_ext,email', 'user.applicantProfile:user_id,applicant_type'])
            ->latest()
            ->paginate(25)
            ->through(fn (JobApplication $application) => [
                'id' => $application->id,
                'applicant_id' => $application->user_id,
                'name' => $application->user->full_name,
                'email' => $application->user->email,
                'type' => $application->user->applicantProfile?->applicant_type,
                'applied_at' => $application->created_at->toIso8601String(),
                'status' => $application->status,
            ]);

        return Inertia::render('Admin/Jobs/Show', [
            'posting' => [...$this->summary($jobPosting), 'description' => $jobPosting->description, 'duties' => $jobPosting->duties, 'qualifications' => $jobPosting->qualifications, 'accepting' => $jobPosting->isAcceptingApplications()],
            'applications' => $applications,
            'types' => ApplicantProfile::TYPES,
        ]);
    }

    /** HR moves an application along: received, shortlisted, not selected. */
    public function updateApplication(Request $request, JobPosting $jobPosting, JobApplication $application)
    {
        abort_unless($application->job_posting_id === $jobPosting->id, 404);

        $application->update($request->validate(['status' => ['required', 'in:'.implode(',', JobApplication::STATUSES)]]));

        return back();
    }

    private function summary(JobPosting $job): array
    {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'division' => $job->division,
            'unit' => $job->unit,
            'salary_grade' => $job->salary_grade,
            'slots' => $job->slots,
            'closes_on' => $job->closes_on?->toDateString(),
            'status' => $job->status,
            'posted_at' => $job->created_at->toIso8601String(),
            'description' => $job->description,
            'duties' => $job->duties,
            'qualifications' => $job->qualifications,
        ];
    }
}
