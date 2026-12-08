<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
use App\Models\Listing;
use App\Models\Unit;
use App\Support\Audit;
use App\Support\Rent\Leerstand;
use App\Support\Settings;
use App\Support\Stammdaten;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

/** Leerstand und Mietverlust: leere Einheiten mit entgangener Kaltmiete (Fläche × Satz pro m²). */
class VacancyController extends Controller
{
    use ScopesOwners;

    public function index(Request $request)
    {
        $ownerId = (int) $request->query('eigentuemer') ?: null;
        if ($ownerId) {
            $this->assertOwnerAccess($ownerId);
        }

        $group = is_string($request->query('nutzung')) && isset(Leerstand::GROUPS[$request->query('nutzung')]) ? $request->query('nutzung') : null;
        $all = Leerstand::build($this->me(), $ownerId);

        $d = Leerstand::filter($all, $group);
        // Vorhandene Inserate je Einheit für den Knopf „Inserat vorbereiten“ (online vor Entwurf vor offline)
        $unitIds = array_merge(array_map(fn ($r) => $r['unit']->id, $d['rows']), $d['excluded']->pluck('id')->all());
        $listings = $unitIds === [] ? collect() : Listing::visibleTo($this->me())->whereIn('unit_id', $unitIds)
            ->orderByRaw("field(status, 'online', 'entwurf', 'offline')")->orderByDesc('updated_at')->get()->unique('unit_id')->keyBy('unit_id');

        return view('leerstand.index', [
            'd' => $d,
            'listings' => $listings,
            'tiles' => Leerstand::tiles($all),
            'group' => $group,
            'owners' => $this->visibleOwners()->get(['owners.id', 'owners.name']),
            'ownerId' => $ownerId,
            'isAdmin' => $this->me()->isAdmin(),
        ]);
    }

    /** Preis pro m² und Nutzungsart je Wohnung speichern (Preis leer = allgemeiner Satz). */
    public function prices(Request $request)
    {
        $input = (array) $request->input('preis', []);
        $clean = [];
        foreach ($input as $id => $v) {
            $v = trim((string) $v);
            $clean[(int) $id] = $v === '' ? null : str_replace(',', '.', $v);
        }
        $request->merge(['preis' => $clean]);
        $request->validate([
            'preis' => ['array'], 'preis.*' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'nutzung' => ['array'], 'nutzung.*' => ['nullable', Rule::in(array_keys(Stammdaten::USAGE))],
        ], [], ['preis.*' => 'Preis pro m²', 'nutzung.*' => 'Nutzungsart']);
        $usage = array_filter((array) $request->input('nutzung', []), fn ($v) => $v !== null && $v !== '');

        $ids = array_unique(array_merge(array_keys($clean), array_map('intval', array_keys($usage))));
        $units = Unit::visibleTo($this->me())->whereIn('units.id', $ids)->with('property')->get();
        $changed = 0;
        foreach ($units as $u) {
            $before = ['rent_per_sqm' => $u->rent_per_sqm !== null ? (float) $u->rent_per_sqm : null, 'usage_type' => $u->usage_type];
            if (array_key_exists($u->id, $clean)) {
                $u->rent_per_sqm = $clean[$u->id] === null ? null : round((float) $clean[$u->id], 2);
            }
            if (isset($usage[$u->id])) {
                $u->usage_type = $usage[$u->id];
            }
            $after = ['rent_per_sqm' => $u->rent_per_sqm !== null ? (float) $u->rent_per_sqm : null, 'usage_type' => $u->usage_type];
            if ($after === $before) {
                continue;
            }
            $u->save();
            $changed++;
            Audit::log('unit.updated', $u, 'Einheit geändert (Leerstand): '.$u->label.' in '.$u->property?->name, $before, $after);
        }

        return redirect()->route('vacancy.index', array_filter(['eigentuemer' => $request->input('eigentuemer'), 'nutzung' => $request->input('nutzung_filter')]))
            ->with('status', $changed === 0 ? 'Keine Änderung.' : ($changed === 1 ? '1 Wohnung gespeichert.' : $changed.' Wohnungen gespeichert.'));
    }

    /** Satz pro m² ändern (nur Administrator). */
    public function rate(Request $request)
    {
        $request->merge(['satz' => str_replace(',', '.', trim((string) $request->input('satz')))]);
        $d = $request->validate(['satz' => ['required', 'numeric', 'min:0', 'max:100']], [], ['satz' => 'Satz pro m²']);
        $old = Leerstand::rate();
        $new = round((float) $d['satz'], 2);
        Settings::putMany([Leerstand::SETTING => (string) $new]);
        Audit::log('leerstand.satz', 'Mietspiegel für Leerstand geändert: '.number_format($new, 2, ',', '.').' €/m²', null, ['satz' => $old], ['satz' => $new]);

        return redirect()->route('vacancy.index')->with('status', 'Satz gespeichert: '.number_format($new, 2, ',', '.').' € pro m².');
    }
}
