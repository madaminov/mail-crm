<?php

namespace App\Providers;

use App\Database\SQLiteConnector;
use App\Support\DomainNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // SQLite с lower(), понимающим кириллицу (см. App\Database\SQLiteConnector)
        $this->app->bind('db.connector.sqlite', SQLiteConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
