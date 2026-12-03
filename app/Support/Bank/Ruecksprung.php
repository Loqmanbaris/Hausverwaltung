<?php

namespace App\Support\Bank;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Nach einer Zuordnung zurück zur Seite „Alle Umsätze“ (Liste links, Zuordnung rechts), wenn die Aktion von dort kam.
 * Das Formular schickt die Adresse der Liste im Feld „zurueck“ mit; angenommen werden nur Adressen dieser Seite.
 */
class Ruecksprung
{
    public static function target(Request $request): ?string
    {
        $url = (string) $request->input('zurueck', '');
        $base = route('bank.list');

        return $url !== '' && ($url === $base || str_starts_with($url, $base.'?')) ? $url : null;
    }

    public static function redirect(Request $request): ?RedirectResponse
    {
        $url = self::target($request);

        return $url === null ? null : redirect()->to($url);
    }
}
