<?php

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->ownSite = Site::factory()->create();
    $this->otherSite = Site::factory()->create();

    $this->ownLead = Lead::factory()->for($this->ownSite)->create();
    $this->otherLead = Lead::factory()->for($this->otherSite)->create();

    $this->user = User::factory()->create();
    $this->user->sites()->attach($this->ownSite);

    $this->admin = User::factory()->admin()->create();

    // Пробный маршрут с проверкой политики — карточка заявки появится на этапе 6
    Route::middleware(['web', 'auth'])
        ->get('/_probe/leads/{lead}', fn (Lead $lead) => 'ok')
        ->can('view', 'lead');
});

test('пользователь не может открыть чужую заявку (403)', function () {
    $this->actingAs($this->user)
        ->get("/_probe/leads/{$this->otherLead->id}")
        ->assertForbidden();
});

test('пользователь может открыть заявку своего сайта', function () {
    $this->actingAs($this->user)
        ->get("/_probe/leads/{$this->ownLead->id}")
        ->assertOk();
});

test('администратор может открыть любую заявку', function () {
    $this->actingAs($this->admin)
        ->get("/_probe/leads/{$this->otherLead->id}")
        ->assertOk();
});

test('доступ пропадает, когда у пользователя забирают сайт', function () {
    $this->user->sites()->detach($this->ownSite);

    $this->actingAs($this->user)
        ->get("/_probe/leads/{$this->ownLead->id}")
        ->assertForbidden();
});

test('LeadPolicy: список доступен всем, создавать и менять заявки нельзя', function () {
    foreach ([$this->user, $this->admin] as $actor) {
        expect($actor->can('viewAny', Lead::class))->toBeTrue()
            ->and($actor->can('create', Lead::class))->toBeFalse()
            ->and($actor->can('update', $this->ownLead))->toBeFalse();
    }
});

test('LeadPolicy: удалять заявки может только администратор', function () {
    expect($this->admin->can('delete', $this->ownLead))->toBeTrue()
        ->and($this->admin->can('delete', $this->otherLead))->toBeTrue()
        ->and($this->user->can('delete', $this->ownLead))->toBeFalse()
        ->and($this->user->can('delete', $this->otherLead))->toBeFalse();
});

test('SitePolicy: всё только администратору', function (string $ability, bool $withModel) {
    $args = fn () => $withModel ? $this->ownSite : Site::class;

    expect($this->admin->can($ability, $args()))->toBeTrue()
        ->and($this->user->can($ability, $args()))->toBeFalse();
})->with([
    ['viewAny', false],
    ['create', false],
    ['view', true],
    ['update', true],
    ['delete', true],
    ['regenerateKey', true],
]);

test('UserPolicy: всё только администратору', function (string $ability, bool $withModel) {
    $other = User::factory()->create();
    $args = $withModel ? $other : User::class;

    expect($this->admin->can($ability, $args))->toBeTrue()
        ->and($this->user->can($ability, $args))->toBeFalse();
})->with([
    ['viewAny', false],
    ['create', false],
    ['view', true],
    ['update', true],
    ['delete', true],
    ['changeRole', true],
]);

test('UserPolicy: администратор не может удалить себя и сменить себе роль', function () {
    expect($this->admin->can('delete', $this->admin))->toBeFalse()
        ->and($this->admin->can('changeRole', $this->admin))->toBeFalse()
        ->and($this->admin->can('update', $this->admin))->toBeTrue();
});
