<?php

namespace App\Modules\Customers\Providers;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Policies\CustomerPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Customers module: individuals and pharmacies.
 */
class CustomersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'customers');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'customers');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(Customer::class, CustomerPolicy::class);
    }
}
