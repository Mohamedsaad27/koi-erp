<?php

use App\Modules\Access\Providers\AccessServiceProvider;
use App\Modules\Catalog\Providers\CatalogServiceProvider;
use App\Modules\Customers\Providers\CustomersServiceProvider;
use App\Modules\Finance\Providers\FinanceServiceProvider;
use App\Modules\Inventory\Providers\InventoryServiceProvider;
use App\Modules\Purchasing\Providers\PurchasingServiceProvider;
use App\Modules\Sales\Providers\SalesServiceProvider;
use App\Modules\Shipping\Providers\ShippingServiceProvider;
use App\Modules\Suppliers\Providers\SuppliersServiceProvider;
use App\Providers\AppServiceProvider;
use App\Shared\Providers\SharedServiceProvider;

/*
| Module providers are registered explicitly (docs/MODULE_ARCHITECTURE.md §3).
| Shared first: it must not depend on any feature module.
*/

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    AccessServiceProvider::class,
    FinanceServiceProvider::class,
    CatalogServiceProvider::class,
    SuppliersServiceProvider::class,
    CustomersServiceProvider::class,
    InventoryServiceProvider::class,
    PurchasingServiceProvider::class,
    SalesServiceProvider::class,
    ShippingServiceProvider::class,
];
