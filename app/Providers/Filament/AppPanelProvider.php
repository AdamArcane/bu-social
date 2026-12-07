<?php

namespace App\Providers\Filament;

use App\Filament\ModulePlugins;
use App\Support\PanelNavigation;
use bu\Social\Http\Middleware\EnsureNotSuspended;
use bu\Social\Http\Middleware\RedirectOldFeed;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Liberu\Foundation\ApplicationCore\Http\Middleware\SecurityHeaders;
use Liberu\Foundation\Localization\Http\Middleware\SetLocale;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->defaultThemeMode(ThemeMode::Light)
            ->path('app')
            ->brandName(fn (): string => (string) config('bu.brand.name'))
            ->favicon(asset((string) config('bu.brand.mark')))
            ->brandLogo(fn () => view('filament.app.partials.brand'))
            ->topbar(false)
            ->navigation(false)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.app.partials.styles'))
            ->renderHook(PanelsRenderHook::CONTENT_BEFORE, fn () => view('filament.app.partials.community-header'))
            // Member pages share the Island palette with the bu shell; /admin keeps the site theme.
            ->colors(['primary' => Color::hex('#4a6d6a'), 'gray' => Color::Stone])
            ->navigationGroups([
                'Discover',
                'Communicate',
                'Create',
                'Workspace',
                'Moderation',
                'Settings',
                'Account & Team',
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->bootUsing(fn (Panel $panel) => app(PanelNavigation::class)->configure($panel))
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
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
                SetLocale::class,
                EnsureNotSuspended::class,
                SecurityHeaders::class,
            ])
            ->plugins(app(ModulePlugins::class)->forPanel('app'))
            ->authMiddleware([
                Authenticate::class,
                // The member feed moved to the bu shell; old feed links follow it there.
                RedirectOldFeed::class,
            ]);
    }
}
