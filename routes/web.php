<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\PartController;
use Illuminate\Support\Facades\Route;

// Halaman awal: pilih Customer atau Admin
Route::view('/', 'access')->name('access');

// Customer (tanpa login)
Route::get('/home', [PartController::class, 'home'])->name('home');

// Admin
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('admin.login');
        Route::post('login', [AuthController::class, 'login'])->name('admin.login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');
        Route::get('export', [AdminController::class, 'export'])->name('admin.export');

        Route::prefix('api')->group(function () {
            Route::get('dashboard', [AdminController::class, 'dashboard']);
            Route::get('parts', [AdminController::class, 'parts']);
            Route::get('names', [AdminController::class, 'names']);
            Route::get('names/parts', [AdminController::class, 'partsByName']);
            Route::post('parts', [AdminController::class, 'store']);
            Route::patch('parts/bulk', [AdminController::class, 'bulkUpdate']);
            Route::delete('parts/{part}', [AdminController::class, 'destroy']);
            Route::get('catalog', [AdminController::class, 'catalog']);
            Route::get('reports', [AdminController::class, 'reports']);
            Route::post('import', [AdminController::class, 'import']);
            Route::post('account', [AdminController::class, 'updateAccount']);
        });
    });
});
