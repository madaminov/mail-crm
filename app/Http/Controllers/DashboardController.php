<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\LeadStatistics;
use App\Support\DisplayTime;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LeadStatistics $statistics): Response
    {
        $user = $request->user();
        $today = DisplayTime::now();

        return Inertia::render('Dashboard', [
            'stats' => $statistics->forUser($user),
            // Даты для ссылок «перейти к заявкам за период»
            'periods' => [
                'today' => $today->toDateString(),
                'week' => $today->subDays(LeadStatistics::CHART_DAYS - 1)->toDateString(),
                'month' => $today->subDays(LeadStatistics::PERIOD_DAYS - 1)->toDateString(),
            ],
            'greeting' => $this->greeting($today->hour),
            'canManageSites' => $user->can('viewAny', Site::class),
        ]);
    }

    private function greeting(int $hour): string
    {
        return match (true) {
            $hour >= 5 && $hour < 12 => 'Доброе утро',
            $hour >= 12 && $hour < 18 => 'Добрый день',
            $hour >= 18 && $hour < 23 => 'Добрый вечер',
            default => 'Доброй ночи',
        };
    }
}
