<?php

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // 12:00 UTC = 15:00 по Москве, 9 декабря
    Carbon::setTestNow('2026-12-09 12:00:00');
    config(['app.display_timezone' => 'Europe/Moscow']);

    $this->admin = User::factory()->admin()->create(['name' => 'Алексей Ким']);
    $this->sitePro = Site::factory()->create(['domain' => 'site-pro.ru']);
    $this->shop = Site::factory()->create(['domain' => 'shop-example.ru']);
});

afterEach(fn () => Carbon::setTestNow());

function leadAt(Site $site, string $utc): Lead
{
    return Lead::factory()->for($site)->create(['created_at' => $utc]);
}

test('гость отправляется на вход', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('счётчики за сегодня, 7 и 30 дней считаются по московскому времени', function () {
    leadAt($this->sitePro, '2026-12-09 11:00:00');   // сегодня, 14:00 МСК
    leadAt($this->sitePro, '2026-12-08 21:30:00');   // сегодня, 00:30 МСК
    leadAt($this->sitePro, '2026-12-08 20:30:00');   // вчера, 23:30 МСК
    leadAt($this->shop, '2026-12-03 10:00:00');  // 6 дней назад — ещё в неделе
    leadAt($this->shop, '2026-12-02 10:00:00');  // 7 дней назад — уже нет
    leadAt($this->shop, '2026-11-10 10:00:00');  // 29 дней назад — в 30 днях
    leadAt($this->shop, '2026-11-09 10:00:00');  // 30 дней назад — нет

    $this->actingAs($this->admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.today', 2)
            ->where('stats.week', 4)
            ->where('stats.month', 6)
            ->has('stats.days', 7)
            ->where('stats.days.0', ['date' => '2026-12-03', 'count' => 1])
            ->where('stats.days.5', ['date' => '2026-12-08', 'count' => 1])
            ->where('stats.days.6', ['date' => '2026-12-09', 'count' => 2])
            ->where('periods', ['today' => '2026-12-09', 'week' => '2026-12-03', 'month' => '2026-11-10']));
});

test('разбивка по сайтам: самые активные сверху, отключённые без заявок скрыты', function () {
    leadAt($this->shop, '2026-12-09 10:00:00');
    leadAt($this->shop, '2026-12-01 10:00:00');
    leadAt($this->sitePro, '2026-12-05 10:00:00');
    leadAt($this->sitePro, '2026-10-01 10:00:00'); // старше 30 дней
    Site::factory()->create(['domain' => 'quiet.ru']);
    Site::factory()->inactive()->create(['domain' => 'old-promo.ru']);
    $offWithLeads = Site::factory()->inactive()->create(['domain' => 'paused.ru']);
    leadAt($offWithLeads, '2026-12-08 10:00:00');

    $this->actingAs($this->admin)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->has('stats.sites', 4)
            ->where('stats.sites.0.domain', 'shop-example.ru')
            ->where('stats.sites.0.count', 2)
            ->where('stats.sites.1.domain', 'paused.ru')
            ->where('stats.sites.1.is_active', false)
            ->where('stats.sites.2.domain', 'site-pro.ru')
            ->where('stats.sites.2.count', 1)
            ->where('stats.sites.3.domain', 'quiet.ru')
            ->where('stats.sites.3.count', 0)
            ->missing('stats.sites.0.api_key_hash'));
});

test('пользователь видит статистику только своих сайтов', function () {
    $user = User::factory()->create();
    $user->sites()->attach($this->sitePro);

    leadAt($this->sitePro, '2026-12-09 10:00:00');
    leadAt($this->shop, '2026-12-09 10:00:00');
    leadAt($this->shop, '2026-12-07 10:00:00');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.today', 1)
            ->where('stats.week', 1)
            ->where('stats.month', 1)
            ->has('stats.sites', 1)
            ->where('stats.sites.0.domain', 'site-pro.ru')
            ->where('canManageSites', false));
});

test('пользователь без доступа к сайтам видит нули', function () {
    leadAt($this->sitePro, '2026-12-09 10:00:00');

    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.today', 0)
            ->where('stats.month', 0)
            ->has('stats.sites', 0));
});

test('приветствие зависит от местного времени', function (string $utc, string $greeting) {
    Carbon::setTestNow($utc);

    $this->actingAs($this->admin)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('greeting', $greeting)
            ->where('canManageSites', true));
})->with([
    'утро' => ['2026-12-09 05:00:00', 'Доброе утро'],      // 08:00 МСК
    'день' => ['2026-12-09 12:00:00', 'Добрый день'],      // 15:00 МСК
    'вечер' => ['2026-12-09 17:00:00', 'Добрый вечер'],    // 20:00 МСК
    'ночь' => ['2026-12-09 22:30:00', 'Доброй ночи'],      // 01:30 МСК
]);
