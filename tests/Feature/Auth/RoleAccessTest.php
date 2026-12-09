<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Пробный маршрут под middleware `admin` — настоящие /admin/* появятся на этапах 7–8
    Route::middleware(['web', 'auth', 'admin'])->get('/admin/_probe', fn () => 'ok');
});

test('новый пользователь по умолчанию получает роль user', function () {
    $user = User::factory()->create();

    expect($user->fresh()->role)->toBe(UserRole::User)
        ->and($user->isAdmin())->toBeFalse();
});

test('у ролей есть русские названия', function () {
    expect(UserRole::Admin->label())->toBe('Администратор')
        ->and(UserRole::User->label())->toBe('Пользователь');
});

test('роль нельзя назначить массовым присвоением', function () {
    $user = User::create([
        'name' => 'Хакер',
        'email' => 'h@example.com',
        'password' => 'password',
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe(UserRole::User);
});

test('обычный пользователь получает 403 на /admin/*', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/_probe')
        ->assertForbidden();
});

test('администратор проходит в /admin/*', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/_probe')
        ->assertOk();
});

test('гостя с /admin/* отправляют на вход', function () {
    $this->get('/admin/_probe')->assertRedirect('/login');
});

test('публичная регистрация недоступна', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('роль пользователя передаётся в Inertia', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.role', 'admin')
            ->where('auth.user.role_label', 'Администратор')
            ->missing('auth.user.password'));
});

test('сидер создаёт администратора из .env', function () {
    config([
        'app.admin.email' => 'boss@example.com',
        'app.admin.password' => 'secret-pass',
        'app.admin.name' => 'Главный',
    ]);

    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class); // повторный запуск не создаёт дубль

    $admin = User::where('email', 'boss@example.com')->sole();

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->name)->toBe('Главный')
        ->and(Hash::check('secret-pass', $admin->password))->toBeTrue();
});

test('сидер ничего не делает без ADMIN_EMAIL', function () {
    config(['app.admin.email' => null, 'app.admin.password' => null]);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(0);
});
