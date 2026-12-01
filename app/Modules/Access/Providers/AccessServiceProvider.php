<?php

namespace App\Modules\Access\Providers;

use App\Modules\Access\Console\CreateOwnerCommand;
use App\Modules\Access\Models\User;
use App\Modules\Access\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Access module: staff authentication, roles and user management.
 */
class AccessServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'access');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'access');

        Route::middleware('web')->group($base.'/Routes/web.php');

        Gate::policy(User::class, UserPolicy::class);
        Gate::define('manage-users', fn (User $user): bool => $user->isOwner() && $user->isActive());

        Password::defaults(fn () => Password::min(10)->uncompromised());

        if ($this->app->runningInConsole()) {
            $this->commands([CreateOwnerCommand::class]);
        }
    }
}
