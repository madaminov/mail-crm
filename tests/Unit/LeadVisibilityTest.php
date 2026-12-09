<?php

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->siteA = Site::factory()->create();
    $this->siteB = Site::factory()->create();
    $this->siteC = Site::factory()->create();

    Lead::factory()->count(3)->for($this->siteA)->create();
    Lead::factory()->count(2)->for($this->siteB)->create();
    Lead::factory()->count(4)->for($this->siteC)->create();
});

test('администратор видит все заявки', function () {
    $admin = User::factory()->admin()->create();

    expect(Lead::visibleTo($admin)->count())->toBe(9);
});

test('пользователь видит только заявки своих сайтов', function () {
    $user = User::factory()->create();
    $user->sites()->attach([$this->siteA->id, $this->siteC->id]);

    $visible = Lead::visibleTo($user)->get();

    expect($visible)->toHaveCount(7)
        ->and($visible->pluck('site_id')->unique()->sort()->values()->all())
        ->toBe(collect([$this->siteA->id, $this->siteC->id])->sort()->values()->all());
});

test('пользователь без сайтов не видит ничего', function () {
    $user = User::factory()->create();

    expect(Lead::visibleTo($user)->count())->toBe(0);
});

test('доступ другого пользователя не влияет на выборку', function () {
    $user = User::factory()->create();
    $user->sites()->attach($this->siteB->id);

    $other = User::factory()->create();
    $other->sites()->attach([$this->siteA->id, $this->siteC->id]);

    expect(Lead::visibleTo($user)->count())->toBe(2);
});

test('scope сочетается с другими условиями', function () {
    $user = User::factory()->create();
    $user->sites()->attach([$this->siteA->id, $this->siteB->id]);

    expect(Lead::visibleTo($user)->where('site_id', $this->siteC->id)->count())->toBe(0)
        ->and(Lead::visibleTo($user)->where('site_id', $this->siteB->id)->count())->toBe(2);
});

test('сайты тоже фильтруются по доступу', function () {
    $user = User::factory()->create();
    $user->sites()->attach($this->siteB->id);

    expect(Site::visibleTo($user)->pluck('id')->all())->toBe([$this->siteB->id])
        ->and(Site::visibleTo(User::factory()->admin()->create())->count())->toBe(3);
});

test('удаление сайта удаляет его заявки и доступы', function () {
    $user = User::factory()->create();
    $user->sites()->attach($this->siteA->id);

    $this->siteA->delete();

    expect(Lead::where('site_id', $this->siteA->id)->count())->toBe(0)
        ->and($user->sites()->count())->toBe(0);
});
