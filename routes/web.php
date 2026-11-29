<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// halaman utama langsung ke login
Route::get('/', [AuthController::class, 'showLogin'])->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// protect halaman products supaya tidak bisa diakses tanpa login
Route::middleware('auth')->group(function () {

    // ========== ROUTE KHUSUS ADMIN ==========
    Route::middleware('role:admin')->group(function () {
        Route::get('products/trash', [ProductController::class, 'trash'])->name('products.trash');
        Route::post('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');
        Route::delete('products/{id}/force-delete', [ProductController::class, 'forceDelete'])->name('products.force-delete');

        Route::get('/products/download-pdf', [ProductController::class, 'downloadPdf'])->name('products.pdf');
        Route::get('/products/export-excel', [ProductController::class, 'exportExcel'])->name('products.excel');
    });

    // ========== ROUTE UNTUK ADMIN & STAFF ==========
    Route::resource('products', ProductController::class)->except(['edit', 'update', 'destroy']);

    // ========== EDIT/UPDATE/DELETE — HANYA ADMIN ==========
    Route::middleware('role:admin')->group(function () {
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });
});
