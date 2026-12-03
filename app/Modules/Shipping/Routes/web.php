<?php

use App\Modules\Shipping\Controllers\CourierController;
use App\Modules\Shipping\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

/*
| Shipping routes. Couriers are archive-only and shipments are never edited or
| deleted: there are no delete routes.
*/

Route::middleware('auth')->prefix('shipping/couriers')->name('shipping.couriers.')->controller(CourierController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{courier}/edit', 'edit')->name('edit');
    Route::put('/{courier}', 'update')->name('update');
    Route::post('/{courier}/archive', 'archive')->name('archive');
    Route::post('/{courier}/restore', 'restore')->name('restore');
});

Route::middleware('auth')->prefix('shipping/shipments')->name('shipping.shipments.')->controller(ShipmentController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/ready', 'ready')->name('ready');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{shipment}', 'show')->whereNumber('shipment')->name('show');
    Route::post('/{shipment}/deliver', 'deliver')->whereNumber('shipment')->name('deliver');
    Route::post('/{shipment}/fail', 'fail')->whereNumber('shipment')->name('fail');
    Route::post('/{shipment}/receive', 'receive')->whereNumber('shipment')->name('receive');
});
