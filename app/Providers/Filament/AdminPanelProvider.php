<?php

namespace App\Providers\Filament;

use App\Filament\Resources\EnglishResource\Widgets\LanguageSwitcher;
use App\Filament\Resources\OrderResource\Widgets\OrdersStatisticsChart;
use App\Filament\Resources\TaskResource\Widgets\CommissionStatisticsChart;
use App\Filament\Resources\TaskResource\Widgets\TaskStatisticsChart;
use App\Filament\Resources\WithdrawRequestResource\Widgets\DepositsStatisticsChart;
use App\Filament\Widgets\StatsOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{

    public function panel(Panel $panel): Panel
    {

        $favicon =  asset('images/default/favicon-32x32.png');

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('cashtics')
            ->favicon($favicon)
            ->login()
            ->authMiddleware([
                Authenticate::class,
            ])
            ->colors([
                'primary' => Color::Green,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverview::class,
//                OrdersStatisticsChart::class,
//                DepositsStatisticsChart::class,
//                CommissionStatisticsChart::class,
//                TaskStatisticsChart::class
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);

    }
}
