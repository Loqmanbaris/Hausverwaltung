<?php

namespace App\Support\Mail;

use App\Models\Owner;
use App\Models\ReceivedEmail;
use App\Models\SentEmail;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Mail\Imap\MimeParser;

/**
 * Empfänger-Vorschläge beim Schreiben wie in Outlook (Wunsch Inhaber 03.12.2026): Namen und Adressen aus
 * Mietern, Eigentümern, Lieferanten, Benutzern sowie aus empfangenen und gesendeten E-Mails – nur was der Benutzer sehen darf.
 */
final class MailContacts
{
    public const MAX = 1500;

    /** @return array<int, array{n: string, e: string}> Häufig genutzte zuerst */
    public static function for(User $me): array
    {
        $list = [];   // e-mail => [name, gewicht]
        $add = function (?string $email, ?string $name, int $weight) use (&$list): void {
            $email = mb_strtolower(trim((string) $email));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $name = trim(preg_replace('/\s+/u', ' ', (string) $name));
            if (! isset($list[$email])) {
                $list[$email] = [$name, $weight];

                return;
            }
            if ($list[$email][0] === '' && $name !== '') {
                $list[$email][0] = $name;
            }
            $list[$email][1] += $weight;
        };

        try {
            ReceivedEmail::visibleTo($me)->whereNull('trashed_at')->whereNotNull('from_address')
                ->selectRaw('from_address, max(from_name) as n, count(*) as c')->groupBy('from_address')
                ->orderByDesc('c')->limit(800)->get()
                ->each(fn ($r) => $add($r->from_address, $r->n, 5 + min(50, (int) $r->c)));
            SentEmail::visibleTo($me)->latest('id')->limit(800)->pluck('recipients')
                ->each(function ($line) use ($add) {
                    foreach (MimeParser::addresses(str_replace(' · Cc:', ',', (string) $line)) as [$addr, $name]) {
                        $add($addr, $name, 8);
                    }
                });
            Tenant::visibleTo($me)->whereNotNull('email')->get(['email', 'display_name'])->each(fn ($t) => $add($t->email, $t->display_name, 20));
            Owner::visibleTo($me)->whereNotNull('email')->get(['email', 'name'])->each(fn ($o) => $add($o->email, $o->name, 20));
            Vendor::query()->whereNotNull('email')->where('active', true)->get(['email', 'name'])->each(fn ($v) => $add($v->email, $v->name, 15));
            User::query()->where('is_active', true)->get(['email', 'name'])->each(fn ($u) => $add($u->email, $u->name, 30));
        } catch (\Throwable $e) {
            report($e);
        }

        uasort($list, fn ($a, $b) => $b[1] <=> $a[1]);
        $out = [];
        foreach (array_slice($list, 0, self::MAX, true) as $e => [$n]) {
            $out[] = ['n' => $n, 'e' => (string) $e];
        }

        return $out;
    }
}
