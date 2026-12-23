<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/password');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect('/settings/password');
});

test('after a password change other sessions are logged out', function () {
    $user = User::factory()->create();
    $oldHash = $user->password;

    // Пароль сменили в другом месте (сам пользователь на другом устройстве или администратор)
    $user->forceFill(['password' => 'changed-elsewhere'])->save();

    $this->actingAs($user)
        ->withSession(['password_hash_web' => $oldHash])
        ->get('/dashboard')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('the session that changed the password stays logged in', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['password_hash_web' => $user->password])
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors();

    $this->get('/dashboard')->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('new password must be at least 10 characters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/settings/password')
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'nine-char',
            'password_confirmation' => 'nine-char',
        ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('current password guessing is rate limited', function () {
    $user = User::factory()->create();
    $attempt = fn () => $this->actingAs($user)->from('/settings/password')->put('/settings/password', [
        'current_password' => 'wrong-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    for ($i = 0; $i < 6; $i++) {
        $attempt()->assertSessionHasErrors('current_password');
    }

    $attempt()->assertTooManyRequests();
});

test('password confirmation page is removed', function () {
    $this->actingAs(User::factory()->create())->get('/confirm-password')->assertNotFound();
});
