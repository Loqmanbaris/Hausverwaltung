<?php

namespace App\Http\Controllers;

use App\Models\InvoiceCustomer;
use App\Support\Audit;
use App\Support\Rechnung\Berechnung;
use Illuminate\Http\Request;

/** Kunden für Rechnungen anlegen, ändern, löschen. Nur für Administratoren (wie Rechnungen). */
class InvoiceCustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $customers = InvoiceCustomer::query()->withCount('invoices')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('number', 'like', '%'.$q.'%')->orWhere('city', 'like', '%'.$q.'%')))
            ->orderBy('name')->limit(500)->get();

        return view('invoices.customers.index', ['customers' => $customers, 'q' => $q]);
    }

    public function create()
    {
        return view('invoices.customers.form', ['c' => null, 'number' => InvoiceCustomer::nextNumber()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $c = InvoiceCustomer::query()->create($data + ['number' => InvoiceCustomer::nextNumber()]);
        Audit::log('invoice_customer.created', $c, 'Kunde '.$c->number.' '.$c->name.' angelegt');

        return redirect()->route('invoices.customers.index')->with('status', 'Der Kunde '.$c->name.' ('.$c->number.') ist gespeichert.');
    }

    public function edit(InvoiceCustomer $customer)
    {
        return view('invoices.customers.form', ['c' => $customer, 'number' => $customer->number]);
    }

    public function update(Request $request, InvoiceCustomer $customer)
    {
        $customer->update($this->validated($request));
        Audit::log('invoice_customer.updated', $customer, 'Kunde '.$customer->number.' '.$customer->name.' geändert');

        return redirect()->route('invoices.customers.index')->with('status', 'Gespeichert. Neue Rechnungen nehmen die geänderte Anschrift, schon geschriebene bleiben, wie sie sind.');
    }

    public function destroy(InvoiceCustomer $customer)
    {
        $name = $customer->name;
        Audit::log('invoice_customer.deleted', $customer, 'Kunde '.$customer->number.' '.$name.' gelöscht');
        $customer->delete(); // Rechnungen behalten ihre Anschrift (buyer), die Verknüpfung wird leer

        return redirect()->route('invoices.customers.index')->with('status', 'Der Kunde '.$name.' ist gelöscht. Seine Rechnungen bleiben erhalten.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:190'], 'street' => ['nullable', 'string', 'max:190'], 'zip' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:120'], 'country' => ['nullable', 'string', 'max:60'], 'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'], 'vat_id' => ['nullable', 'string', 'max:20'], 'note' => ['nullable', 'string', 'max:2000'],
        ], ['name.required' => 'Bitte den Namen des Kunden eingeben.']);
        $d = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $d);
        $d['vat_id'] = strtoupper(preg_replace('/\s+/', '', (string) ($d['vat_id'] ?? '')) ?? '') ?: null;
        if ($d['vat_id'] !== null && ! Berechnung::validBuyerVatId($d['vat_id'])) {
            back()->withInput()->withErrors(['vat_id' => 'Die USt-IdNr. sieht nicht richtig aus (Ländercode und Nummer).'])->throwResponse();
        }
        $d['business'] = $request->boolean('business');

        return $d;
    }
}
