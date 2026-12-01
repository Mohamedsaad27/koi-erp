<?php

use App\Modules\Finance\Controllers\ChartAccountController;
use App\Modules\Finance\Controllers\FinancialAccountController;
use App\Modules\Finance\Controllers\JournalEntryController;
use Illuminate\Support\Facades\Route;

/*
| Finance module routes (owner-only, enforced by policies). Journals are
| read-only: there is intentionally no route that edits or deletes them.
*/

Route::middleware('auth')->prefix('finance')->name('finance.')->group(function () {
    Route::controller(ChartAccountController::class)
        ->prefix('chart-of-accounts')
        ->name('accounts.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{chartAccount}/edit', 'edit')->name('edit');
            Route::put('/{chartAccount}', 'update')->name('update');
        });

    Route::controller(FinancialAccountController::class)
        ->prefix('treasury-accounts')
        ->name('financial-accounts.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{financialAccount}/edit', 'edit')->name('edit');
            Route::put('/{financialAccount}', 'update')->name('update');
            Route::post('/{financialAccount}/archive', 'archive')->name('archive');
            Route::post('/{financialAccount}/restore', 'restore')->name('restore');
        });

    Route::controller(JournalEntryController::class)
        ->prefix('journals')
        ->name('journals.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{journalEntry}', 'show')->name('show');
        });
});
