<?php

namespace App\Providers;

use App\Support\DomainNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use PDO;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Встроенный lower() в SQLite понижает регистр только у латиницы —
        // заменяем его на mb_strtolower, чтобы поиск «иван» находил «Иван».
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) {
            if ($event->connection->getDriverName() === 'sqlite') {
                $event->connection->getPdo()->sqliteCreateFunction(
                    'lower',
                    fn ($value) => $value === null ? null : mb_strtolower((string) $value),
                    1,
                    PDO::SQLITE_DETERMINISTIC,
                );
            }
        });

        // API приёма заявок: 60 запросов в минуту на пару «сайт + IP»
        RateLimiter::for('leads', function (Request $request) {
            $site = $request->input('site');
            $site = is_string($site) ? DomainNormalizer::normalize($site) : '';

            return Limit::perMinute(60)
                ->by($site.'|'.$request->ip())
                ->response(fn (Request $request, array $headers) => response()->json([
                    'status' => 'error',
                    'message' => 'Слишком много запросов. Попробуйте позже.',
                ], 429, $headers));
        });
    }
}
