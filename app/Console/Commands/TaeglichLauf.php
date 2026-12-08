<?php

namespace App\Console\Commands;

use App\Support\Audit;
use App\Support\DailyTasks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Täglicher Lauf ohne IONOS-Web-Cronjob: auto-deploy.sh ruft diesen Befehl alle 5 Minuten mit --cron auf.
 * Er arbeitet nur, wenn es nach 03:00 Uhr ist und heute noch kein erfolgreicher Lauf war.
 * Nach einem Fehler oder Abbruch wird es frühestens zwei Stunden später noch einmal versucht.
 */
class TaeglichLauf extends Command
{
    protected $signature = 'taeglich:lauf {--cron : Nur laufen, wenn heute noch nicht gelaufen (ab 03:00 Uhr)}';

    protected $description = 'Tägliche Aufgaben ausführen (Sicherung, Kontoabruf, Mieten, Erinnerungen)';

    /** Frühestens ab dieser Stunde (Ortszeit) läuft der automatische Lauf. */
    private const START_HOUR = 3;

    /** Nach einem Fehler so viele Stunden bis zum nächsten Versuch warten. */
    private const RETRY_HOURS = 2;

    public function handle(): int
    {
        if ($this->option('cron')) {
            if (app()->isDownForMaintenance() || (int) now()->format('G') < self::START_HOUR) {
                return self::SUCCESS;
            }
            $today = now()->startOfDay();
            if (DB::table('audit_logs')->where('event', 'cron.run')->where('created_at', '>=', $today)->exists()) {
                return self::SUCCESS;
            }
            // Letzter Versuch (auch ein abgebrochener, z. B. durch Zeitüberschreitung) noch keine zwei Stunden her
            $marker = storage_path('logs/taeglich-lauf.versuch');
            if (is_file($marker) && time() - (int) filemtime($marker) < self::RETRY_HOURS * 3600) {
                return self::SUCCESS;
            }
            @touch($marker);
        }

        @set_time_limit(0);

        try {
            $lines = DailyTasks::run();
        } catch (Throwable $e) {
            report($e); // landet auch im Fehlerprotokoll
            Audit::log('cron.failed', 'Tägliche Aufgaben fehlgeschlagen: '.$e->getMessage(), null, null, null, 'Cron');
            $this->error('FEHLER: '.$e->getMessage());

            return self::FAILURE;
        }

        Audit::log('cron.run', 'Tägliche Aufgaben ausgeführt: '.implode('; ', $lines), null, null, null, 'Cron');
        $this->info("OK\n".implode("\n", $lines));

        return self::SUCCESS;
    }
}
