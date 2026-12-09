<?php

namespace App\Http\Middleware;

use App\Models\Site;
use App\Services\SiteApiKeyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/**
 * Проверяет, что заявка пришла от подключённого активного сайта
 * с правильным ключом в заголовке X-Api-Key.
 *
 * Для неизвестного сайта, отключённого сайта и неверного ключа ответ одинаковый,
 * чтобы по API нельзя было узнать, какие домены подключены.
 */
class AuthenticateSiteApiKey
{
    public const HEADER = 'X-Api-Key';

    public function __construct(private readonly SiteApiKeyService $keys) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $domain = $request->input('site');
        $key = $request->header(self::HEADER);

        $site = is_string($domain) ? Site::findByDomain($domain) : null;

        if (! $site) {
            // Выравниваем время ответа с веткой, где ключ проверяется
            Hash::check((string) $key, $this->dummyHash());

            return $this->unauthorized();
        }

        if (! $this->keys->check($site, $key) || ! $site->is_active) {
            return $this->unauthorized();
        }

        $request->attributes->set('site', $site);

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Неверный API-ключ, неизвестный или отключённый сайт.',
        ], Response::HTTP_UNAUTHORIZED);
    }

    private function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('dummy-key-for-timing');
    }
}
