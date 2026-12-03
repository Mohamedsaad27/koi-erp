<?php

use App\Modules\Sales\Controllers\CodOrderController;
use App\Modules\Sales\Controllers\SalesReturnController;
use App\Modules\Sales\Controllers\WholesaleSaleController;
use Illuminate\Support\Facades\Route;

/*
| Sales routes. Wholesale cash sales (4A) are never edited or deleted; an entry
| error is cancelled (stock and journal reversal). COD orders (4B) move through
| confirm / reserve / cancel actions; their document data never changes.
| Sales returns (4C) are recorded once against a sold order and never edited;
| refunds owed are paid in later steps.
*/

Route::middleware('auth')->prefix('sales/wholesale')->name('sales.wholesale.')->controller(WholesaleSaleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{sale}', 'show')->name('show');
    Route::get('/{sale}/print', 'print')->name('print');
    Route::post('/{sale}/cancel', 'cancel')->name('cancel');
});

Route::middleware('auth')->prefix('sales/orders')->name('sales.orders.')->controller(CodOrderController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/needs-purchase', 'needsPurchase')->name('needs-purchase');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{order}', 'show')->name('show');
    Route::post('/{order}/confirm', 'confirm')->name('confirm');
    Route::post('/{order}/reserve', 'reserve')->name('reserve');
    Route::post('/{order}/cancel', 'cancel')->name('cancel');
});

Route::middleware('auth')->prefix('sales/returns')->name('sales.returns.')->controller(SalesReturnController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{return}', 'show')->name('show');
    Route::post('/{return}/refunds', 'refund')->name('refund');
});
