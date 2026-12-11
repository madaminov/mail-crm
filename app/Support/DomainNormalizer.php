<?php

namespace App\Support;

/**
 * Приводит домен сайта к единому виду: нижний регистр, без протокола,
 * без `www.`, без пути, порта и завершающей точки.
 *
 * «https://www.Site-Pro.ru/form?x=1» → «site-pro.ru»
 */
class DomainNormalizer
{
    public static function normalize(?string $value): string
    {
        $domain = mb_strtolower(trim((string) $value));

        // Протокол (http://, https:// и т.п.) и protocol-relative «//»
        $domain = (string) preg_replace('~^[a-z][a-z0-9+.\-]*://~u', '', $domain);
        $domain = ltrim($domain, '/');

        // Путь, query, fragment
        $domain = preg_split('~[/?#\s]~u', $domain, 2)[0] ?? '';

        // user:pass@host
        if (str_contains($domain, '@')) {
            $domain = substr($domain, strrpos($domain, '@') + 1);
        }

        // Порт и завершающая точка
        $domain = (string) preg_replace('~:\d*$~', '', $domain);
        $domain = rtrim($domain, '.');

        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        }

        return $domain;
    }
}
