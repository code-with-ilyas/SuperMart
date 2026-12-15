<?php

use App\Models\User;

// Phase 5: public registration is closed — accounts are created by
// the Super Admin only.

test('registration page shows the closed notice', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertSee('Registration Band Hai');
    $response->assertSee('Super Admin');
});

test('guests cannot create an account through registration', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    expect(User::where('email', 'test@example.com')->exists())->toBeFalse();
});

test('login page has no registration link', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertDontSee('href="' . route('register') . '"', false);
    $response->assertSee('Super Admin');
});
