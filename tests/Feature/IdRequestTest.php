<?php

use App\Events\IdRequestUpdated;
use App\Models\Division;
use App\Models\EmployeeProfile;
use App\Models\IdRequest;
use App\Models\PdsGovernmentId;
use App\Models\User;
use App\Notifications\IdRequestEmailNotification;
use App\Notifications\IdRequestNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Notification::fake();
    Event::fake([IdRequestUpdated::class]);
    // HR is looked up by role, so the role exists, as it does in the real database.
    Role::findOrCreate('admin');
});

/** An employee who has everything the ID card prints. */
function idEmployee(): User
{
    $user = pdsUser();
    Division::firstOrCreate(['name' => 'Research Division'], ['abbreviation' => 'RD']);
    EmployeeProfile::create([
        'user_id' => $user->id, 'employee_number' => "DA-{$user->id}", 'employment_type' => 'permanent',
        'position' => 'Agriculturist I', 'division' => 'Research Division',
    ]);
    Storage::disk('public')->put("photos/{$user->id}.png", 'photo');
    $user->update(['photo' => "photos/{$user->id}.png"]);
    Storage::disk('local')->put("pds/{$user->id}/signature.png", 'signature');
    PdsGovernmentId::create(['user_id' => $user->id, 'signature' => "pds/{$user->id}/signature.png"]);

    return $user;
}

function sendIdRequest($test, User $user, array $input = ['confirmed' => true, 'reason' => 'new'])
{
    return $test->actingAs($user)->post('/my-id', $input);
}

function setIdStatus($test, User $hr, IdRequest $request, string $status, ?string $note = null)
{
    return $test->actingAs($hr)->put("/admin/id-requests/{$request->id}", ['status' => $status, 'note' => $note]);
}

test('guests and the wrong roles are kept out', function () {
    $this->get('/my-id')->assertRedirect('/login');
    $this->get('/admin/id-requests')->assertRedirect('/login');

    $request = IdRequest::create(['user_id' => idEmployee()->id]);
    $other = idEmployee();

    $this->actingAs($other)->get('/admin/id-requests')->assertForbidden();
    setIdStatus($this, $other, $request, 'ready')->assertForbidden();
    $this->actingAs(memoAdmin('superadmin'))->get('/admin/id-requests')->assertForbidden();

    expect($request->fresh()->status)->toBe('pending');
});

test('an employee sends a request and HR is told', function () {
    $hr = memoAdmin('admin');
    $superadmin = memoAdmin('superadmin');
    $employee = idEmployee();

    sendIdRequest($this, $employee)->assertSessionHasNoErrors()->assertRedirect();

    expect(IdRequest::sole()->only('user_id', 'status'))->toBe(['user_id' => $employee->id, 'status' => 'pending']);
    Notification::assertSentTo($hr, IdRequestNotification::class);
    Notification::assertNotSentTo($superadmin, IdRequestNotification::class);
    Event::assertDispatched(IdRequestUpdated::class, fn (IdRequestUpdated $event) => $event->userIds === [$hr->id]);
});

test('a request is refused while a detail on the card is missing', function (Closure $remove) {
    $employee = idEmployee();
    $remove($employee);

    sendIdRequest($this, $employee->fresh())->assertSessionHasErrors('request');

    expect(IdRequest::count())->toBe(0);
})->with([
    'no photo' => [fn (User $user) => $user->update(['photo' => null])],
    'no signature' => [fn (User $user) => PdsGovernmentId::where('user_id', $user->id)->delete()],
    'no position' => [fn (User $user) => $user->employeeProfile()->update(['position' => null])],
    'no office' => [fn (User $user) => $user->employeeProfile()->update(['division' => null])],
    'no employee number' => [fn (User $user) => $user->employeeProfile()->update(['employee_number' => null])],
    'no employment profile' => [fn (User $user) => $user->employeeProfile()->delete()],
]);

test('a missing card detail points at the page and tab that fix it', function () {
    $employee = idEmployee();
    PdsGovernmentId::where('user_id', $employee->id)->delete();

    $this->actingAs($employee)->get('/my-id')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('missing', 1)
        ->where('missing.0.label', 'Signature')
        ->where('missing.0.fix', 'pds')
        ->where('missing.0.section', 'references'));
});

// The My ID page tells whether its photo and signature rows are done by these two labels.
test('a missing photo points at the profile page', function () {
    $employee = idEmployee();
    $employee->update(['photo' => null]);

    $this->actingAs($employee)->get('/my-id')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('missing', 1)
        ->where('missing.0.label', 'Profile photo')
        ->where('missing.0.fix', 'profile'));
});

test('the employee must confirm that the details are correct', function () {
    sendIdRequest($this, idEmployee(), [])->assertSessionHasErrors('confirmed');

    expect(IdRequest::count())->toBe(0);
});

test('a request must say why the ID is needed', function () {
    $employee = idEmployee();

    sendIdRequest($this, $employee, ['confirmed' => true])->assertSessionHasErrors('reason');
    sendIdRequest($this, $employee, ['confirmed' => true, 'reason' => 'because'])->assertSessionHasErrors('reason');
    sendIdRequest($this, $employee, [
        'confirmed' => true, 'reason' => 'lost', 'employee_note' => str_repeat('a', 201),
    ])->assertSessionHasErrors('employee_note');

    expect(IdRequest::count())->toBe(0);
});

test('the reason and the employee note are kept, and My ID shows them', function () {
    $employee = idEmployee();

    sendIdRequest($this, $employee, [
        'confirmed' => true, 'reason' => 'lost', 'employee_note' => 'Lost at the field office.',
    ])->assertSessionHasNoErrors();

    expect(IdRequest::sole()->only(['reason', 'employee_note']))
        ->toBe(['reason' => 'lost', 'employee_note' => 'Lost at the field office.']);

    $this->actingAs($employee)->get('/my-id')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('idRequest.reason', 'lost')
        ->where('idRequest.employee_note', 'Lost at the field office.'));
});

test('sending a returned request again can correct the reason', function () {
    $employee = idEmployee();
    $request = IdRequest::create(['user_id' => $employee->id, 'reason' => 'new']);
    $request->update(['status' => 'returned', 'hr_note' => 'Use a clearer photo.']);

    sendIdRequest($this, $employee, ['confirmed' => true, 'reason' => 'change'])->assertSessionHasNoErrors();

    expect($request->fresh()->only(['status', 'reason', 'hr_note']))
        ->toBe(['status' => 'pending', 'reason' => 'change', 'hr_note' => null]);
});

test('only one request can be open at a time, and a claimed ID can be requested again', function () {
    $employee = idEmployee();

    sendIdRequest($this, $employee)->assertSessionHasNoErrors();
    sendIdRequest($this, $employee)->assertSessionHasErrors('request');
    expect(IdRequest::count())->toBe(1);

    IdRequest::sole()->update(['status' => 'claimed']);
    sendIdRequest($this, $employee)->assertSessionHasNoErrors();
    expect(IdRequest::count())->toBe(2);
});

test('HR marks an ID ready and then claimed, and the employee is told it is ready', function () {
    $hr = memoAdmin('admin');
    $employee = idEmployee();
    $request = IdRequest::create(['user_id' => $employee->id]);

    setIdStatus($this, $hr, $request, 'ready', 'Claim it at the HR office.')->assertSessionHasNoErrors();

    expect($request->fresh()->only('status', 'hr_note', 'handled_by'))
        ->toBe(['status' => 'ready', 'hr_note' => 'Claim it at the HR office.', 'handled_by' => $hr->id]);
    Notification::assertSentTo($employee, IdRequestNotification::class);
    Notification::assertSentTo($employee, IdRequestEmailNotification::class);
    $mail = Notification::sent($employee, IdRequestEmailNotification::class)->sole()->toMail($employee);
    expect($mail->subject)->toBe('Your ID is ready for pickup')
        ->and($mail->introLines)->toContain('Note from HR: Claim it at the HR office.')
        ->and($mail->actionUrl)->toBe(url('/my-id'));

    setIdStatus($this, $hr, $request, 'claimed')->assertSessionHasNoErrors();

    expect($request->fresh()->status)->toBe('claimed');
    Notification::assertSentToTimes($employee, IdRequestEmailNotification::class, 1);
});

test('sending a request back needs a note, and the employee can fix it and send it again', function () {
    $hr = memoAdmin('admin');
    $employee = idEmployee();
    $request = IdRequest::create(['user_id' => $employee->id]);

    setIdStatus($this, $hr, $request, 'returned')->assertSessionHasErrors('note');
    expect($request->fresh()->status)->toBe('pending');

    setIdStatus($this, $hr, $request, 'returned', 'Please upload a clearer photo.')->assertSessionHasNoErrors();
    $mail = Notification::sent($employee, IdRequestEmailNotification::class)->sole()->toMail($employee);
    expect($mail->subject)->toBe('Your ID request needs a correction');

    sendIdRequest($this, $employee)->assertSessionHasNoErrors();

    expect(IdRequest::sole()->only('status', 'hr_note', 'handled_by'))
        ->toBe(['status' => 'pending', 'hr_note' => null, 'handled_by' => null]);
});

test('a status cannot skip or reverse a step', function (string $from, string $to) {
    $request = IdRequest::create(['user_id' => idEmployee()->id, 'status' => $from]);

    setIdStatus($this, memoAdmin('admin'), $request, $to, 'note')->assertSessionHasErrors('status');

    expect($request->fresh()->status)->toBe($from);
})->with([
    ['pending', 'claimed'], ['returned', 'ready'], ['claimed', 'ready'], ['claimed', 'returned'],
]);

test('an employee sees only their own request and their own card', function () {
    $other = idEmployee();
    IdRequest::create(['user_id' => $other->id, 'status' => 'ready']);
    $employee = idEmployee();

    $this->actingAs($employee)->get('/my-id')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Employee/IdCard/Index')
        ->where('card.employee_number', "DA-{$employee->id}")
        ->where('card.office', 'RD')
        ->where('missing', [])
        ->where('idRequest', null));

    $this->actingAs($employee)->get('/my-id/preview')->assertOk()
        ->assertSee("DA-{$employee->id}")->assertDontSee("DA-{$other->id}");
});

test('HR sees the waiting requests with the employee and the counts', function () {
    $employee = idEmployee();
    IdRequest::create(['user_id' => $employee->id]);
    IdRequest::create(['user_id' => idEmployee()->id, 'status' => 'ready']);

    $this->actingAs(memoAdmin('admin'))->get('/admin/id-requests')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Admin/IdRequests/Index')
        ->where('status', 'pending')
        ->has('requests.data', 1)
        ->where('requests.data.0.employee_number', "DA-{$employee->id}")
        ->where('requests.data.0.public_token', $employee->public_token)
        ->where('counts.pending', 1)
        ->where('counts.ready', 1));
});

test('an employee sees their own earlier requests newest first, and nobody else\'s', function () {
    $employee = idEmployee();
    $other = idEmployee();

    $older = IdRequest::create(['user_id' => $employee->id, 'status' => 'claimed', 'reason' => 'new']);
    $older->update(['requested_at' => now()->subYear()]);
    $recent = IdRequest::create(['user_id' => $employee->id, 'status' => 'claimed', 'reason' => 'damaged']);
    $recent->update(['requested_at' => now()->subMonth(), 'handled_at' => now()->subWeeks(3)]);
    $current = IdRequest::create(['user_id' => $employee->id, 'reason' => 'lost']);
    $current->update(['requested_at' => now()]);
    IdRequest::create(['user_id' => $other->id, 'reason' => 'change']);

    $this->actingAs($employee)->get('/my-id')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('idRequest.reason', 'lost')
        ->has('history.data', 2)
        ->where('history.data.0.reason', 'damaged')
        ->where('history.data.1.reason', 'new'));
});

test('HR can open the whole ID record of the employee on a row', function () {
    $employee = idEmployee();

    IdRequest::create(['user_id' => $employee->id, 'status' => 'claimed', 'reason' => 'new']);
    IdRequest::create(['user_id' => $employee->id, 'reason' => 'lost']);
    IdRequest::create(['user_id' => idEmployee()->id, 'status' => 'claimed', 'reason' => 'damaged']);

    $this->actingAs(memoAdmin('admin'))->get('/admin/id-requests')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('requests.data', 1)
        ->where('requests.data.0.employee_number', "DA-{$employee->id}")
        ->where('requests.data.0.reason', 'lost')
        ->has('requests.data.0.history', 2)
        ->where('requests.data.0.history.0.reason', 'lost')
        ->where('requests.data.0.history.1.reason', 'new'));
});
