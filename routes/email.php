<?php

use App\Http\Controllers\InboxController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\MailSettingsController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

// E-Mail-Versand (Paket 21)
Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class])->group(function () {
    Route::get('/email', [InboxController::class, 'sentFolder'])->name('mail.index'); // Ordner „Gesendet“ der Outlook-Ansicht
    Route::get('/email/neu', [MailController::class, 'compose'])->name('mail.compose');
    Route::get('/email/vorschau.pdf', [MailController::class, 'preview'])->name('mail.preview');
    Route::get('/dokument.pdf', [MailController::class, 'document'])->name('documents.pdf');
    Route::post('/email/senden', [MailController::class, 'send'])->middleware('throttle:30,1')->name('mail.send');

    // Posteingang (E-Mail-Empfang über IMAP) und freie E-Mails
    Route::get('/posteingang', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/posteingang/abrufen', [InboxController::class, 'fetch'])->middleware('throttle:6,1')->name('inbox.fetch');
    Route::get('/posteingang/{id}', [InboxController::class, 'show'])->whereNumber('id')->name('inbox.show');
    Route::get('/posteingang/{id}/inhalt', [InboxController::class, 'html'])->whereNumber('id')->name('inbox.html');
    Route::get('/posteingang/{id}/anhang/{n}', [InboxController::class, 'attachment'])->whereNumber(['id', 'n'])->name('inbox.attachment');
    Route::post('/posteingang/{id}/archiv', [InboxController::class, 'archive'])->whereNumber('id')->name('inbox.archive');
    Route::post('/posteingang/{id}/loeschen', [InboxController::class, 'trash'])->whereNumber('id')->name('inbox.trash');
    Route::post('/posteingang/{id}/gruppe', [InboxController::class, 'triage'])->whereNumber('id')->name('inbox.triage');
    Route::post('/posteingang/{id}/kennzeichnen', [InboxController::class, 'flag'])->whereNumber('id')->name('inbox.flag');
    Route::delete('/posteingang/{id}', [InboxController::class, 'destroy'])->whereNumber('id')->name('inbox.destroy');
    Route::post('/posteingang/{id}/ungelesen', [InboxController::class, 'unread'])->whereNumber('id')->name('inbox.unread');
    Route::post('/posteingang/{id}/antworten', [InboxController::class, 'reply'])->whereNumber('id')->middleware('throttle:30,1')->name('inbox.reply');
    Route::get('/email/schreiben', [InboxController::class, 'write'])->name('mail.write');
    // „✨ KI“ an Textfeldern: korrigieren, umschreiben, besser erklären, kürzen (App\Support\Ai\TextImprover, 03.12.2026)
    Route::post('/ki/text-verbessern', [\App\Http\Controllers\AiTextController::class, 'improve'])->middleware('throttle:20,1')->name('ai.improve');
    // „✨ KI-Antwort“: Antwortentwurf auf eine E-Mail im Posteingang (10.12.2026)
    Route::post('/posteingang/{id}/ki-antwort', [\App\Http\Controllers\AiTextController::class, 'draftReply'])->whereNumber('id')->middleware('throttle:20,1')->name('ai.reply');
    Route::post('/email/schreiben', [InboxController::class, 'sendNew'])->middleware('throttle:30,1')->name('mail.write.send');
});

Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class, EnsureAdmin::class])->group(function () {
    Route::get('/email/einstellungen', [MailSettingsController::class, 'edit'])->name('mail.settings');
    Route::put('/email/einstellungen', [MailSettingsController::class, 'update'])->name('mail.settings.update');
    Route::post('/email/test', [MailSettingsController::class, 'test'])->middleware('throttle:10,1')->name('mail.test');
    Route::post('/email/empfang-test', [MailSettingsController::class, 'testReceive'])->middleware('throttle:10,1')->name('mail.test.receive');
    // KI-Schlüssel ohne Server-Zugang eintragen (10.12.2026)
    Route::put('/email/ki-schluessel', [\App\Http\Controllers\AiTextController::class, 'saveKey'])->name('ai.key');
    Route::post('/email/ki-test', [\App\Http\Controllers\AiTextController::class, 'test'])->middleware('throttle:6,1')->name('ai.test');
});
