<?php

namespace App\Support\Rechnung;

use App\Models\BankTransaction;
use App\Models\Invoice;
use App\Support\Bank\BankMatcher;
use Illuminate\Support\Collection;

/**
 * Schlägt zu einer Gutschrift auf dem Konto passende offene Rechnungen vor (und umgekehrt zu einer Rechnung passende Umsätze).
 * Punkte: Rechnungsnummer im Verwendungszweck 60, Betrag = offener Betrag 30 (= Rechnungsbetrag 20),
 * Name des Kunden im Namen oder Verwendungszweck 25. Ab 85 Punkten gilt ein Vorschlag als sicher.
 */
class ZahlungMatcher
{
    public const SURE = 85;

    public const MIN = 25;

    /**
     * Rechnungsnummer im Text? Erkennt „RE019“, „RE 19“, „RE-019“, „Rechnung 19“, „Rechnungsnr. 019“, „Rg.-Nr. 19“.
     */
    public static function mentionsNumber(string $text, string $number): bool
    {
        if (preg_match('/^([A-Z]+)(\d+)$/', strtoupper($number), $m) !== 1) {
            return false;
        }
        $digits = ltrim($m[2], '0');
        if ($digits === '') {
            return false;
        }
        $n = '0*'.preg_quote($digits, '/').'(?!\d)';
        $text = mb_strtoupper($text);

        return preg_match('/(?<![A-Z])'.preg_quote($m[1], '/').'[\s.:#\-\/]*'.$n.'/u', $text) === 1
            || preg_match('/(?<![A-Z])(RECHNUNG|RECHNUNGSNR|RECHNUNGSNUMMER|RG|RGNR|RNR|INVOICE)[\s.:#\-\/]*(NR|NO|NUMMER)?[\s.:#\-\/]*'.$n.'/u', $text) === 1;
    }

    /**
     * Reine Bewertung.
     *
     * @param  array{amount: float|string, text: string}  $tx  text = Name und Verwendungszweck
     * @param  array{number: string, name: string, open: float|string, gross: float|string}  $inv
     * @return array{score: int, reasons: string[]}
     */
    public static function score(array $tx, array $inv): array
    {
        $score = 0;
        $reasons = [];
        if (self::mentionsNumber($tx['text'], $inv['number'])) {
            $score += 60;
            $reasons[] = 'Rechnungsnummer im Verwendungszweck';
        }
        $amount = round((float) $tx['amount'], 2);
        if (abs($amount - round((float) $inv['open'], 2)) < 0.005) {
            $score += 30;
            $reasons[] = 'Betrag = offener Betrag';
        } elseif (abs($amount - round((float) $inv['gross'], 2)) < 0.005) {
            $score += 20;
            $reasons[] = 'Betrag = Rechnungsbetrag';
        }
        $hay = ' '.BankMatcher::normalize($tx['text']).' ';
        $hit = array_filter(BankMatcher::tokens($inv['name']), fn ($t) => mb_strlen($t) >= 4 && ! in_array($t, ['immobilien', 'verwaltung', 'service', 'services'], true) && str_contains($hay, ' '.$t.' '));
        if ($hit !== []) {
            $score += 25;
            $reasons[] = 'Name passt';
        }

        return ['score' => $score, 'reasons' => $reasons];
    }

    /** @return array{number: string, name: string, open: float, gross: float} */
    public static function invoiceData(Invoice $inv): array
    {
        return ['number' => (string) $inv->number, 'name' => (string) (((array) $inv->buyer)['name'] ?? ''), 'open' => $inv->openAmount(), 'gross' => (float) $inv->gross];
    }

    /** @return array{amount: float, text: string} */
    public static function txData(BankTransaction $tx): array
    {
        return ['amount' => $tx->remaining(), 'text' => trim(($tx->counterparty_name ?? '').' '.($tx->purpose ?? ''))];
    }

    /**
     * Offene Rechnungen zu einer Gutschrift, beste zuerst (nur ab MIN Punkten).
     *
     * @param  Collection<int, Invoice>  $open  offene Rechnungen (Zahlungen::openInvoices())
     * @return array<int, array{invoice: Invoice, score: int, reasons: string[], sure: bool}>
     */
    public static function forTransaction(BankTransaction $tx, Collection $open): array
    {
        $t = self::txData($tx);
        // Ganzer Betrag zählt auch, wenn schon ein Teil (z. B. eine andere Rechnung) zugeordnet ist
        $full = ['amount' => (float) $tx->amount, 'text' => $t['text']];
        $out = [];
        foreach ($open as $inv) {
            $d = self::invoiceData($inv);
            $s = self::score($t, $d);
            if ($full['amount'] !== $t['amount']) {
                $s2 = self::score($full, $d);
                $s = $s2['score'] > $s['score'] ? $s2 : $s;
            }
            if ($s['score'] >= self::MIN) {
                $out[] = ['invoice' => $inv, 'score' => $s['score'], 'reasons' => $s['reasons'], 'sure' => false];
            }
        }
        usort($out, fn ($a, $b) => [$b['score'], (string) $a['invoice']->number] <=> [$a['score'], (string) $b['invoice']->number]);
        if ($out !== [] && $out[0]['score'] >= self::SURE && (! isset($out[1]) || $out[1]['score'] < $out[0]['score'])) {
            $out[0]['sure'] = true;
        }

        return $out;
    }

    /**
     * Offene Gutschriften zu einer Rechnung, beste zuerst (nur ab MIN Punkten).
     *
     * @param  Collection<int, BankTransaction>  $txs
     * @return array<int, array{tx: BankTransaction, score: int, reasons: string[]}>
     */
    public static function forInvoice(Invoice $inv, Collection $txs): array
    {
        $d = self::invoiceData($inv);
        $out = [];
        foreach ($txs as $tx) {
            $s = self::score(self::txData($tx), $d);
            if ($s['score'] >= self::MIN) {
                $out[] = ['tx' => $tx, 'score' => $s['score'], 'reasons' => $s['reasons']];
            }
        }
        usort($out, fn ($a, $b) => [$b['score'], $b['tx']->booking_date] <=> [$a['score'], $a['tx']->booking_date]);

        return array_slice($out, 0, 5);
    }
}
