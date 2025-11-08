<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductImportController;


Route::get('/', [ProductImportController::class, 'index'])
    ->name('home');
Route::get('', [ProductImportController::class, 'index'])
    ->name('product_import.index');

Route::post('product-import', [ProductImportController::class, 'store'])
    ->name('product_import.store');

Route::get('product-import/status', [ProductImportController::class, 'status'])
    ->name('product_import.status');

