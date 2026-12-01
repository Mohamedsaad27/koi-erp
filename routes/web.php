<?php

use Illuminate\Support\Facades\Route;

/*
| Application shell routes. Module routes are registered by each module's
| service provider (app/Modules/{Name}/Routes).
*/

Route::middleware('auth')->group(function () {
    Route::view('/', 'dashboard')->name('dashboard');
});
