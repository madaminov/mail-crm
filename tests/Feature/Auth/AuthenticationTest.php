<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('время последнего входа записывается при входе по паролю', function () {
    $user = User::factory()->create();
    $this->travelTo(now()->startOfSecond());

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect($user->fresh()->last_login_at)->toEqual(now());
});

test('время последнего входа записывается при входе по cookie «Запомнить меня»', function () {
    $user = User::factory()->create(['remember_token' => 'remember-token']);

    $this->withCookie(auth()->guard()->getRecallerName(), $user->id.'|remember-token|'.$user->password)
        ->get(route('dashboard'))
        ->assertOk();

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('администратор видит время последнего входа пользователей', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create(['last_login_at' => '2026-12-20 10:00:00']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn ($page) => $page
            ->where('users', fn ($users) => collect($users)->firstWhere('id', $user->id)['last_login_at'] === $user->last_login_at->toIso8601String()
                && collect($users)->firstWhere('id', $admin->id)['last_login_at'] === null));
});
