<?php

use App\Modules\Access\Providers\AccessServiceProvider;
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
];
