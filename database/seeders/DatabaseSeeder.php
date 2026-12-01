<?php

namespace Database\Seeders;

use App\Modules\Finance\Database\Seeders\ChartOfAccountsSeeder;
use App\Modules\Inventory\Database\Seeders\SystemLocationsSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed reference data only. Staff accounts are never seeded: create the
     * first owner with `php artisan koi:create-owner`.
     */
    public function run(): void
    {
        $this->call([
            ChartOfAccountsSeeder::class,
            SystemLocationsSeeder::class,
        ]);
    }
}
