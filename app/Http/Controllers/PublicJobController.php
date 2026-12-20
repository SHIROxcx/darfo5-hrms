<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * The job openings anyone can read without logging in. Public on purpose: it is the page given to people who do not
 * have an account yet. It sends only what a job advertisement says (no application counts, no HR names), and only for
 * jobs that are open. Applying needs an account: `apply` is behind the login and brings the person back to the job.
 */
class PublicJobController extends Controller
{
    private const FIELDS = ['id', 'title', 'division', 'unit', 'salary_grade', 'slots', 'closes_on'];

    public function index()
    {
        $postings = JobPosting::query()
            ->acceptingApplications()
            ->latest()
            ->get(self::FIELDS)
            ->map(fn (JobPosting $job) => $this->card($job));

        return Inertia::render('public/jobs/Index', ['postings' => $postings]);
    }

    /** A job that is closed or past its closing day is not found, so a posting HR closed by mistake is not on show. */
    public function show(JobPosting $jobPosting)
    {
        abort_unless($jobPosting->isAcceptingApplications(), 404);

        return Inertia::render('public/jobs/Show', [
            'job' => $this->card($jobPosting) + [
                'description' => $jobPosting->description,
                'duties' => $jobPosting->duties,
                'qualifications' => $jobPosting->qualifications,
            ],
        ]);
    }

    /**
     * What the Apply button opens. A guest is sent to the login page first (the login brings them back here), then an
     * applicant lands on the job's page in their own corner, where the Apply button is. Anyone else (an employee or HR)
     * has no use for it, so they are sent back to the public page.
     */
    public function apply(Request $request, JobPosting $jobPosting): RedirectResponse
    {
        return $request->user()->hasRole('applicant')
            ? redirect()->route('applicant.jobs.show', $jobPosting)
            : redirect()->route('public.jobs.show', $jobPosting);
    }

    private function card(JobPosting $job): array
    {
        return [
            'id' => $job->id,
            'title' => $job->title,
            'division' => $job->division,
            'unit' => $job->unit,
            'salary_grade' => $job->salary_grade,
            'slots' => $job->slots,
            'closes_on' => $job->closes_on?->toDateString(),
            'accepting' => true,
        ];
    }
}
