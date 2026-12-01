<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Http\Middleware\SetAdminLocale;
use App\Services\Settings;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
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
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile(EditProfile::class, isSimple: false)
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: fn () => (bool) config('wisal.mfa_required'),
            )
            ->brandName(fn () => app(Settings::class)->text('identity.short_name', null, true) ?? 'Wisal')
            ->brandLogo(fn () => view('filament.brand'))
            ->favicon(fn () => app(Settings::class)->get('identity.favicon') ? asset('storage/' . app(Settings::class)->get('identity.favicon')) : asset('favicon.ico'))
            ->colors([
                'primary' => Color::hex(app(Settings::class)->get('identity.color_primary') ?? '#0B5563'),
                'gray' => Color::Slate,
            ])
            ->font('IBM Plex Sans Arabic')
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->navigationGroups([
                NavigationGroup::make('content')->label(fn () => __('admin.nav.content')),
                NavigationGroup::make('programs')->label(fn () => __('admin.nav.programs')),
                NavigationGroup::make('registrations')->label(fn () => __('admin.nav.registrations')),
                NavigationGroup::make('media')->label(fn () => __('admin.nav.media')),
                NavigationGroup::make('communication')->label(fn () => __('admin.nav.communication')),
                NavigationGroup::make('taxonomies')->label(fn () => __('admin.nav.taxonomies'))->collapsed(),
                NavigationGroup::make('users')->label(fn () => __('admin.nav.users')),
                NavigationGroup::make('reports')->label(fn () => __('admin.nav.reports')),
                NavigationGroup::make('settings')->label(fn () => __('admin.nav.settings')),
                NavigationGroup::make('system')->label(fn () => __('admin.nav.system'))->collapsed(),
            ])
            ->userMenuItems([
                Action::make('switch_locale')
                    ->label(fn () => app()->getLocale() === 'ar' ? 'English' : 'العربية')
                    ->icon(Heroicon::OutlinedLanguage)
                    ->url(fn () => route('admin.locale', ['locale' => app()->getLocale() === 'ar' ? 'en' : 'ar'])),
                Action::make('view_site')
                    ->label(fn () => __('admin.view_site'))
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->url(fn () => route('home', ['locale' => app()->getLocale()]), shouldOpenInNewTab: true),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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
                SetAdminLocale::class,
            ], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
