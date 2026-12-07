<?php

namespace App\Support\Rechnung;

use App\Models\Invoice;
use App\Models\InvoiceCustomer;
use App\Models\InvoiceLine;
use App\Models\Owner;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Audit;
use App\Support\ERechnung\XRechnung;
use App\Support\Mail\MailService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Rechnungen schreiben, festschreiben, stornieren und versenden (Paket 45). */
class Fakturierung
{
    public static function buyerFromTenant(Tenant $t): array
    {
        $contact = $t->contacts()->where('receives_invoices', true)->whereNotNull('email')->first();

        return [
            'name' => (string) ($t->type === 'firma' ? $t->company_name : $t->display_name), 'street' => (string) $t->street, 'zip' => (string) $t->zip,
            'city' => (string) $t->city, 'email' => (string) ($contact?->email ?: $t->email), 'vat_id' => (string) $t->vat_id, 'business' => $t->type === 'firma',
        ];
    }

    public static function buyerFromOwner(Owner $o): array
    {
        return [
            'name' => (string) $o->name, 'street' => (string) $o->street, 'zip' => (string) $o->zip, 'city' => (string) $o->city,
            'email' => (string) $o->email, 'vat_id' => (string) $o->vat_id, 'business' => trim((string) $o->vat_id) !== '',
        ];
    }

    /**
     * Entwurf anlegen oder ändern.
     *
     * @param  array<string, mixed>  $d  recipient_kind, tenant_id, owner_id, buyer, issued_on, due_on, delivery_from, delivery_to, buyer_reference, note, lines
     */
    public static function save(?Invoice $inv, array $d, User $user, string $type = '380'): Invoice
    {
        if ($inv !== null && ! $inv->isDraft()) {
            throw new RuntimeException('Eine festgeschriebene Rechnung kann nicht mehr geändert werden. Bitte mit einer Gutschrift stornieren und neu schreiben.');
        }

        return DB::transaction(function () use ($inv, $d, $user, $type) {
            $mode = Aussteller::data()['inv_tax_mode'];
            // Leistungszeitraum aus den Zeiträumen der Positionen, wenn er oben nicht eingetragen ist
            if (empty($d['delivery_from'])) {
                $from = collect($d['lines'])->pluck('period_from')->filter()->min();
                $to = collect($d['lines'])->map(fn ($l) => ($l['period_to'] ?? null) ?: ($l['period_from'] ?? null))->filter()->max();
                if ($from !== null) {
                    $d['delivery_from'] = $from;
                    $d['delivery_to'] = empty($d['delivery_to']) && $to !== $from ? $to : ($d['delivery_to'] ?? null);
                }
            }
            // Ohne Zeitraum in den Positionen gilt das Rechnungsdatum als Leistungsdatum (Feld oben entfällt, Wunsch Inhaber 01.12.2026)
            if (empty($d['delivery_from'])) {
                $d['delivery_from'] = ($d['issued_on'] ?? null) ?: date('Y-m-d');
                $d['delivery_to'] = null;
            }
            // Freien Kunden auf Wunsch gleich in der Kundenliste speichern (Kundennummer K1001 …)
            if (! empty($d['save_customer']) && trim((string) ($d['buyer']['name'] ?? '')) !== '') {
                $b = $d['buyer'];
                $c = InvoiceCustomer::query()->create([
                    'number' => InvoiceCustomer::nextNumber(), 'name' => $b['name'], 'street' => $b['street'] ?: null, 'zip' => $b['zip'] ?: null, 'city' => $b['city'] ?: null,
                    'country' => ($b['country'] ?? '') ?: null, 'email' => $b['email'] ?: null, 'vat_id' => $b['vat_id'] ?: null, 'business' => ! empty($b['business']),
                ]);
                Audit::log('invoice_customer.created', $c, 'Kunde '.$c->number.' '.$c->name.' beim Rechnungsentwurf angelegt');
                $d['recipient_kind'] = 'customer';
                $d['customer_id'] = $c->id;
                $d['buyer'] = $c->toBuyer();
            }
            $attrs = [
                'recipient_kind' => $d['recipient_kind'], 'tenant_id' => $d['tenant_id'] ?? null, 'owner_id' => $d['owner_id'] ?? null, 'customer_id' => $d['customer_id'] ?? null, 'buyer' => $d['buyer'],
                'tax_mode' => $mode, 'issued_on' => $d['issued_on'] ?? null, 'due_on' => $d['due_on'] ?? null, 'delivery_from' => $d['delivery_from'] ?? null,
                'delivery_to' => $d['delivery_to'] ?? null, 'buyer_reference' => $d['buyer_reference'] ?? null, 'intro' => $d['intro'] ?? null, 'note' => $d['note'] ?? null,
            ];
            if ($inv === null) {
                $inv = Invoice::query()->create($attrs + ['type' => $type, 'status' => 'entwurf', 'created_by' => $user->id]);
            } else {
                $inv->update($attrs);
                $inv->lines()->delete();
            }
            foreach (array_values($d['lines']) as $i => $l) {
                $inv->lines()->create([
                    'pos' => $i + 1, 'name' => $l['name'], 'quantity' => $l['quantity'], 'persons' => $l['persons'] ?? null, 'unit' => $l['unit'], 'unit_net' => $l['unit_net'],
                    'period_from' => $l['period_from'] ?? null, 'period_to' => $l['period_to'] ?? null, 'detail' => $l['detail'] ?? null, 'extra' => ! empty($l['extra']),
                    'vat_rate' => $mode === 'klein' ? 0 : $l['vat_rate'], 'exemption' => $mode === 'klein' ? Berechnung::SMALL_BUSINESS : ((float) $l['vat_rate'] <= 0 ? $l['exemption'] : null),
                ]);
            }
            self::storeTotals($inv->refresh());

            return $inv->refresh();
        });
    }

    /**
     * Rechnung duplizieren (wie bei LexOffice): neuer Entwurf mit demselben Empfänger und denselben Positionen,
     * Rechnungsdatum heute, Fälligkeit nach den Rechnungsdaten. Die Vorlage bleibt unverändert.
     */
    public static function duplicate(Invoice $src, User $user, string $type = '380', ?callable $text = null): Invoice
    {
        $text ??= fn (?string $t) => $t;
        $today = date('Y-m-d');
        $days = (int) (Aussteller::data()['inv_due_days'] ?? 14);
        $lines = [];
        foreach ($src->lines()->get() as $l) {
            $lines[] = [
                'name' => (string) $text($l->name), 'quantity' => (float) $l->quantity, 'persons' => $l->persons !== null ? (float) $l->persons : null, 'unit' => $l->unit,
                'unit_net' => number_format((float) $l->unit_net, 2, '.', ''), 'period_from' => $l->period_from?->format('Y-m-d'), 'period_to' => $l->period_to?->format('Y-m-d'),
                'detail' => $text($l->detail), 'extra' => (bool) $l->extra, 'vat_rate' => (float) $l->vat_rate, 'exemption' => $l->exemption,
            ];
        }
        $copy = self::save(null, [
            'recipient_kind' => $src->recipient_kind, 'tenant_id' => $src->tenant_id, 'owner_id' => $src->owner_id, 'customer_id' => $src->customer_id,
            'buyer' => (array) $src->buyer, 'issued_on' => $today, 'due_on' => date('Y-m-d', strtotime($today.' +'.max(0, $days).' days')),
            'delivery_from' => null, 'delivery_to' => null, 'buyer_reference' => $src->buyer_reference, 'intro' => $text($src->intro),
            'note' => $src->isCredit() ? null : $text($src->note), 'lines' => $lines,
        ], $user, $type);
        if ($src->isOffer() && $type === '380') {
            $copy->update(['quote_id' => $src->id]);
        }
        Audit::log('invoice.duplicated', $copy, 'Neuer Entwurf ('.$copy->kindLabel().') aus '.$src->kindLabel().' '.($src->number ?? 'Entwurf'));

        return $copy;
    }

    /**
     * Angebot fertigstellen: Nummer AN001 …, Aussteller und Beträge einfrieren. Gültig bis = Datum + 30 Tage, wenn leer.
     * Kein Festschreiben im Sinne der Rechnung (keine E-Rechnung), nur Empfänger und Positionen müssen da sein.
     */
    public static function finalizeOffer(Invoice $inv, User $user, ?string $issuedOn = null): Invoice
    {
        if (! $inv->isOffer() || ! $inv->isDraft()) {
            throw new RuntimeException('Das Angebot ist schon fertiggestellt.');
        }
        $inv->load('lines');
        if (trim((string) (((array) $inv->buyer)['name'] ?? '')) === '' || $inv->lines->isEmpty()) {
            throw new RuntimeException('Bitte Empfänger und mindestens eine Position eintragen.');
        }
        $issued = $issuedOn ?: ($inv->issued_on?->format('Y-m-d') ?: date('Y-m-d'));

        return DB::transaction(function () use ($inv, $user, $issued) {
            $t = self::totals($inv);
            $seller = Aussteller::snapshot();
            $inv->fill([
                'number' => self::nextNumber(Invoice::TYPE_OFFER), 'seller' => $seller, 'status' => 'festgeschrieben', 'finalized_at' => now(), 'issued_on' => $issued,
                'due_on' => $inv->due_on?->format('Y-m-d') ?: date('Y-m-d', strtotime($issued.' +30 days')),
                'net' => $t['net'] / 100, 'vat' => $t['vat'] / 100, 'gross' => $t['gross'] / 100, 'tax_mode' => $seller['tax_mode'],
            ]);
            $inv->save();
            Audit::log('offer.finalized', $inv, 'Angebot '.$inv->number.' fertiggestellt: '.number_format($t['gross'] / 100, 2, ',', '.').' €', null, null, null, $user);

            return $inv->refresh();
        });
    }

    /** Angebot angenommen oder abgelehnt (oder wieder offen). */
    public static function setOfferStatus(Invoice $inv, string $status, User $user): void
    {
        if (! $inv->isOffer() || $inv->isDraft() || $inv->status === 'abgerechnet' || ! in_array($status, ['angenommen', 'abgelehnt', 'festgeschrieben'], true)) {
            throw new RuntimeException('Der Stand dieses Angebots lässt sich nicht ändern.');
        }
        $inv->update(['status' => $status]);
        Audit::log('offer.status', $inv, 'Angebot '.$inv->number.': '.Invoice::OFFER_STATUS[$status], null, null, null, $user);
    }

    /** Angebot in eine Rechnung umwandeln: neuer Rechnungsentwurf mit denselben Positionen, Angebot gilt als „In Rechnung gestellt“. */
    public static function offerToInvoice(Invoice $offer, User $user): Invoice
    {
        if (! $offer->isOffer() || $offer->isDraft() || $offer->status === 'abgerechnet') {
            throw new RuntimeException('Aus diesem Angebot kann keine Rechnung erstellt werden.');
        }

        return DB::transaction(function () use ($offer, $user) {
            $inv = self::duplicate($offer, $user, '380');
            $inv->update(['note' => trim('Gemäß unserem Angebot '.$offer->number.' vom '.$offer->issued_on?->format('d.m.Y').".\n".(string) $inv->note)]);
            $offer->update(['status' => 'abgerechnet']);
            Audit::log('offer.invoiced', $offer, 'Angebot '.$offer->number.' in Rechnung umgewandelt (Entwurf '.$inv->id.')', null, null, null, $user);

            return $inv->refresh();
        });
    }

    /** @return array{groups: array, net: int, vat: int, gross: int} */
    public static function totals(Invoice $inv): array
    {
        $lines = [];
        foreach ($inv->lines()->get() as $l) {
            $lines[] = ['net' => $l->netCents(), 'rate' => (float) $l->vat_rate, 'exemption' => $l->exemption];
        }

        return Berechnung::summary($lines);
    }

    private static function storeTotals(Invoice $inv): void
    {
        $t = self::totals($inv);
        $inv->update(['net' => $t['net'] / 100, 'vat' => $t['vat'] / 100, 'gross' => $t['gross'] / 100]);
    }

    /**
     * Nächste Nummer wie in der Rechnungsvorlage: RE019, RE020 … bzw. GS001 für Gutschriften, fortlaufend über die Jahre.
     * Rechnungen beginnen frühestens bei „Nächste Rechnungsnummer“ aus den Rechnungsdaten (Vorbelegung 19, Wunsch Inhaber 01.12.2026).
     */
    public static function nextNumber(string $type, int $year = 0): string
    {
        $prefix = match ($type) {
            '381' => 'GS',
            Invoice::TYPE_OFFER => 'AN',
            default => 'RE',
        };
        $max = 0;
        foreach (Invoice::query()->where('number', 'like', $prefix.'%')->lockForUpdate()->pluck('number') as $n) {
            if (preg_match('/^'.$prefix.'(\d+)$/', (string) $n, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }
        $start = $type === '380' ? max(1, (int) Aussteller::data()['inv_next_number']) : 1;

        return sprintf('%s%03d', $prefix, max($max + 1, $start));
    }

    /** Festschreiben: prüft die Pflichtangaben, vergibt die Nummer, friert Aussteller und Beträge ein und erzeugt die XRechnung (bei Unternehmen). */
    public static function finalize(Invoice $inv, User $user, ?string $issuedOn = null): Invoice
    {
        if (! $inv->isDraft()) {
            throw new RuntimeException('Die Rechnung ist schon festgeschrieben.');
        }
        $inv->load('lines');
        $seller = Aussteller::snapshot();
        $issued = $issuedOn ?: ($inv->issued_on?->format('Y-m-d') ?: date('Y-m-d'));
        $inv->issued_on = $issued;
        if ($inv->due_on === null) {
            $inv->due_on = date('Y-m-d', strtotime($issued.' +'.(int) $seller['due_days'].' days'));
        }
        $errors = Pflicht::check($inv, $seller, $issued);
        if ($errors !== []) {
            throw new RuntimeException("Die Rechnung kann noch nicht festgeschrieben werden:\n- ".implode("\n- ", $errors));
        }

        return DB::transaction(function () use ($inv, $user, $seller, $issued) {
            $t = self::totals($inv);
            $inv->fill([
                'number' => self::nextNumber('380', (int) substr($issued, 0, 4)), 'seller' => $seller, 'status' => 'festgeschrieben', 'finalized_at' => now(),
                'issued_on' => $issued, 'net' => $t['net'] / 100, 'vat' => $t['vat'] / 100, 'gross' => $t['gross'] / 100, 'tax_mode' => $seller['tax_mode'],
            ]);
            $inv->save();
            self::attachXml($inv);
            Audit::log('invoice.finalized', $inv, 'Rechnung '.$inv->number.' festgeschrieben: '.number_format($t['gross'] / 100, 2, ',', '.').' €');

            return $inv->refresh();
        });
    }

    private static function attachXml(Invoice $inv): void
    {
        if (empty(((array) $inv->buyer)['business'])) {
            return; // an Privatpersonen ist keine E-Rechnung nötig
        }
        $xml = RechnungXml::build($inv->refresh());
        $errors = XRechnung::schemaErrors($xml);
        if ($errors !== []) {
            throw new RuntimeException('Die E-Rechnung ist nicht gültig: '.implode(' ', $errors));
        }
        $inv->update(['xml' => $xml]);
    }

    /** Stornieren: erzeugt eine Gutschrift über denselben Betrag. Die Rechnung gilt danach als storniert. */
    public static function credit(Invoice $orig, User $user, ?string $issuedOn = null): Invoice
    {
        if ($orig->isCredit() || $orig->isDraft() || $orig->status === 'storniert' || $orig->number === null) {
            throw new RuntimeException('Diese Rechnung kann nicht storniert werden.');
        }
        // Wie bei LexOffice: erst die Zahlungen lösen, sonst hinge Geld an einer stornierten Rechnung und der Kontoumsatz gälte als erledigt
        if (Zahlungen::ready() && $orig->payments()->exists()) {
            throw new RuntimeException('Zu dieser Rechnung sind schon Zahlungen erfasst ('.\App\Support\Money::format($orig->paidAmount()).'). Bitte die Zahlungen unten zuerst entfernen, dann stornieren.');
        }
        $issued = $issuedOn ?: date('Y-m-d');

        return DB::transaction(function () use ($orig, $user, $issued) {
            $c = Invoice::query()->create([
                'type' => '381', 'status' => 'festgeschrieben', 'recipient_kind' => $orig->recipient_kind, 'tenant_id' => $orig->tenant_id, 'owner_id' => $orig->owner_id, 'customer_id' => $orig->customer_id,
                'buyer' => $orig->buyer, 'seller' => $orig->seller, 'tax_mode' => $orig->tax_mode, 'issued_on' => $issued, 'due_on' => $issued,
                'delivery_from' => $orig->delivery_from, 'delivery_to' => $orig->delivery_to, 'buyer_reference' => $orig->buyer_reference, 'intro' => null,
                'note' => 'Gutschrift zur Rechnung '.$orig->number.' vom '.$orig->issued_on->format('d.m.Y'), 'original_id' => $orig->id,
                'net' => $orig->net, 'vat' => $orig->vat, 'gross' => $orig->gross, 'finalized_at' => now(), 'created_by' => $user->id,
            ]);
            foreach ($orig->lines()->get() as $l) {
                $c->lines()->create($l->only(['pos', 'name', 'quantity', 'persons', 'unit', 'unit_net', 'period_from', 'period_to', 'detail', 'extra', 'vat_rate', 'exemption']));
            }
            $c->update(['number' => self::nextNumber('381', (int) substr($issued, 0, 4))]);
            self::attachXml($c->refresh());
            $orig->update(['status' => 'storniert']);
            Audit::log('invoice.credited', $c, 'Gutschrift '.$c->number.' zur Rechnung '.$orig->number);

            return $c->refresh();
        });
    }

    public static function markSent(Invoice $inv): void
    {
        if ($inv->status === 'festgeschrieben') {
            $inv->update(['status' => 'versendet', 'sent_on' => date('Y-m-d')]);
        }
    }

    public static function fileName(Invoice $inv, string $ext): string
    {
        return $inv->kindLabel().'-'.preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($inv->number ?? 'Entwurf-'.$inv->id)).'.'.$ext;
    }

    /** PDF im Aussehen der Rechnungsvorlage (RechnungPdf). Entwürfe sind als Entwurf gekennzeichnet. */
    public static function pdf(Invoice $inv): string
    {
        return RechnungPdf::render($inv->loadMissing('lines'), self::totals($inv));
    }

    /** Rechnung per E-Mail mit PDF (und bei Unternehmen der XRechnung) senden. Gibt einen Fehlertext zurück oder null. */
    public static function sendMail(Invoice $inv, User $user, string $to, string $subject, string $body): ?string
    {
        if ($inv->number === null) {
            return 'Der Entwurf muss zuerst festgeschrieben werden.';
        }
        $attach = [['name' => self::fileName($inv, 'pdf'), 'data' => self::pdf($inv), 'mime' => 'application/pdf']];
        if ($inv->xml) {
            $attach[] = ['name' => self::fileName($inv, 'xml'), 'data' => (string) $inv->xml, 'mime' => 'application/xml'];
        }
        $log = MailService::send([$to], $subject, $body, $attach, ['kind' => 'erechnung', 'tenant_id' => $inv->tenant_id], $user, true);
        if ($log->status !== 'gesendet') {
            return MailService::friendlyError((string) $log->error);
        }
        self::markSent($inv);

        return null;
    }
}
