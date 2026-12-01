<?php

use App\Modules\Catalog\Controllers\BrandController;
use App\Modules\Catalog\Controllers\CategoryController;
use App\Modules\Catalog\Controllers\ProductController;
use App\Modules\Catalog\Controllers\VariantController;
use Illuminate\Support\Facades\Route;

/*
| Catalog routes. Master data is archived, never deleted: there are no delete routes.
*/

Route::middleware('auth')->prefix('catalog')->name('catalog.')->group(function () {
    Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{product}/edit', 'edit')->name('edit');
        Route::put('/{product}', 'update')->name('update');
        Route::post('/{product}/archive', 'archive')->name('archive');
        Route::post('/{product}/restore', 'restore')->name('restore');
    });

    Route::controller(VariantController::class)->name('variants.')->group(function () {
        Route::get('/products/{product}/variants/create', 'create')->name('create');
        Route::post('/products/{product}/variants', 'store')->name('store');
        Route::get('/variants/{variant}/edit', 'edit')->name('edit');
        Route::put('/variants/{variant}', 'update')->name('update');
        Route::post('/variants/{variant}/archive', 'archive')->name('archive');
        Route::post('/variants/{variant}/restore', 'restore')->name('restore');
    });

    Route::controller(BrandController::class)->prefix('brands')->name('brands.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{brand}/edit', 'edit')->name('edit');
        Route::put('/{brand}', 'update')->name('update');
        Route::post('/{brand}/archive', 'archive')->name('archive');
        Route::post('/{brand}/restore', 'restore')->name('restore');
    });

    Route::controller(CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{category}/edit', 'edit')->name('edit');
        Route::put('/{category}', 'update')->name('update');
        Route::post('/{category}/archive', 'archive')->name('archive');
        Route::post('/{category}/restore', 'restore')->name('restore');
    });
});
