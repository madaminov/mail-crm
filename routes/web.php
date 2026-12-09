<?php

use App\Http\Controllers\LeadController;
use App\Models\Lead;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('leads', [LeadController::class, 'index'])
        ->can('viewAny', Lead::class)
        ->name('leads.index');

    Route::get('leads/{lead}', [LeadController::class, 'show'])
        ->can('view', 'lead')
        ->name('leads.show');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
