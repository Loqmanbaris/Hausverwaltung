<?php

namespace App\Console\Commands;

use App\Support\Finance\Monatsuebersicht;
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
            'Seite und Ansicht' => Route::has('accounting.overview') && view()->exists('accounting.overview'),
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
