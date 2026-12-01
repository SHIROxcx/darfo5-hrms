<?php

namespace App\Services;

use App\Models\EmployeeProfile;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\Memo;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** The numbers and lists shown on the HR and employee dashboards. */
class DashboardService
{
    private const WAITING_LIMIT = 8;

    private const EMPLOYMENT_TYPES = ['permanent' => 'Permanent', 'jo' => 'Job Order', 'cos' => 'Contract of Service', 'pakyaw' => 'Pakyaw'];

    public function __construct(private LeaveService $leaveService) {}

    /** New accounts and leave requests HR still has to act on, oldest first. */
    public function waiting(): array
    {
        $accounts = User::role('employee')->pendingApproval()->whereNotNull('email_verified_at');
        $leave = LeaveRequest::where('status', 'pending')->whereHas('user');

        $accountRows = (clone $accounts)->oldest()->limit(self::WAITING_LIMIT)->get()->map(fn (User $user) => [
            'kind' => 'account',
            'id' => $user->id,
            'employee' => $user->full_name,
            'filed' => $user->created_at->toDateString(),
            'waiting_days' => $this->daysSince($user->created_at),
            'url' => "/admin/employees?review={$user->id}",
        ]);

        $leaveRows = (clone $leave)->with(['user', 'leaveType'])->oldest()->limit(self::WAITING_LIMIT)->get()->map(fn (LeaveRequest $request) => [
            'kind' => 'leave',
            ...$this->leaveRow($request),
            'employee' => $request->user->full_name,
            'filed' => $request->created_at->toDateString(),
            'waiting_days' => $this->daysSince($request->created_at),
            'url' => $request->adminUrl(),
        ]);

        $oldestAccount = (clone $accounts)->oldest()->first();
        $oldestLeave = (clone $leave)->oldest()->first();

        return [
            'accountCount' => $accounts->count(),
            'leaveCount' => $leave->count(),
            'oldestAccountDays' => $oldestAccount ? $this->daysSince($oldestAccount->created_at) : null,
            'oldestLeaveDays' => $oldestLeave ? $this->daysSince($oldestLeave->created_at) : null,
            'items' => $accountRows->toBase()->merge($leaveRows)->sortByDesc('waiting_days')->take(self::WAITING_LIMIT)->values(),
        ];
    }

    /** Everyone with approved leave covering today. */
    public function onLeaveToday(): Collection
    {
        return LeaveRequest::with(['user', 'leaveType'])
            ->whereHas('user')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->orderBy('end_date')
            ->get()
            ->toBase()
            ->map(fn (LeaveRequest $request) => [...$this->leaveRow($request), 'employee' => $request->user->full_name]);
    }

    /** Head counts. Every list adds up to the total, so what is missing is shown instead of left out. */
    public function workforce(): array
    {
        $ids = User::role('employee')->pluck('id');
        $total = $ids->count();

        $types = EmployeeProfile::whereIn('user_id', $ids)->get(['user_id', 'employment_type'])
            ->unique('user_id')
            ->countBy(fn (EmployeeProfile $profile) => strtolower(trim((string) $profile->employment_type)));
        $personal = PdsPersonalInfo::whereIn('user_id', $ids)->get(['user_id', 'sex', 'date_of_birth'])->unique('user_id');
        $sexes = $personal->countBy(fn (PdsPersonalInfo $info) => strtolower((string) $info->sex));
        $ages = $personal->countBy(fn (PdsPersonalInfo $info) => match (true) {
            $info->date_of_birth === null || $info->date_of_birth->age < 18 => 'none',
            $info->date_of_birth->age <= 30 => 'young',
            $info->date_of_birth->age <= 60 => 'middle',
            default => 'senior',
        });

        return [
            'total' => $total,
            'types' => $this->rows(collect(self::EMPLOYMENT_TYPES)->mapWithKeys(fn ($label, $key) => [$label => $types->get($key, 0)]), $total, 'Not yet recorded'),
            'sex' => $this->rows(collect(['Female' => $sexes->get('female', 0), 'Male' => $sexes->get('male', 0)]), $total, 'Not yet recorded'),
            'age' => $this->rows(collect([
                '18 to 30' => $ages->get('young', 0),
                '31 to 60' => $ages->get('middle', 0),
                '61 and over' => $ages->get('senior', 0),
            ]), $total, 'Not recorded'),
        ];
    }

    /** Everything on one employee's own dashboard. Every query is limited to that employee or to published memos. */
    public function employee(User $user): array
    {
        $year = now()->year;
        $types = $this->leaveService->creditLeaveTypes($user);

        foreach ($types as $type) {
            $this->leaveService->ensureCredit($user->id, $type->id, $year);
        }

        $pending = LeaveRequest::with('leaveType')->where('user_id', $user->id)->where('status', 'pending');
        $next = (clone $pending)->orderBy('start_date')->first();

        return [
            'year' => $year,
            'canFileCscForm' => $this->leaveService->canFileCscForm($user),
            'leaveCredits' => LeaveCredit::with('leaveType')
                ->where('user_id', $user->id)
                ->where('year', $year)
                ->whereIn('leave_type_id', $types->pluck('id'))
                ->get()
                ->map(fn (LeaveCredit $credit) => [
                    'leave_type' => $credit->leaveType->name,
                    'type_code' => $credit->leaveType->code,
                    'available' => $credit->available,
                    'total' => $credit->total_credits,
                    'used' => $credit->used_credits,
                    'pending' => $credit->pending_credits,
                ]),
            'leaveRequests' => LeaveRequest::with('leaveType')->where('user_id', $user->id)
                ->latest()->orderByDesc('id')->limit(5)->get()
                ->map(fn (LeaveRequest $request) => $this->leaveRow($request)),
            'pendingLeave' => [
                'count' => $pending->count(),
                'next' => $next ? $this->leaveRow($next) : null,
            ],
            'memos' => Gate::forUser($user)->allows('viewAny', Memo::class)
                ? Memo::published()->orderByDesc('memo_date')->orderByDesc('id')->limit(3)->get()
                    ->map(fn (Memo $memo) => [
                        'id' => $memo->id,
                        'subject' => $memo->subject,
                        'memo_date' => $memo->memo_date->toDateString(),
                    ])
                : [],
        ];
    }

    private function leaveRow(LeaveRequest $request): array
    {
        return [
            'id' => $request->id,
            // "Others" shows what the applicant actually typed.
            'leave_type' => $request->leaveType->code === 'OTH' && $request->other_leave_type
                ? $request->other_leave_type
                : $request->leaveType->name,
            'start_date' => $request->start_date->toDateString(),
            'end_date' => $request->end_date->toDateString(),
            'days' => $request->days_requested,
            'status' => $request->status,
        ];
    }

    private function daysSince(\Carbon\CarbonInterface $moment): int
    {
        return (int) $moment->copy()->startOfDay()->diffInDays(today());
    }

    private function rows(Collection $counts, int $total, string $missingLabel): array
    {
        $rows = $counts->map(fn (int $value, string $label) => ['label' => $label, 'value' => $value])->values();

        return $rows->push(['label' => $missingLabel, 'value' => $total - $counts->sum(), 'missing' => true])->all();
    }
}
