<?php

use App\Models\Site;
use App\Services\SiteApiKeyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('генерирует случайный ключ из 40 символов', function () {
    $service = new SiteApiKeyService;

    $a = $service->generate();
    $b = $service->generate();

    expect($a)->toHaveLength(40)->and($a)->not->toBe($b);
});

test('выпускает ключ и хранит только его хеш', function () {
    $service = new SiteApiKeyService;
    $site = Site::factory()->create();

    $key = $service->issue($site);
    $site->refresh();

    expect($site->api_key_hash)->not->toBe($key)
        ->and($site->api_key_hash)->not->toContain($key)
        ->and($service->check($site, $key))->toBeTrue()
        ->and($site->toArray())->not->toHaveKey('api_key_hash');
});

test('перевыпуск ключа отключает старый', function () {
    $service = new SiteApiKeyService;
    $site = Site::factory()->create();

    $old = $service->issue($site);
    $new = $service->issue($site);

    expect($service->check($site, $old))->toBeFalse()
        ->and($service->check($site, $new))->toBeTrue();
});

test('отклоняет неверный и пустой ключ', function (?string $key) {
    $service = new SiteApiKeyService;
    $site = Site::factory()->create();
    $service->issue($site);

    expect($service->check($site, $key))->toBeFalse();
})->with(['неверный' => 'wrong-key', 'пустой' => '', 'null' => null]);

test('домен сайта нормализуется при сохранении и находится в любом написании', function () {
    $site = Site::factory()->create(['domain' => 'https://www.Site-Pro.ru/']);

    expect($site->domain)->toBe('site-pro.ru')
        ->and(Site::findByDomain('http://www.site-pro.ru/form')?->is($site))->toBeTrue()
        ->and(Site::findByDomain('other.ru'))->toBeNull()
        ->and(Site::findByDomain(''))->toBeNull();
});
