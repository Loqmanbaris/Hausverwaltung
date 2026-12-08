<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
use App\Models\Unit;
use App\Support\Audit;
use App\Support\Rent\Leerstand;
use App\Support\Settings;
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

        return view('leerstand.index', [
            'd' => Leerstand::build($this->me(), $ownerId),
            'owners' => $this->visibleOwners()->get(['owners.id', 'owners.name']),
            'ownerId' => $ownerId,
            'isAdmin' => $this->me()->isAdmin(),
        ]);
    }

    /** Preis pro m² je Wohnung speichern (leer = allgemeiner Satz). */
    public function prices(Request $request)
    {
        $input = (array) $request->input('preis', []);
        $clean = [];
        foreach ($input as $id => $v) {
            $v = trim((string) $v);
            $clean[(int) $id] = $v === '' ? null : str_replace(',', '.', $v);
        }
        $request->merge(['preis' => $clean]);
        $request->validate(['preis' => ['array'], 'preis.*' => ['nullable', 'numeric', 'min:0', 'max:999.99']], [], ['preis.*' => 'Preis pro m²']);

        $units = Unit::visibleTo($this->me())->whereIn('units.id', array_keys($clean))->with('property')->get();
        $changed = 0;
        foreach ($units as $u) {
            $new = $clean[$u->id] === null ? null : round((float) $clean[$u->id], 2);
            $old = $u->rent_per_sqm !== null ? (float) $u->rent_per_sqm : null;
            if ($new === $old) {
                continue;
            }
            $u->rent_per_sqm = $new;
            $u->save();
            $changed++;
            Audit::log('unit.updated', $u, 'Preis pro m² geändert: '.$u->label.' in '.$u->property?->name, ['rent_per_sqm' => $old], ['rent_per_sqm' => $new]);
        }

        return redirect()->route('vacancy.index', array_filter(['eigentuemer' => $request->input('eigentuemer')]))
            ->with('status', $changed === 0 ? 'Keine Änderung.' : ($changed === 1 ? '1 Preis gespeichert.' : $changed.' Preise gespeichert.'));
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
