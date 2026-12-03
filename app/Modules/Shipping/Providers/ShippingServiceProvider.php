<?php

namespace App\Modules\Shipping\Providers;

use App\Modules\Shipping\Models\Courier;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Policies\CourierPolicy;
use App\Modules\Shipping\Policies\ShipmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Shipping module: couriers and shipments (Phase 4B); courier settlement later.
 */
class ShippingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'shipping');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'shipping');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(Courier::class, CourierPolicy::class);
        Gate::policy(Shipment::class, ShipmentPolicy::class);
    }
}
