<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * API-ключи сайтов. В базе хранится только хеш,
 * открытый ключ возвращается один раз — при выпуске.
 */
class SiteApiKeyService
{
    public const KEY_LENGTH = 40;

    public function generate(): string
    {
        return Str::random(self::KEY_LENGTH);
    }

    public function hash(string $key): string
    {
        return Hash::make($key);
    }

    /**
     * Выпускает новый ключ, сохраняет его хеш в сайте и возвращает открытый ключ.
     * Старый ключ сразу перестаёт работать.
     */
    public function issue(Site $site): string
    {
        $key = $this->generate();

        $site->api_key_hash = $this->hash($key);
        $site->save();

        return $key;
    }

    public function check(Site $site, ?string $key): bool
    {
        if ($key === null || $key === '' || blank($site->api_key_hash)) {
            return false;
        }

        return Hash::check($key, $site->api_key_hash);
    }
}
