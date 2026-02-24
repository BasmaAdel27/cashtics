<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\SpecialOrder;
use App\Models\Task;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $orders = Order::where('payment_status', 'succeeded')->select('created_at');
        $tasks  = Task::where('payment_status', 'succeeded')->select('created_at');

        $query = $orders->unionAll($tasks);
        return [
            // USERS STATISTICS
            Stat::make(__('filament.total_users'), User::count())
                ->description(__('filament.registered_users'))
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),

            Stat::make(__('filament.Celebrities'), User::where('type', 'celebrity')->count())
                ->description(__('filament.Celebrity_specialOrders'))
                ->descriptionIcon('heroicon-m-star')
                ->color('warning'),

            Stat::make(__('filament.regular_users'), User::where('type', 'user')->count())
                ->description(__('filament.regular_users'))
                ->descriptionIcon('heroicon-m-user')
                ->color('info'),

            // TASKS STATISTICS
            Stat::make(__('filament.active_tasks'), Task::where('status', 'in progress')->count())
                ->description(__('filament.tasks_in_progress') ?? __('filament.active_tasks'))
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('primary'),

            Stat::make(__('filament.completed_tasks'), Task::where('status', 'completed')->count())
                ->description(__('filament.completed_tasks'))
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make(__('filament.total_tasks'), Task::count())
                ->description(__('filament.total_tasks'))
                ->descriptionIcon('heroicon-m-clipboard-document')
                ->color('gray'),

            // ORDERS STATISTICS
            Stat::make(__('filament.total_orders'), $query->count())
                ->description(__('filament.total_orders'))
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('primary'),

            Stat::make(__('filament.special_orders'), SpecialOrder::count())
                ->description(__('filament.special_orders'))
                ->descriptionIcon('heroicon-m-gift')
                ->color('warning'),

            Stat::make(__('filament.completed_special_orders'), SpecialOrder::where('status', 'completed')->count())
                ->description(__('filament.completed_special_orders'))
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
