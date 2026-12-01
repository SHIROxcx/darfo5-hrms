<?php

use App\Models\EmployeeProfile;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Memo;
use App\Models\PdsPersonalInfo;
use App\Models\User;
use Database\Seeders\LeaveTypeSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the employee dashboard gets the leave balances that employee may use', function (string $type, array $codes) {
    $this->seed(LeaveTypeSeeder::class);
    Role::findOrCreate('employee');
    $user = User::factory()->create();
    $user->assignRole('employee');
    EmployeeProfile::create(['user_id' => $user->id, 'employment_type' => $type, 'position' => 'Agriculturist I']);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboards/EmployeeDashboard')
        ->where('leaveCredits', fn ($credits) => collect($credits)->pluck('type_code')->sort()->values()->all() === $codes));
})->with([
    'permanent' => ['permanent', ['SL', 'VL', 'WL']],
    'job order' => ['jo', ['WL']],
]);

function dashboardPerson(string $role, array $attributes = []): User
{
    Role::findOrCreate($role);
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

function dashboardLeave(User $user, string $status, int $filedDaysAgo, int $startsInDays, int $endsInDays): LeaveRequest
{
    return LeaveRequest::forceCreate([
        'user_id' => $user->id,
        'leave_type_id' => LeaveType::where('code', 'VL')->value('id'),
        'start_date' => today()->addDays($startsInDays)->toDateString(),
        'end_date' => today()->addDays($endsInDays)->toDateString(),
        'days_requested' => 1,
        'status' => $status,
        'created_at' => now()->subDays($filedDaysAgo),
    ]);
}

test('the HR dashboard lists what is waiting, oldest first, without unverified or revoked accounts', function () {
    $this->seed(LeaveTypeSeeder::class);
    $admin = dashboardPerson('admin');
    $newAccount = dashboardPerson('employee', ['is_approved' => false, 'created_at' => now()->subDays(3)]);
    dashboardPerson('employee', ['is_approved' => false, 'email_verified_at' => null]);
    dashboardPerson('employee', ['is_approved' => false, 'access_revoked_at' => now()]);
    $staff = dashboardPerson('employee', ['first_name' => 'Maria', 'last_name' => 'Santos']);

    $pending = dashboardLeave($staff, 'pending', 1, 7, 7);
    dashboardLeave($staff, 'approved', 10, -1, 1);
    dashboardLeave($staff, 'approved', 20, 7, 8);
    dashboardLeave($staff, 'denied', 5, 0, 0);

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboards/AdminDashboard')
        ->where('waiting.accountCount', 1)
        ->where('waiting.leaveCount', 1)
        ->where('waiting.oldestAccountDays', 3)
        ->where('waiting.oldestLeaveDays', 1)
        ->has('waiting.items', 2)
        ->where('waiting.items.0.kind', 'account')
        ->where('waiting.items.0.url', "/admin/employees?review={$newAccount->id}")
        ->where('waiting.items.1.kind', 'leave')
        ->where('waiting.items.1.url', "/admin/leave?highlight={$pending->id}")
        ->has('onLeaveToday', 1)
        ->where('onLeaveToday.0.employee', 'Maria Santos'));
});

test('the HR dashboard counts employees by type, sex and age, including what is not recorded', function () {
    $admin = dashboardPerson('admin');
    foreach ([['permanent', 'Female', 25], ['Permanent ', 'Male', 62], ['jo', 'Male', 45], [null, null, null]] as [$type, $sex, $age]) {
        $user = dashboardPerson('employee');
        if ($type !== null) {
            EmployeeProfile::create(['user_id' => $user->id, 'employment_type' => $type, 'position' => 'Agriculturist I']);
            PdsPersonalInfo::create(['user_id' => $user->id, 'sex' => $sex, 'date_of_birth' => today()->subYears($age)->toDateString()]);
        }
    }
    $counts = fn (array $expected) => fn ($rows) => $rows->pluck('value', 'label')->all() === $expected;

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('workforce.total', 4)
        ->where('workforce.types', $counts(['Permanent' => 2, 'Job Order' => 1, 'Contract of Service' => 0, 'Pakyaw' => 0, 'Not yet recorded' => 1]))
        ->where('workforce.sex', $counts(['Female' => 1, 'Male' => 2, 'Not yet recorded' => 1]))
        ->where('workforce.age', $counts(['18 to 30' => 1, '31 to 60' => 1, '61 and over' => 1, 'Not recorded' => 1])));
});

test('the employee dashboard shows only their own requests and published memos, and nothing meant for HR', function () {
    $this->seed(LeaveTypeSeeder::class);
    $user = dashboardPerson('employee');
    EmployeeProfile::create(['user_id' => $user->id, 'employment_type' => 'jo', 'position' => 'Utility Worker']);
    foreach (range(1, 5) as $daysAgo) {
        dashboardLeave($user, 'approved', $daysAgo, -30, -30);
    }
    $pending = dashboardLeave($user, 'pending', 9, 5, 6);
    $theirs = dashboardLeave(dashboardPerson('employee'), 'pending', 0, 5, 5);
    $memo = Memo::factory()->published()->create();
    Memo::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('canFileCscForm', false)
        ->has('leaveRequests', 5)
        ->where('leaveRequests', fn ($rows) => $rows->pluck('id')->doesntContain($theirs->id))
        ->where('pendingLeave.count', 1)
        ->where('pendingLeave.next.id', $pending->id)
        ->has('memos', 1)
        ->where('memos.0.id', $memo->id)
        ->missing('waiting')->missing('onLeaveToday')->missing('workforce'));
});
