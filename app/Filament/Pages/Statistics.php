<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Filament\Resources\OrderResource\Widgets\OrdersStatisticsChart;
use App\Filament\Resources\TaskResource\Widgets\TaskStatisticsChart;
use App\Filament\Resources\TaskResource\Widgets\CommissionStatisticsChart;
use App\Filament\Resources\WithdrawRequestResource\Widgets\DepositsStatisticsChart;

class Statistics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public static function getModelLabel(): string
    {
        return __('filament.statistics');
    }
    public static function getNavigationLabel(): string
    {
        return __('filament.statistics');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament.statistics');
    }
    protected static string $view = 'filament.pages.statistics';

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return true;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            OrdersStatisticsChart::class,
            TaskStatisticsChart::class,
            CommissionStatisticsChart::class,
            DepositsStatisticsChart::class,
        ];
    }
}
