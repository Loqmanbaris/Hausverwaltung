<?php

use App\Http\Controllers\FehlerprotokollController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

// Fehlerprotokoll (Wunsch Inhaber 08.12.2026), nur Administratoren
Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class, EnsureAdmin::class])->group(function () {
    Route::get('/fehlerprotokoll', [FehlerprotokollController::class, 'index'])->name('errors.index');
    Route::get('/fehlerprotokoll/{id}', [FehlerprotokollController::class, 'show'])->whereNumber('id')->name('errors.show');
    Route::post('/fehlerprotokoll/{id}/erledigt', [FehlerprotokollController::class, 'erledigt'])->whereNumber('id')->name('errors.resolve');
    Route::post('/fehlerprotokoll/{id}/oeffnen', [FehlerprotokollController::class, 'oeffnen'])->whereNumber('id')->name('errors.reopen');
    Route::post('/fehlerprotokoll/alle-erledigt', [FehlerprotokollController::class, 'alleErledigt'])->name('errors.resolve-all');
    Route::delete('/fehlerprotokoll/erledigte', [FehlerprotokollController::class, 'erledigteLoeschen'])->name('errors.purge');
});
