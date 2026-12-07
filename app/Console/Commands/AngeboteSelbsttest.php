<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Support\Rechnung\Wiederkehrend;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** Selbsttest Angebote, Artikelliste und wiederkehrende Rechnungen (wie bei LexOffice, 07.12.2026). */
class AngeboteSelbsttest extends Command
{
    protected $signature = 'angebote:selbsttest';

    protected $description = 'Selbsttest Angebote, Artikel und wiederkehrende Rechnungen';

    public function handle(): int
    {
        $offer = new Invoice(['type' => 'AN', 'status' => 'versendet', 'number' => 'AN001', 'due_on' => '2026-11-30']);
        $tpl = new Invoice(['type' => 'WV', 'status' => 'entwurf']);
        $checks = [
            'Tabellen' => Schema::hasTable('articles') && Schema::hasTable('recurring_invoices') && Schema::hasColumn('invoices', 'quote_id'),
            'Angebot: Bezeichnung, Stand, Ablauf' => $offer->isOffer() && $offer->kindLabel() === 'Angebot' && $offer->statusLabel() === 'Versendet'
                && $offer->offerExpired('2026-12-07') && ! $offer->offerExpired('2026-11-30') && ! $offer->isPayable() && $offer->openAmount() === 0.0,
            'Vorlage nicht bezahlbar' => $tpl->isTemplate() && ! $tpl->isPayable() && $tpl->kindLabel() === 'Vorlage',
            'Platzhalter [Monat] [Jahr] [Zeitraum]' => Wiederkehrend::fill('Miete [Monat]', '2026-12-01', 1) === 'Miete Dezember 2026'
                && Wiederkehrend::fill('[Zeitraum]', '2026-01-15', 3) === '01.01.2026 bis 31.03.2026' && Wiederkehrend::fill('Jahr [Jahr]', '2027-02-01', 12) === 'Jahr 2027'
                && Wiederkehrend::fill(null, '2026-12-01', 1) === null,
            'Nächster Termin (Monatsende beachtet)' => Wiederkehrend::nextDate('2026-01-31', 1) === '2026-02-28' && Wiederkehrend::nextDate('2026-12-01', 1) === '2027-01-01'
                && Wiederkehrend::nextDate('2026-11-15', 3) === '2027-02-15' && Wiederkehrend::nextDate('2026-02-28', 1, 31) === '2026-03-31' && Wiederkehrend::nextDate('2026-06-01', 12) === '2027-06-01',
            'Seiten' => Route::has('offers.index') && Route::has('offers.create') && Route::has('invoices.offer_to_invoice') && Route::has('invoices.offer_status')
                && Route::has('articles.index') && Route::has('recurring_invoices.index') && Route::has('recurring_invoices.edit'),
            'Ansichten' => view()->exists('invoices.offers') && view()->exists('invoices.articles') && view()->exists('invoices.recurring') && view()->exists('invoices.recurring-edit'),
        ];
        $this->line('Selbsttest Angebote, Artikel, wiederkehrende Rechnungen');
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
