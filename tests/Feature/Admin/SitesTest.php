<?php

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteApiKeyService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->create();
    $this->keys = app(SiteApiKeyService::class);
});

function validSite(array $overrides = []): array
{
    return array_merge([
        'name' => 'Основной сайт',
        'domain' => 'site-pro.ru',
        'color' => '#0F766E',
    ], $overrides);
}

test('список сайтов: статистика за 30 дней и последняя заявка', function () {
    Carbon::setTestNow('2026-12-09 12:00:00');
    config(['app.display_timezone' => 'Europe/Moscow']);

    $site = Site::factory()->create(['domain' => 'site-pro.ru']);
    Lead::factory()->count(3)->for($site)->create(['created_at' => now()->subDays(5)]);
    Lead::factory()->for($site)->create(['created_at' => now()->subDays(40)]);
    $last = Lead::factory()->for($site)->create(['created_at' => now()->subHour()]);
    Site::factory()->inactive()->create(['domain' => 'old.ru']);

    $this->actingAs($this->admin)
        ->get('/admin/sites')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Sites/Index')
            ->has('sites', 2)
            ->where('sites.1.domain', 'site-pro.ru')
            ->where('sites.1.leads_30d', 4)
            ->where('sites.1.last_lead_at', $last->created_at->toIso8601String())
            ->where('sites.0.is_active', false)
            ->where('sites.0.last_lead_at', null)
            ->missing('sites.0.api_key_hash'));

    Carbon::setTestNow();
});

test('обычный пользователь не попадает в раздел сайтов', function () {
    $site = Site::factory()->create();

    $this->actingAs($this->user)->get('/admin/sites')->assertForbidden();
    $this->actingAs($this->user)->get('/admin/sites/create')->assertForbidden();
    $this->actingAs($this->user)->get("/admin/sites/{$site->id}/edit")->assertForbidden();
    $this->actingAs($this->user)->post('/admin/sites', validSite())->assertForbidden();
    $this->actingAs($this->user)->put("/admin/sites/{$site->id}", validSite())->assertForbidden();
    $this->actingAs($this->user)->post("/admin/sites/{$site->id}/regenerate-key")->assertForbidden();
    $this->actingAs($this->user)->delete("/admin/sites/{$site->id}")->assertForbidden();

    expect(Site::count())->toBe(1);
});

test('форма создания предлагает свободный цвет', function () {
    Site::factory()->create(['color' => '#4F46E5']);

    $this->actingAs($this->admin)
        ->get('/admin/sites/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Sites/Create')
            ->where('colors', Site::COLORS)
            ->where('defaultColor', '#0F766E'));
});

test('создание сайта: домен нормализуется, ключ показывается один раз и работает', function () {
    $response = $this->actingAs($this->admin)
        ->post('/admin/sites', validSite(['domain' => 'https://www.Site-Pro.ru/']));

    $site = Site::sole();
    $flash = session('apiKey');

    $response->assertRedirect('/admin/sites')->assertSessionHas('success');

    expect($site->domain)->toBe('site-pro.ru')
        ->and($site->is_active)->toBeTrue()
        ->and($site->color)->toBe('#0F766E')
        ->and($flash['domain'])->toBe('site-pro.ru')
        ->and($flash['key'])->toHaveLength(40)
        ->and($site->api_key_hash)->not->toBe($flash['key'])
        ->and($this->keys->check($site, $flash['key']))->toBeTrue();

    // Ключ приходит на страницу ровно один раз
    $this->get('/admin/sites')->assertInertia(fn (Assert $page) => $page->where('flash.apiKey.key', $flash['key']));
    $this->get('/admin/sites')->assertInertia(fn (Assert $page) => $page->where('flash.apiKey', null));
});

test('ключ нового сайта сразу принимает заявки', function () {
    $this->actingAs($this->admin)->post('/admin/sites', validSite());
    $key = session('apiKey')['key'];

    $this->postJson('/api/leads', ['site' => 'site-pro.ru', 'email' => 'a@b.ru'], ['X-Api-Key' => $key])
        ->assertCreated();
});

test('проверка данных сайта', function (array $data, string $field) {
    Site::factory()->create(['domain' => 'taken.ru']);

    $this->actingAs($this->admin)
        ->post('/admin/sites', validSite($data))
        ->assertSessionHasErrors($field);

    expect(Site::count())->toBe(1);
})->with([
    'нет названия' => [['name' => ''], 'name'],
    'нет домена' => [['domain' => ''], 'domain'],
    'домен без зоны' => [['domain' => 'localhost'], 'domain'],
    'мусор в домене' => [['domain' => 'my site!.ru'], 'domain'],
    'домен уже занят' => [['domain' => 'taken.ru'], 'domain'],
    'тот же домен в другом написании' => [['domain' => 'https://www.Taken.ru'], 'domain'],
    'цвет не из палитры' => [['color' => '#000000'], 'color'],
]);

test('кириллический домен принимается', function () {
    $this->actingAs($this->admin)
        ->post('/admin/sites', validSite(['domain' => 'Сайт.РФ']))
        ->assertSessionHasNoErrors();

    expect(Site::sole()->domain)->toBe('сайт.рф');
});

test('редактирование сайта и отключение', function () {
    $site = Site::factory()->withApiKey('site-key')->create(['domain' => 'site-pro.ru']);

    $this->actingAs($this->admin)
        ->get("/admin/sites/{$site->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Sites/Edit')
            ->where('site.domain', 'site-pro.ru')
            ->missing('site.api_key_hash'));

    $this->actingAs($this->admin)
        ->put("/admin/sites/{$site->id}", validSite(['name' => 'Новое имя', 'domain' => 'site-pro.ru', 'color' => '#BE185D', 'is_active' => false]))
        ->assertRedirect('/admin/sites')
        ->assertSessionHasNoErrors();

    $site->refresh();

    expect($site->name)->toBe('Новое имя')
        ->and($site->color)->toBe('#BE185D')
        ->and($site->is_active)->toBeFalse();

    // Отключённый сайт больше не принимает заявки
    $this->postJson('/api/leads', ['site' => 'site-pro.ru', 'email' => 'a@b.ru'], ['X-Api-Key' => 'site-key'])
        ->assertUnauthorized();
});

test('при редактировании свой домен не считается занятым, чужой — считается', function () {
    $site = Site::factory()->create(['domain' => 'site-pro.ru']);
    Site::factory()->create(['domain' => 'other.ru']);

    $this->actingAs($this->admin)
        ->put("/admin/sites/{$site->id}", validSite(['domain' => 'www.site-pro.ru']))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->put("/admin/sites/{$site->id}", validSite(['domain' => 'other.ru']))
        ->assertSessionHasErrors('domain');
});

test('перевыпуск ключа: новый показывается один раз, старый перестаёт работать', function () {
    $site = Site::factory()->withApiKey('old-key')->create(['domain' => 'site-pro.ru']);

    $this->actingAs($this->admin)
        ->post("/admin/sites/{$site->id}/regenerate-key")
        ->assertRedirect('/admin/sites')
        ->assertSessionHas('apiKey.domain', 'site-pro.ru');

    $newKey = session('apiKey')['key'];
    $site->refresh();

    expect($newKey)->not->toBe('old-key')
        ->and($this->keys->check($site, 'old-key'))->toBeFalse()
        ->and($this->keys->check($site, $newKey))->toBeTrue();

    $this->postJson('/api/leads', ['site' => 'site-pro.ru', 'email' => 'a@b.ru'], ['X-Api-Key' => 'old-key'])->assertUnauthorized();
    $this->postJson('/api/leads', ['site' => 'site-pro.ru', 'email' => 'a@b.ru'], ['X-Api-Key' => $newKey])->assertCreated();
});

test('удаление сайта удаляет его заявки и доступы', function () {
    $site = Site::factory()->create();
    Lead::factory()->count(3)->for($site)->create();
    $this->user->sites()->attach($site);

    $this->actingAs($this->admin)
        ->delete("/admin/sites/{$site->id}")
        ->assertRedirect('/admin/sites')
        ->assertSessionHas('success');

    expect(Site::count())->toBe(0)
        ->and(Lead::count())->toBe(0)
        ->and($this->user->sites()->count())->toBe(0);
});
