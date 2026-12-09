<?php

namespace App\Http\Middleware;

use App\Models\Lead;
use App\Support\DisplayTime;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => fn () => $this->sharedUser($request),
            ],
            'timezone' => DisplayTime::timezone(),
            // Счётчик заявок за сегодня в меню (с учётом доступа)
            'leadsToday' => fn () => $request->user()
                ? Lead::query()->visibleTo($request->user())->where('created_at', '>=', DisplayTime::startOfToday())->count()
                : null,
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                // Открытый API-ключ — только в ответе сразу после выпуска (flash живёт один запрос)
                'apiKey' => $request->session()->get('apiKey'),
            ],
        ];
    }

    /**
     * Данные текущего пользователя для фронтенда (роль — для пунктов меню).
     *
     * @return array<string, mixed>|null
     */
    private function sharedUser(Request $request): ?array
    {
        $user = $request->user();

        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'email_verified_at' => $user->email_verified_at,
        ];
    }
}
