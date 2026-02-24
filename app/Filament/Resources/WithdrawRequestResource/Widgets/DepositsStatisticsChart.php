<?php

namespace App\Filament\Resources\WithdrawRequestResource\Widgets;

use App\Models\WithdrawRequest;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class DepositsStatisticsChart extends ChartWidget
{
    protected static ?string $heading = null;
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;

    public function getHeading(): string
    {
        return __('filament.deposits_statistics_chart_heading');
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
        return Cache::remember("deposits_chart_{$filter}", 300, function () use ($filter) {
            return $this->getChartData($filter);
        });
    }

    protected function getChartData(string $filter): array
    {
        $builder = WithdrawRequest::query()
            ->where('type', 'deposit');

        // Get min and max dates for dynamic range
        $firstDate = $builder->min('created_at') ?? now()->subYear();
        $lastDate  = $builder->max('created_at') ?? now();

        $start = Carbon::parse($firstDate)->startOfDay();
        $end   = Carbon::parse($lastDate)->endOfDay();

        switch ($filter) {
            /**
             * 📅 DAILY — all days
             */
            case 'daily':
                $data = $builder->selectRaw('DATE(created_at) as period, COUNT(*) as total')
                    ->groupBy('period')
                    ->orderBy('period')
                    ->pluck('total', 'period')
                    ->toArray();

                // Fill missing days
                $filled = [];
                $period = new \DatePeriod($start, new \DateInterval('P1D'), $end->copy()->addDay());
                foreach ($period as $date) {
                    $key = $date->format('Y-m-d');
                    $filled[$key] = $data[$key] ?? 0;
                }
                $data = $filled;
                break;

            /**
             * 📈 WEEKLY — all weeks
             */
            case 'weekly':
                $data = $builder
                    ->selectRaw('YEARWEEK(created_at, 1) as week_key, COUNT(*) as total')
                    ->groupBy('week_key')
                    ->orderBy('week_key')
                    ->pluck('total', 'week_key')
                    ->toArray();

                $filled = [];
                $period = new \DatePeriod(
                    $start->copy()->startOfWeek(Carbon::MONDAY),
                    new \DateInterval('P1W'),
                    $end->copy()->addWeek()
                );
                foreach ($period as $weekStart) {
                    $yearWeek = (int) $weekStart->format('oW');
                    $label = __('filament.week') . ' ' . $weekStart->format('W') . ' (' . $weekStart->format('M j') . ')';
                    $filled[$label] = $data[$yearWeek] ?? 0;
                }
                $data = $filled;
                break;

            /**
             * 🗓️ MONTHLY — all months
             */
            case 'monthly':
                $data = $builder
                    ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as period, COUNT(*) as total')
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
            'daily' => 'filament.daily_deposits',
            'weekly' => 'filament.weekly_deposits',
            'monthly' => 'filament.monthly_deposits',
            default => 'filament.daily_deposits',
        };

        return [
            'datasets' => [
                [
                    'label' => __($labelKey),
                    'data' => array_values($data),
                    'backgroundColor' => 'rgba(16, 185, 129, 0.6)', // teal-500
                    'borderColor' => 'rgba(5, 150, 105, 1)',        // teal-600
                    'borderWidth' => 1,
                    'fill' => true,
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'bar'; // or 'line' for smooth movement
    }
}
