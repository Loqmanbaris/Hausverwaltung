<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\RecurringInvoiceController;
use App\Http\Controllers\InvoiceCustomerController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

Route::pattern('invoice', '[0-9]+');
Route::pattern('customer', '[0-9]+');
Route::pattern('payment', '[0-9]+');
Route::pattern('tx', '[0-9]+');
Route::pattern('article', '[0-9]+');
Route::pattern('recurring', '[0-9]+');

// Rechnungen schreiben (Paket 45), nur Administratoren
Route::middleware([SecurityHeaders::class, 'auth', EnsureTwoFactor::class, EnsureAdmin::class])->group(function () {
    Route::get('/rechnungen', [InvoiceController::class, 'index'])->name('invoices.index');
    // Kunden für Rechnungen (z. B. Mieter von Monteurwohnungen)
    Route::get('/rechnungen/kunden', [InvoiceCustomerController::class, 'index'])->name('invoices.customers.index');
    Route::get('/rechnungen/kunden/neu', [InvoiceCustomerController::class, 'create'])->name('invoices.customers.create');
    Route::post('/rechnungen/kunden', [InvoiceCustomerController::class, 'store'])->name('invoices.customers.store');
    Route::get('/rechnungen/kunden/{customer}', [InvoiceCustomerController::class, 'edit'])->name('invoices.customers.edit');
    Route::put('/rechnungen/kunden/{customer}', [InvoiceCustomerController::class, 'update'])->name('invoices.customers.update');
    Route::delete('/rechnungen/kunden/{customer}', [InvoiceCustomerController::class, 'destroy'])->name('invoices.customers.destroy');
    Route::get('/rechnungen/neu', [InvoiceController::class, 'create'])->name('invoices.create');
    // Angebote, Artikel, wiederkehrende Rechnungen (Wunsch Inhaber 07.12.2026, wie bei LexOffice)
    Route::get('/rechnungen/angebote', [InvoiceController::class, 'offers'])->name('offers.index');
    Route::get('/rechnungen/angebote/neu', [InvoiceController::class, 'createOffer'])->name('offers.create');
    Route::post('/rechnungen/{invoice}/angebot-stand', [InvoiceController::class, 'offerStatus'])->name('invoices.offer_status');
    Route::post('/rechnungen/{invoice}/in-rechnung', [InvoiceController::class, 'offerToInvoice'])->name('invoices.offer_to_invoice');
    Route::get('/rechnungen/artikel', [ArticleController::class, 'index'])->name('articles.index');
    Route::post('/rechnungen/artikel', [ArticleController::class, 'store'])->name('articles.store');
    Route::put('/rechnungen/artikel/{article}', [ArticleController::class, 'update'])->name('articles.update');
    Route::delete('/rechnungen/artikel/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
    Route::get('/rechnungen/wiederkehrend', [RecurringInvoiceController::class, 'index'])->name('recurring_invoices.index');
    Route::post('/rechnungen/wiederkehrend/neu', [RecurringInvoiceController::class, 'create'])->name('recurring_invoices.create');
    Route::get('/rechnungen/wiederkehrend/{recurring}', [RecurringInvoiceController::class, 'edit'])->name('recurring_invoices.edit');
    Route::put('/rechnungen/wiederkehrend/{recurring}', [RecurringInvoiceController::class, 'update'])->name('recurring_invoices.update');
    Route::post('/rechnungen/wiederkehrend/{recurring}/jetzt', [RecurringInvoiceController::class, 'runNow'])->name('recurring_invoices.run');
    Route::delete('/rechnungen/wiederkehrend/{recurring}', [RecurringInvoiceController::class, 'destroy'])->name('recurring_invoices.destroy');
    Route::post('/rechnungen', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/rechnungen/daten', [InvoiceController::class, 'settings'])->name('invoices.settings');
    Route::put('/rechnungen/daten', [InvoiceController::class, 'saveSettings'])->name('invoices.settings.save');
    Route::get('/rechnungen/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/rechnungen/{invoice}/bearbeiten', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/rechnungen/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::delete('/rechnungen/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::post('/rechnungen/{invoice}/festschreiben', [InvoiceController::class, 'finalize'])->name('invoices.finalize');
    Route::post('/rechnungen/{invoice}/gutschrift', [InvoiceController::class, 'credit'])->name('invoices.credit');
    Route::post('/rechnungen/{invoice}/kopie', [InvoiceController::class, 'duplicate'])->name('invoices.duplicate');
    Route::post('/rechnungen/{invoice}/bezahlt', [InvoiceController::class, 'paid'])->name('invoices.paid');
    // Zahlungen zu Rechnungen (Zuordnung wie bei LexOffice)
    Route::post('/rechnungen/{invoice}/zahlungen', [InvoicePaymentController::class, 'store'])->name('invoices.payments.store');
    Route::delete('/rechnungen/{invoice}/zahlungen/{payment}', [InvoicePaymentController::class, 'destroy'])->name('invoices.payments.destroy');
    Route::post('/kontoauszuege/umsaetze/{tx}/rechnungen', [InvoicePaymentController::class, 'assign'])->name('bank.invoices.assign');
    // Eindeutige Treffer (Rechnungsnummer und Betrag) sofort zuordnen; sonst passiert das beim Einlesen und im täglichen Lauf
    Route::post('/kontoauszuege/rechnungen-automatisch', [InvoicePaymentController::class, 'auto'])->name('bank.invoices.auto');
    Route::post('/rechnungen/{invoice}/versendet', [InvoiceController::class, 'sent'])->name('invoices.sent');
    Route::post('/rechnungen/{invoice}/mail', [InvoiceController::class, 'mail'])->middleware('throttle:30,1')->name('invoices.mail');
    Route::get('/rechnungen/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/rechnungen/{invoice}/xml', [InvoiceController::class, 'xml'])->name('invoices.xml');
    Route::get('/rechnungen/{invoice}/ansicht', [InvoiceController::class, 'view'])->name('invoices.view');
});
