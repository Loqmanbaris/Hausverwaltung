<?php

namespace App\Support\Rent;

use App\Models\Lease;
use App\Models\Unit;
use App\Models\User;
use App\Support\Settings;
use DateTimeImmutable;
use Throwable;

/**
 * Leerstand und Mietverlust: Welche Einheiten stehen heute leer und wie viel Kaltmiete entgeht dadurch?
 * Gerechnet wird mit Fläche × Satz pro m² (ortsübliche Miete, Einstellung „leerstand_satz_qm“, Standard 9 €).
 * Montage-Wohnungen (tageweise Beherbergung) und selbst genutzte Wohnungen zählen nicht mit.
 */
class Leerstand
{
    public const SETTING = 'leerstand_satz_qm';

    public const DEFAULT_RATE = 9.0;

    /** Nutzungsarten, die nie als Leerstand zählen (tageweise vermietet bzw. selbst genutzt). */
    public const NOT_VACANT = ['montage', 'selbst'];

    /** Kacheln zum Filtern: Schlüssel => [Bezeichnung, Nutzungsarten]. */
    public const GROUPS = [
        'wohnen' => ['Wohnen', ['wohnen']],
        'gewerbe' => ['Gewerbe', ['gewerbe_option', 'gewerbe_ohne_option']],
        'montage' => ['Montage-Wohnung', ['montage']],
        'selbst' => ['Selbstnutzung', ['selbst']],
    ];

    /** Durchschnittliche Tage pro Monat (365,25 / 12). */
    private const DAYS_PER_MONTH = 30.4375;

    public static function rate(): float
    {
        $v = Settings::get(self::SETTING);

        return $v !== null && is_numeric($v) ? (float) $v : self::DEFAULT_RATE;
    }

    /**
     * @return array{rows: array<int, array>, rate: float, units: int, vacant: int, area: float, vacant_area: float,
     *               monthly: float, yearly: float, accrued: float, missing_area: int, montage: int, excluded: \Illuminate\Support\Collection}
     */
    public static function build(User $user, ?int $ownerId = null, ?string $today = null, ?float $rate = null): array
    {
        $today ??= date('Y-m-d');
        $rate ??= self::rate();

        $all = Unit::visibleTo($user)
            ->join('properties as p', 'p.id', '=', 'units.property_id')
            ->whereNull('p.deleted_at')
            ->when($ownerId, fn ($q) => $q->where('p.owner_id', $ownerId))
            ->select('units.*')->with('property')->get();
        $excluded = $all->filter(fn ($u) => in_array($u->usage_type, self::NOT_VACANT, true))->sortBy('label')->values();
        $units = $all->reject(fn ($u) => in_array($u->usage_type, self::NOT_VACANT, true))->values();

        $busy = Lease::query()->activeOn($today)->whereIn('unit_id', $units->pluck('id'))->pluck('unit_id')->flip();
        $vacant = $units->reject(fn ($u) => isset($busy[$u->id]))->values();

        $ids = $vacant->pluck('id');
        $lastEnd = Lease::query()->whereIn('unit_id', $ids)->whereNotNull('end_date')->where('end_date', '<', $today)
            ->selectRaw('unit_id, max(end_date) as e')->groupBy('unit_id')->pluck('e', 'unit_id');
        $nextStart = Lease::query()->whereIn('unit_id', $ids)->where('start_date', '>', $today)
            ->selectRaw('unit_id, min(start_date) as s')->groupBy('unit_id')->pluck('s', 'unit_id');

        $now = new DateTimeImmutable($today);
        $rows = [];
        foreach ($vacant as $u) {
            $area = $u->area_sqm !== null ? (float) $u->area_sqm : null;
            $since = isset($lastEnd[$u->id]) ? (new DateTimeImmutable($lastEnd[$u->id]))->modify('+1 day') : null;
            $next = isset($nextStart[$u->id]) ? new DateTimeImmutable($nextStart[$u->id]) : null;
            $own = $u->rent_per_sqm !== null ? (float) $u->rent_per_sqm : null;
            $unitRate = $own ?? $rate;
            $monthly = $area !== null ? round($area * $unitRate, 2) : null;
            $months = $since ? max(0, (int) $since->diff($now)->days) / self::DAYS_PER_MONTH : null;
            $rows[] = [
                'unit' => $u,
                'area' => $area,
                'rate' => $unitRate,
                'own_rate' => $own !== null,
                'since' => $since,
                'next' => $next,
                'months' => $months !== null ? round($months, 1) : null,
                'monthly' => $monthly,
                'accrued' => ($monthly !== null && $months !== null) ? round($monthly * $months, 2) : null,
            ];
        }
        // Längster Leerstand zuerst, „noch nie vermietet“ ans Ende
        usort($rows, fn ($a, $b) => ($a['since'] ? $a['since']->format('Y-m-d') : '9999') <=> ($b['since'] ? $b['since']->format('Y-m-d') : '9999'));

        return self::summarize($rows, $units->count(), (float) $units->sum('area_sqm')) + [
            'rate' => $rate,
            'unit_usage' => $units->countBy('usage_type')->all(),
            'montage' => $excluded->where('usage_type', 'montage')->count(),
            'excluded' => $excluded,
        ];
    }

    /** Summen über die Zeilen. */
    private static function summarize(array $rows, int $units, float $area): array
    {
        $monthlySum = array_sum(array_map(fn ($r) => (float) $r['monthly'], $rows));

        return [
            'rows' => $rows,
            'units' => $units,
            'vacant' => count($rows),
            'area' => $area,
            'vacant_area' => (float) array_sum(array_map(fn ($r) => (float) $r['area'], $rows)),
            'monthly' => round($monthlySum, 2),
            'yearly' => round($monthlySum * 12, 2),
            'accrued' => round(array_sum(array_map(fn ($r) => (float) $r['accrued'], $rows)), 2),
            'missing_area' => count(array_filter($rows, fn ($r) => $r['area'] === null)),
        ];
    }

    /**
     * Kacheln je Nutzungsart: [schlüssel => [label, anzahl leer bzw. Einheiten, fehlt pro Monat oder null, zählt als Leerstand]].
     * „alle“ steht vorn.
     */
    public static function tiles(array $d): array
    {
        $tiles = ['alle' => ['Alle', $d['vacant'], $d['monthly'], true]];
        foreach (self::GROUPS as $key => [$label, $types]) {
            if (in_array($types[0], self::NOT_VACANT, true)) {
                $n = $d['excluded']->filter(fn ($u) => in_array($u->usage_type, $types, true))->count();
                $tiles[$key] = [$label, $n, null, false];
                continue;
            }
            $rows = array_filter($d['rows'], fn ($r) => in_array($r['unit']->usage_type, $types, true));
            $tiles[$key] = [$label, count($rows), round(array_sum(array_map(fn ($r) => (float) $r['monthly'], $rows)), 2), true];
        }

        return $tiles;
    }

    /** Liste und Summen auf eine Nutzungsart (Schlüssel aus GROUPS) eingrenzen. */
    public static function filter(array $d, ?string $group): array
    {
        if ($group === null || ! isset(self::GROUPS[$group])) {
            return $d;
        }
        $types = self::GROUPS[$group][1];
        $rows = array_values(array_filter($d['rows'], fn ($r) => in_array($r['unit']->usage_type, $types, true)));
        $units = array_sum(array_map(fn ($t) => (int) ($d['unit_usage'][$t] ?? 0), $types));

        return self::summarize($rows, $units, 0.0) + [
            'excluded' => $d['excluded']->filter(fn ($u) => in_array($u->usage_type, $types, true))->values(),
        ] + $d;
    }

    /** Satz pro m² für eine Einheit: eigener Preis, sonst allgemeiner Satz. */
    public static function rateFor(Unit $unit, ?float $default = null): float
    {
        return $unit->rent_per_sqm !== null ? (float) $unit->rent_per_sqm : ($default ?? self::rate());
    }

    /** Für die Übersicht: entgangene Kaltmiete pro Monat, null bei Fehler. */
    public static function monthlyLoss(User $user, ?int $ownerId = null): ?float
    {
        try {
            return self::build($user, $ownerId)['monthly'];
        } catch (Throwable) {
            return null;
        }
    }
}
