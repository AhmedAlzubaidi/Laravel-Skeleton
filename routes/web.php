<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\Admin\UserController;
use Spatie\Permission\Middleware\RoleMiddleware;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BulkDeleteUsersController;

Route::view('/', 'welcome')->middleware('auth.session')->name('home');

Route::middleware('guest:web')->group(function (): void {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->name('login.store');
    Route::get('admin/login', [SessionController::class, 'create'])->name('admin.login');
    Route::post('admin/login', [SessionController::class, 'store'])->name('admin.login.store');
});

Route::middleware('auth:web')->group(function (): void {
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::post('admin/logout', [SessionController::class, 'destroy'])->name('admin.logout');
});

Route::prefix('admin')->name('admin.')
    ->middleware(['auth:web', 'auth.session', RoleMiddleware::using('admin', 'web')])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::delete('users', BulkDeleteUsersController::class)->name('users.bulk-destroy');
        Route::resource('users', UserController::class)->except('show')->whereNumber('user');
    });
