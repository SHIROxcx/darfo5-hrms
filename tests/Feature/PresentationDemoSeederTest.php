<?php

use App\Models\Announcement;
use App\Models\LeaveCredit;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Memo;
use App\Models\PdsEducation;
use App\Models\ServiceRecord;
use App\Models\User;
use Database\Seeders\DivisionSectionSeeder;
use Database\Seeders\LeaveTypeSeeder;
use Database\Seeders\PermanentEmployeeSeeder;
use Database\Seeders\PositionSeeder;
use Database\Seeders\PresentationDemoSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\DB;

// The sample data used to present the system. It must be complete, safe to run twice, and never touch the live server.

test('it fills a complete PDS and every module, leaves nothing to be emailed, and adds nothing twice', function () {
    // The demo employees need a division and a position to be created.
    $this->seed([RoleAndPermissionSeeder::class, DivisionSectionSeeder::class, PositionSeeder::class, LeaveTypeSeeder::class, PermanentEmployeeSeeder::class]);

    $snapshot = fn () => [
        'education' => PdsEducation::count(), 'leave' => LeaveRequest::count(), 'pending leave' => LeaveRequest::where('status', 'pending')->count(),
        'memos' => Memo::count(), 'published memos' => Memo::where('status', Memo::STATUS_PUBLISHED)->count(),
        'announcements' => Announcement::count(), 'service records' => ServiceRecord::count(), 'holidays' => DB::table('holidays')->count(),
        'waiting sign-ups' => User::where('is_approved', false)->count(),
    ];

    $this->seed(PresentationDemoSeeder::class);
    $first = $snapshot();

    expect($first['education'])->toBe(5)
        ->and($first['leave'])->toBe(9)
        ->and($first['pending leave'])->toBe(4)
        ->and($first['published memos'])->toBe(3)
        ->and($first['memos'])->toBe(4)
        ->and($first['announcements'])->toBe(3)
        ->and($first['holidays'])->toBe(15)
        ->and($first['waiting sign-ups'])->toBe(2)
        ->and(DB::table('jobs')->count())->toBe(0);

    $permanent = User::where('email', 'permanent1@hris.com')->firstOrFail();
    expect($permanent->photo)->not->toBeNull()
        ->and($permanent->pdsPersonalInfo->date_of_birth->format('Y-m-d'))->toBe('1979-05-14');

    // permanent1's approved days are counted as used, and only the one waiting application as pending.
    $balance = fn (string $code) => LeaveCredit::where('user_id', $permanent->id)->where('leave_type_id', LeaveType::where('code', $code)->value('id'))->firstOrFail();
    expect([(float) $balance('VL')->used_credits, (float) $balance('VL')->pending_credits])->toBe([2.0, 3.0])
        ->and([(float) $balance('WL')->used_credits, (float) $balance('WL')->pending_credits])->toBe([1.0, 0.0]);

    $this->seed(PresentationDemoSeeder::class);
    expect($snapshot())->toBe($first);
});

test('it refuses to run on the live server', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => (new PresentationDemoSeeder)->run())->toThrow(Symfony\Component\HttpKernel\Exception\HttpException::class);
});
