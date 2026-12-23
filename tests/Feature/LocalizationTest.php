<?php

use App\Models\User;

test('приложение работает на русском', function () {
    expect(app()->getLocale())->toBe('ru');
});

test('ошибка входа — на русском', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'Неверный email или пароль.']);
});

test('стандартные сообщения валидации — на русском', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/admin/users', ['name' => '', 'email' => 'not-an-email', 'password' => 'short', 'password_confirmation' => 'short', 'role' => 'user'])
        ->assertSessionHasErrors([
            'name' => 'Заполните поле «имя».',
            'email' => 'Укажите корректный адрес в поле «email».',
            'password' => 'Количество символов в поле «пароль» должно быть не меньше 10.',
        ]);
});
