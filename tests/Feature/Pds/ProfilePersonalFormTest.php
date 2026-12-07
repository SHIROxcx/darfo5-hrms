<?php

use App\Models\User;

// The profile page's "personal information" form writes the same boxes as the PDS, so it follows the PDS limits and
// formats: a value the PDS would refuse must not get in through this form.

function profilePersonalInput(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maria', 'middle_name' => '', 'last_name' => 'Cruz', 'name_ext' => '',
        'sex' => 'Female', 'birth_place' => 'Naga City', 'date_of_birth' => '1990-05-17', 'civil_status' => 'Single',
        'mobile_number' => '09171234567', 'height' => '1.6', 'weight' => '55', 'blood_type' => 'O+',
    ], $overrides);
}

test('a correct personal form saves', function () {
    $user = pdsUser();

    $this->actingAs($user)->post('/profile/personal', profilePersonalInput())->assertSessionHasNoErrors();

    expect(User::find($user->id)->last_name)->toBe('Cruz');
});

test('a value the PDS would refuse is refused here too', function (string $field, string $value) {
    $this->actingAs(pdsUser())
        ->post('/profile/personal', profilePersonalInput([$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    'a place of birth longer than the PDS box' => ['birth_place', str_repeat('a', 61)],
    'a name extension longer than the PDS box' => ['name_ext', str_repeat('a', 11)],
    'a mobile number in no known format' => ['mobile_number', 'call me'],
    'a birth date in the future' => ['date_of_birth', '2999-01-01'],
    'a first name with digits' => ['first_name', 'M4ria'],
]);
