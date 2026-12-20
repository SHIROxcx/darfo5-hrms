<?php

namespace App\Services;

use App\Models\ApplicantPosition;
use App\Models\ApplicantProfile;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\PdsEligibility;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The numbers on HR's Recruitment overview: totals only, no names. Age, sex and eligibility come from each applicant's
 * PDS, which most people fill in after signing up, so every split also says how many have not filled it in yet.
 */
class RecruitmentStatsService
{
    private const UNKNOWN = 'Not filled in yet';

    public function summary(): array
    {
        $applicants = User::role('applicant')->select('users.id');
        $total = User::role('applicant')->count();

        // Plain rows, not models: a thousand-odd models with a date cast made this page take over a second.
        $info = DB::table('pds_personal_info')->whereIn('user_id', $applicants)->get(['user_id', 'sex', 'date_of_birth']);

        $jobs = JobPosting::withCount([
            'applications',
            'applications as received_count' => fn ($q) => $q->where('status', JobApplication::RECEIVED),
            'applications as shortlisted_count' => fn ($q) => $q->where('status', JobApplication::SHORTLISTED),
            'applications as not_selected_count' => fn ($q) => $q->where('status', JobApplication::NOT_SELECTED),
        ])->latest()->latest('id')->get();

        $open = $jobs->filter(fn (JobPosting $job) => $job->isAcceptingApplications())->count();
        $week = now()->subDays(7);

        return [
            'totals' => [
                'applicants' => $total,
                'verified' => User::role('applicant')->whereNotNull('email_verified_at')->count(),
                'new_this_week' => User::role('applicant')->where('users.created_at', '>=', $week)->count(),
                'jobs_open' => $open,
                'jobs_closed' => $jobs->count() - $open,
                'applications' => JobApplication::count(),
                'applications_this_week' => JobApplication::where('created_at', '>=', $week)->count(),
                'shortlisted' => JobApplication::where('status', JobApplication::SHORTLISTED)->count(),
                'pds_filled' => $info->filter(fn ($row) => $row->date_of_birth !== null)->count(),
            ],
            'by_type' => $this->withUnknown($this->byType($applicants), $total),
            'past_status' => $this->pastStatus($applicants),
            'sex' => $this->sex($info, $total),
            'age' => $this->age($info, $total),
            'eligibility' => $this->eligibility($applicants, $total),
            'wanted' => $this->wanted($applicants),
            'per_job' => $jobs->map(fn (JobPosting $job) => [
                'id' => $job->id,
                'title' => $job->title,
                'accepting' => $job->isAcceptingApplications(),
                'applications' => $job->applications_count,
                'received' => $job->received_count,
                'shortlisted' => $job->shortlisted_count,
                'not_selected' => $job->not_selected_count,
            ])->values()->all(),
        ];
    }

    /** @return array<int, array{label: string, count: int}> */
    private function rows(Collection $counts): array
    {
        return $counts->map(fn ($count, $label) => ['label' => (string) $label, 'count' => (int) $count])->values()->all();
    }

    /** Adds the people who are in none of the groups, so the bars add up to everyone. */
    private function withUnknown(array $rows, int $total): array
    {
        $missing = $total - array_sum(array_column($rows, 'count'));

        return $missing > 0 ? [...$rows, ['label' => self::UNKNOWN, 'count' => $missing]] : $rows;
    }

    private function byType($applicants): array
    {
        $counts = ApplicantProfile::whereIn('user_id', $applicants)->get(['applicant_type'])->countBy('applicant_type');

        return [
            ['label' => 'New applicant', 'count' => (int) ($counts[ApplicantProfile::TYPE_NEW] ?? 0)],
            ['label' => 'Past employee', 'count' => (int) ($counts[ApplicantProfile::TYPE_PAST_EMPLOYEE] ?? 0)],
        ];
    }

    /** What past employees were at DA: COS, JO, Permanent; anything else typed in is "Other". */
    private function pastStatus($applicants): array
    {
        $counts = ApplicantProfile::whereIn('user_id', $applicants)
            ->where('applicant_type', ApplicantProfile::TYPE_PAST_EMPLOYEE)->whereNotNull('employment_status')
            ->pluck('employment_status')
            ->countBy(fn ($status) => match (strtolower(trim($status))) {
                'cos' => 'COS', 'jo' => 'JO', 'permanent' => 'Permanent', default => 'Other',
            });

        return array_values(array_filter($this->rows($counts), fn ($row) => $row['count'] > 0));
    }

    private function sex(Collection $info, int $total): array
    {
        $counts = $info->countBy(fn ($row) => in_array($row->sex, ['Male', 'Female'], true) ? $row->sex : null);

        return $this->withUnknown([
            ['label' => 'Female', 'count' => (int) ($counts['Female'] ?? 0)],
            ['label' => 'Male', 'count' => (int) ($counts['Male'] ?? 0)],
        ], $total);
    }

    private function age(Collection $info, int $total): array
    {
        $groups = ['Under 25' => 0, '25 to 34' => 0, '35 to 44' => 0, '45 to 54' => 0, '55 and over' => 0];

        foreach ($info as $row) {
            if ($row->date_of_birth === null) {
                continue;
            }

            $age = $this->ageOf($row->date_of_birth);
            $groups[match (true) {
                $age < 25 => 'Under 25', $age < 35 => '25 to 34', $age < 45 => '35 to 44', $age < 55 => '45 to 54', default => '55 and over',
            }]++;
        }

        return $this->withUnknown($this->rows(collect($groups)), $total);
    }

    /** Whole years since a Y-m-d date (the start of the string is the date, whatever time follows). */
    private function ageOf(string $date): int
    {
        [$y, $m, $d] = array_map('intval', explode('-', substr($date, 0, 10)));
        $today = now();

        return $today->year - $y - (($today->month < $m || ($today->month === $m && $today->day < $d)) ? 1 : 0);
    }

    /** How many applicants hold each eligibility (each person counted once per eligibility), the ten most common. */
    private function eligibility($applicants, int $total): array
    {
        $rows = PdsEligibility::whereIn('user_id', $applicants)->whereNotNull('career_service')->get(['user_id', 'career_service']);

        $perEligibility = $rows
            ->groupBy(fn ($row) => trim($row->career_service))
            ->filter(fn ($group, $name) => $name !== '')
            ->map(fn ($group) => $group->pluck('user_id')->unique()->count())
            ->sortDesc()->take(10);

        $with = $rows->pluck('user_id')->unique()->count();

        return [
            'with_any' => $with,
            'without' => max(0, $total - $with),
            'top' => $this->rows($perEligibility),
        ];
    }

    private function wanted($applicants): array
    {
        return ApplicantPosition::whereIn('user_id', $applicants)->where('kind', ApplicantPosition::DESIRED)
            ->get(['position'])->countBy('position')->sortDesc()->take(8)
            ->map(fn ($count, $position) => ['label' => (string) $position, 'count' => (int) $count])->values()->all();
    }
}
