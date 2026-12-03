<?php

namespace App\Modules\Inventory\Providers;

use App\Modules\Access\Models\User;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Policies\StockLocationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Inventory module: stock locations (Phase 2) and the owned-stock ledger
 * (Phase 3A: batches, balances, cost pools, movements). Reads supplier and
 * variant identifiers only through Suppliers' and Catalog's public queries.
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

        // Stock quantities and costs are visible to all active staff (owner decision 2026-12-02).
        Gate::define('view-stock', fn (User $user): bool => $user->isActive());
    }
}
