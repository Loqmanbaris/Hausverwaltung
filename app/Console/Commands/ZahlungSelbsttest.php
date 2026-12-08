<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Support\Rechnung\ZahlungMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** Selbsttest Zahlungen zu Rechnungen (Kontoumsatz ↔ Rechnung wie bei LexOffice). */
class ZahlungSelbsttest extends Command
{
    protected $signature = 'zahlung:selbsttest';

    protected $description = 'Selbsttest Zahlungen zu Rechnungen';

    /** Rechnungsnummer + genauer Betrag = automatisch; Teilzahlung, fehlende Nummer oder falsche Summe = nur Vorschlag. */
    private static function autoOk(): bool
    {
        $A = \App\Support\Rechnung\AutoZuordnung::class;
        $inv = [['id' => 19, 'number' => 'RE019', 'open' => 3317.0], ['id' => 20, 'number' => 'RE020', 'open' => 1200.0], ['id' => 21, 'number' => 'RE021', 'open' => 450.5]];

        return $A::pick(['amount' => 3317.0, 'text' => 'UAB HEADEX Rechnung RE019'], $inv) === [19 => 3317.0]
            && $A::pick(['amount' => 1650.5, 'text' => 'Headex RE020 und RE021'], $inv) === [20 => 1200.0, 21 => 450.5]
            && $A::pick(['amount' => 1000.0, 'text' => 'Headex RE019 Anzahlung'], $inv) === null
            && $A::pick(['amount' => 3317.0, 'text' => 'UAB Headex Juli'], $inv) === null
            && $A::pick(['amount' => 1200.0, 'text' => 'RE020 RE021'], $inv) === null
            && $A::pick(['amount' => -3317.0, 'text' => 'RE019'], $inv) === null
            && \App\Models\InvoicePayment::SOURCES['auto'] !== ''
            && Schema::hasColumn('bank_transactions', 'invoice_auto_off') && Route::has('bank.invoices.auto') && view()->exists('bank.auto-invoices');
    }

    public function handle(): int
    {
        $inv = ['number' => 'RE019', 'name' => 'UAB Headex', 'open' => 3317.0, 'gross' => 3317.0];
        $full = ZahlungMatcher::score(['amount' => '3317.00', 'text' => 'UAB HEADEX Rechnung RE019 Juli'], $inv);
        $numOnly = ZahlungMatcher::score(['amount' => '1000.00', 'text' => 'Max Muster Rg.-Nr. 19 Anzahlung'], $inv);
        $nothing = ZahlungMatcher::score(['amount' => '12.50', 'text' => 'Stadtwerke Abschlag'], $inv);
        $part = ZahlungMatcher::score(['amount' => '1317.00', 'text' => 'Headex Restzahlung'], ['open' => 1317.0] + $inv);

        $draft = new Invoice(['type' => '380', 'status' => 'entwurf', 'gross' => '100.00']);
        $credit = new Invoice(['type' => '381', 'status' => 'festgeschrieben', 'number' => 'GS001', 'gross' => '100.00']);
        $openInv = new Invoice(['type' => '380', 'status' => 'versendet', 'number' => 'RE020', 'gross' => '100.00', 'due_on' => '2026-11-01']);
        $openInv->setRelation('payments', collect());
        $partInv = new Invoice(['type' => '380', 'status' => 'festgeschrieben', 'number' => 'RE021', 'gross' => '100.00', 'due_on' => '2026-11-01']);
        $partInv->setRelation('payments', collect([new \App\Models\InvoicePayment(['amount' => '40.00'])]));
        $paidInv = new Invoice(['type' => '380', 'status' => 'festgeschrieben', 'number' => 'RE022', 'gross' => '100.00']);
        $paidInv->setRelation('payments', collect([new \App\Models\InvoicePayment(['amount' => '60.00']), new \App\Models\InvoicePayment(['amount' => '40.00'])]));

        $checks = [
            'Tabelle Zahlungen' => Schema::hasTable('invoice_payments'),
            'Rechnungsnummer erkennen' => ZahlungMatcher::mentionsNumber('Rechnung RE 019', 'RE019') && ZahlungMatcher::mentionsNumber('re-19 Juli', 'RE019')
                && ZahlungMatcher::mentionsNumber('RECHNUNGSNR. 019', 'RE019') && ! ZahlungMatcher::mentionsNumber('RE0190', 'RE019') && ! ZahlungMatcher::mentionsNumber('PRE19', 'RE019')
                && ! ZahlungMatcher::mentionsNumber('RE119', 'RE019'),
            'Vorschlag sicher bei Nummer, Betrag und Name' => $full['score'] >= ZahlungMatcher::SURE,
            'Vorschlag bei Nummer allein, nicht sicher' => $numOnly['score'] >= ZahlungMatcher::MIN && $numOnly['score'] < ZahlungMatcher::SURE,
            'Kein Vorschlag bei fremdem Umsatz' => $nothing['score'] < ZahlungMatcher::MIN,
            'Restzahlung: offener Betrag zählt' => in_array('Betrag = offener Betrag', $part['reasons'], true) && in_array('Name passt', $part['reasons'], true),
            'Zahlstatus' => $draft->payState() === 'entwurf' && $credit->payState() === 'gutschrift' && $openInv->payState('2026-12-03') === 'ueberfaellig'
                && $openInv->payState('2026-10-01') === 'offen' && $partInv->payState() === 'teilbezahlt' && abs($partInv->openAmount() - 60.0) < 0.001
                && $paidInv->payState() === 'bezahlt' && $paidInv->openAmount() === 0.0 && $credit->openAmount() === 0.0,
            'Alle Umsätze (Liste und Zuordnung)' => Route::has('bank.list') && view()->exists('bank.list') && view()->exists('bank.credit-body') && view()->exists('bank.debit-body')
                && \App\Support\Bank\Ruecksprung::target(\Illuminate\Http\Request::create('/', 'POST', ['zurueck' => 'https://fremd.example/x'])) === null,
            'Zeitraum Jahr, Quartal, Monat' => \App\Http\Controllers\BankController::period('2026') === ['2026-01-01', '2026-12-31', '2026']
                && \App\Http\Controllers\BankController::period('2026-Q1') === ['2026-01-01', '2026-03-31', '2026-Q1']
                && \App\Http\Controllers\BankController::period('2024-02') === ['2024-02-01', '2024-02-29', '2024-02']
                && \App\Http\Controllers\BankController::period('x') === [null, null, ''],
            'Automatisch zuordnen nur bei eindeutigem Treffer' => self::autoOk(),
            'Seiten' => Route::has('bank.invoices.assign') && Route::has('invoices.payments.store') && Route::has('invoices.payments.destroy'),
            'Kopieren und Zahlungserinnerung' => Route::has('invoices.duplicate') && method_exists(\App\Support\Rechnung\Fakturierung::class, 'duplicate')
                && str_contains((string) file_get_contents(resource_path('views/invoices/show.blade.php')), 'Zahlungserinnerung'),
            'Ansichten' => view()->exists('bank.invoice-assign') && view()->exists('invoices.index') && view()->exists('invoices.show'),
        ];
        $this->line('Selbsttest Zahlungen zu Rechnungen');
        $failed = 0;
        foreach ($checks as $label => $ok) {
            $failed += $ok ? 0 : 1;
            $this->line(($ok ? '  [OK]     ' : '  [FEHLER] ').$label);
        }
        if ($failed > 0) {
            $this->error($failed.' Prüfung(en) fehlgeschlagen.');

            return self::FAILURE;
        }
        $this->info('Alle Prüfungen in Ordnung.');

        return self::SUCCESS;
    }
}
