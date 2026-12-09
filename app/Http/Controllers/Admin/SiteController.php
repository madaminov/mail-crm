<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSiteRequest;
use App\Http\Requests\Admin\UpdateSiteRequest;
use App\Models\Site;
use App\Services\SiteApiKeyService;
use App\Support\DisplayTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    public function __construct(private readonly SiteApiKeyService $keys) {}

    /**
     * Список сайтов со статистикой за 30 дней.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Site::class);

        $since = DisplayTime::startOfLastDays(30);

        $sites = Site::query()
            ->withCount(['leads as leads_30d' => fn ($q) => $q->where('created_at', '>=', $since)])
            ->withMax('leads as last_lead_at', 'created_at')
            ->orderBy('domain')
            ->get()
            ->map(fn (Site $site) => [
                'id' => $site->id,
                'name' => $site->name,
                'domain' => $site->domain,
                'color' => $site->color,
                'is_active' => $site->is_active,
                'leads_30d' => $site->leads_30d,
                'last_lead_at' => $site->last_lead_at ? Carbon::parse($site->last_lead_at)->toIso8601String() : null,
            ]);

        return Inertia::render('Admin/Sites/Index', [
            'sites' => $sites,
            'apiUrl' => route('api.leads.store'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Site::class);

        // Предлагаем первый цвет палитры, которого ещё нет у сайтов
        $used = Site::query()->pluck('color')->all();
        $color = collect(Site::COLORS)->first(fn ($c) => ! in_array($c, $used, true)) ?? Site::COLORS[0];

        return Inertia::render('Admin/Sites/Create', [
            'colors' => Site::COLORS,
            'defaultColor' => $color,
        ]);
    }

    /**
     * Создание сайта: ключ выпускается сразу и показывается один раз.
     */
    public function store(StoreSiteRequest $request): RedirectResponse
    {
        $site = new Site($request->validated());
        $key = $this->keys->issue($site);

        return to_route('admin.sites.index')
            ->with('success', "Сайт {$site->domain} добавлен.")
            ->with('apiKey', ['domain' => $site->domain, 'key' => $key]);
    }

    public function edit(Site $site): Response
    {
        Gate::authorize('update', $site);

        return Inertia::render('Admin/Sites/Edit', [
            'site' => [
                ...$site->only(['id', 'name', 'domain', 'color', 'is_active']),
                'leads_count' => $site->leads()->count(),
            ],
            'colors' => Site::COLORS,
        ]);
    }

    public function update(UpdateSiteRequest $request, Site $site): RedirectResponse
    {
        $site->update($request->validated());

        return to_route('admin.sites.index')->with('success', "Сайт {$site->domain} сохранён.");
    }

    /**
     * Удаление сайта вместе с его заявками и доступами.
     */
    public function destroy(Site $site): RedirectResponse
    {
        Gate::authorize('delete', $site);

        $site->delete();

        return to_route('admin.sites.index')->with('success', "Сайт {$site->domain} удалён.");
    }

    /**
     * Перевыпуск API-ключа: старый ключ сразу перестаёт работать.
     */
    public function regenerateKey(Site $site): RedirectResponse
    {
        Gate::authorize('regenerateKey', $site);

        $key = $this->keys->issue($site);

        return to_route('admin.sites.index')
            ->with('success', "Ключ для {$site->domain} перевыпущен.")
            ->with('apiKey', ['domain' => $site->domain, 'key' => $key]);
    }
}
