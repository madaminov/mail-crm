<?php

use App\Http\Controllers\Api\LeadController;
use Illuminate\Support\Facades\Route;

// Приём заявок с сайтов. Лимит стоит до проверки ключа — защищает и от перебора ключей.
Route::post('leads', [LeadController::class, 'store'])
    ->middleware(['throttle:leads', 'site.key'])
    ->name('api.leads.store');
