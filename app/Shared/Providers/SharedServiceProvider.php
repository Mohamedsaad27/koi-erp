<?php

namespace App\Shared\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Feature-neutral infrastructure (audit, support utilities).
 * Shared must never depend on feature modules.
 */
class SharedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');
    }
}
