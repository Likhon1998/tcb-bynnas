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
        Paginator::useTailwind();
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
}
