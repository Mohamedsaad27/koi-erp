<?php

namespace App\Modules\Inventory\Providers;

use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Policies\StockLocationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Inventory module. Phase 2 provides stock locations only (reads supplier
 * identifiers through Suppliers' public SupplierOptions query).
 */
class InventoryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'inventory');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'inventory');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(StockLocation::class, StockLocationPolicy::class);
    }
}
