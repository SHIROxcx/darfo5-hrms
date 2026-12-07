<?php

use App\Models\User;
use Illuminate\Support\Str;

test('read-all marks every unread notification of the signed-in user, and nobody else\'s', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();

    // More than the 20 the drawer loads, so "all" really means all.
    foreach ([[$me, 25], [$other, 1]] as [$user, $count]) {
        foreach (range(1, $count) as $i) {
            $user->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'test',
                'data' => ['message' => "Notice $i", 'url' => '/dashboard'],
            ]);
        }
    }

    $this->actingAs($me)->postJson(route('notifications.read-all'))->assertOk();

    expect($me->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});
