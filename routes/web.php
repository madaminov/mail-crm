<?php

use App\Http\Controllers\Admin\SiteController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Models\Lead;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('leads', [LeadController::class, 'index'])
        ->can('viewAny', Lead::class)
        ->name('leads.index');

    Route::get('leads/{lead}', [LeadController::class, 'show'])
        ->can('view', 'lead')
        ->name('leads.show');

    Route::delete('leads/{lead}', [LeadController::class, 'destroy'])
        ->can('delete', 'lead')
        ->name('leads.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('sites', SiteController::class)->except('show');
        Route::post('sites/{site}/regenerate-key', [SiteController::class, 'regenerateKey'])
            ->name('sites.regenerate-key');
        Route::resource('users', UserController::class)->except('show');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
