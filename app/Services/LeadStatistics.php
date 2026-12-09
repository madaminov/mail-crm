<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Site;
use App\Models\User;
use App\Support\DisplayTime;
use Carbon\CarbonImmutable;

/**
 * Статистика заявок для дашборда. Дни считаются по часовому поясу отображения,
 * видимость — через scope visibleTo, как в списке заявок.
 */
class LeadStatistics
{
    public const CHART_DAYS = 7;

    public const PERIOD_DAYS = 30;

    /**
     * @return array{
     *     today: int,
     *     week: int,
     *     month: int,
     *     days: list<array{date: string, count: int}>,
     *     sites: list<array{id: int, domain: string, name: string, color: string, is_active: bool, count: int}>
     * }
     */
    public function forUser(User $user): array
    {
        $days = $this->days();

        // Один запрос: всего за 30 дней + по счётчику на каждый из 7 дней
        $columns = ['count(*) as month'];
        $bindings = [];

        foreach ($days as $i => [$start, $end]) {
            $columns[] = "sum(case when created_at >= ? and created_at < ? then 1 else 0 end) as d{$i}";
            array_push($bindings, $start->toDateTimeString(), $end->toDateTimeString());
        }

        $row = Lead::query()
            ->visibleTo($user)
            ->where('created_at', '>=', DisplayTime::startOfLastDays(self::PERIOD_DAYS))
            ->selectRaw(implode(', ', $columns), $bindings)
            ->toBase()
            ->first();

        $perDay = [];

        foreach ($days as $i => [$start]) {
            $perDay[] = [
                'date' => $start->setTimezone(DisplayTime::timezone())->toDateString(),
                'count' => (int) ($row->{"d{$i}"} ?? 0),
            ];
        }

        return [
            'today' => $perDay[array_key_last($perDay)]['count'],
            'week' => array_sum(array_column($perDay, 'count')),
            'month' => (int) ($row->month ?? 0),
            'days' => $perDay,
            'sites' => $this->sites($user),
        ];
    }

    /**
     * Границы последних 7 дней (включая сегодня) по местному времени, в UTC.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function days(): array
    {
        $today = DisplayTime::now()->startOfDay();
        $days = [];

        for ($offset = self::CHART_DAYS - 1; $offset >= 0; $offset--) {
            $start = $today->subDays($offset);
            $days[] = [$start->utc(), $start->addDay()->utc()];
        }

        return $days;
    }

    /**
     * Доступные сайты с числом заявок за 30 дней, самые активные сверху.
     * Отключённые сайты без заявок за период не показываем.
     *
     * @return list<array{id: int, domain: string, name: string, color: string, is_active: bool, count: int}>
     */
    private function sites(User $user): array
    {
        $since = DisplayTime::startOfLastDays(self::PERIOD_DAYS);

        return Site::query()
            ->visibleTo($user)
            ->withCount(['leads as leads_period' => fn ($q) => $q->where('created_at', '>=', $since)])
            ->get()
            ->reject(fn (Site $site) => ! $site->is_active && $site->leads_period === 0)
            ->sortBy([['leads_period', 'desc'], ['domain', 'asc']])
            ->map(fn (Site $site) => [
                'id' => $site->id,
                'domain' => $site->domain,
                'name' => $site->name,
                'color' => $site->color,
                'is_active' => $site->is_active,
                'count' => $site->leads_period,
            ])
            ->values()
            ->all();
    }
}
