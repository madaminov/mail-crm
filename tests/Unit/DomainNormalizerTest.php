<?php

use App\Support\DomainNormalizer;

test('нормализует домен', function (?string $input, string $expected) {
    expect(DomainNormalizer::normalize($input))->toBe($expected);
})->with([
    'обычный домен' => ['site-pro.ru', 'site-pro.ru'],
    'регистр и пробелы' => ['  Site-Pro.Ru  ', 'site-pro.ru'],
    'https и www' => ['https://www.site-pro.ru', 'site-pro.ru'],
    'http' => ['http://site-pro.ru', 'site-pro.ru'],
    'путь и query' => ['https://site-pro.ru/contacts/form?utm=1#top', 'site-pro.ru'],
    'без протокола с путём' => ['www.site-pro.ru/page', 'site-pro.ru'],
    'порт' => ['http://site-pro.ru:8080/x', 'site-pro.ru'],
    'protocol-relative' => ['//www.site-pro.ru', 'site-pro.ru'],
    'завершающая точка' => ['site-pro.ru.', 'site-pro.ru'],
    'логин в url' => ['https://user:pass@www.site-pro.ru', 'site-pro.ru'],
    'поддомен сохраняется' => ['https://shop.site-pro.ru', 'shop.site-pro.ru'],
    'www только как префикс' => ['wwwsite-pro.ru', 'wwwsite-pro.ru'],
    'www внутри не трогаем' => ['shop.www.ru', 'shop.www.ru'],
    'кириллический домен' => ['https://www.Сайт.РФ/', 'сайт.рф'],
    'пустая строка' => ['', ''],
    'null' => [null, ''],
]);
