<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
use App\Models\BankTransaction;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Support\Bank\BankImportException;
use App\Support\Money;
use App\Support\Rechnung\Zahlungen;
use Illuminate\Http\Request;
use RuntimeException;

/** Zahlungen zu Rechnungen: Kontoumsatz zuordnen, Zahlung von Hand erfassen oder entfernen. Nur Administratoren. */
class InvoicePaymentController extends Controller
{
    use ScopesOwners;

    /** Kontoumsatz einer oder mehreren Rechnungen zuordnen (von „Umsätze“ oder von der Rechnung aus). */
    public function assign(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        $alloc = [];
        foreach ((array) $request->input('alloc', []) as $id => $row) {
            if (is_array($row)) {
                if (! empty($row['on'])) {
                    $alloc[(int) $id] = (string) ($row['amount'] ?? '');
                }
            } else {
                $alloc[(int) $id] = (string) $row;
            }
        }
        try {
            $r = Zahlungen::assignFromBank($tx, $alloc, $this->me());
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }
        $tx->refresh();
        $msg = Money::format($r['sum']).' vom '.$tx->booking_date->format('d.m.Y').' '.(count($r['numbers']) === 1 ? 'der Rechnung ' : 'den Rechnungen ').implode(', ', $r['numbers']).' zugeordnet.';
        if ($tx->status === 'teilweise') {
            $msg .= ' Rest '.Money::format($tx->remaining()).' noch zuordnen.';
        }

        return $this->back($request, $tx)->with('status', $msg);
    }

    /** Alle offenen Gutschriften mit eindeutigem Treffer (Rechnungsnummer und Betrag) jetzt zuordnen. */
    public function auto(Request $request)
    {
        $r = \App\Support\Rechnung\AutoZuordnung::run();
        $msg = $r['count'] > 0 ? \App\Support\Rechnung\AutoZuordnung::message($r).' Zusammen '.Money::format($r['sum']).'.' : 'Keine Zahlung passt eindeutig zu einer offenen Rechnung.';

        return (\App\Support\Bank\Ruecksprung::redirect($request) ?? redirect()->route('bank.transactions'))->with('status', $msg);
    }

    public function store(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'paid_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:190'],
        ], ['amount.required' => 'Bitte einen Betrag eintragen.', 'paid_on.required' => 'Bitte das Datum eintragen.', 'paid_on.date_format' => 'Bitte ein gültiges Datum eintragen.']);
        $amount = Money::parse($data['amount']);
        if ($amount === null) {
            return back()->withInput()->withErrors(['payment' => 'Bitte einen gültigen Betrag eintragen, z. B. 250,00.']);
        }
        try {
            Zahlungen::addManual($invoice, $amount, $data['paid_on'], $data['note'] ?? null, $this->me());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('invoices.show', $invoice)->with('status', 'Zahlung über '.Money::format($amount).' erfasst.');
    }

    public function destroy(Invoice $invoice, InvoicePayment $payment)
    {
        try {
            Zahlungen::remove($invoice, $payment, $this->me());
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route('invoices.show', $invoice)->with('status', 'Zahlung über '.Money::format($payment->amount).' entfernt.'
            .($payment->bank_transaction_id ? ' Der Betrag ist beim Kontoumsatz wieder offen.' : ''));
    }

    private function back(Request $request, BankTransaction $tx)
    {
        if ($to = \App\Support\Bank\Ruecksprung::redirect($request)) {
            return $to;
        }
        if ($request->input('ziel') === 'rechnung' && ($id = (int) $request->input('invoice')) > 0) {
            return redirect()->route('invoices.show', $id);
        }
        if ($request->input('ziel') === 'bearbeiten') {
            return redirect()->route('bank.edit', $tx);
        }
        $params = array_filter(['stand' => $request->input('stand') ?: null, 'konto' => $request->input('konto') ?: null]);

        return redirect()->to(route('bank.transactions', $params).'#umsatz-'.$tx->id);
    }
}
