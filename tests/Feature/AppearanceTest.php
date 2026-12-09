<?php

/** The server paints the chosen theme on the first load, so a dark-mode user never sees a white flash. */
test('the page is light until someone chooses otherwise', function () {
    $this->get('/login')
        ->assertOk()
        ->assertDontSee('class="dark"', false)
        ->assertDontSee('prefers-color-scheme', false);
});

test('the page arrives dark for someone who chose dark mode', function () {
    $this->withUnencryptedCookie('appearance', 'dark')
        ->get('/login')
        ->assertSee('class="dark"', false);
});

test('follow-my-device leaves the choice to the browser', function () {
    $this->withUnencryptedCookie('appearance', 'system')
        ->get('/login')
        ->assertDontSee('class="dark"', false)
        ->assertSee('prefers-color-scheme: dark', false);
});
