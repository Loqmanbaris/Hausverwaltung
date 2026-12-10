<?php

namespace App\Support\Finance;

use App\Models\Lease;
use App\Models\Loan;
use App\Models\Property;
use App\Models\RecurringExpense;
use App\Support\Rent\RentMath;

/**
 * Soll-Übersicht ohne Kontoumsätze (Wunsch Inhaber 08.12.2026): Wie viel Miete müsste laut Mietverträgen kommen
 * und wie viel geht laut hinterlegten Darlehen an die Bank – je Monat, je Jahr und je Objekt.
 */
class SollPlan
{
    private static function emptyRow(): array
    {
        return ['kalt' => 0.0, 'zusatz' => 0.0, 'miete' => 0.0, 'nk' => 0.0, 'ust' => 0.0, 'gesamt' => 0.0, 'bank' => 0.0, 'zinsen' => 0.0, 'tilgung' => 0.0, 'kosten' => 0.0, 'bleibt' => 0.0];
    }

    /**
     * Rechnet ein Jahr aus Verträgen (Mietstände) und Darlehensplänen.
     *
     * @param  iterable<Lease>  $leases  mit rents und unit.property
     * @param  iterable<Loan>  $loans  mit events und property
     * @param  iterable<RecurringExpense>  $costs  laufende Kosten (Wiederkehrende Ausgaben) je Objekt
     * @param  iterable<Property>  $properties  alle Objekte, damit auch Häuser ohne Miete oder Darlehen erscheinen
     * @return array{months: array<int, array>, total: array, objects: array<int, array>, now: array}
     */
    public static function compute(iterable $leases, iterable $loans, int $year, ?string $today = null, iterable $costs = [], iterable $properties = []): array
    {
        $today ??= date('Y-m-d');
        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = self::emptyRow();
        }
        $objects = [];
        $obj = function (?object $property) use (&$objects): string {
            $key = $property ? 'p'.$property->id : 'x';
            $objects[$key] ??= ['id' => $property?->id, 'name' => $property?->name ?? 'Ohne Objekt', 'units' => 0, 'loans' => []] + self::emptyRow() + ['month_kalt' => 0.0, 'month_zusatz' => 0.0, 'month_nk' => 0.0, 'month_miete' => 0.0, 'month_bank' => 0.0, 'month_kosten' => 0.0];

            return $key;
        };
        $nowMonth = (int) substr($today, 0, 4) === $year ? (int) substr($today, 5, 2) : 1;
        foreach ($properties as $p) {
            $obj($p);
        }

        foreach ($leases as $l) {
            if ($l->start_date === null) {
                continue;
            }
            $data = [
                'start' => $l->start_date->format('Y-m-d'), 'end' => $l->end_date?->format('Y-m-d'),
                'due_day' => (int) $l->due_day, 'term_days' => $l->payment_term_days, 'vat_rate' => (string) $l->vat_rate,
            ];
            $rents = $l->rents->map(fn ($r) => ['valid_from' => $r->valid_from->format('Y-m-d')] + $r->only(['rent_cold', 'prepay_operating', 'prepay_heating', 'parking', 'garage', 'furniture']))->all();
            $key = $obj($l->unit?->property);
            $counted = false;
            for ($i = 1; $i <= 12; $i++) {
                $c = RentMath::charge($data, $rents, sprintf('%04d-%02d-01', $year, $i));
                if ($c === null) {
                    continue;
                }
                $kalt = (float) $c['rent_cold'];
                $zusatz = (float) $c['parking'] + (float) $c['garage'] + (float) $c['furniture'];
                $miete = $kalt + $zusatz;
                $nk = (float) $c['prepay_operating'] + (float) $c['prepay_heating'];
                $row = ['kalt' => $kalt, 'zusatz' => $zusatz, 'miete' => $miete, 'nk' => $nk, 'ust' => (float) $c['vat_amount'], 'gesamt' => (float) $c['total']];
                foreach ($row as $k => $v) {
                    $months[$i][$k] += $v;
                    $objects[$key][$k] += $v;
                }
                if ($i === $nowMonth) {
                    $objects[$key]['month_miete'] += (float) $c['total'];
                    $objects[$key]['month_kalt'] += $kalt;
                    $objects[$key]['month_zusatz'] += $zusatz;
                    $objects[$key]['month_nk'] += $nk;
                    if (! $counted) {
                        $objects[$key]['units']++;
                        $counted = true;
                    }
                }
            }
        }

        foreach ($loans as $loan) {
            $key = $obj($loan->property);
            $objects[$key]['loans'][] = ['id' => $loan->id, 'name' => $loan->name, 'month' => LoanPlan::monthly($loan, $today)];
            foreach (LoanPlan::schedule($loan) as $r) {
                if ($r['type'] !== 'rate' || (int) substr($r['date'], 0, 4) !== $year) {
                    continue;
                }
                $i = (int) substr($r['date'], 5, 2);
                foreach (['bank' => 'payment', 'zinsen' => 'interest', 'tilgung' => 'principal'] as $k => $src) {
                    $months[$i][$k] += $r[$src];
                    $objects[$key][$k] += $r[$src];
                }
                if ($i === $nowMonth) {
                    $objects[$key]['month_bank'] += $r['payment'];
                }
            }
        }

        // Laufende Kosten: Wiederkehrende Ausgaben je Objekt, auf Monate umgelegt
        $per = ['monthly' => 12, 'quarterly' => 4, 'half_yearly' => 2, 'yearly' => 1];
        foreach ($costs as $c) {
            if (! $c->active || $c->property_id === null) {
                continue;
            }
            $monthAmount = (float) $c->amount_gross * ($per[$c->frequency] ?? 0) / 12;
            $key = $obj($c->property);
            for ($i = 1; $i <= 12; $i++) {
                $ms = sprintf('%04d-%02d-01', $year, $i);
                $me = date('Y-m-t', strtotime($ms));
                if (($c->start_date && $c->start_date->format('Y-m-d') > $me) || ($c->end_date && $c->end_date->format('Y-m-d') < $ms)) {
                    continue;
                }
                $months[$i]['kosten'] += $monthAmount;
                $objects[$key]['kosten'] += $monthAmount;
                if ($i === $nowMonth) {
                    $objects[$key]['month_kosten'] += $monthAmount;
                }
            }
        }

        $round = fn (array $a) => array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $a);
        $total = self::emptyRow();
        foreach ($months as $i => $m) {
            $m['bleibt'] = $m['gesamt'] - $m['bank'] - $m['kosten'];
            $months[$i] = $round($m);
            foreach ($total as $k => $_) {
                $total[$k] += $m[$k];
            }
        }
        foreach ($objects as $k => $o) {
            $o['bleibt'] = $o['gesamt'] - $o['bank'] - $o['kosten'];
            $o['month_bleibt'] = $o['month_miete'] - $o['month_bank'] - $o['month_kosten'];
            $objects[$k] = $round($o);
        }
        // Alle Objekte nach Name; „Ohne Objekt“ nur, wenn dort etwas steht, und zuletzt
        $objects = array_filter($objects, fn ($o) => $o['id'] !== null || $o['gesamt'] > 0 || $o['bank'] > 0 || $o['kosten'] > 0);
        uasort($objects, fn ($a, $b) => [$a['name'] === 'Ohne Objekt', $a['name']] <=> [$b['name'] === 'Ohne Objekt', $b['name']]);

        return [
            'months' => $months, 'total' => $round($total), 'objects' => array_values($objects),
            'now' => ['month' => $nowMonth] + $months[$nowMonth],
        ];
    }

    /** @param  array<int>  $ownerIds */
    public static function build(array $ownerIds, int $year): array
    {
        $from = $year.'-01-01';
        $to = $year.'-12-31';
        $leases = Lease::query()->whereIn('owner_id', $ownerIds)->where('start_date', '<=', $to)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $from))
            ->with(['rents', 'unit.property'])->get();
        $loans = Loan::query()->whereIn('owner_id', $ownerIds)->where('status', 'aktiv')->with(['events', 'property'])->get();
        $costs = RecurringExpense::query()->whereIn('owner_id', $ownerIds)->where('active', true)->whereNotNull('property_id')->with('property')->get();
        $properties = Property::query()->whereIn('owner_id', $ownerIds)->orderBy('name')->get();

        return self::compute($leases, $loans, $year, null, $costs, $properties);
    }
}
