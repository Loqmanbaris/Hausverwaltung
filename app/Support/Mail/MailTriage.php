<?php

namespace App\Support\Mail;

use App\Models\ReceivedEmail;
use Illuminate\Database\Eloquent\Builder;

/**
 * „Sortiert“ wie im Telemaster-Portal (Wunsch Inhaber 03.12.2026), ohne KI – nur Filter, nichts wird verschoben:
 * - Dringend: Mahnung, Frist, Kündigung, Beschwerde, Mängel, Wasserschaden, Heizung aus …
 * - Prüfen und ablegen: Rechnung, Bescheid, Vertrag, Abrechnung … mit Anhang
 * - Später lesen: Newsletter, Werbung, automatische Absender (noreply …)
 * - Diese Woche: alles andere
 * - Warte auf Antwort: keine Regel am Text – wir haben geantwortet (replied_at)
 * Von Hand gewählt (triage_manual) bleibt die Gruppe.
 */
final class MailTriage
{
    public const GROUPS = [
        'dringend' => ['Dringend', '#b42318'],
        'woche' => ['Diese Woche', '#8a6105'],
        'wartet' => ['Warte auf Antwort', '#1d5bbf'],
        'spaeter' => ['Später lesen', '#5b6770'],
        'pruefen' => ['Prüfen und ablegen', '#1f7a43'],
    ];

    private const URGENT = '/\b(mahnung|zahlungserinnerung|letzte erinnerung|inkasso|frist|fristablauf|dringend|eilig|sofort|umgehend|notfall|kündigung|kuendigung|gekündigt|beschwerde|reklamation|mangel|mängel|maengel|mietminderung|widerspruch|einspruch|vollstreckung|sperrung|gesperrt|wasserschaden|rohrbruch|heizung (fällt|ist) aus|kein warmwasser|schimmel|urgent|asap)/iu';

    private const FILE = '/\b(rechnung|gutschrift|beleg|quittung|bestätigung|bestaetigung|auftragsbestätigung|lieferschein|vertrag|vertragsunterlagen|abrechnung|nebenkosten|betriebskosten|kontoauszug|police|bescheid|grundsteuer|angebot|kostenvoranschlag)/iu';

    private const LATER_SENDER = '/^(no-?reply|do-?not-?reply|donotreply|newsletter|news|marketing|mailer|mailing|notification|notifications|noreply-\w+|info-?mail|promo|aktion|service-?mail)@|@(news|newsletter|mail|email|e-mail|mailing|info|marketing)\./iu';

    private const LATER_TEXT = '/\b(newsletter|webinar|rabatt|gutschein|angebot der woche|sale|black friday|cyber monday|jetzt entdecken|abmelden|unsubscribe|ihre meinung|umfrage|einladung zum|neuigkeiten)/iu';

    public static function classify(ReceivedEmail $m): string
    {
        $text = ' '.$m->subject.' '.mb_substr((string) $m->body, 0, 600).' ';
        $files = collect($m->attachments ?? [])->filter(fn ($a) => empty($a['inline']))->pluck('name')->implode(' ');
        $automated = (bool) preg_match(self::LATER_SENDER, (string) $m->from_address);

        if (preg_match(self::URGENT, $text) && ! ($automated && preg_match(self::LATER_TEXT, $text))) {
            return 'dringend';
        }
        if ($files !== '' && preg_match(self::FILE, $text.' '.$files)) {
            return 'pruefen';
        }
        if ($automated || preg_match(self::LATER_TEXT, $text)) {
            return preg_match(self::FILE, $text) ? 'pruefen' : 'spaeter';
        }

        return 'woche';
    }

    /** Filter einer Gruppe; wer auf Antwort wartet, steht nur dort. */
    public static function scope(Builder $query, string $group): Builder
    {
        if ($group === 'wartet') {
            return $query->whereNotNull('received_emails.replied_at');
        }

        return $query->whereNull('received_emails.replied_at')
            ->where(fn ($w) => $group === 'woche' ? $w->where('received_emails.triage', 'woche')->orWhereNull('received_emails.triage') : $w->where('received_emails.triage', $group));
    }

    /** @return array<string, int> Anzahl je Gruppe in einer Abfrage */
    public static function counts(Builder $base): array
    {
        $out = array_fill_keys(array_keys(self::GROUPS), 0);
        $rows = $base->toBase()->reorder()
            ->selectRaw("case when received_emails.replied_at is not null then 'wartet' else coalesce(received_emails.triage, 'woche') end as g, count(*) as n")
            ->groupBy('g')->get();
        foreach ($rows as $r) {
            if (isset($out[$r->g])) {
                $out[$r->g] += (int) $r->n;
            }
        }

        return $out;
    }
}
