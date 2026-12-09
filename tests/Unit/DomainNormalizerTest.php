<?php

use App\Support\DomainNormalizer;

test('нормализует домен', function (?string $input, string $expected) {
    expect(DomainNormalizer::normalize($input))->toBe($expected);
})->with([
    'обычный домен' => ['wmz.ru', 'wmz.ru'],
    'регистр и пробелы' => ['  WMZ.Ru  ', 'wmz.ru'],
    'https и www' => ['https://www.wmz.ru', 'wmz.ru'],
    'http' => ['http://wmz.ru', 'wmz.ru'],
    'путь и query' => ['https://wmz.ru/contacts/form?utm=1#top', 'wmz.ru'],
    'без протокола с путём' => ['www.wmz.ru/page', 'wmz.ru'],
    'порт' => ['http://wmz.ru:8080/x', 'wmz.ru'],
    'protocol-relative' => ['//www.wmz.ru', 'wmz.ru'],
    'завершающая точка' => ['wmz.ru.', 'wmz.ru'],
    'логин в url' => ['https://user:pass@www.wmz.ru', 'wmz.ru'],
    'поддомен сохраняется' => ['https://shop.wmz.ru', 'shop.wmz.ru'],
    'www только как префикс' => ['wwwmz.ru', 'wwwmz.ru'],
    'www внутри не трогаем' => ['shop.www.ru', 'shop.www.ru'],
    'кириллический домен' => ['https://www.Сайт.РФ/', 'сайт.рф'],
    'пустая строка' => ['', ''],
    'null' => [null, ''],
]);
