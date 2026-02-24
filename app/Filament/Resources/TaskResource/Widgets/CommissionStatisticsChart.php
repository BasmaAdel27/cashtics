<?php

namespace App\Filament\Resources\TaskResource\Widgets;

use App\Models\Order;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SpecialOrder;
use App\Models\SubmissionSpecialOrder;
use App\Models\SubmissionTask;
use App\Models\Task;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;

class CommissionStatisticsChart extends ChartWidget
{
    protected static ?string $heading = null;
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;

    public function getHeading(): string
    {
        return __('filament.commission_statistics_chart_heading');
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
        $commissionPercent = optional(Setting::first())->commission_percentage ?? 0;

        // Cache for 5 minutes to reduce database load
        return Cache::remember("commission_chart_{$filter}", 300, function () use ($filter, $commissionPercent) {
            return $this->getChartData($filter, $commissionPercent);
        });
    }

    protected function getChartData(string $filter, float $commissionPercent): array
    {

        // --- Get total income from completed submissions ---
        $taskSubmissions = SubmissionTask::where('status', 'completed')
            ->with('task:id,amount_per_person,created_at')
            ->get()
            ->map(fn ($sub) => [
                'date' => $sub->task->created_at,
                'amount' => $sub->task->amount_per_person ?? 0,
            ]);

        $specialSubmissions = SubmissionSpecialOrder::where('status', 'completed')
            ->with(['specialOrder:id,price,created_at'])
            ->get()
            ->map(fn ($sub) => [
                'date' => $sub->specialOrder->created_at,
                'amount' => $sub->specialOrder->price ?? 0,
            ]);

        // Combine all incomes
        $allIncomes = collect([...$taskSubmissions, ...$specialSubmissions]);

        if ($allIncomes->isEmpty()) {
            return [
                'datasets' => [
                    ['label' => __('filament.no_data'), 'data' => [0]],
                ],
                'labels' => [__('filament.no_data')],
            ];
        }

        $start = Carbon::parse($allIncomes->min('date'))->startOfDay();
        $end   = Carbon::parse($allIncomes->max('date'))->endOfDay();

        // --- Group data by period ---
        $grouped = match ($filter) {
            'weekly' => $allIncomes->groupBy(fn ($row) => Carbon::parse($row['date'])->format('oW')),
            'monthly' => $allIncomes->groupBy(fn ($row) => Carbon::parse($row['date'])->format('Y-m')),
            default => $allIncomes->groupBy(fn ($row) => Carbon::parse($row['date'])->format('Y-m-d')),
        };

        $totals = [];
        foreach ($grouped as $key => $items) {
            $total = $items->sum('amount');
            $commission = $total * ($commissionPercent / 100);
            $totals[$key] = $commission;
        }

        // --- Fill missing dates ---
        $filled = [];
        switch ($filter) {
            case 'weekly':
                $period = new DatePeriod(
                    $start->copy()->startOfWeek(Carbon::MONDAY),
                    new DateInterval('P1W'),
                    $end->copy()->addWeek()
                );
                foreach ($period as $weekStart) {
                    $weekKey = $weekStart->format('oW');
                    $label = __('filament.week') . ' ' . $weekStart->format('W') . ' (' . $weekStart->format('M j') . ')';
                    $filled[$label] = $totals[$weekKey] ?? 0;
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
            'daily' => 'filament.daily_commission',
            'weekly' => 'filament.weekly_commission',
            'monthly' => 'filament.monthly_commission',
            default => 'filament.daily_commission',
        };

        return [
            'datasets' => [
                [
                    'label' => __($labelKey),
                    'data' => array_values($filled),
                    'backgroundColor' => 'rgba(234,88,12,0.6)', // orange-500
                    'borderColor' => 'rgba(194,65,12,1)',        // orange-700
                    'borderWidth' => 1,
                    'fill' => true,
                ],
            ],
            'labels' => array_keys($filled),
        ];
    }

    protected function getType(): string
    {
        return 'line'; // smoother for financial data
    }
}
