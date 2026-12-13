<?php

use App\Models\Memo;
use App\Models\RecordEvent;
use App\Notifications\MemoPublishedNotification;
use App\Services\MemoService;
use App\Support\PublishTime;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// A memo draft with a `publish_at` publishes itself when that time comes.

beforeEach(function () {
    Notification::fake();
    Storage::fake('local');
    // 10 December 2026, 09:00 in Manila.
    $this->travelTo('2026-12-10 01:00:00');
});

/** A saved draft waiting for 15:00 Manila the same day. */
function scheduledMemo($admin): Memo
{
    return app(MemoService::class)->schedule(uploadedDraft(by: $admin), PublishTime::parse('2026-12-10T15:00'), $admin);
}

test('a scheduled memo is hidden and nobody is told before its time', function () {
    $employee = memoAdmin('employee');
    $memo = scheduledMemo(memoAdmin());

    $this->artisan('posts:publish-due')->assertSuccessful();

    expect($memo->fresh()->status)->toBe(Memo::STATUS_DRAFT);
    Notification::assertNothingSent();
    $this->actingAs($employee)->get("/memos/{$memo->id}")->assertNotFound();
});

test('the minute job publishes a due memo once and tells employees', function () {
    $employee = memoAdmin('employee');
    $memo = scheduledMemo(memoAdmin());

    // 11 December, 00:30 in Manila (still the 10th in UTC): the memo is dated the Manila day it went out.
    $this->travelTo('2026-12-10 16:30:00');
    $this->artisan('posts:publish-due')->assertSuccessful();
    $this->artisan('posts:publish-due')->assertSuccessful();

    $memo->refresh();
    expect($memo->status)->toBe(Memo::STATUS_PUBLISHED)
        ->and($memo->publish_at)->toBeNull()
        ->and($memo->memo_date->toDateString())->toBe('2026-12-11');
    Notification::assertSentToTimes($employee, MemoPublishedNotification::class, 1);
});

test('a schedule cleared after the job picked the memo up does not publish', function () {
    $admin = memoAdmin();
    $stale = scheduledMemo($admin);
    app(MemoService::class)->schedule($stale->fresh(), null, $admin);
    $this->travelTo('2026-12-10 08:00:00');

    expect(app(MemoService::class)->publish($stale, null, scheduled: true))->toBeNull()
        ->and($stale->fresh()->status)->toBe(Memo::STATUS_DRAFT);
    Notification::assertNothingSent();
});

test('a schedule moved later after the job picked the memo up does not publish on the old time', function () {
    $admin = memoAdmin();
    $stale = scheduledMemo($admin);
    app(MemoService::class)->schedule($stale->fresh(), PublishTime::parse('2026-12-12T15:00'), $admin);
    $this->travelTo('2026-12-10 08:00:00');

    expect(app(MemoService::class)->publish($stale, null, scheduled: true))->toBeNull()
        ->and($stale->fresh()->status)->toBe(Memo::STATUS_DRAFT);
});

test('whoever set the time is the publisher, even if someone else edited it afterwards', function () {
    $scheduler = memoAdmin();
    $editor = memoAdmin();
    $memo = scheduledMemo($scheduler);
    app(MemoService::class)->saveDraft(null, $editor, $memo, 'Fixed title');
    $this->travelTo('2026-12-10 08:00:00');

    $this->artisan('posts:publish-due')->assertSuccessful();

    expect($memo->fresh()->published_by)->toBe($scheduler->id);
    Notification::assertSentTo($editor, MemoPublishedNotification::class);
});

test('a memo whose scheduler account is gone still publishes', function () {
    $admin = memoAdmin();
    $memo = scheduledMemo($admin);
    $admin->delete();
    $this->travelTo('2026-12-10 08:00:00');

    $this->artisan('posts:publish-due')->assertSuccessful();

    expect($memo->fresh()->status)->toBe(Memo::STATUS_PUBLISHED)->and($memo->fresh()->published_by)->toBeNull();
});

test('one memo that cannot publish does not stop the others', function () {
    $admin = memoAdmin();
    $broken = scheduledMemo($admin);
    Storage::disk('local')->delete($broken->file_path);
    $good = scheduledMemo($admin);
    $this->travelTo('2026-12-10 08:00:00');

    $this->artisan('posts:publish-due')->assertSuccessful();

    expect($broken->fresh()->status)->toBe(Memo::STATUS_DRAFT)->and($good->fresh()->status)->toBe(Memo::STATUS_PUBLISHED);
});

test('HR saves a new memo with a time and it waits', function () {
    $this->actingAs(memoAdmin())->post('/admin/memos', ['file' => memoUpload(), 'publish_at' => '2026-12-10T15:00'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.memos.show', Memo::firstOrFail()));

    $memo = Memo::firstOrFail();
    expect($memo->isScheduled())->toBeTrue()
        ->and(PublishTime::local($memo->publish_at))->toBe('2026-12-10T15:00')
        ->and(RecordEvent::for($memo)->where('action', 'scheduled')->exists())->toBeTrue();
    Notification::assertNothingSent();
});

test('an empty time clears the schedule, and leaving it out keeps it', function () {
    $admin = memoAdmin();
    $memo = scheduledMemo($admin);

    $this->actingAs($admin)->put("/admin/memos/{$memo->id}", ['title' => 'New title'])->assertSessionHasNoErrors();
    expect($memo->fresh()->isScheduled())->toBeTrue();

    $this->actingAs($admin)->put("/admin/memos/{$memo->id}", ['publish_at' => ''])->assertSessionHasNoErrors();
    expect($memo->fresh()->isScheduled())->toBeFalse();
});

test('a past time is refused and nothing is saved', function () {
    $this->actingAs(memoAdmin())->post('/admin/memos', ['file' => memoUpload(), 'publish_at' => '2026-12-10T08:59'])
        ->assertSessionHasErrors(['publish_at' => 'Choose a time that is still ahead.']);

    expect(Memo::count())->toBe(0);
});

test('publish_now saves and publishes in one step', function () {
    $employee = memoAdmin('employee');

    $this->actingAs(memoAdmin())->post('/admin/memos', ['file' => memoUpload(), 'publish_now' => '1'])
        ->assertRedirect(route('admin.memos.show', Memo::firstOrFail()));

    expect(Memo::firstOrFail()->status)->toBe(Memo::STATUS_PUBLISHED);
    Notification::assertSentTo($employee, MemoPublishedNotification::class);
});

test('a typed title becomes the subject, on a new memo and without a new file', function () {
    $admin = memoAdmin();

    $this->actingAs($admin)->post('/admin/memos', ['file' => memoUpload(), 'title' => 'Office hours'])->assertSessionHasNoErrors();
    $memo = Memo::firstOrFail();
    expect($memo->subject)->toBe('Office hours');

    $this->actingAs($admin)->put("/admin/memos/{$memo->id}", ['title' => 'New office hours'])->assertSessionHasNoErrors();
    expect($memo->fresh()->subject)->toBe('New office hours');
});

test('an employee cannot schedule', function () {
    $this->actingAs(memoAdmin('employee'))->post('/admin/memos', ['file' => memoUpload(), 'publish_at' => '2026-12-10T15:00'])
        ->assertForbidden();

    expect(Memo::count())->toBe(0);
});
