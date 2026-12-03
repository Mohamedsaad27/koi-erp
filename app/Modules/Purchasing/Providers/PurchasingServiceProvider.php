<?php

namespace App\Modules\Purchasing\Providers;

use App\Modules\Purchasing\Models\PurchaseInvoice;
use App\Modules\Purchasing\Policies\PurchaseInvoicePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Purchasing module. Phase 3B: cash purchase invoices, coordinating Inventory
 * (ReceiveOwnedStock / ReverseOwnedReceipt) and Finance (PostJournal / ReverseJournal).
 */
class PurchasingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'purchasing');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'purchasing');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(PurchaseInvoice::class, PurchaseInvoicePolicy::class);
    }
}
