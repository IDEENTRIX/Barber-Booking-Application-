<?php

namespace App\Providers\Filament;

use App\Filament\Barber\Widgets\BarberStatsWidget;
use App\Filament\Barber\Widgets\TodaysChairsWidget;
use App\Support\FadeFilamentTheme;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class BarberPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('barber')
            ->path('barber')
            ->authGuard('barber')
            ->brandName('BarberBook Studio')
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->font('Instrument Sans')
            ->login()
            ->colors([
                'primary' => Color::hex('#0B5FA5'),
                'danger' => Color::hex('#7A1F2B'),
                'success' => Color::hex('#14212B'),
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => FadeFilamentTheme::styles(),
            )
            ->discoverResources(in: app_path('Filament/Barber/Resources'), for: 'App\Filament\Barber\Resources')
            ->discoverPages(in: app_path('Filament/Barber/Pages'), for: 'App\Filament\Barber\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Barber/Widgets'), for: 'App\Filament\Barber\Widgets')
            ->widgets([
                BarberStatsWidget::class,
                TodaysChairsWidget::class,
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
