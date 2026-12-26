<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        $totals = DB::table('visit_counters')->orderByDesc('total')->get()
            ->groupBy('metric')
            ->map(fn (Collection $rows) => $rows->pluck('total', 'bucket'));

        $sections = $totals->get('section', collect());
        $visitData = $sections->except('/')->map(fn ($total, $path) => [
            'path' => $path,
            'total' => (int) $total,
        ])->values();

        $today = today()->toImmutable();
        $series = collect(range(6, 0))->map(function (int $offset) use ($today, $totals) {
            $date = $today->subDays($offset)->toDateString();

            return ['date' => $date, 'total' => (int) ($totals['day'][$date] ?? 0)];
        });

        $activityData = ['all' => array_fill(0, 24, 0)];
        $activityTimeline = [];
        for ($day = 0; $day < 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $slot = sprintf('%d-%02d', $day + 1, $hour);
                $total = (int) ($totals['weekday_hour'][$slot] ?? 0);
                $activityData[$day][$hour] = $total;
                $activityData['all'][$hour] += $total;
                $activityTimeline[] = ['weekday' => $day, 'hour' => $hour, 'total' => $total];
            }
        }

        $usage = fn (string $metric) => $totals->get($metric, collect())
            ->map(fn ($value, $label) => ['label' => $label, 'value' => (int) $value])->values();

        return view('admin.index', [
            'visitData' => $visitData,
            'homepageVisits' => (int) $sections->get('/', 0),
            'activityData' => $activityData,
            'activityTimeline' => $activityTimeline,
            'dailyVisits' => [
                'today' => $series[6]['total'],
                'yesterday' => $series[5]['total'],
                'trend' => $series[6]['total'] - $series[5]['total'],
                'seven_day_average' => $series->avg('total'),
                'series' => $series,
            ],
            'browserUsageByBrowser' => $usage('browser'),
            'browserUsageByFamily' => $usage('family'),
            'deviceUsage' => $usage('device'),
            'legacyUsage' => $totals->only(['legacy_browser', 'legacy_family', 'legacy_device']),
        ]);
    }
}
