<?php

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Policies\CatalogPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Catalog module: brands, categories, products and SKU identity.
 */
class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__);

        $this->loadMigrationsFrom($base.'/Database/Migrations');
        $this->loadViewsFrom($base.'/Resources/Views', 'catalog');
        $this->loadTranslationsFrom($base.'/Resources/Lang', 'catalog');

        Route::middleware('web')->group($base.'/Routes/web.php');

        foreach ([Brand::class, Category::class, Product::class, ProductVariant::class] as $model) {
            Gate::policy($model, CatalogPolicy::class);
        }
    }
}
