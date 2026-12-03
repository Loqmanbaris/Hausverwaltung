<?php

namespace App\Support\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * „✨ KI“ an Textfeldern (Wunsch Inhaber 03.12.2026, wie im Telemaster-Portal): eigenen Text korrigieren, umschreiben,
 * besser erklären oder kürzen – in E-Mails, Notizen, Briefen. Schlüssel ANTHROPIC_API_KEY in der .env.
 * Der Mitarbeiter sieht das Ergebnis im Feld und kann es rückgängig machen; gesendet/gespeichert wird nie automatisch.
 */
final class TextImprover
{
    public const MAX = 8000;

    /** Schlüssel => [Knopf, Anweisung] */
    public const MODES = [
        'korrigieren' => ['Korrigieren', 'Korrigiere nur Rechtschreibung, Grammatik und Zeichensetzung. Wortwahl, Ton, Aufbau und Länge bleiben, so weit es geht, wie sie sind.'],
        'umschreiben' => ['Umschreiben', 'Formuliere den Text klarer, freundlicher und professioneller, mit guten, flüssigen Sätzen. Fehler werden dabei mit korrigiert.'],
        'erklaeren' => ['Besser erklären', 'Formuliere den Text so, dass ein Mieter ohne Fachwissen ihn sofort versteht: einfache, kurze Sätze, Fachbegriffe (z. B. Nebenkostenabrechnung, Vorauszahlung, Kaution, Umlageschlüssel) kurz in Alltagssprache erklären, klare Reihenfolge, was der Mieter tun muss. Fehler werden dabei mit korrigiert.'],
        'kuerzer' => ['Kürzer', 'Kürze den Text auf das Wesentliche. Alle Fakten, Zahlen, Termine und Bitten bleiben erhalten. Fehler werden dabei mit korrigiert.'],
    ];

    public static function configured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public static function improve(string $text, string $mode): string
    {
        $text = trim($text);
        if (! isset(self::MODES[$mode])) {
            throw new RuntimeException('Unbekannte Art.');
        }
        if (mb_strlen($text) < 3) {
            throw new RuntimeException('Bitte zuerst etwas Text eingeben.');
        }
        if (mb_strlen($text) > self::MAX) {
            throw new RuntimeException('Der Text ist zu lang (höchstens '.number_format(self::MAX, 0, ',', '.').' Zeichen).');
        }
        if (! self::configured()) {
            throw new RuntimeException('Für die KI fehlt der Schlüssel ANTHROPIC_API_KEY in der .env auf dem Server.');
        }

        $task = self::MODES[$mode][1];
        $prompt = <<<TXT
Du hilfst in der Baris Hausverwaltung (Verwaltung eigener Mietwohnungen und Gewerbeflächen in Niedersachsen)
bei Texten: E-Mails, Notizen und Briefe an Mieter, Eigentümer, Handwerker und Lieferanten.

Aufgabe: {$task}

Regeln:
- Sprache des Textes beibehalten (meist Deutsch). Du- oder Sie-Form so lassen, wie sie im Text steht.
- Nichts erfinden und nichts weglassen, was wichtig ist: Namen, Beträge, Daten, Uhrzeiten, Adressen, Wohnungs- und Vertragsnummern bleiben genau so.
- Platzhalter in eckigen Klammern (z. B. [Datum]) und Anrede, Gruß und Unterschrift bleiben erhalten.
- Zeilenumbrüche und Absätze sinnvoll beibehalten. Notizen bleiben stichpunktartig, wenn sie es vorher waren.
- Nur den fertigen Text ausgeben – ohne Anführungszeichen, ohne Erklärungen, ohne Markdown.

Text:
<<<
{$text}
>>>
TXT;

        $response = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model'),
            'max_tokens' => 3000,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);
        if ($response->failed()) {
            throw new RuntimeException('KI gerade nicht erreichbar ('.$response->status().'). Bitte gleich noch einmal versuchen.');
        }
        $out = trim(collect($response->json('content') ?? [])->where('type', 'text')->pluck('text')->implode("\n"));
        $out = trim(preg_replace('/^<<<\s*|\s*>>>$/u', '', $out));
        if ($out === '') {
            throw new RuntimeException('Die KI hat keinen Text geliefert.');
        }

        return $out;
    }
}
