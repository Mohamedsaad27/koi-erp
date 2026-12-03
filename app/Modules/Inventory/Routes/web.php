<?php

use App\Modules\Inventory\Controllers\StockController;
use App\Modules\Inventory\Controllers\StockLocationController;
use Illuminate\Support\Facades\Route;

/*
| Inventory routes: stock locations (archive-only, no delete routes) and the
| read-only stock ledger. Stock changes only through module actions.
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

Route::middleware('auth')->prefix('inventory/stock')->name('inventory.stock.')->controller(StockController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{variant}', 'show')->whereNumber('variant')->name('show');
});
