<?php

namespace App\Support\Rechnung;

use App\Models\BankTransaction;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use App\Support\Audit;
use App\Support\Bank\BankImportException;
use App\Support\Bank\BankService;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Zahlungen zu Rechnungen (Arbeitsablauf wie bei LexOffice): Kontoumsatz einer oder mehreren Rechnungen zuordnen,
 * Teilzahlungen, Zahlung von Hand erfassen. Die Rechnung ist bezahlt, sobald die Zahlungen den Bruttobetrag erreichen.
 */
class Zahlungen
{
    public static function ready(): bool
    {
        try {
            return Schema::hasTable('invoice_payments');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return Collection<int, Invoice> offene (auch teilweise bezahlte) Rechnungen, älteste zuerst */
    public static function openInvoices(): Collection
    {
        if (! self::ready()) {
            return collect();
        }

        return Invoice::query()->where('type', '380')->whereNotNull('number')->whereIn('status', ['festgeschrieben', 'versendet'])
            ->whereNull('paid_on')->with('payments')->orderBy('issued_on')->orderBy('id')->get()
            ->filter(fn (Invoice $i) => $i->openAmount() > 0.004)->values();
    }

    /** paid_on nach den Zahlungen setzen: Tag der letzten Zahlung, wenn alles bezahlt ist, sonst leer. */
    public static function sync(Invoice $inv): void
    {
        $inv->unsetRelation('payments');
        $paid = $inv->paidAmount();
        $date = null;
        if ($inv->type === '380' && $paid > 0.004 && (float) $inv->gross - $paid <= 0.004) {
            $date = $inv->payments()->max('paid_on');
            $date = $date ? substr((string) $date, 0, 10) : date('Y-m-d');
        }
        if (($inv->paid_on?->format('Y-m-d')) !== $date) {
            $inv->update(['paid_on' => $date]);
        }
    }

    /**
     * Gutschrift auf dem Konto einer oder mehreren Rechnungen zuordnen.
     *
     * @param  array<int|string, mixed>  $alloc  Rechnungs-ID => Betrag (deutsche Schreibweise erlaubt)
     * @param  string  $source  bank = von Hand zugeordnet, auto = automatisch (eindeutiger Treffer, siehe AutoZuordnung)
     * @return array{count: int, sum: float, numbers: string[]}
     *
     * @throws BankImportException
     */
    public static function assignFromBank(BankTransaction $tx, array $alloc, ?User $user, string $source = 'bank'): array
    {
        if ((float) $tx->amount <= 0) {
            throw new BankImportException('Nur Gutschriften (Eingänge) können Rechnungen zugeordnet werden.');
        }
        if (! in_array($tx->status, ['offen', 'teilweise'], true)) {
            throw new BankImportException('Dieser Umsatz ist schon erledigt.');
        }
        $rows = [];
        foreach ($alloc as $id => $raw) {
            $amount = Money::parse((string) $raw);
            if ($amount === null || (float) $amount <= 0) {
                continue;
            }
            $inv = Invoice::query()->find((int) $id);
            if ($inv === null || ! $inv->isPayable()) {
                throw new BankImportException('Eine der Rechnungen kann nicht bezahlt werden (Entwurf, Gutschrift oder storniert).');
            }
            $open = $inv->openAmount();
            if ((float) $amount - $open > 0.004) {
                throw new BankImportException('Rechnung '.$inv->number.': höchstens '.Money::format($open).' offen.');
            }
            $rows[] = ['invoice' => $inv, 'amount' => $amount];
        }
        if ($rows === []) {
            throw new BankImportException('Bitte mindestens eine Rechnung mit Betrag auswählen.');
        }
        $sum = round(array_sum(array_map(fn ($r) => (float) $r['amount'], $rows)), 2);
        $remaining = $tx->remaining();
        if ($sum - $remaining > 0.004) {
            throw new BankImportException('Die Summe ('.Money::format($sum).') ist höher als der offene Betrag des Umsatzes ('.Money::format($remaining).').');
        }

        $auto = $source === 'auto';
        DB::transaction(function () use ($tx, $rows, $user, $auto) {
            foreach ($rows as $r) {
                $p = InvoicePayment::create([
                    'invoice_id' => $r['invoice']->id, 'bank_transaction_id' => $tx->id, 'paid_on' => $tx->booking_date->format('Y-m-d'),
                    'amount' => $r['amount'], 'source' => $auto ? 'auto' : 'bank',
                    'note' => $tx->counterparty_name ? mb_substr('Kontoauszug: '.$tx->counterparty_name, 0, 190) : 'Kontoauszug', 'created_by' => $user?->id,
                ]);
                self::sync($r['invoice']);
                Audit::log('invoice.payment', $p, 'Zahlung zur Rechnung '.$r['invoice']->number.': '.Money::format($r['amount']).' aus Kontoumsatz vom '.$tx->booking_date->format('d.m.Y')
                    .($auto ? ' (automatisch: Rechnungsnummer und Betrag passen)' : ''), null, null, $auto ? 'Automatisch' : null, $user);
            }
            $tx->unsetRelation('invoicePayments');
            BankService::refreshStatus($tx->refresh());
        });

        return ['count' => count($rows), 'sum' => $sum, 'numbers' => array_map(fn ($r) => (string) $r['invoice']->number, $rows)];
    }

    /** Zahlung von Hand erfassen (bar, Verrechnung, anderes Konto). */
    public static function addManual(Invoice $inv, string $amount, string $date, ?string $note, User $user): InvoicePayment
    {
        if (! $inv->isPayable()) {
            throw new RuntimeException('Diese Rechnung kann nicht bezahlt werden.');
        }
        $open = $inv->openAmount();
        if ((float) $amount <= 0 || (float) $amount - $open > 0.004) {
            throw new RuntimeException('Der Betrag muss größer als 0 und höchstens '.Money::format($open).' sein.');
        }

        return DB::transaction(function () use ($inv, $amount, $date, $note, $user) {
            $p = InvoicePayment::create([
                'invoice_id' => $inv->id, 'bank_transaction_id' => null, 'paid_on' => $date, 'amount' => $amount, 'source' => 'hand',
                'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 190) : null, 'created_by' => $user->id,
            ]);
            self::sync($inv);
            Audit::log('invoice.payment', $p, 'Zahlung zur Rechnung '.$inv->number.' von Hand erfasst: '.Money::format($amount).' am '.date('d.m.Y', strtotime($date)), null, null, null, $user);

            return $p;
        });
    }

    /** Eine Zahlung zurücknehmen. Kam sie aus einem Kontoumsatz, ist dieser Betrag dort wieder offen. */
    public static function remove(Invoice $inv, InvoicePayment $p, User $user): void
    {
        if ((int) $p->invoice_id !== (int) $inv->id) {
            throw new RuntimeException('Diese Zahlung gehört nicht zu dieser Rechnung.');
        }
        DB::transaction(function () use ($inv, $p, $user) {
            Audit::log('invoice.payment_removed', $p, 'Zahlung zur Rechnung '.$inv->number.' entfernt: '.Money::format($p->amount).' vom '.$p->paid_on->format('d.m.Y'), null, null, null, $user);
            $txId = $p->bank_transaction_id;
            if ($p->source === 'auto' && $txId) {
                self::stopAuto((int) $txId);
            }
            $p->delete();
            self::sync($inv);
            if ($txId && ($tx = BankTransaction::query()->find($txId))) {
                BankService::refreshStatus($tx);
            }
        });
    }

    /** Alle Rechnungszahlungen eines Umsatzes zurücknehmen (beim „Zurücksetzen“ des Umsatzes). */
    public static function removeForTransaction(BankTransaction $tx): void
    {
        if (! self::ready()) {
            return;
        }
        foreach (InvoicePayment::query()->where('bank_transaction_id', $tx->id)->get() as $p) {
            if ($p->source === 'auto') {
                self::stopAuto((int) $tx->id);
            }
            $inv = Invoice::query()->find($p->invoice_id);
            $p->delete();
            if ($inv) {
                self::sync($inv);
            }
        }
    }

    /** Eine automatische Zuordnung wurde zurückgenommen: diesen Umsatz nicht noch einmal automatisch zuordnen. */
    private static function stopAuto(int $txId): void
    {
        if (Schema::hasColumn('bank_transactions', 'invoice_auto_off')) {
            DB::table('bank_transactions')->where('id', $txId)->update(['invoice_auto_off' => true]);
        }
    }

    /** Summe der Rechnungszahlungen eines Umsatzes. */
    public static function sumForTransaction(int $txId): float
    {
        return self::ready() ? round((float) DB::table('invoice_payments')->where('bank_transaction_id', $txId)->sum('amount'), 2) : 0.0;
    }

    /**
     * „Als bezahlt markieren“: Rest als Zahlung von Hand (heute). „Wieder offen“: Zahlungen von Hand entfernen.
     *
     * @return string Meldung
     */
    public static function togglePaid(Invoice $inv, User $user): string
    {
        if (! self::ready()) {
            $inv->update(['paid_on' => $inv->paid_on === null ? date('Y-m-d') : null]);

            return $inv->paid_on === null ? 'Als offen markiert.' : 'Als bezahlt markiert.';
        }
        $open = $inv->openAmount();
        if ($open > 0.004) {
            self::addManual($inv, number_format($open, 2, '.', ''), date('Y-m-d'), 'Als bezahlt markiert', $user);

            return 'Als bezahlt markiert ('.Money::format($open).' als Zahlung von Hand erfasst).';
        }
        $manual = $inv->payments()->where('source', 'hand')->get();
        if ($manual->isEmpty()) {
            throw new RuntimeException('Die Rechnung ist über Kontoumsätze bezahlt. Bitte die Zahlung unten einzeln entfernen.');
        }
        foreach ($manual as $p) {
            self::remove($inv, $p, $user);
        }
        $inv->refresh();

        return $inv->openAmount() > 0.004 ? 'Zahlungen von Hand entfernt. Offen: '.Money::format($inv->openAmount()).'.' : 'Als offen markiert.';
    }
}
