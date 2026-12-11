<?php

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['app.display_timezone' => 'Europe/Moscow']);
    Carbon::setTestNow('2026-12-09 12:00:00'); // UTC, в Москве 15:00

    $this->sitePro = Site::factory()->create(['domain' => 'site-pro.ru']);
    $this->shop = Site::factory()->create(['domain' => 'shop-example.ru']);

    $this->admin = User::factory()->admin()->create();
    $this->user = User::factory()->create();
    $this->user->sites()->attach($this->sitePro);
});

afterEach(fn () => Carbon::setTestNow());

/**
 * @return list<int>
 */
function leadIds(Assert $page): array
{
    return collect($page->toArray()['props']['leads']['data'])->pluck('id')->all();
}

test('гость отправляется на вход', function () {
    $this->get('/leads')->assertRedirect('/login');
});

test('администратор видит все заявки', function () {
    Lead::factory()->count(3)->for($this->sitePro)->create();
    Lead::factory()->count(2)->for($this->shop)->create();

    $this->actingAs($this->admin)
        ->get('/leads')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Leads/Index')
            ->where('leads.total', 5)
            ->has('sites', 2));
});

test('пользователь видит только заявки своих сайтов и только свои сайты в фильтре', function () {
    $own = Lead::factory()->count(3)->for($this->sitePro)->create();
    Lead::factory()->count(2)->for($this->shop)->create();

    $this->actingAs($this->user)
        ->get('/leads')
        ->assertInertia(fn (Assert $page) => $page
            ->where('leads.total', 3)
            ->has('sites', 1)
            ->where('sites.0.domain', 'site-pro.ru')
            ->where('leads.data', fn ($data) => collect($data)->pluck('id')->sort()->values()->all() === $own->pluck('id')->sort()->values()->all()));
});

test('пользователь не может подсмотреть чужой сайт через фильтр', function () {
    Lead::factory()->count(2)->for($this->shop)->create();

    $this->actingAs($this->user)
        ->get('/leads?site='.$this->shop->id)
        ->assertInertia(fn (Assert $page) => $page->where('leads.total', 0));
});

test('новые заявки сверху, по 25 на страницу', function () {
    $old = Lead::factory()->for($this->sitePro)->create(['created_at' => now()->subDays(3)]);
    Lead::factory()->count(25)->for($this->sitePro)->create(['created_at' => now()->subDay()]);
    $newest = Lead::factory()->for($this->sitePro)->create(['created_at' => now()]);

    $this->actingAs($this->admin)
        ->get('/leads')
        ->assertInertia(fn (Assert $page) => $page
            ->where('leads.total', 27)
            ->where('leads.per_page', 25)
            ->has('leads.data', 25)
            ->where('leads.data.0.id', $newest->id));

    $this->actingAs($this->admin)
        ->get('/leads?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('leads.data', 2)
            ->where('leads.data.1.id', $old->id));
});

test('фильтр по сайту', function () {
    Lead::factory()->count(2)->for($this->sitePro)->create();
    Lead::factory()->count(3)->for($this->shop)->create();

    $this->actingAs($this->admin)
        ->get('/leads?site='.$this->shop->id)
        ->assertInertia(fn (Assert $page) => $page
            ->where('leads.total', 3)
            ->where('filters.site', $this->shop->id));
});

test('фильтр по периоду учитывает местное время', function () {
    // 8 декабря 22:30 UTC = 9 декабря 01:30 по Москве
    $lateNight = Lead::factory()->for($this->sitePro)->create(['created_at' => '2026-12-08 22:30:00']);
    // 8 декабря 20:00 UTC = 8 декабря 23:00 по Москве
    $evening = Lead::factory()->for($this->sitePro)->create(['created_at' => '2026-12-08 20:00:00']);
    Lead::factory()->for($this->sitePro)->create(['created_at' => '2026-12-01 10:00:00']);

    $this->actingAs($this->admin)
        ->get('/leads?from=2026-12-09&to=2026-12-09')
        ->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$lateNight->id]));

    $this->actingAs($this->admin)
        ->get('/leads?from=2026-12-08&to=2026-12-08')
        ->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$evening->id]));

    $this->actingAs($this->admin)
        ->get('/leads?from=2026-12-05')
        ->assertInertia(fn (Assert $page) => $page->where('leads.total', 2));
});

test('поиск по имени без учёта регистра, по email и по цифрам телефона', function () {
    $ivan = Lead::factory()->for($this->sitePro)->create(['name' => 'Иван Иванов', 'email' => 'ivan@mail.ru', 'phone' => '+7 (912) 345-67-89']);
    $anna = Lead::factory()->for($this->sitePro)->create(['name' => 'Анна Смирнова', 'email' => 'Anna.S@Yandex.ru', 'phone' => null]);

    $search = fn (string $q) => $this->actingAs($this->admin)->get('/leads?q='.urlencode($q));

    $search('иван')->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$ivan->id]));
    $search('ИВАНОВ')->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$ivan->id]));
    $search('yandex')->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$anna->id]));
    $search('912 345')->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$ivan->id]));
    $search('79123456789')->assertInertia(fn (Assert $page) => expect(leadIds($page))->toBe([$ivan->id]));
    $search('петров')->assertInertia(fn (Assert $page) => $page->where('leads.total', 0));
});

test('фильтры сохраняются в query string и в ссылках пагинации', function () {
    Lead::factory()->count(30)->for($this->sitePro)->create(['name' => 'Иван']);

    $this->actingAs($this->admin)
        ->get('/leads?q=иван&site='.$this->sitePro->id)
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'иван')
            ->where('leads.links.2.url', fn ($url) => str_contains($url, 'page=2') && str_contains(urldecode($url), 'q=иван') && str_contains($url, 'site='.$this->sitePro->id)));
});

test('некорректные фильтры не принимаются', function () {
    $this->actingAs($this->admin)
        ->get('/leads?from=09.12.2026')
        ->assertSessionHasErrors('from');

    $this->actingAs($this->admin)
        ->get('/leads?from=2026-12-09&to=2026-12-01')
        ->assertSessionHasErrors('to');
});

test('карточка заявки показывает все поля и payload', function () {
    $lead = Lead::factory()->for($this->sitePro)->create([
        'name' => 'Иван Иванов',
        'payload' => ['name' => 'Иван Иванов', 'site' => 'site-pro.ru', 'utm' => ['source' => 'yandex']],
        'ip' => '185.12.64.201',
    ]);

    $this->actingAs($this->user)
        ->get("/leads/{$lead->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Leads/Show')
            ->where('lead.id', $lead->id)
            ->where('lead.name', 'Иван Иванов')
            ->where('lead.ip', '185.12.64.201')
            ->where('lead.site.domain', 'site-pro.ru')
            ->where('lead.payload.utm.source', 'yandex'));
});

test('пользователь не может открыть чужую заявку (403)', function () {
    $lead = Lead::factory()->for($this->shop)->create();

    $this->actingAs($this->user)->get("/leads/{$lead->id}")->assertForbidden();
    $this->actingAs($this->admin)->get("/leads/{$lead->id}")->assertOk();
});

test('счётчик заявок за сегодня в меню учитывает доступ и местное время', function () {
    Lead::factory()->count(2)->for($this->sitePro)->create(['created_at' => now()->subHour()]);
    Lead::factory()->for($this->shop)->create(['created_at' => now()->subHour()]);
    // 8 декабря 20:00 UTC = 23:00 по Москве — это «вчера»
    Lead::factory()->for($this->sitePro)->create(['created_at' => '2026-12-08 20:00:00']);

    $this->actingAs($this->user)->get('/leads')
        ->assertInertia(fn (Assert $page) => $page->where('leadsToday', 2));

    $this->actingAs($this->admin)->get('/leads')
        ->assertInertia(fn (Assert $page) => $page->where('leadsToday', 3));
});

test('карточка заявки сообщает, можно ли её удалить', function () {
    $lead = Lead::factory()->for($this->sitePro)->create();

    $this->actingAs($this->admin)->get("/leads/{$lead->id}")
        ->assertInertia(fn (Assert $page) => $page->where('lead.can.delete', true));

    $this->actingAs($this->user)->get("/leads/{$lead->id}")
        ->assertInertia(fn (Assert $page) => $page->where('lead.can.delete', false));
});

test('администратор удаляет заявку и возвращается в список с теми же фильтрами', function () {
    $lead = Lead::factory()->for($this->sitePro)->create();

    $this->actingAs($this->admin)
        ->delete("/leads/{$lead->id}", [
            'q' => 'иван',
            'site' => $this->sitePro->id,
            'from' => '2026-12-01',
            'page' => '2',
            'evil' => 'https://example.com',
            'to' => ['array'],
        ])
        ->assertRedirect(route('leads.index', ['q' => 'иван', 'site' => $this->sitePro->id, 'from' => '2026-12-01', 'page' => '2']))
        ->assertSessionHas('success', "Заявка №{$lead->id} удалена.");

    expect(Lead::find($lead->id))->toBeNull()
        ->and($this->sitePro->fresh())->not->toBeNull();
});

test('пользователь не может удалить заявку, даже своего сайта', function () {
    $own = Lead::factory()->for($this->sitePro)->create();
    $other = Lead::factory()->for($this->shop)->create();

    $this->actingAs($this->user)->delete("/leads/{$own->id}")->assertForbidden();
    $this->actingAs($this->user)->delete("/leads/{$other->id}")->assertForbidden();

    expect(Lead::count())->toBe(2);
});

test('гость не может удалить заявку', function () {
    $lead = Lead::factory()->for($this->sitePro)->create();

    $this->delete("/leads/{$lead->id}")->assertRedirect('/login');

    expect($lead->fresh())->not->toBeNull();
});

test('страница за концом списка ведёт на последнюю', function () {
    Lead::factory()->count(26)->for($this->sitePro)->create();

    $this->actingAs($this->admin)
        ->get('/leads?site='.$this->sitePro->id.'&page=5')
        ->assertRedirect(route('leads.index', ['site' => $this->sitePro->id, 'page' => 2]));
});
