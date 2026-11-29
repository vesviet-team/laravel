<?php

namespace App\Providers\Filament;

use App\Filament\Seller\Pages\Auth\Register;
use App\Filament\Seller\Pages\Tenancy\EditSellerProfile;
use App\Http\Middleware\SyncSpatieTenantWithFilament;
use App\Models\SellerProfile;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class SellerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('seller')
            ->path('seller')
            ->authGuard('web')
            ->login()
            ->registration(Register::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Seller/Resources'), for: 'App\\Filament\\Seller\\Resources')
            ->discoverPages(in: app_path('Filament/Seller/Pages'), for: 'App\\Filament\\Seller\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Seller/Widgets'), for: 'App\\Filament\\Seller\\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->navigationGroups([
                'Bán hàng',
                'Sản phẩm',
                'Cửa hàng',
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
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->tenant(SellerProfile::class, ownershipRelationship: 'seller', slugAttribute: 'subdomain')
            ->tenantProfile(EditSellerProfile::class)
            ->profile()
            ->tenantMiddleware([
                SyncSpatieTenantWithFilament::class,
            ], isPersistent: true)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="/css/seller-panel.css" />',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="/css/seller-theme.css" />',
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                function () {
                    $tenant = Filament::getTenant();
                    $tenantSlug = $tenant ? ($tenant->subdomain ?? $tenant->getRouteKey()) : null;
                    $homeUrl = $tenantSlug ? "/seller/{$tenantSlug}" : '/seller';
                    $productsUrl = $tenantSlug ? "/seller/{$tenantSlug}/simple-products" : '/seller/simple-products';
                    $homePattern = $tenantSlug ? "seller/{$tenantSlug}" : 'seller';
                    $productsPattern = $tenantSlug ? "seller/{$tenantSlug}/simple-products*" : 'seller/simple-products*';

                    return Blade::render('
                        @if(auth()->check() && request()->is("seller*"))
                            <div class="seller-mobile-bottom-bar">
                                <a href="{{ $homeUrl }}" class="{{ request()->is($homePattern) ? "active" : "" }}">
                                    <x-heroicon-o-home />
                                    <span>Tổng quan</span>
                                </a>
                                <a href="{{ $productsUrl }}" class="{{ request()->is($productsPattern) ? "active" : "" }}">
                                    <x-heroicon-o-cube />
                                    <span>Sản phẩm</span>
                                </a>
                            </div>
                        @endif
                    ', [
                        'homeUrl' => $homeUrl,
                        'productsUrl' => $productsUrl,
                        'homePattern' => $homePattern,
                        'productsPattern' => $productsPattern,
                    ]);
                }
            );
    }

    public function boot(): void
    {
        // Seller theme stylesheets are registered on $panel->renderHook() above
        // so they stay scoped to the Seller panel instead of leaking into /admin.
    }
}
