
<?php

test('public staff registration page is unavailable', function () {
    $this->get('/register')
        ->assertNotFound();
});

test('public staff registration endpoint is unavailable', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertDatabaseMissing('users', [
        'email' => 'test@example.com',
    ]);
});
