<?php

namespace App\Console\Commands;

use App\Models\Lease;
use App\Models\LeaseRent;
use App\Models\Loan;
use App\Models\RecurringExpense;
use App\Support\Finance\Monatsuebersicht;
use App\Support\Finance\SollPlan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/** Selbsttest Buchhaltung → Monatsübersicht (Einnahmen und Ausgaben je Monat). */
class BuchhaltungSelbsttest extends Command
{
    protected $signature = 'buchhaltung:selbsttest';

    protected $description = 'Selbsttest Monatsübersicht der Buchhaltung';

    public function handle(): int
    {
        $r = Monatsuebersicht::aggregate([
            ['month' => 1, 'amount' => '700.00', 'rent' => 700.0],
            ['month' => 1, 'amount' => '1000.00', 'rent' => 600.0, 'invoice' => 300.0],   // Rest 100 Sonstiges
            ['month' => 1, 'amount' => '-89.90', 'receipt' => 89.90],
            ['month' => 1, 'amount' => '-1200.00', 'loan' => true],
            ['month' => 2, 'amount' => '-50.00', 'receipt' => 20.0],                       // 30 ohne Beleg
            ['month' => 2, 'amount' => '200.00', 'rent' => 500.0],                          // zu viel zugeordnet wird gekappt
            ['month' => 13, 'amount' => '999.00'],                                          // ungültig, wird übersprungen
        ]);
        $l1 = new Lease(['start_date' => '2025-01-01', 'due_day' => 3, 'vat_rate' => 0]);
        $l1->setRelation('rents', collect([
            new LeaseRent(['valid_from' => '2025-01-01', 'rent_cold' => 800, 'prepay_operating' => 150]),
            new LeaseRent(['valid_from' => '2026-07-01', 'rent_cold' => 850, 'prepay_operating' => 150]),
        ]));
        $l1->setRelation('unit', null);
        $l2 = new Lease(['start_date' => '2026-03-16', 'due_day' => 3, 'vat_rate' => 0]);
        $l2->setRelation('rents', collect([new LeaseRent(['valid_from' => '2026-03-16', 'rent_cold' => 620])]));
        $l2->setRelation('unit', null);
        $loan = new Loan(['kind' => 'annuitaet', 'principal' => 100000, 'interest_rate' => 0, 'installment' => 500, 'interval_months' => 1, 'first_payment_on' => '2026-01-15', 'status' => 'aktiv']);
        $loan->setRelation('events', collect());
        $loan->setRelation('property', null);
        $soll = SollPlan::compute([$l1, $l2], [$loan], 2026, '2026-12-08');
        $cost = new RecurringExpense(['property_id' => 1, 'amount_gross' => 600, 'frequency' => 'quarterly', 'active' => true, 'start_date' => '2026-07-01']);
        $cost->setRelation('property', null);
        $mitKosten = SollPlan::compute([$l1, $l2], [$loan], 2026, '2026-12-08', [$cost]);
        $l3 = new Lease(['start_date' => '2026-01-01', 'due_day' => 3, 'vat_rate' => 0]);
        $l3->setRelation('rents', collect([new LeaseRent(['valid_from' => '2026-01-01', 'rent_cold' => 500, 'parking' => 40, 'prepay_operating' => 100])]));
        $l3->setRelation('unit', null);
        $mitStellplatz = SollPlan::compute([$l1, $l3], [], 2026, '2026-12-08');
        $j = $r['months'][1];
        $f = $r['months'][2];
        $t = $r['total'];
        $checks = [
            'Januar Einnahmen 1.700 (Miete 1.300, Rechnung 300, Sonstiges 100)' => $j['in'] === 1700.0 && $j['in_miete'] === 1300.0 && $j['in_rechnung'] === 300.0 && $j['in_sonst'] === 100.0,
            'Januar Ausgaben 1.289,90 (Beleg 89,90, Darlehen 1.200)' => $j['out'] === 1289.9 && $j['out_beleg'] === 89.9 && $j['out_darlehen'] === 1200.0 && $j['out_sonst'] === 0.0,
            'Januar Saldo 410,10' => $j['saldo'] === 410.1,
            'Februar: Teil ohne Beleg, Zuordnung gekappt' => $f['out_beleg'] === 20.0 && $f['out_sonst'] === 30.0 && $f['in_miete'] === 200.0 && $f['in_sonst'] === 0.0,
            'Jahressumme' => $t['in'] === 1900.0 && $t['out'] === 1339.9 && $t['saldo'] === 560.1 && $t['count'] === 6.0,
            'Leere Monate' => $r['months'][12]['in'] === 0.0 && count($r['months']) === 12,
            'Soll: Miete 17.600 (Erhöhung Juli, Einzug 16.03. anteilig)' => $soll['total']['gesamt'] === 17600.0 && $soll['months'][3]['miete'] === 1120.0 && $soll['months'][7]['gesamt'] === 1620.0,
            'Soll: Bank 6.000, bleibt 11.600' => $soll['total']['bank'] === 6000.0 && $soll['total']['bleibt'] === 11600.0 && $soll['months'][1]['bank'] === 500.0,
            'Soll: Dezember 1.620 Miete, 500 Bank, 2 Verträge' => $soll['now']['gesamt'] === 1620.0 && $soll['now']['bank'] === 500.0 && $soll['objects'][0]['units'] === 2,
            'Soll: laufende Kosten 200 im Monat ab Juli, bleibt 10.400' => $mitKosten['total']['kosten'] === 1200.0 && $mitKosten['months'][6]['kosten'] === 0.0 && $mitKosten['total']['bleibt'] === 10400.0 && $mitKosten['objects'][0]['month_bleibt'] === 920.0,
            'Soll: Kaltmiete 1.350 im Dezember getrennt von Stellplatz 40 und NK 250' => $mitStellplatz['now']['kalt'] === 1350.0 && $mitStellplatz['now']['zusatz'] === 40.0 && $mitStellplatz['objects'][0]['month_kalt'] === 1350.0 && $mitStellplatz['objects'][0]['month_nk'] === 250.0 && $mitStellplatz['objects'][0]['month_miete'] === 1640.0 && $mitStellplatz['total']['kalt'] === 15900.0,
            'Seite und Ansicht' => Route::has('accounting.overview') && view()->exists('accounting.overview') && Route::has('accounting.soll') && view()->exists('accounting.soll'),
        ];
        $this->line('Selbsttest Buchhaltung (Monatsübersicht)');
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
