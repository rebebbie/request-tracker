<?php

namespace App\Providers\Filament;

use App\Filament\Auth\AgentLogin;
use App\Filament\Pages\HomeDashboard;
use App\Filament\Resources\Requests\Widgets\StatsOverview;
use App\Filament\Resources\Requests\Widgets\UnassignedQueue;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AgentPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('agent')
            ->login(AgentLogin::class)
            ->path('agent')
            ->brandName('Home')
            ->colors([
                'primary' => Color::hex('#1e3765'),
                'danger' => Color::hex('#dc4633'),
                'gray' => Color::hex('#d0d1c9'),
                'info' => Color::hex('#007894'),
                'success' => Color::hex('#8dbf2e'),
                'warning' => Color::hex('#f1c500'),
            ])
            ->discoverResources(in: app_path('Filament/Agent/Resources'), for: 'App\Filament\Agent\Resources')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Agent/Pages'), for: 'App\Filament\Agent\Pages')
            ->pages([
                HomeDashboard::class,
            ])
            ->sidebarFullyCollapsibleOnDesktop()
            ->sidebarWidth('15rem')
            ->globalSearch(false)
            ->discoverWidgets(in: app_path('Filament/Agent/Widgets'), for: 'App\Filament\Agent\Widgets')
            ->widgets([
                StatsOverview::class,
                UnassignedQueue::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
