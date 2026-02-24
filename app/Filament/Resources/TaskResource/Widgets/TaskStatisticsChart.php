<?php

namespace App\Filament\Resources\TaskResource\Widgets;

use App\Models\Task;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;

class TaskStatisticsChart extends ChartWidget
{
    protected static ?string $heading = null;
    protected int|string|array $columnSpan = 'full';

    public function getHeading(): string
    {
        return __('filament.task_statistics_chart_heading');
    }

    protected function getFilters(): ?array
    {
        return [
            'daily' => __('filament.daily'),
            'weekly' => __('filament.weekly'),
            'monthly' => __('filament.monthly'),
        ];
    }

    protected function getData(): array
    {
        $filter = $this->filter ?? 'daily';

        // Cache for 5 minutes to reduce database load
        return Cache::remember("task_stats_chart_{$filter}", 300, function () use ($filter) {
            return $this->getChartData($filter);
        });
    }

    protected function getChartData(string $filter): array
    {

        // ✅ Fetch succeeded tasks only
        $tasks = Task::where('payment_status', 'succeeded')
            ->select('id', 'amount_per_person', 'created_at')
            ->get();

        if ($tasks->isEmpty()) {
            return [
                'datasets' => [
                    ['label' => __('filament.no_data'), 'data' => [0]],
                ],
                'labels' => [__('filament.no_data')],
            ];
        }

        $start = Carbon::parse($tasks->min('created_at'))->startOfDay();
        $end   = Carbon::parse($tasks->max('created_at'))->endOfDay();

        // Group the data based on filter
        $grouped = match ($filter) {
            'weekly' => $tasks->groupBy(fn ($t) => Carbon::parse($t->created_at)->format('oW')),
            'monthly' => $tasks->groupBy(fn ($t) => Carbon::parse($t->created_at)->format('Y-m')),
            default => $tasks->groupBy(fn ($t) => Carbon::parse($t->created_at)->format('Y-m-d')),
        };

        $totals = [];
        foreach ($grouped as $key => $items) {
            $totals[$key] = $items->count(); // Count of tasks per period
        }

        // Fill missing dates/weeks/months with 0
        $filled = [];

        switch ($filter) {
            case 'weekly':
                $period = new DatePeriod(
                    $start->copy()->startOfWeek(Carbon::MONDAY),
                    new DateInterval('P1W'),
                    $end->copy()->addWeek()
                );
                foreach ($period as $weekStart) {
                    $key = $weekStart->format('oW');
                    $label = __('filament.week') . ' ' . $weekStart->format('W') . ' (' . $weekStart->format('M j') . ')';
                    $filled[$label] = $totals[$key] ?? 0;
                }
                break;

            case 'monthly':
                $monthIterator = $start->copy()->startOfMonth();
                while ($monthIterator->lte($end)) {
                    $key = $monthIterator->format('Y-m');
                    $filled[$key] = $totals[$key] ?? 0;
                    $monthIterator->addMonth();
                }
                break;

            default: // daily
                $period = new DatePeriod($start, new DateInterval('P1D'), $end->copy()->addDay());
                foreach ($period as $date) {
                    $key = $date->format('Y-m-d');
                    $filled[$key] = $totals[$key] ?? 0;
                }
                break;
        }

        $labelKey = match ($filter) {
            'daily' => 'filament.daily_succeeded_tasks',
            'weekly' => 'filament.weekly_succeeded_tasks',
            'monthly' => 'filament.monthly_succeeded_tasks',
            default => 'filament.daily_succeeded_tasks',
        };

        return [
            'datasets' => [
                [
                    'label' => __($labelKey),
                    'data' => array_values($filled),
                    'backgroundColor' => 'rgba(59,130,246,0.6)', // blue-500
                    'borderColor' => 'rgba(37,99,235,1)',        // blue-700
                    'borderWidth' => 1,
                    'fill' => true,
                ],
            ],
            'labels' => array_keys($filled),
        ];
    }

    protected function getType(): string
    {
        return 'bar'; // You can also use 'line' for smoother trends
    }
}
