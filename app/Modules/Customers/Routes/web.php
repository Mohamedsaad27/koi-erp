<?php

use App\Modules\Customers\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

/*
| Customers routes. Archive-only: there are no delete routes.
*/

Route::middleware('auth')->prefix('customers')->name('customers.')->controller(CustomerController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{customer}/edit', 'edit')->name('edit');
    Route::put('/{customer}', 'update')->name('update');
    Route::post('/{customer}/archive', 'archive')->name('archive');
    Route::post('/{customer}/restore', 'restore')->name('restore');
});
