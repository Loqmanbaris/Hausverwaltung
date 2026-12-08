<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fehlerprotokoll (Wunsch Inhaber 08.12.2026).
 *
 * Schreibt Fehler in die Tabelle error_logs, damit sie unter System → Fehlerprotokoll nachgesehen und behoben werden können.
 * Gleiche Fehler (gleiche Art, Stelle und Meldung) werden zu einem Eintrag zusammengefasst und gezählt.
 * Tritt ein als erledigt markierter Fehler wieder auf, ist er wieder offen.
 * Darf selbst nie einen Fehler auslösen: alles ist abgefangen.
 */
class Fehlerprotokoll
{
    /** Diese Angaben in der Adresse werden nie gespeichert. */
    private const HIDDEN_QUERY = ['token', 'password', 'passwort', 'code', 'secret', 'key', 'signature', 'sig'];

    /** Erledigte Einträge, die so lange nicht mehr aufgetreten sind, löscht der tägliche Lauf. */
    public const KEEP_DAYS = 180;

    private static bool $busy = false;

    private static ?bool $tableExists = null;

    /** Fehler mitschreiben. Liefert die Nummer des Eintrags oder null. */
    public static function erfassen(Throwable $e): ?int
    {
        if (self::$busy) {
            return null;
        }
        self::$busy = true;
        try {
            if (self::$tableExists === null) {
                self::$tableExists = Schema::hasTable('error_logs');
            }
            if (! self::$tableExists) {
                return null;
            }

            $file = self::shortPath($e->getFile());
            $message = Str::limit(self::clean($e->getMessage()), 4000, '…');
            $fingerprint = sha1($e::class.'|'.$file.'|'.$e->getLine().'|'.preg_replace('/\d+/', '#', Str::limit($message, 300, '')));
            $now = now();
            $context = self::context();

            $row = DB::table('error_logs')->where('fingerprint', $fingerprint)->orderByDesc('id')->first();
            if ($row !== null) {
                DB::table('error_logs')->where('id', $row->id)->update(array_merge($context, [
                    'count' => (int) $row->count + 1,
                    'last_seen_at' => $now,
                    'message' => $message,
                    'trace' => self::trace($e),
                    'status' => 'offen',
                    'resolved_at' => null,
                    'resolved_by' => null,
                ]));

                return (int) $row->id;
            }

            return (int) DB::table('error_logs')->insertGetId(array_merge($context, [
                'fingerprint' => $fingerprint,
                'status' => 'offen',
                'count' => 1,
                'summary' => Str::limit(self::verstaendlich($e), 290, '…'),
                'class' => Str::limit($e::class, 250, ''),
                'message' => $message,
                'file' => Str::limit($file, 250, ''),
                'line' => $e->getLine(),
                'trace' => self::trace($e),
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]));
        } catch (Throwable) {
            // Datenbank nicht erreichbar o. ä.: dann steht der Fehler nur in der Server-Logdatei.
            return null;
        } finally {
            self::$busy = false;
        }
    }

    /** Verständliche Beschreibung für Menschen ohne Technikwissen. */
    public static function verstaendlich(Throwable $e): string
    {
        $msg = $e->getMessage();
        $class = $e::class;

        if ($e instanceof \Illuminate\Database\QueryException || $e instanceof \PDOException) {
            if (preg_match('/SQLSTATE\[HY000\] \[(2002|2006|1045)\]|server has gone away|Connection refused/i', $msg)) {
                return 'Die Datenbank war nicht erreichbar. Meist ein kurzer Aussetzer beim Anbieter.';
            }
            if (preg_match("/Base table or view not found|Unknown column|doesn't exist/i", $msg)) {
                return 'In der Datenbank fehlt eine Tabelle oder Spalte. Wahrscheinlich wurde ein Update nicht vollständig eingespielt.';
            }
            if (preg_match('/Duplicate entry|Integrity constraint/i', $msg)) {
                return 'Ein Eintrag konnte nicht gespeichert werden, weil er so schon vorhanden ist oder noch mit anderen Daten verbunden ist.';
            }
            if (preg_match('/Data too long|Incorrect .* value|Out of range/i', $msg)) {
                return 'Eine Eingabe passte nicht in die Datenbank (zu lang oder falsches Format).';
            }

            return 'Beim Lesen oder Speichern in der Datenbank ist etwas schiefgelaufen.';
        }
        if (preg_match('/Allowed memory size/i', $msg)) {
            return 'Dem Server ging der Arbeitsspeicher aus (zu viele Daten auf einmal).';
        }
        if (preg_match('/Maximum execution time/i', $msg)) {
            return 'Die Seite hat zu lange gebraucht und wurde vom Server abgebrochen.';
        }
        if (str_contains($class, 'Mailer') || str_contains($class, 'Transport')) {
            return 'Eine E-Mail konnte nicht gesendet werden (Postfach oder Mailserver).';
        }
        if ($e instanceof \Illuminate\Http\Client\ConnectionException || str_contains($class, 'Guzzle') || preg_match('/cURL error|Could not resolve host|timed out/i', $msg)) {
            return 'Ein anderer Dienst im Internet (z. B. Bank, OneDrive, Mail) war nicht erreichbar.';
        }
        if (preg_match('/failed to open stream|No such file|Permission denied|Unable to (create|write)/i', $msg)) {
            return 'Eine Datei fehlte auf dem Server oder durfte nicht geschrieben werden.';
        }
        if ($e instanceof \Illuminate\View\ViewException || str_contains($e->getFile(), 'storage/framework/views')) {
            return 'Eine Seite konnte nicht vollständig angezeigt werden (Fehler in der Seitenvorlage).';
        }
        if (preg_match('/Undefined (array key|variable|property|index|offset)|on null|of type null/i', $msg)) {
            return 'Im Programm fehlte ein erwarteter Wert (z. B. ein leeres Feld oder ein gelöschter Datensatz).';
        }
        if ($e instanceof \TypeError || $e instanceof \ArgumentCountError || preg_match('/Call to undefined|Class .* not found/i', $msg)) {
            return 'Programmfehler: Ein Teil des Programms wurde falsch aufgerufen.';
        }
        if (preg_match('/Division by zero/i', $msg) || $e instanceof \DivisionByZeroError) {
            return 'Rechenfehler: Es wurde durch null geteilt (z. B. Fläche oder Anteil ist 0).';
        }

        return 'Unerwarteter Fehler im Programm.';
    }

    /** Alle Angaben als Text zum Weitergeben an den, der den Fehler beheben soll. */
    public static function alsText(object $row): string
    {
        $tz = 'Europe/Berlin';
        $fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone($tz)->format('d.m.Y H:i:s') : '–';
        $lines = [
            'Fehlerprotokoll Nr. '.$row->id.' – Baris Hausverwaltung',
            'Was: '.$row->summary,
            'Zuerst: '.$fmt($row->first_seen_at).' | Zuletzt: '.$fmt($row->last_seen_at).' | Anzahl: '.$row->count,
            'Wo: '.($row->source === 'hintergrund' ? 'Hintergrund ('.($row->url ?: 'Befehl').')' : trim(($row->method ?? '').' '.($row->url ?? '–'))).($row->route ? ' [Route '.$row->route.']' : ''),
            'Benutzer: '.($row->user_label ?: '–'),
            '',
            'Fehlerart: '.$row->class,
            'Meldung: '.$row->message,
            'Stelle: '.$row->file.':'.$row->line,
            '',
            'Ablauf (Stack):',
            (string) $row->trace,
        ];

        return implode("\n", $lines);
    }

    /** Alte erledigte Einträge löschen (täglicher Lauf). Liefert die Anzahl. */
    public static function aufraeumen(): int
    {
        if (! Schema::hasTable('error_logs')) {
            return 0;
        }

        return DB::table('error_logs')->where('status', 'erledigt')->where('last_seen_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    public static function offeneAnzahl(): int
    {
        try {
            return Schema::hasTable('error_logs') ? DB::table('error_logs')->where('status', 'offen')->count() : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /** @return array<string, mixed> */
    private static function context(): array
    {
        $console = app()->runningInConsole();
        $user = null;
        try {
            $user = $console ? null : auth()->user();
        } catch (Throwable) {
        }
        if ($console) {
            $argv = array_slice((array) ($_SERVER['argv'] ?? []), 1);

            return [
                'source' => 'hintergrund',
                'method' => null,
                'url' => Str::limit('artisan '.implode(' ', $argv), 990, ''),
                'route' => null,
                'user_id' => null,
                'user_label' => 'System',
                'ip_address' => null,
                'user_agent' => null,
            ];
        }
        $request = request();
        $query = $request->query();
        foreach ($query as $k => $v) {
            if (in_array(strtolower((string) $k), self::HIDDEN_QUERY, true)) {
                $query[$k] = 'verborgen';
            }
        }
        $url = '/'.ltrim($request->path(), '/');
        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }
        // Aufruf über die Cron-Adresse gilt als Hintergrund
        $cron = $request->routeIs('cron.*') || str_starts_with($request->path(), 'cron');

        return [
            'source' => $cron ? 'hintergrund' : 'seite',
            'method' => $request->method(),
            'url' => Str::limit($cron ? '/'.explode('/', $request->path())[0] : $url, 990, ''),
            'route' => Str::limit((string) $request->route()?->getName(), 115, '') ?: null,
            'user_id' => $user?->id,
            'user_label' => $user ? Str::limit((string) $user->name, 250, '') : 'nicht angemeldet',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ];
    }

    /** Ablauf: nur eigene Programmteile ausführlich, insgesamt höchstens 40 Zeilen. */
    private static function trace(Throwable $e): string
    {
        $out = [];
        foreach ($e->getTrace() as $i => $f) {
            if (count($out) >= 40) {
                break;
            }
            $file = isset($f['file']) ? self::shortPath($f['file']) : '[intern]';
            if (str_starts_with($file, 'vendor/') && $i > 3) {
                continue;
            }
            $out[] = '#'.$i.' '.$file.(isset($f['line']) ? ':'.$f['line'] : '').' '.($f['class'] ?? '').($f['type'] ?? '').($f['function'] ?? '').'()';
        }
        $prev = $e->getPrevious();
        if ($prev !== null) {
            $out[] = 'Ursprung: '.$prev::class.': '.Str::limit(self::clean($prev->getMessage()), 500).' ('.self::shortPath($prev->getFile()).':'.$prev->getLine().')';
        }

        return Str::limit(implode("\n", $out), 12000, '…');
    }

    private static function shortPath(string $file): string
    {
        $base = rtrim(base_path(), '/').'/';

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : $file;
    }

    /** Pfade kürzen, Passwörter in Verbindungsangaben ausblenden. */
    private static function clean(string $message): string
    {
        $message = str_replace(rtrim(base_path(), '/').'/', '', $message);

        return (string) preg_replace('/(password|passwort|pwd)\s*[=:]\s*\S+/i', '$1=[verborgen]', $message);
    }
}
