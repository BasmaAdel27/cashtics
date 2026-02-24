<?php

namespace App\Filament\Resources\OrderResource\Widgets;

use App\Models\Order;
use App\Models\Task;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;

class OrdersStatisticsChart extends ChartWidget
{
    protected static ?string $heading = null;
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;

    public function getHeading(): string
    {
        return __('filament.orders_chart_heading');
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
        return Cache::remember("orders_chart_{$filter}", 300, function () use ($filter) {
            return $this->getChartData($filter);
        });
    }

    protected function getChartData(string $filter): array
    {

        // Combine orders + tasks
        $orders = Order::where('payment_status', 'succeeded')->select('created_at');
        $tasks  = Task::where('payment_status', 'succeeded')->select('created_at');

        $query = $orders->unionAll($tasks);
        $builder = DB::query()->fromSub($query, 'combined');

        // Determine the earliest and latest records
        $firstDate = DB::table(DB::raw("({$query->toSql()}) as all_data"))
            ->mergeBindings($query->getQuery())
            ->min('created_at') ?? now()->subYear();
        $lastDate = DB::table(DB::raw("({$query->toSql()}) as all_data"))
            ->mergeBindings($query->getQuery())
            ->max('created_at') ?? now();

        $start = Carbon::parse($firstDate)->startOfDay();
        $end   = Carbon::parse($lastDate)->endOfDay();

        switch ($filter) {
            /**
             * 🕒 DAILY — all days in data
             */
            case 'daily':
                $data = $builder
                    ->selectRaw('DATE(created_at) as period, COUNT(*) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('period')
                    ->orderBy('period')
                    ->pluck('total', 'period')
                    ->toArray();

                $filled = [];
                $period = new DatePeriod($start, new DateInterval('P1D'), $end->copy()->addDay());
                foreach ($period as $date) {
                    $key = $date->format('Y-m-d');
                    $filled[$key] = $data[$key] ?? 0;
                }
                $data = $filled;
                break;

            /**
             * 📆 WEEKLY — all weeks in data
             */
            case 'weekly':
                $data = $builder
                    ->selectRaw('YEARWEEK(created_at, 1) as week_key, COUNT(*) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('week_key')
                    ->orderBy('week_key')
                    ->pluck('total', 'week_key')
                    ->toArray();

                $filled = [];
                $period = new DatePeriod($start->copy()->startOfWeek(Carbon::MONDAY), new DateInterval('P1W'), $end->copy()->addWeek());
                foreach ($period as $weekStart) {
                    $yearWeek = (int) $weekStart->format('oW');
                    $label = __('filament.week') . ' ' . $weekStart->format('W') . ' (' . $weekStart->format('M j') . ')';
                    $filled[$label] = $data[$yearWeek] ?? 0;
                }
                $data = $filled;
                break;

            /**
             * 🗓️ MONTHLY — all months in data
             */
            case 'monthly':
                $data = $builder
                    ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as period, COUNT(*) as total')
                    ->whereBetween('created_at', [$start, $end])
                    ->groupBy('period')
                    ->orderBy('period')
                    ->pluck('total', 'period')
                    ->toArray();

                $filled = [];
                $monthIterator = $start->copy()->startOfMonth();
                while ($monthIterator->lte($end)) {
                    $key = $monthIterator->format('Y-m');
                    $filled[$key] = $data[$key] ?? 0;
                    $monthIterator->addMonth();
                }
                $data = $filled;
                break;
        }

        $labelKey = match ($filter) {
            'daily' => 'filament.daily_orders_tasks',
            'weekly' => 'filament.weekly_orders_tasks',
            'monthly' => 'filament.monthly_orders_tasks',
            default => 'filament.daily_orders_tasks',
        };

        return [
            'datasets' => [
                [
                    'label' => __($labelKey),
                    'data' => array_values($data),
                    'backgroundColor' => 'rgba(59,130,246,0.6)',
                    'borderColor' => 'rgba(37,99,235,1)',
                    'borderWidth' => 1,
                    'fill' => true,
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'line'; // line chart looks smooth for time series
    }
}
