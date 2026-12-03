<?php

namespace App\Support;

/**
 * Schalter für die Zwei-Faktor-Anmeldung (Authenticator-App).
 *
 * Seit 03.12.2026 standardmäßig aus: Anmeldung nur mit E-Mail und Passwort.
 * Wieder einschalten unter „Benutzer“ → „Zwei-Faktor verlangen“ (Einstellung zwei_faktor_pflicht = 1).
 * Bereits eingerichtete Apps bleiben gespeichert und gelten nach dem Einschalten sofort wieder.
 */
class ZweiFaktor
{
    public const KEY = 'zwei_faktor_pflicht';

    public static function pflicht(): bool
    {
        return Settings::get(self::KEY) === '1';
    }

    public static function setzen(bool $an): void
    {
        Settings::putMany([self::KEY => $an ? '1' : '0']);
    }
}
