<?php

use App\Http\Controllers\VacancyController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

// Leerstand und Mietverlust (Wunsch Inhaber 07.12.2026)
Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class])->group(function () {
    Route::get('/leerstand', [VacancyController::class, 'index'])->name('vacancy.index');
    Route::put('/leerstand/preise', [VacancyController::class, 'prices'])->name('vacancy.prices');
    Route::middleware(EnsureAdmin::class)->put('/leerstand/satz', [VacancyController::class, 'rate'])->name('vacancy.rate');
});
