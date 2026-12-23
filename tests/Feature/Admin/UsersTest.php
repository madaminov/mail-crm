<?php

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Алексей Ким']);
    $this->user = User::factory()->create(['name' => 'Елена Савина']);
});

function validUser(array $overrides = []): array
{
    return array_merge([
        'name' => 'Игорь Белов',
        'email' => 'belov@example.com',
        'password' => 'secret-pass-1',
        'password_confirmation' => 'secret-pass-1',
        'role' => 'user',
        'site_ids' => [],
    ], $overrides);
}

test('список пользователей: роли, сайты и права из политики', function () {
    $site = Site::factory()->create(['domain' => 'site-pro.ru']);
    $this->user->sites()->attach($site);

    $this->actingAs($this->admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->has('users', 2)
            ->where('users.0.name', 'Алексей Ким')
            ->where('users.0.role', 'admin')
            ->where('users.0.is_self', true)
            ->where('users.0.can.delete', false)
            ->where('users.0.can.changeRole', false)
            ->where('users.1.site_ids', [$site->id])
            ->where('users.1.can.delete', true)
            ->missing('users.1.password')
            ->has('sites', 1)
            ->where('selectedId', $this->admin->id));
});

test('выбранный пользователь берётся из ?user, неизвестный — первый в списке', function () {
    $this->actingAs($this->admin)
        ->get("/admin/users?user={$this->user->id}")
        ->assertInertia(fn (Assert $page) => $page->where('selectedId', $this->user->id));

    $this->actingAs($this->admin)
        ->get('/admin/users?user=999')
        ->assertInertia(fn (Assert $page) => $page->where('selectedId', $this->admin->id));
});

test('обычный пользователь не попадает в раздел пользователей', function () {
    $other = User::factory()->create();

    $this->actingAs($this->user)->get('/admin/users')->assertForbidden();
    $this->actingAs($this->user)->get('/admin/users/create')->assertForbidden();
    $this->actingAs($this->user)->get("/admin/users/{$other->id}/edit")->assertForbidden();
    $this->actingAs($this->user)->post('/admin/users', validUser())->assertForbidden();
    $this->actingAs($this->user)->put("/admin/users/{$other->id}", validUser())->assertForbidden();
    $this->actingAs($this->user)->delete("/admin/users/{$other->id}")->assertForbidden();

    expect(User::where('email', 'belov@example.com')->exists())->toBeFalse()
        ->and($other->fresh())->not->toBeNull();
});

test('гость отправляется на вход', function () {
    $this->get('/admin/users')->assertRedirect('/login');
});

test('администратор создаёт пользователя с доступом к сайтам', function () {
    $sites = Site::factory()->count(2)->create();

    $response = $this->actingAs($this->admin)->post('/admin/users', validUser([
        'email' => '  Belov@Example.COM ',
        'site_ids' => $sites->pluck('id')->all(),
    ]));

    $created = User::where('email', 'belov@example.com')->firstOrFail();

    $response->assertRedirect("/admin/users?user={$created->id}")
        ->assertSessionHas('success', 'Пользователь Игорь Белов добавлен.');

    expect($created->role)->toBe(UserRole::User)
        ->and(Hash::check('secret-pass-1', $created->password))->toBeTrue()
        ->and($created->sites->pluck('id')->sort()->values()->all())->toBe($sites->pluck('id')->sort()->values()->all());

    // Новый пользователь может войти
    auth()->logout();
    $this->post('/login', ['email' => 'belov@example.com', 'password' => 'secret-pass-1'])->assertRedirect('/dashboard');
});

test('администратор может создать другого администратора', function () {
    $this->actingAs($this->admin)->post('/admin/users', validUser(['role' => 'admin']))->assertRedirect();

    expect(User::where('email', 'belov@example.com')->first()->isAdmin())->toBeTrue();
});

test('создание: проверка полей', function (array $data, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->admin)
        ->post('/admin/users', validUser($data))
        ->assertSessionHasErrors($field);

    expect(User::count())->toBe(3);
})->with([
    'без имени' => [['name' => ''], 'name'],
    'плохой email' => [['email' => 'not-an-email'], 'email'],
    'занятый email' => [['email' => 'TAKEN@example.com'], 'email'],
    'без пароля' => [['password' => '', 'password_confirmation' => ''], 'password'],
    'короткий пароль' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'пароли не совпадают' => [['password_confirmation' => 'other-pass-1'], 'password'],
    'неизвестная роль' => [['role' => 'root'], 'role'],
    'несуществующий сайт' => [['site_ids' => [999]], 'site_ids.0'],
    'сайты не массивом' => [['site_ids' => 'site-pro.ru'], 'site_ids'],
]);

test('роль нельзя задать через массовое заполнение модели', function () {
    $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'p', 'role' => 'admin']);

    expect($user->role)->toBe(UserRole::User);
});

test('редактирование: имя, email, роль и сайты; пустой пароль не меняет старый', function () {
    [$a, $b] = Site::factory()->count(2)->create();
    $this->user->sites()->attach($a);
    $oldHash = $this->user->password;

    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", validUser([
            'name' => 'Елена Петрова',
            'email' => 'petrova@example.com',
            'password' => '',
            'password_confirmation' => '',
            'site_ids' => [$b->id],
        ]))
        ->assertRedirect("/admin/users?user={$this->user->id}")
        ->assertSessionHas('success');

    $this->user->refresh();

    expect($this->user->name)->toBe('Елена Петрова')
        ->and($this->user->email)->toBe('petrova@example.com')
        ->and($this->user->password)->toBe($oldHash)
        ->and($this->user->sites->pluck('id')->all())->toBe([$b->id]);
});

test('редактирование: новый пароль сохраняется', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", validUser([
            'email' => $this->user->email,
            'password' => 'new-secret-2',
            'password_confirmation' => 'new-secret-2',
        ]))
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-secret-2', $this->user->fresh()->password))->toBeTrue();
});

test('редактирование: можно оставить свой email, но не чужой', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", validUser(['email' => $this->user->email, 'password' => '', 'password_confirmation' => '']))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", validUser(['email' => $this->admin->email, 'password' => '', 'password_confirmation' => '']))
        ->assertSessionHasErrors('email');
});

test('повышение пользователя до администратора и обратно', function () {
    $payload = fn (string $role) => validUser(['email' => $this->user->email, 'password' => '', 'password_confirmation' => '', 'role' => $role]);

    $this->actingAs($this->admin)->put("/admin/users/{$this->user->id}", $payload('admin'))->assertSessionHasNoErrors();
    expect($this->user->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($this->admin)->put("/admin/users/{$this->user->id}", $payload('user'))->assertSessionHasNoErrors();
    expect($this->user->fresh()->isAdmin())->toBeFalse();
});

test('свою роль изменить нельзя', function () {
    User::factory()->admin()->create();

    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->admin->id}", validUser([
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'user',
        ]))
        ->assertSessionHasErrors(['role' => 'Свою роль изменить нельзя — попросите другого администратора.']);

    expect($this->admin->fresh()->isAdmin())->toBeTrue();
});

test('свои имя и email менять можно, роль при этом остаётся', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->admin->id}", validUser([
            'name' => 'Алексей К.',
            'email' => $this->admin->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'admin',
        ]))
        ->assertSessionHasNoErrors();

    expect($this->admin->fresh()->name)->toBe('Алексей К.');
});

test('с последнего администратора роль снять нельзя', function () {
    // Гонка: пока админ редактировал коллегу, его самого разжаловали в другой вкладке.
    // В сессии он ещё админ, но в базе администратор остался один — коллега.
    $colleague = User::factory()->admin()->create();
    User::whereKey($this->admin->id)->update(['role' => UserRole::User->value]);

    $this->actingAs($this->admin)
        ->put("/admin/users/{$colleague->id}", validUser(['email' => $colleague->email, 'password' => '', 'password_confirmation' => '', 'role' => 'user']))
        ->assertSessionHasErrors(['role' => 'Это последний администратор — сначала назначьте другого.']);

    expect($colleague->fresh()->isAdmin())->toBeTrue();
});

test('удаление пользователя: доступы удаляются, заявки остаются', function () {
    $site = Site::factory()->create();
    Lead::factory()->for($site)->create();
    $this->user->sites()->attach($site);

    $this->actingAs($this->admin)
        ->delete("/admin/users/{$this->user->id}")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('success', 'Пользователь Елена Савина удалён.');

    expect($this->user->fresh())->toBeNull()
        ->and(DB::table('site_user')->count())->toBe(0)
        ->and(Lead::count())->toBe(1)
        ->and($site->fresh())->not->toBeNull();
});

test('себя удалить нельзя', function () {
    $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertForbidden();

    expect($this->admin->fresh())->not->toBeNull();
});

test('страница редактирования отдаёт права и сайты', function () {
    $site = Site::factory()->create();
    $this->user->sites()->attach($site);

    $this->actingAs($this->admin)
        ->get("/admin/users/{$this->user->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Edit')
            ->where('user.id', $this->user->id)
            ->where('user.site_ids', [$site->id])
            ->where('user.can.changeRole', true)
            ->has('sites', 1));

    $this->actingAs($this->admin)
        ->get('/admin/users/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Create')->has('sites', 1));
});

// Гонка: два администратора одновременно понижают или удаляют друг друга. Встречный запрос
// имитируем записью в базу сразу после сохранения — проверка в FormRequest её уже не видит.
function demoteConcurrently(User $actor, User $target, string $event): void
{
    User::{$event}(function (User $saved) use ($actor, $target) {
        if ($saved->is($target)) {
            DB::table('users')->where('id', $actor->id)->update(['role' => 'user']);
        }
    });
}

test('гонка понижения: последний администратор не пропадает', function () {
    $other = User::factory()->admin()->create();
    demoteConcurrently($this->admin, $other, 'saved');

    $this->actingAs($this->admin)
        ->put("/admin/users/{$other->id}", validUser(['email' => $other->email, 'password' => '', 'password_confirmation' => '', 'role' => 'user']))
        ->assertSessionHasErrors(['role' => 'Должен остаться хотя бы один администратор.']);

    expect($other->fresh()->isAdmin())->toBeTrue()
        ->and($this->admin->fresh()->isAdmin())->toBeTrue();
});

test('гонка удаления: последний администратор не пропадает', function () {
    $other = User::factory()->admin()->create();
    demoteConcurrently($this->admin, $other, 'deleted');

    $this->actingAs($this->admin)
        ->delete("/admin/users/{$other->id}")
        ->assertSessionHas('error', 'Должен остаться хотя бы один администратор.');

    expect($other->fresh())->not->toBeNull()
        ->and($this->admin->fresh()->isAdmin())->toBeTrue();
});
