<?php

namespace App\Support\Finance;

use App\Models\BankTransaction;
use App\Support\Kostenarten;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buchhaltung: Einnahmen und Ausgaben je Monat aus den Kontoumsätzen (wie die Übersicht bei LexOffice, Wunsch Inhaber 07.12.2026).
 * Gezählt wird nach Buchungstag auf dem Konto (Zufluss/Abfluss). Einnahmen sind aufgeteilt in Mieten, Rechnungen und Sonstiges,
 * Ausgaben in „mit Beleg“, Darlehen und ohne Zuordnung. Ausgaben mit Beleg zusätzlich nach Kostenart.
 */
class Monatsuebersicht
{
    public const MONTHS = [1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

    /**
     * Reine Rechnung ohne Datenbank.
     *
     * @param  array<int, array{month: int, amount: float|string, rent?: float, invoice?: float, receipt?: float, loan?: bool}>  $rows
     * @return array{months: array<int, array<string, float>>, total: array<string, float>}
     */
    public static function aggregate(array $rows): array
    {
        $empty = ['in' => 0.0, 'out' => 0.0, 'saldo' => 0.0, 'in_miete' => 0.0, 'in_rechnung' => 0.0, 'in_sonst' => 0.0,
            'out_beleg' => 0.0, 'out_darlehen' => 0.0, 'out_sonst' => 0.0, 'count' => 0.0];
        $months = [];
        foreach (array_keys(self::MONTHS) as $m) {
            $months[$m] = $empty;
        }
        foreach ($rows as $r) {
            $m = (int) $r['month'];
            if (! isset($months[$m])) {
                continue;
            }
            $amt = round((float) $r['amount'], 2);
            $row = &$months[$m];
            $row['count']++;
            if ($amt > 0) {
                $rent = min($amt, max(0.0, (float) ($r['rent'] ?? 0)));
                $inv = min($amt - $rent, max(0.0, (float) ($r['invoice'] ?? 0)));
                $row['in'] += $amt;
                $row['in_miete'] += $rent;
                $row['in_rechnung'] += $inv;
                $row['in_sonst'] += $amt - $rent - $inv;
            } elseif ($amt < 0) {
                $abs = -$amt;
                $row['out'] += $abs;
                if (! empty($r['loan'])) {
                    $row['out_darlehen'] += $abs;
                } else {
                    $rec = min($abs, max(0.0, (float) ($r['receipt'] ?? 0)));
                    $row['out_beleg'] += $rec;
                    $row['out_sonst'] += $abs - $rec;
                }
            }
            unset($row);
        }
        $total = $empty;
        foreach ($months as &$row) {
            foreach ($row as $k => $v) {
                $row[$k] = round($v, 2);
            }
            $row['saldo'] = round($row['in'] - $row['out'], 2);
            foreach ($row as $k => $v) {
                $total[$k] += $v;
            }
        }
        unset($row);
        foreach ($total as $k => $v) {
            $total[$k] = round($v, 2);
        }

        return ['months' => $months, 'total' => $total];
    }

    /**
     * Ein Jahr für die gewählten Eigentümer (und optional ein Konto).
     *
     * @param  array<int>  $ownerIds
     * @return array{months: array, total: array, categories: array<int, array{label: string, amount: float}>, years: array<int>}
     */
    public static function build(array $ownerIds, int $year, ?int $accountId = null): array
    {
        $txs = BankTransaction::query()->whereIn('owner_id', $ownerIds)
            ->whereBetween('booking_date', [$year.'-01-01', $year.'-12-31'])
            ->when($accountId, fn ($q) => $q->where('owner_bank_account_id', $accountId))
            ->get(['id', 'booking_date', 'amount', 'status']);
        $ids = $txs->pluck('id')->all();

        $sumBy = function (string $table, string $col = 'amount', bool $soft = false) use ($ids): array {
            if ($ids === [] || ! Schema::hasTable($table)) {
                return [];
            }
            $out = [];
            foreach (array_chunk($ids, 1000) as $chunk) {
                $q = DB::table($table)->whereIn('bank_transaction_id', $chunk)->when($soft, fn ($x) => $x->whereNull('deleted_at'))
                    ->selectRaw('bank_transaction_id as t, sum('.$col.') as s')->groupBy('bank_transaction_id');
                foreach ($q->get() as $r) {
                    $out[(int) $r->t] = (float) $r->s;
                }
            }

            return $out;
        };
        $rent = $sumBy('rent_payments', 'amount', true);
        $inv = $sumBy('invoice_payments');
        $rec = $sumBy('bank_transaction_receipts');

        $rows = [];
        foreach ($txs as $t) {
            $rows[] = [
                'month' => (int) $t->booking_date->format('n'), 'amount' => (float) $t->amount,
                'rent' => $rent[$t->id] ?? 0.0, 'invoice' => $inv[$t->id] ?? 0.0, 'receipt' => $rec[$t->id] ?? 0.0, 'loan' => $t->status === 'darlehen',
            ];
        }
        $result = self::aggregate($rows);

        // Ausgaben mit Beleg nach Kostenart (Betrag der Verknüpfung, nicht der ganze Beleg)
        $cats = [];
        if ($ids !== []) {
            foreach (array_chunk($ids, 1000) as $chunk) {
                $q = DB::table('bank_transaction_receipts as l')->join('receipts as r', 'r.id', '=', 'l.receipt_id')
                    ->whereIn('l.bank_transaction_id', $chunk)->selectRaw('r.cost_category as c, sum(l.amount) as s')->groupBy('r.cost_category');
                foreach ($q->get() as $r) {
                    $label = Kostenarten::label($r->c);
                    $cats[$label] = ($cats[$label] ?? 0.0) + (float) $r->s;
                }
            }
        }
        arsort($cats);
        $result['categories'] = array_map(fn ($l, $a) => ['label' => $l === '–' ? 'Ohne Kostenart' : $l, 'amount' => round($a, 2)], array_keys($cats), array_values($cats));

        $min = BankTransaction::query()->whereIn('owner_id', $ownerIds)->min('booking_date');
        $first = $min ? (int) substr((string) $min, 0, 4) : (int) date('Y');
        $result['years'] = range(max((int) date('Y'), $year), min($first, $year));

        return $result;
    }
}
