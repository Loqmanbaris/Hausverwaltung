<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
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
