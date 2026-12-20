<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** What an applicant sees of the job postings: the open ones, and whether they already applied. Route group: role:applicant. */
class JobController extends Controller
{
    /** The job board: cards the person can search and filter. The full text is on the details page. */
    public function index(Request $request)
    {
        $applied = JobApplication::where('user_id', $request->user()->id)->pluck('status', 'job_posting_id');

        // Open postings, plus any closed one the person already applied to, so they can still see where it stands.
        $postings = JobPosting::query()
            ->where(fn ($query) => $query->acceptingApplications()->orWhereIn('id', $applied->keys()))
            ->latest()
            ->get()
            ->map(fn (JobPosting $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'division' => $job->division,
                'unit' => $job->unit,
                'salary_grade' => $job->salary_grade,
                'slots' => $job->slots,
                'closes_on' => $job->closes_on?->toDateString(),
                'accepting' => $job->isAcceptingApplications(),
                'my_status' => $applied[$job->id] ?? null,
            ]);

        return Inertia::render('Applicant/Jobs/Index', ['postings' => $postings]);
    }

    /** One job in full. Only an open job, or one the person applied to; anything else is not found. */
    public function show(Request $request, JobPosting $jobPosting)
    {
        $mine = JobApplication::where('job_posting_id', $jobPosting->id)->where('user_id', $request->user()->id)->first();

        abort_unless($jobPosting->isAcceptingApplications() || $mine, 404);

        return Inertia::render('Applicant/Jobs/Show', [
            'job' => [
                'id' => $jobPosting->id,
                'title' => $jobPosting->title,
                'division' => $jobPosting->division,
                'unit' => $jobPosting->unit,
                'salary_grade' => $jobPosting->salary_grade,
                'slots' => $jobPosting->slots,
                'closes_on' => $jobPosting->closes_on?->toDateString(),
                'description' => $jobPosting->description,
                'duties' => $jobPosting->duties,
                'qualifications' => $jobPosting->qualifications,
                'accepting' => $jobPosting->isAcceptingApplications(),
                'my_status' => $mine?->status,
            ],
        ]);
    }

    public function apply(Request $request, JobPosting $jobPosting)
    {
        if (! $jobPosting->isAcceptingApplications()) {
            return back()->withErrors(['apply' => 'This job is no longer taking applications.']);
        }

        // firstOrCreate, so pressing Apply twice (or two tabs) leaves one application.
        JobApplication::firstOrCreate(['job_posting_id' => $jobPosting->id, 'user_id' => $request->user()->id]);

        return back()->with('success', 'You applied. HR can now see your application.');
    }

    /** An applicant takes back their own application, only while HR has not moved it on. */
    public function withdraw(Request $request, JobPosting $jobPosting)
    {
        JobApplication::where('job_posting_id', $jobPosting->id)
            ->where('user_id', $request->user()->id)
            ->where('status', JobApplication::RECEIVED)
            ->delete();

        return back()->with('success', 'Your application was withdrawn.');
    }
}
