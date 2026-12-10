<?php

namespace App\Support\Ai;

use App\Models\ReceivedEmail;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * „✨ KI“ an Textfeldern (Wunsch Inhaber 03.12.2026, wie im Telemaster-Portal): eigenen Text korrigieren, umschreiben,
 * besser erklären oder kürzen – in E-Mails, Notizen, Briefen. Dazu „✨ KI-Antwort“ im Posteingang (10.12.2026): Antwortentwurf auf eine E-Mail.
 * Schlüssel: ANTHROPIC_API_KEY in der .env oder verschlüsselt unter „E-Mail einrichten“ → „KI-Assistent“ (Einstellung ai_key_enc).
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

    public const SETTING = 'ai_key_enc';

    public static function configured(): bool
    {
        return self::key() !== null;
    }

    /** Schlüssel aus der .env, sonst aus den Einstellungen (verschlüsselt). */
    public static function key(): ?string
    {
        $env = trim((string) config('services.anthropic.key'));
        if ($env !== '') {
            return $env;
        }
        $enc = (string) Settings::get(self::SETTING, '');
        if ($enc === '') {
            return null;
        }
        try {
            $k = trim(Crypt::decryptString($enc));

            return $k !== '' ? $k : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Woher der Schlüssel kommt: env, einstellung oder null. */
    public static function keySource(): ?string
    {
        if (trim((string) config('services.anthropic.key')) !== '') {
            return 'env';
        }

        return self::key() !== null ? 'einstellung' : null;
    }

    /** Schlüssel unter „E-Mail einrichten“ speichern ($key null = entfernen). */
    public static function saveKey(?string $key): void
    {
        $key = $key !== null ? trim($key) : null;
        Settings::putMany([self::SETTING => ($key === null || $key === '') ? null : Crypt::encryptString($key)]);
    }

    /**
     * Antwortentwurf auf eine empfangene E-Mail: Anrede bis letzter Satz, ohne Gruß und Unterschrift (die stehen schon im Feld).
     * $notes: Stichpunkte des Mitarbeiters, was in die Antwort soll (darf leer sein).
     */
    public static function draftReply(ReceivedEmail $mail, string $notes = ''): string
    {
        $notes = trim($notes);
        if (mb_strlen($notes) > 3000) {
            throw new RuntimeException('Die Stichpunkte sind zu lang (höchstens 3.000 Zeichen).');
        }
        self::requireKey();

        $body = trim((string) $mail->body);
        if ($body === '' && (string) $mail->body_html !== '') {
            $body = trim(\App\Support\Mail\Imap\MimeParser::htmlToText((string) $mail->body_html));
        }
        $body = mb_substr($body, 0, 6000);
        $who = $mail->from_name ? $mail->from_name.' <'.$mail->from_address.'>' : $mail->from_address;
        $role = $mail->tenant_id ? 'Mieter' : ($mail->owner_id ? 'Eigentümer' : ($mail->vendor_id ? 'Handwerker/Lieferant' : 'unbekannt (z. B. Interessent, Behörde, Dienstleister)'));
        $date = ($mail->received_at ?? $mail->created_at)?->timezone('Europe/Berlin')->format('d.m.Y H:i') ?? '';
        $notesBlock = $notes !== ''
            ? "Der Verwalter hat in Stichpunkten vorgegeben, was die Antwort sagen soll – genau das umsetzen, nichts Gegenteiliges:\n<<<\n{$notes}\n>>>"
            : 'Der Verwalter hat keine Vorgaben gemacht. Schreibe eine passende, freundliche Antwort: Eingang bestätigen, auf die Fragen und Anliegen eingehen, nächsten Schritt nennen. Wo du eine Entscheidung, einen Termin oder eine Zahl nicht kennst, setze einen Platzhalter in eckigen Klammern, z. B. [Termin], statt etwas zuzusagen.';
        $prompt = <<<TXT
Du schreibst für die Baris Hausverwaltung (Verwaltung eigener Mietwohnungen und Gewerbeflächen in Niedersachsen)
eine Antwort auf diese E-Mail.

Von: {$who} (Rolle: {$role})
Datum: {$date}
Betreff: {$mail->subject}
Text:
<<<
{$body}
>>>

{$notesBlock}

Regeln:
- Sprache der eingegangenen E-Mail verwenden (meist Deutsch). Sie-Form, außer der Absender duzt.
- Mit passender Anrede beginnen (z. B. „Sehr geehrte Frau …,“ oder „Hallo Herr …,“ – Namen nur aus der E-Mail, sonst „Guten Tag,“).
- Klar, freundlich, kurz. Nichts erfinden: keine Beträge, Termine, Zusagen oder Rechtsauskünfte, die nicht in der E-Mail oder den Vorgaben stehen.
- KEINEN Gruß und KEINE Unterschrift am Ende (die stehen schon darunter) und den Originaltext nicht zitieren.
- Nur den fertigen Text ausgeben – ohne Betreff, ohne Erklärungen, ohne Markdown.
TXT;

        return self::ask($prompt, 2000);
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
        self::requireKey();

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

        return self::ask($prompt, 3000);
    }

    public static function notConfiguredText(): string
    {
        return 'Die KI ist noch nicht eingerichtet: Schlüssel unter „E-Mail einrichten“ → „KI-Assistent“ eintragen.';
    }

    private static function requireKey(): void
    {
        if (! self::configured()) {
            throw new RuntimeException(self::notConfiguredText());
        }
    }

    private static function ask(string $prompt, int $maxTokens): string
    {
        $response = Http::withHeaders([
            'x-api-key' => self::key(),
            'anthropic-version' => '2023-06-01',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model'),
            'max_tokens' => $maxTokens,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);
        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('Der KI-Schlüssel wird nicht angenommen ('.$response->status().'). Bitte unter „E-Mail einrichten“ → „KI-Assistent“ prüfen.');
        }
        if ($response->status() === 400 && str_contains((string) $response->body(), 'credit')) {
            throw new RuntimeException('Beim KI-Anbieter ist kein Guthaben mehr. Bitte unter console.anthropic.com aufladen.');
        }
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
