<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Rent\Leerstand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/** Selbsttest Leerstand und Mietverlust. */
class LeerstandSelbsttest extends Command
{
    protected $signature = 'leerstand:selbsttest';

    protected $description = 'Selbsttest Leerstand und Mietverlust';

    public function handle(): int
    {
        $user = User::query()->where('role', 'admin')->orderBy('id')->first();
        $data = null;
        $error = null;
        if ($user) {
            try {
                $data = Leerstand::build($user);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }
        $sum = $data ? round(array_sum(array_map(fn ($r) => (float) $r['monthly'], $data['rows'])), 2) : 0.0;
        $checks = [
            'Ansicht vorhanden' => view()->exists('leerstand.index'),
            'Routen vorhanden' => Route::has('vacancy.index') && Route::has('vacancy.rate') && Route::has('vacancy.prices'),
            'Spalte Preis pro m²' => \Illuminate\Support\Facades\Schema::hasColumn('units', 'rent_per_sqm'),
            'Eigener Preis vor allgemeinem Satz' => Leerstand::rateFor(new \App\Models\Unit(['rent_per_sqm' => 11.5]), 9.0) === 11.5 && Leerstand::rateFor(new \App\Models\Unit(), 9.0) === 9.0,
            'Nutzungsart Selbstnutzung' => isset(\App\Support\Stammdaten::USAGE['selbst']) && in_array('selbst', Leerstand::NOT_VACANT, true),
            'Kacheln und Filter' => $data === null || (count(Leerstand::tiles($data)) === count(Leerstand::GROUPS) + 1
                && array_sum(array_map(fn ($g) => Leerstand::filter($data, $g)['vacant'], ['wohnen', 'gewerbe'])) === $data['vacant']),
            'Satz pro m² lesbar' => Leerstand::rate() >= 0,
            'Leerstand berechnen' => $user === null || ($data !== null && is_array($data['rows'])),
            'Summe stimmt' => $data === null || abs($sum - $data['monthly']) < 0.01 && abs($data['yearly'] - $data['monthly'] * 12) < 0.05,
        ];
        $this->line('Selbsttest Leerstand und Mietverlust');
        $failed = 0;
        foreach ($checks as $label => $ok) {
            $failed += $ok ? 0 : 1;
            $this->line(($ok ? '  [OK]     ' : '  [FEHLER] ').$label);
        }
        if ($error) {
            $this->line('  '.$error);
        }
        if ($failed > 0) {
            $this->error($failed.' Prüfung(en) fehlgeschlagen.');

            return self::FAILURE;
        }
        $this->info('Alle Prüfungen in Ordnung.');

        return self::SUCCESS;
    }
}
