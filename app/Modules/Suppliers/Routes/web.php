<?php

use App\Modules\Suppliers\Controllers\SupplierController;
use App\Modules\Suppliers\Controllers\SupplierOfferController;
use Illuminate\Support\Facades\Route;

/*
| Suppliers routes. Archive-only: there are no delete routes.
*/

Route::middleware('auth')->prefix('suppliers')->name('suppliers.')->group(function () {
    Route::controller(SupplierController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{supplier}/edit', 'edit')->name('edit');
        Route::put('/{supplier}', 'update')->name('update');
        Route::post('/{supplier}/archive', 'archive')->name('archive');
        Route::post('/{supplier}/restore', 'restore')->name('restore');
    });

    Route::controller(SupplierOfferController::class)->name('offers.')->group(function () {
        Route::get('/{supplier}/offers/create', 'create')->name('create');
        Route::post('/{supplier}/offers', 'store')->name('store');
        Route::get('/offers/{offer}/edit', 'edit')->name('edit');
        Route::put('/offers/{offer}', 'update')->name('update');
        Route::post('/offers/{offer}/archive', 'archive')->name('archive');
        Route::post('/offers/{offer}/restore', 'restore')->name('restore');
    });
});
