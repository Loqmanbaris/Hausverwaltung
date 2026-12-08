<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\CronToken;
use App\Support\DailyTasks;
use Throwable;

/** Wird vom Cronjob bei IONOS aufgerufen und führt die täglichen Aufgaben aus. */
class CronController extends Controller
{
    public function run(string $token)
    {
        $expected = CronToken::get();

        if ($expected === null || ! hash_equals($expected, $token)) {
            Audit::log('cron.rejected', 'Cron-Adresse mit falschem Schlüssel aufgerufen', null, null, null, 'Cron');

            abort(404);
        }

        // Läuft schon über auto-deploy.sh (taeglich:lauf); nicht zweimal am Tag
        if (\Illuminate\Support\Facades\DB::table('audit_logs')->where('event', 'cron.run')->where('created_at', '>=', now()->startOfDay())->exists()) {
            return response("OK\nHeute schon gelaufen.", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        @set_time_limit(300);
        ignore_user_abort(true);

        try {
            $lines = DailyTasks::run();
        } catch (Throwable $e) {
            report($e); // landet auch im Fehlerprotokoll
            Audit::log('cron.failed', 'Tägliche Aufgaben fehlgeschlagen: '.$e->getMessage(), null, null, null, 'Cron');

            return response('FEHLER: '.$e->getMessage(), 500, ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        Audit::log('cron.run', 'Tägliche Aufgaben ausgeführt: '.implode('; ', $lines), null, null, null, 'Cron');

        return response("OK\n".implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
