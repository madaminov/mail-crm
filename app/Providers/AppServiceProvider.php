<?php

namespace App\Providers;

use App\Database\SQLiteConnector;
use App\Support\DomainNormalizer;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Login срабатывает и при входе по паролю, и при входе по cookie «Запомнить меня»
        Event::listen(Login::class, fn (Login $event) => $event->user->forceFill(['last_login_at' => now()])->saveQuietly());

        // Для всех новых паролей: создание пользователя, смена и сброс пароля
        Password::defaults(fn () => Password::min(10));

        // На хостинге HTTPS часто снимает прокси до PHP, и ссылки на CSS/JS выходят с http://.
        // Схему берём из APP_URL, а не из X-Forwarded-*: доверие прокси позволило бы подделывать IP в лимитах.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
            // Пагинатор и redirect()->back() берут адрес из самого запроса, а не из генератора URL
            $this->app['request']->server->set('HTTPS', 'on');
        }

        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at(array_map('trim', explode(',', $proxies)));
        }

        // API приёма заявок: 60 запросов в минуту на пару «сайт + IP» и 120 на IP.
        // Лимит по IP не даёт обойти первый, меняя поле site: каждый запрос стоит проверки bcrypt.
        RateLimiter::for('leads', function (Request $request) {
            $site = $request->input('site');
            $site = is_string($site) ? DomainNormalizer::normalize($site) : '';

            $tooMany = fn (Request $request, array $headers) => response()->json([
                'status' => 'error',
                'message' => 'Слишком много запросов. Попробуйте позже.',
            ], 429, $headers);

            return [
                Limit::perMinute(60)->by('site:'.$site.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(120)->by('ip:'.$request->ip())->response($tooMany),
            ];
        });
    }
}
