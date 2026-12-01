<?php

namespace App\Modules\Finance\Providers;

use App\Modules\Access\Models\User;
use App\Modules\Finance\Models\ChartAccount;
use App\Modules\Finance\Models\FinancialAccount;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\Finance\Policies\ChartAccountPolicy;
use App\Modules\Finance\Policies\FinancialAccountPolicy;
use App\Modules\Finance\Policies\JournalEntryPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Finance module: chart of accounts, treasury accounts and the journal ledger.
 */
class FinanceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'finance');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'finance');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(ChartAccount::class, ChartAccountPolicy::class);
        Gate::policy(FinancialAccount::class, FinancialAccountPolicy::class);
        Gate::policy(JournalEntry::class, JournalEntryPolicy::class);

        // Navigation visibility only; every route is authorized by its policy.
        Gate::define('view-finance', fn (User $user): bool => $user->isOwner() && $user->isActive());
    }
}
