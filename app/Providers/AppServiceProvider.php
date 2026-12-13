<?php

namespace App\Providers;

use App\Models\Sale;
use App\Models\Shipment;
use App\Models\StockTransfer;
use App\Models\User;
use App\Policies\SalePolicy;
use App\Policies\ShipmentPolicy;
use App\Policies\StockTransferPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // cPanel/MySQL older InnoDB + utf8mb4 index limit
        Schema::defaultStringLength(191);

        Paginator::useTailwind();
        $this->applyBusinessTimezone();
        Carbon::setLocale(App::getLocale());

        Gate::policy(Sale::class, SalePolicy::class);
        Gate::policy(Shipment::class, ShipmentPolicy::class);
        Gate::policy(StockTransfer::class, StockTransferPolicy::class);

        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        Gate::define('permission', function (User $user, string $permission) {
            return $user->hasPermission($permission);
        });
    }

    private function applyBusinessTimezone(): void
    {
        $timezone = 'Asia/Dhaka';

        try {
            if (Schema::hasTable('settings')) {
                $stored = \App\Models\Setting::getValue('timezone', $timezone);
                if (is_string($stored) && in_array($stored, timezone_identifiers_list(), true)) {
                    $timezone = $stored;
                }
            }
        } catch (\Throwable) {
            // Settings are unavailable during install or when the database is offline.
        }

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);
    }
}
