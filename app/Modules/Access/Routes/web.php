<?php

use App\Modules\Access\Controllers\LoginController;
use App\Modules\Access\Controllers\LogoutController;
use App\Modules\Access\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Access module routes. There is intentionally no public registration or
| self-service password reset route.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('access.login');
    Route::post('/login', [LoginController::class, 'store'])->name('access.login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('access.logout');

    Route::middleware('can:manage-users')
        ->prefix('users')
        ->name('access.users.')
        ->controller(UserController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::post('/{user}/deactivate', 'deactivate')->name('deactivate');
            Route::post('/{user}/activate', 'activate')->name('activate');
            Route::put('/{user}/password', 'resetPassword')->name('password');
        });
});
