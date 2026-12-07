<?php

namespace App\Support\Rechnung;

use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\User;
use App\Support\Audit;
use DateTimeImmutable;
use Illuminate\Support\Facades\Schema;

/**
 * Wiederkehrende Rechnungen (wie bei LexOffice): Aus einer Vorlage legt der tägliche Lauf am Stichtag eine Rechnung an,
 * je nach Einstellung als Entwurf, festgeschrieben oder festgeschrieben und per E-Mail versendet.
 * Platzhalter in Texten: [Monat] = „Dezember 2026“, [Jahr] = „2026“, [Zeitraum] = „01.12.2026 bis 31.12.2026“.
 */
class Wiederkehrend
{
    public const MONTH_NAMES = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('recurring_invoices');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Platzhalter für den Abrechnungstag ersetzen (Zeitraum = die Monate des Rhythmus ab dem Monat des Stichtags). */
    public static function fill(?string $text, string $date, int $months): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }
        $d = new DateTimeImmutable($date);
        $from = $d->modify('first day of this month');
        $to = $from->modify('+'.max(1, $months).' months')->modify('-1 day');

        return str_replace(
            ['[Monat]', '[Jahr]', '[Zeitraum]'],
            [self::MONTH_NAMES[(int) $d->format('n')].' '.$d->format('Y'), $d->format('Y'), $from->format('d.m.Y').' bis '.$to->format('d.m.Y')],
            $text
        );
    }

    /** Nächster Stichtag: gleicher Tag im Monat nach dem Rhythmus (31. → letzter Tag, wenn der Monat kürzer ist). */
    public static function nextDate(string $date, int $months, ?int $day = null): string
    {
        $d = new DateTimeImmutable($date);
        $day ??= (int) $d->format('j');
        $first = $d->modify('first day of this month')->modify('+'.max(1, $months).' months');

        return $first->format('Y-m-').sprintf('%02d', min($day, (int) $first->format('t')));
    }

    /** Vorlage aus einer bestehenden Rechnung (oder einem Angebot) anlegen. */
    public static function templateFrom(Invoice $src, User $user): Invoice
    {
        return Fakturierung::duplicate($src->load('lines'), $user, Invoice::TYPE_TEMPLATE);
    }

    /**
     * Eine Rechnung aus der Vorlage für den Stichtag $date anlegen.
     *
     * @return array{invoice: Invoice, message: string}
     */
    public static function create(RecurringInvoice $rec, string $date, User $user): array
    {
        $tpl = $rec->template()->with('lines')->firstOrFail();
        $months = (int) $rec->interval_months;
        $inv = Fakturierung::duplicate($tpl, $user, '380', fn (?string $t) => self::fill($t, $date, $months));
        $days = (int) (Aussteller::data()['inv_due_days'] ?? 14);
        $inv->update(['issued_on' => $date, 'due_on' => date('Y-m-d', strtotime($date.' +'.max(0, $days).' days'))]);
        $msg = 'Entwurf angelegt';
        if (in_array($rec->mode, ['fest', 'senden'], true)) {
            $inv = Fakturierung::finalize($inv->refresh(), $user, $date);
            $msg = 'Rechnung '.$inv->number.' festgeschrieben';
            if ($rec->mode === 'senden') {
                $to = trim((string) (((array) $inv->buyer)['email'] ?? ''));
                if ($to === '') {
                    $msg .= ', nicht gesendet: beim Kunden fehlt die E-Mail-Adresse';
                } else {
                    $seller = (array) $inv->seller;
                    $body = "Guten Tag,\n\nanbei erhalten Sie die Rechnung ".$inv->number.' über '.number_format((float) $inv->gross, 2, ',', '.')." €.\n"
                        .'Bitte überweisen Sie den Betrag bis zum '.$inv->due_on?->format('d.m.Y').".\n\nMit freundlichen Grüßen\n".($seller['name'] ?? '');
                    $err = Fakturierung::sendMail($inv, $user, $to, 'Rechnung '.$inv->number, $body);
                    $msg .= $err === null ? ' und an '.$to.' gesendet' : ', Versand fehlgeschlagen: '.$err;
                }
            }
        }
        Audit::log('recurring.created', $inv, 'Wiederkehrende Rechnung „'.$rec->name.'“: '.$msg, null, null, null, $user);

        return ['invoice' => $inv->refresh(), 'message' => $msg];
    }

    /**
     * Täglicher Lauf: alle fälligen Vorlagen abarbeiten (höchstens 12 Nachholungen je Vorlage).
     *
     * @return string[] Meldungen
     */
    public static function runDue(?string $today = null): array
    {
        if (! self::ready()) {
            return [];
        }
        $today ??= date('Y-m-d');
        $out = [];
        foreach (RecurringInvoice::query()->where('active', true)->where('next_on', '<=', $today)->orderBy('next_on')->get() as $rec) {
            $user = User::query()->find($rec->created_by) ?? User::query()->where('role', 'admin')->orderBy('id')->first();
            if ($user === null) {
                break;
            }
            for ($i = 0; $i < 12; $i++) {
                $date = $rec->next_on->format('Y-m-d');
                if ($date > $today) {
                    break;
                }
                if ($rec->end_on !== null && $date > $rec->end_on->format('Y-m-d')) {
                    $rec->update(['active' => false, 'last_message' => 'Beendet am '.$rec->end_on->format('d.m.Y')]);
                    break;
                }
                try {
                    $r = self::create($rec, $date, $user);
                    $rec->update(['last_invoice_id' => $r['invoice']->id, 'last_on' => $date, 'last_message' => mb_substr($r['message'], 0, 300),
                        'next_on' => self::nextDate($date, (int) $rec->interval_months)]);
                    $out[] = $rec->name.': '.$r['message'];
                } catch (\Throwable $e) {
                    $rec->update(['last_message' => mb_substr('Fehler am '.date('d.m.Y', strtotime($date)).': '.$e->getMessage(), 0, 300)]);
                    $out[] = $rec->name.': Fehler – '.$e->getMessage();
                    try {
                        \App\Support\Mail\Notify::message('Wiederkehrende Rechnung: Fehler', 'Die wiederkehrende Rechnung „'.$rec->name.'“ konnte nicht angelegt werden: '.$e->getMessage()."\n\nBitte im CRM unter Rechnungen → Wiederkehrend prüfen.");
                    } catch (\Throwable) {
                    }
                    break;
                }
                $rec->refresh();
            }
        }

        return $out;
    }
}
