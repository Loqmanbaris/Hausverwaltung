<?php

namespace App\Console\Commands;

use App\Support\Fehlerprotokoll;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** Selbsttest Fehlerprotokoll (08.12.2026). */
class FehlerprotokollSelbsttest extends Command
{
    protected $signature = 'fehlerprotokoll:selbsttest';

    protected $description = 'Selbsttest Fehlerprotokoll';

    public function handle(): int
    {
        $table = Schema::hasTable('error_logs');
        $first = $second = null;
        $row = null;
        if ($table) {
            // Zwei gleiche Testfehler: müssen zu einem Eintrag mit Anzahl 2 zusammengefasst werden
            $make = fn () => new \RuntimeException('Selbsttest Fehlerprotokoll '.random_int(1, 9));
            $first = Fehlerprotokoll::erfassen($make());
            $second = Fehlerprotokoll::erfassen($make());
            $row = $first ? DB::table('error_logs')->where('id', $first)->first() : null;
            if ($first) {
                DB::table('error_logs')->where('id', $first)->delete();
            }
        }
        $checks = [
            'Tabelle vorhanden' => $table,
            'Ansichten vorhanden' => view()->exists('fehlerprotokoll.index') && view()->exists('fehlerprotokoll.show'),
            'Routen vorhanden' => Route::has('errors.index') && Route::has('errors.show') && Route::has('errors.resolve'),
            'Fehler wird mitgeschrieben' => $first !== null && $row !== null,
            'Gleiche Fehler zusammengefasst' => $first !== null && $first === $second && (int) ($row->count ?? 0) === 2,
            'Text zum Weitergeben' => $row !== null && str_contains(Fehlerprotokoll::alsText($row), 'Selbsttest Fehlerprotokoll') && $row->source === 'hintergrund',
            'Verständliche Beschreibung' => str_contains(Fehlerprotokoll::verstaendlich(new \ErrorException('Undefined array key "x"')), 'erwarteter Wert'),
            'Testeintrag entfernt' => ! $table || ($first !== null && ! DB::table('error_logs')->where('id', $first)->exists()),
        ];
        $this->line('Selbsttest Fehlerprotokoll');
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
