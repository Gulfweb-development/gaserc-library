<?php

namespace App\Providers\Filament;

use AchyutN\FilamentLogViewer\FilamentLogViewer;
use App\Filament\Auth\Login;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jacobtims\FilamentLogger\FilamentLoggerPlugin;
use Shoaib06\FilamentVersionFooter\VersionFooterPlugin;
use Spatie\LoginLink\LoginLinkServiceProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->authGuard('admin')
            ->authPasswordBroker('admins')
            // Imported legacy admins have no usable password; they set one through this.
            ->passwordReset()
            ->strictAuthorization()
            ->profile()
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: fn (): bool => (bool) config('auth.admin_mfa_required'),
            )
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->font('Inter')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->resources([
                //
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->globalSearch(false)
            ->navigationItems([
                NavigationItem::make('View website')
                    ->label(fn (): string => __('View website'))
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->group(fn (): string => __('Settings'))
                    ->sort(99),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->brandLogo(fn () => setting('general.logo') ? asset('storage/'.setting('general.logo')) : '')
            ->brandName(config('app.name'))
            ->favicon(fn () => setting('general.favicon') ? asset('storage/'.setting('general.favicon')) : '')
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
            ->plugins([
                FilamentShieldPlugin::make()->globallySearchable(false),
                FilamentLoggerPlugin::make(),
                VersionFooterPlugin::make(),
                FilamentLogViewer::make()
                    ->authorize(fn (): bool => (bool) Filament::auth()->user()?->can('ViewLogs')),
            ])
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, fn (): string => app()->isLocal() && class_exists(LoginLinkServiceProvider::class)
                ? view('components/developer-login')->render() // spatie/laravel-login-link is dev-only
                : '')
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
