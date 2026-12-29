<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserController;
use Spatie\Permission\Middleware\RoleMiddleware;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BulkDeleteUsersController;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('login', [SessionController::class, 'create'])->name('login');
        Route::post('login', [SessionController::class, 'store'])->name('login.store');
    });

    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:web')->name('logout');

    Route::middleware(['auth:web', 'auth.session', RoleMiddleware::using('admin', 'web')])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::delete('users', BulkDeleteUsersController::class)->name('users.bulk-destroy');
        Route::resource('users', UserController::class)->except('show')->whereNumber('user');
    });
});
