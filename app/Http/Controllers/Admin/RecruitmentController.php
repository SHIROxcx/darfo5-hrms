<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RecruitmentStatsService;
use Inertia\Inertia;

/** HR's Recruitment overview: the numbers about applicants and job postings. The lists are the job and applicant pages. Route group: role:admin. */
class RecruitmentController extends Controller
{
    public function index(RecruitmentStatsService $stats)
    {
        return Inertia::render('Admin/Recruitment/Index', ['stats' => $stats->summary()]);
    }
}
