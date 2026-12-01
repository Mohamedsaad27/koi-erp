<?php

use App\Modules\Inventory\Controllers\StockLocationController;
use Illuminate\Support\Facades\Route;

/*
| Inventory routes (Phase 2: stock locations only). Archive-only: no delete routes.
*/

Route::middleware('auth')->prefix('inventory/locations')->name('inventory.locations.')->controller(StockLocationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{location}/edit', 'edit')->name('edit');
    Route::put('/{location}', 'update')->name('update');
    Route::post('/{location}/archive', 'archive')->name('archive');
    Route::post('/{location}/restore', 'restore')->name('restore');
});
