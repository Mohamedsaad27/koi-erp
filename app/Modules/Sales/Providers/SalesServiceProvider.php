<?php

namespace App\Modules\Sales\Providers;

use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Policies\SalesOrderPolicy;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Sales module. Phase 4A: wholesale cash sales, coordinating Inventory
 * (IssueOwnedStock / ReverseStockIssue) and Finance (PostJournal / ReverseJournal),
 * and reading Catalog and Customers through their public queries. Phase 4C:
 * sales returns and refunds (Inventory RestockReturn, Finance PostJournal).
 */
class SalesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'sales');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'sales');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(SalesOrder::class, SalesOrderPolicy::class);
        Gate::policy(SalesReturn::class, SalesReturnPolicy::class);
    }
}
