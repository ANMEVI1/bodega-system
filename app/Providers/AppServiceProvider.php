<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSection;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        Schema::defaultStringLength(191);

        if (PHP_OS_FAMILY === 'Windows' && class_exists(\Illuminate\Foundation\Console\ServeCommand::class)) {
            \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables = array_values(array_unique(array_merge(
                \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables,
                [
                    'WINDIR',
                    'ProgramData',
                    'APPDATA',
                    'LOCALAPPDATA',
                    'USERPROFILE',
                    'CommonProgramFiles',
                    'CommonProgramFiles(x86)',
                    'ComSpec',
                    'TEMP',
                    'TMP',
                ]
            )));
        }

        Gate::before(function (User $user, string $ability): ?bool {
            if (array_key_exists($ability, Permission::CATALOG)) {
                return $user->hasPermission($ability);
            }

            return null;
        });

        $invalidateNavBadges = static function (): void {
            Cache::forget('admin:nav_badges_v1');
            Cache::forget('admin:dashboard_kpis_v2');
        };
        $invalidateCatalogAndHome = static function (): void {
            Cache::forget('admin:nav_badges_v1');
            Cache::forget('admin:dashboard_kpis_v2');
            Cache::forget('site:home_payload_v2');
            Cache::forget('catalog:category_filter_names_v2');
        };
        $invalidateHomeOnly = static function (): void {
            Cache::forget('site:home_payload_v2');
        };
        $invalidateDashboardOnly = static function (): void {
            Cache::forget('admin:dashboard_kpis_v2');
        };

        Product::saved($invalidateCatalogAndHome);
        Product::deleted($invalidateCatalogAndHome);
        Category::saved($invalidateCatalogAndHome);
        Category::deleted($invalidateCatalogAndHome);
        SiteSection::saved($invalidateHomeOnly);
        SiteSection::deleted($invalidateHomeOnly);
        Sale::saved($invalidateCatalogAndHome);
        Sale::deleted($invalidateCatalogAndHome);
        ContactSubmission::saved($invalidateNavBadges);
        ContactSubmission::deleted($invalidateNavBadges);
        Client::saved($invalidateDashboardOnly);
        Client::deleted($invalidateDashboardOnly);
        Supplier::saved($invalidateDashboardOnly);
        Supplier::deleted($invalidateDashboardOnly);
        SupplierPurchase::saved($invalidateCatalogAndHome);
        SupplierPurchase::deleted($invalidateCatalogAndHome);

        View::composer('layouts.admin', function ($view): void {
            if (! Auth::check()) {
                return;
            }

            $badges = Cache::remember('admin:nav_badges_v1', now()->addSeconds(15), function (): array {
                $navNewContacts = 0;
                $navLowStock = 0;
                $navCriticalStock = 0;

                try {
                    $navNewContacts = (int) ContactSubmission::query()->where('status', 'new')->count();
                } catch (\Throwable) {
                    $navNewContacts = 0;
                }

                try {
                    $stockSummary = Product::query()
                        ->where('active', true)
                        ->selectRaw('COALESCE(SUM(CASE WHEN stock <= low_stock_at THEN 1 ELSE 0 END), 0) as low_stock, COALESCE(SUM(CASE WHEN stock <= low_stock_at OR stock <= 5 THEN 1 ELSE 0 END), 0) as critical_stock')
                        ->first();
                    $navLowStock = (int) ($stockSummary->low_stock ?? 0);
                    $navCriticalStock = (int) ($stockSummary->critical_stock ?? 0);
                } catch (\Throwable) {
                    $navLowStock = 0;
                    $navCriticalStock = 0;
                }

                return [
                    'navNewContacts' => $navNewContacts,
                    'navLowStock' => $navLowStock,
                    'navCriticalStock' => $navCriticalStock,
                ];
            });

            $view->with($badges);
        });
    }
}
