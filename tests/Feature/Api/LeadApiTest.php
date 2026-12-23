<?php

use App\Models\Lead;
use App\Models\Site;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\RateLimiter;

const API_KEY = 'secret-key-for-site-pro-ru-0000000000000';

beforeEach(function () {
    $this->site = Site::factory()->withApiKey(API_KEY)->create(['domain' => 'site-pro.ru']);
});

function lead(array $overrides = []): array
{
    return array_merge([
        'name' => 'Иван Иванов',
        'email' => 'test@mail.ru',
        'phone' => '+7946664224',
        'site' => 'site-pro.ru',
    ], $overrides);
}

function sendLead(array $body, ?string $key = API_KEY, array $headers = [])
{
    return test()->postJson('/api/leads', $body, array_filter([
        'X-Api-Key' => $key,
        ...$headers,
    ], fn ($value) => $value !== null));
}

test('принимает заявку и отвечает 201', function () {
    $response = sendLead(lead(), headers: ['User-Agent' => 'TestAgent/1.0']);

    $lead = Lead::sole();

    $response->assertCreated()->assertExactJson(['status' => 'ok', 'id' => $lead->id]);

    expect($lead->site_id)->toBe($this->site->id)
        ->and($lead->name)->toBe('Иван Иванов')
        ->and($lead->email)->toBe('test@mail.ru')
        ->and($lead->phone)->toBe('+7946664224')
        ->and($lead->ip)->toBe('127.0.0.1')
        ->and($lead->user_agent)->toBe('TestAgent/1.0');
});

test('находит сайт по домену в любом написании', function () {
    sendLead(lead(['site' => 'https://www.Site-Pro.ru/contacts']))->assertCreated();

    expect(Lead::sole()->site_id)->toBe($this->site->id);
});

test('лишние поля сохраняются в payload', function () {
    $body = lead(['message' => 'Перезвоните после 18:00', 'utm' => ['source' => 'yandex'], 'agree' => true]);

    sendLead($body)->assertCreated();

    expect(Lead::sole()->payload)->toBe($body);
});

test('достаточно одного телефона или одного email', function (array $body) {
    sendLead($body)->assertCreated();
})->with([
    'только телефон' => [['site' => 'site-pro.ru', 'phone' => '+79001112233']],
    'только email' => [['site' => 'site-pro.ru', 'email' => 'a@b.ru']],
    'телефон числом' => [['site' => 'site-pro.ru', 'phone' => 79001112233]],
]);

test('неверный ключ — 401', function () {
    sendLead(lead(), 'wrong-key')
        ->assertUnauthorized()
        ->assertJson(['status' => 'error']);

    expect(Lead::count())->toBe(0);
});

test('без ключа — 401', function () {
    sendLead(lead(), null)->assertUnauthorized();
});

test('отключённый сайт — 401', function () {
    $this->site->update(['is_active' => false]);

    sendLead(lead())->assertUnauthorized();

    expect(Lead::count())->toBe(0);
});

test('неизвестный сайт — 401', function () {
    sendLead(lead(['site' => 'unknown.ru']))->assertUnauthorized();
});

test('ключ другого сайта не подходит', function () {
    Site::factory()->withApiKey('other-site-key')->create(['domain' => 'other.ru']);

    sendLead(lead(), 'other-site-key')->assertUnauthorized();
});

test('ответы на неизвестный сайт и неверный ключ одинаковые', function () {
    $unknown = sendLead(lead(['site' => 'unknown.ru']))->json();
    $wrongKey = sendLead(lead(), 'wrong-key')->json();

    expect($unknown)->toBe($wrongKey);
});

test('невалидный email — 422', function () {
    sendLead(lead(['email' => 'not-an-email']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(Lead::count())->toBe(0);
});

test('нет ни email, ни телефона — 422', function () {
    sendLead(['site' => 'site-pro.ru', 'name' => 'Иван'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'Укажите email или телефон.']);
});

test('слишком длинные поля — 422', function () {
    sendLead(lead(['phone' => str_repeat('1', 33), 'name' => str_repeat('я', 256)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone', 'name']);
});

test('отвечает JSON даже без заголовка Accept', function () {
    $this->call('POST', '/api/leads', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_API_KEY' => API_KEY,
    ], json_encode(['site' => 'site-pro.ru', 'email' => 'bad']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('после 60 запросов в минуту — 429', function () {
    RateLimiter::clear('leads');

    for ($i = 0; $i < 60; $i++) {
        sendLead(lead())->assertCreated();
    }

    sendLead(lead())
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJson(['status' => 'error']);

    expect(Lead::count())->toBe(60);
});

test('лимит работает и при переборе ключей', function () {
    for ($i = 0; $i < 60; $i++) {
        sendLead(lead(), 'guess-'.$i)->assertUnauthorized();
    }

    sendLead(lead(), 'guess-final')->assertTooManyRequests();
});

test('лимит по IP не обходится сменой домена в запросе', function () {
    for ($i = 1; $i <= 120; $i++) {
        sendLead(lead(['site' => "x{$i}.ru"]), 'guess')->assertUnauthorized();
    }

    sendLead(lead(['site' => 'x121.ru']), 'guess')->assertTooManyRequests();
    // Лимит общий для IP: настоящий сайт с этого адреса тоже ждёт
    sendLead(lead())->assertTooManyRequests();
});

test('CORS: preflight из браузера разрешён', function () {
    $this->call('OPTIONS', '/api/leads', server: [
        'HTTP_ORIGIN' => 'https://site-pro.ru',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,x-api-key',
    ])
        ->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertHeader('Access-Control-Allow-Methods');
});

test('GET на /api/leads не принимается', function () {
    $this->getJson('/api/leads')->assertMethodNotAllowed();
});

test('X-Forwarded-For учитывается только от прокси из TRUSTED_PROXIES', function () {
    $forwarded = ['X-Forwarded-For' => '203.0.113.7'];

    // По умолчанию заголовку не верим — иначе клиент подделал бы свой IP
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);
    sendLead(lead(), headers: $forwarded)->assertCreated();
    expect(Lead::latest('id')->first()->ip)->toBe('10.0.0.1');

    config(['app.trusted_proxies' => '10.0.0.1, 10.0.0.2']);
    (new AppServiceProvider(app()))->boot();

    sendLead(lead(), headers: $forwarded)->assertCreated();
    expect(Lead::latest('id')->first()->ip)->toBe('203.0.113.7');

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9']);
    sendLead(lead(), headers: $forwarded)->assertCreated();
    expect(Lead::latest('id')->first()->ip)->toBe('10.0.0.9');
});

test('слишком большая заявка отклоняется', function () {
    sendLead(lead(['message' => str_repeat('a', 70000)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('payload');

    expect(Lead::count())->toBe(0);

    sendLead(lead(['message' => str_repeat('a', 60000)]))->assertCreated();
});
