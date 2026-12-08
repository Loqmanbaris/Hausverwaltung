<?php

namespace App\Support\Rechnung;

use App\Models\BankTransaction;
use App\Models\Invoice;
use App\Support\Bank\BankImportException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Zahlungseingänge automatisch Rechnungen zuordnen (Wunsch Inhaber 08.12.2026).
 *
 * Nur eindeutige Treffer: Die Rechnungsnummer steht im Verwendungszweck UND der Betrag ist genau der offene Betrag
 * (bei mehreren genannten Rechnungen genau die Summe der offenen Beträge). Alles andere (Teilzahlung, nur Name,
 * nur Betrag, abweichende Summe) bleibt ein Vorschlag zum Bestätigen. Die Zahlung bekommt die Herkunft „auto“ und
 * lässt sich auf der Rechnung entfernen; dann wird dieser Umsatz nicht noch einmal automatisch zugeordnet.
 */
class AutoZuordnung
{
    /** @var array{count: int, sum: float, numbers: string[]}|null Ergebnis beim letzten Einlesen (für die Meldung) */
    public static ?array $last = null;

    public static function ready(): bool
    {
        try {
            return Zahlungen::ready() && Schema::hasColumn('bank_transactions', 'invoice_auto_off');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Reine Entscheidung.
     *
     * @param  array{amount: float|string, text: string}  $tx  amount = offener Betrag des Umsatzes
     * @param  array<int, array{id: int, number: string, open: float|string}>  $invoices  offene Rechnungen
     * @return array<int, float>|null Rechnungs-ID => Betrag, oder null wenn nicht eindeutig
     */
    public static function pick(array $tx, array $invoices): ?array
    {
        $amount = round((float) $tx['amount'], 2);
        if ($amount <= 0) {
            return null;
        }
        $hits = [];
        foreach ($invoices as $inv) {
            if ((float) $inv['open'] > 0.004 && ZahlungMatcher::mentionsNumber((string) $tx['text'], (string) $inv['number'])) {
                $hits[(int) $inv['id']] = round((float) $inv['open'], 2);
            }
        }
        if ($hits === []) {
            return null;
        }

        return abs(array_sum($hits) - $amount) < 0.005 ? $hits : null;
    }

    /**
     * Offene Gutschriften durchgehen und eindeutige Treffer zuordnen.
     *
     * @param  int[]|null  $txIds  nur diese Umsätze (z. B. ein Kontoauszug), sonst alle offenen
     * @return array{count: int, sum: float, numbers: string[]}
     */
    public static function run(?array $txIds = null): array
    {
        $out = ['count' => 0, 'sum' => 0.0, 'numbers' => []];
        if (! self::ready() || ($txIds !== null && $txIds === [])) {
            return $out;
        }
        $open = Zahlungen::openInvoices();
        if ($open->isEmpty()) {
            return $out;
        }
        $txs = BankTransaction::query()->where('status', 'offen')->where('amount', '>', 0)->where('invoice_auto_off', false)
            ->when($txIds !== null, fn ($q) => $q->whereIn('id', $txIds))
            ->orderBy('booking_date')->orderBy('id')->get();

        foreach ($txs as $tx) {
            $candidates = self::candidatesFor($tx, $open);
            $alloc = self::pick(['amount' => $tx->remaining(), 'text' => trim(($tx->counterparty_name ?? '').' '.($tx->purpose ?? ''))], $candidates);
            if ($alloc === null) {
                continue;
            }
            try {
                $r = Zahlungen::assignFromBank($tx, array_map(fn ($a) => number_format($a, 2, '.', ''), $alloc), null, 'auto');
            } catch (BankImportException) {
                continue;
            }
            $out['count']++;
            $out['sum'] += $r['sum'];
            array_push($out['numbers'], ...$r['numbers']);
            // Bezahlte Rechnungen fallen heraus, damit kein zweiter Umsatz dieselbe Rechnung trifft
            $open = Zahlungen::openInvoices();
            if ($open->isEmpty()) {
                break;
            }
        }
        $out['sum'] = round($out['sum'], 2);

        return $out;
    }

    /** Wie viele offene Gutschriften würden jetzt automatisch zugeordnet? (Hinweis mit Knopf auf „Umsätze“) */
    public static function pending(): int
    {
        try {
            if (! self::ready()) {
                return 0;
            }
            $open = Zahlungen::openInvoices();
            if ($open->isEmpty()) {
                return 0;
            }
            $n = 0;
            foreach (BankTransaction::query()->where('status', 'offen')->where('amount', '>', 0)->where('invoice_auto_off', false)->get() as $tx) {
                $n += self::pick(['amount' => $tx->remaining(), 'text' => trim(($tx->counterparty_name ?? '').' '.($tx->purpose ?? ''))], self::candidatesFor($tx, $open)) !== null ? 1 : 0;
            }

            return $n;
        } catch (Throwable) {
            return 0;
        }
    }

    /** Nach dem Einlesen eines Kontoauszugs (CSV oder Kontoabruf). Ein Fehler darf das Einlesen nicht stören. */
    public static function afterImport(int $importId): array
    {
        try {
            return self::run(BankTransaction::query()->where('bank_import_id', $importId)->pluck('id')->all());
        } catch (Throwable $e) {
            report($e);

            return ['count' => 0, 'sum' => 0.0, 'numbers' => []];
        }
    }

    /** Kurze Meldung für Hinweise und Protokoll. */
    public static function message(array $r): string
    {
        if ($r['count'] === 0) {
            return '';
        }

        return $r['count'].' Zahlung'.($r['count'] === 1 ? '' : 'en').' automatisch '.(count($r['numbers']) === 1 ? 'der Rechnung ' : 'den Rechnungen ')
            .implode(', ', $r['numbers']).' zugeordnet.';
    }

    /**
     * Rechnungen, die zum Umsatz gehören dürfen: gleicher Eigentümer (wenn an der Rechnung hinterlegt).
     *
     * @param  Collection<int, Invoice>  $open
     * @return array<int, array{id: int, number: string, open: float}>
     */
    private static function candidatesFor(BankTransaction $tx, Collection $open): array
    {
        $out = [];
        foreach ($open as $inv) {
            if ($inv->owner_id !== null && (int) $inv->owner_id !== (int) $tx->owner_id) {
                continue;
            }
            $out[] = ['id' => (int) $inv->id, 'number' => (string) $inv->number, 'open' => $inv->openAmount()];
        }

        return $out;
    }
}
