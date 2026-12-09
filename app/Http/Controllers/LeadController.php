<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexLeadRequest;
use App\Models\Lead;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * Список заявок: только доступные пользователю, с фильтрами, новые сверху.
     */
    public function index(IndexLeadRequest $request): Response|RedirectResponse
    {
        $user = $request->user();
        $filters = $request->filters();

        $leads = Lead::query()
            ->visibleTo($user)
            ->filter($filters)
            ->with('site:id,domain,color')
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Lead $lead) => [
                'id' => $lead->id,
                'created_at' => $lead->created_at?->toIso8601String(),
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'site' => $lead->site->only(['id', 'domain', 'color']),
            ]);

        // Страница за концом списка (например, после удаления последней заявки на ней) — на последнюю
        if ($leads->isEmpty() && $leads->currentPage() > 1) {
            return redirect($leads->url($leads->lastPage()));
        }

        $lastLeadAt = Lead::query()->visibleTo($user)->max('created_at');

        return Inertia::render('Leads/Index', [
            'leads' => $leads,
            'filters' => $filters,
            'sites' => Site::query()->visibleTo($user)->orderBy('domain')->get(['id', 'domain', 'color']),
            'lastLeadAt' => $lastLeadAt ? Carbon::parse($lastLeadAt)->toIso8601String() : null,
        ]);
    }

    /**
     * Карточка заявки. Доступ проверяет LeadPolicy::view (middleware can).
     */
    public function show(Request $request, Lead $lead): Response
    {
        $lead->load('site:id,name,domain,color');

        return Inertia::render('Leads/Show', [
            'lead' => [
                'id' => $lead->id,
                'created_at' => $lead->created_at?->toIso8601String(),
                'name' => $lead->name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'ip' => $lead->ip,
                'user_agent' => $lead->user_agent,
                'payload' => $lead->payload ?? (object) [],
                'site' => $lead->site->only(['id', 'name', 'domain', 'color']),
                'can' => [
                    'delete' => $request->user()->can('delete', $lead),
                ],
            ],
        ]);
    }

    /**
     * Удаление заявки (только администратор, см. LeadPolicy::delete).
     * Возвращаем в список с теми же фильтрами, с которых пришли.
     */
    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        $lead->delete();

        $query = array_filter(
            $request->only(['q', 'site', 'from', 'to', 'page']),
            fn ($value) => is_scalar($value) && $value !== '',
        );

        return to_route('leads.index', $query)->with('success', "Заявка №{$lead->id} удалена.");
    }
}
