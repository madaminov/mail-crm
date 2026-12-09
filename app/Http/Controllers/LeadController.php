<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexLeadRequest;
use App\Models\Lead;
use App\Models\Site;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public const PER_PAGE = 25;

    /**
     * Список заявок: только доступные пользователю, с фильтрами, новые сверху.
     */
    public function index(IndexLeadRequest $request): Response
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
    public function show(Lead $lead): Response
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
            ],
        ]);
    }
}
