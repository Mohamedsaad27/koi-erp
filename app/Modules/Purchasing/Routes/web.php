<?php

use App\Modules\Purchasing\Controllers\PurchaseInvoiceController;
use Illuminate\Support\Facades\Route;

/*
| Purchasing routes (Phase 3B: cash purchase invoices). Posted invoices are never
| edited or deleted; the owner may cancel one (stock and journal reversal).
*/

Route::middleware('auth')->prefix('purchasing/invoices')->name('purchasing.invoices.')->controller(PurchaseInvoiceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->name('create');
    Route::post('/', 'store')->name('store');
    Route::get('/{invoice}', 'show')->name('show');
    Route::get('/{invoice}/print', 'print')->name('print');
    Route::post('/{invoice}/cancel', 'cancel')->name('cancel');
});
