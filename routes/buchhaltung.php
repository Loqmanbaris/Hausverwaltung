<?php

use App\Http\Controllers\AccountingOverviewController;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

// Buchhaltung → Übersicht: Einnahmen und Ausgaben je Monat (Wunsch Inhaber 07.12.2026)
Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class])->group(function () {
    Route::get('/buchhaltung', [AccountingOverviewController::class, 'index'])->name('accounting.overview');
    // Soll-Übersicht: Miete laut Verträgen, Raten laut Darlehen (Wunsch Inhaber 08.12.2026)
    Route::get('/buchhaltung/soll', [AccountingOverviewController::class, 'soll'])->name('accounting.soll');
});
