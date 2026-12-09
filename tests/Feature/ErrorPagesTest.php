<?php

use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('404 — страница ошибки приложения', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

test('403 — страница ошибки приложения', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/sites')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
});

test('500 без режима отладки — страница ошибки, с отладкой — стандартная', function () {
    Route::get('/_boom', fn () => throw new RuntimeException('boom'))->middleware('web');

    config(['app.debug' => false]);
    $this->get('/_boom')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));

    config(['app.debug' => true]);
    $this->get('/_boom')->assertStatus(500)->assertSee('boom');
});

test('419 — возврат назад с понятным сообщением', function () {
    Route::post('/_expired', fn () => throw new TokenMismatchException)->middleware('web');

    $this->from('/dashboard')
        ->post('/_expired')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error', 'Страница устарела — обновите её и повторите действие.');
});

test('API по-прежнему отвечает JSON', function () {
    $this->post('/api/no-such-endpoint')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
