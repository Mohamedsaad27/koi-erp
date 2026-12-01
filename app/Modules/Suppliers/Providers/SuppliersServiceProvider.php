<?php

namespace App\Modules\Suppliers\Providers;

use App\Modules\Suppliers\Models\Supplier;
use App\Modules\Suppliers\Models\SupplierProduct;
use App\Modules\Suppliers\Policies\SupplierPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Suppliers module: supplier profiles and indicative offers (reads Catalog).
 */
class SuppliersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'suppliers');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'suppliers');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(SupplierProduct::class, SupplierPolicy::class);
    }
}
