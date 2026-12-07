<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceCustomer;
use App\Models\Owner;
use App\Models\Tenant;
use App\Support\Money;
use App\Support\Rechnung\Aussteller;
use App\Support\Rechnung\Berechnung;
use App\Support\Rechnung\Fakturierung;
use App\Support\Rechnung\Pflicht;
use App\Support\Rechnung\Zahlungen;
use App\Support\Settings;
use Illuminate\Http\Request;
use RuntimeException;

/** Rechnungen schreiben (Paket 45). Nur für Administratoren. */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $ready = Zahlungen::ready();
        $all = Invoice::query()->whereIn('type', ['380', '381'])->when($ready, fn ($q) => $q->with('payments'))
            ->orderByRaw('case when number is null then 0 else 1 end')->orderByDesc('issued_on')->orderByDesc('id')->limit(500)->get();
        $today = date('Y-m-d');
        // Im laufenden Jahr eingegangene Zahlungen (über alle Rechnungen, nicht nur die angezeigten)
        $paidYear = $ready ? (float) \App\Models\InvoicePayment::query()->whereBetween('paid_on', [date('Y').'-01-01', date('Y').'-12-31'])->sum('amount') : 0.0;
        // Suche nach Nummer, Empfänger oder Betrag (wie bei LexOffice oben in der Liste)
        $q = trim(mb_substr((string) $request->query('suche', ''), 0, 60));
        $full = $all;
        if ($q !== '') {
            $amount = Money::parse($q);
            $needle = mb_strtolower($q);
            $all = $all->filter(fn (Invoice $i) => str_contains(mb_strtolower((string) $i->number), $needle)
                || str_contains(mb_strtolower((string) (((array) $i->buyer)['name'] ?? '')), $needle)
                || ($amount !== null && (abs((float) $i->gross - (float) $amount) < 0.005 || abs($i->openAmount() - (float) $amount) < 0.005)))->values();
        }
        $open = $all->filter(fn (Invoice $i) => $i->openAmount() > 0.004);
        $overdue = $open->filter(fn (Invoice $i) => $i->due_on !== null && $i->due_on->format('Y-m-d') < $today);
        $fullOpen = $full->filter(fn (Invoice $i) => $i->openAmount() > 0.004);
        $fullOverdue = $fullOpen->filter(fn (Invoice $i) => $i->due_on !== null && $i->due_on->format('Y-m-d') < $today);
        $tab = (string) $request->query('stand', 'alle');
        $tabs = [
            'alle' => ['Alle', $all],
            'entwurf' => ['Entwürfe', $all->filter(fn (Invoice $i) => $i->isDraft())],
            'offen' => ['Offen', $open],
            'ueberfaellig' => ['Überfällig', $overdue],
            'bezahlt' => ['Bezahlt', $all->filter(fn (Invoice $i) => $i->payState($today) === 'bezahlt')],
        ];
        if (! isset($tabs[$tab])) {
            $tab = 'alle';
        }

        return view('invoices.index', [
            'invoices' => $tabs[$tab][1]->values(), 'tabs' => $tabs, 'tab' => $tab, 'today' => $today, 'q' => $q, 'paidYear' => $paidYear, 'issues' => Aussteller::issues(),
            // Summen oben immer über alle Rechnungen, unabhängig von der Suche
            'openSum' => (float) $fullOpen->sum(fn (Invoice $i) => $i->openAmount()), 'openCount' => $fullOpen->count(),
            'overdueSum' => (float) $fullOverdue->sum(fn (Invoice $i) => $i->openAmount()), 'overdueCount' => $fullOverdue->count(),
        ]);
    }

    public function create()
    {
        $d = Aussteller::data();

        return view('invoices.form', $this->formData(null) + ['defaults' => ['due_days' => (int) $d['inv_due_days']], 'docType' => '380']);
    }

    /** Angebote (wie bei LexOffice): Liste mit Stand */
    public function offers(Request $request)
    {
        $all = Invoice::query()->where('type', Invoice::TYPE_OFFER)
            ->orderByRaw('case when number is null then 0 else 1 end')->orderByDesc('issued_on')->orderByDesc('id')->limit(500)->get();
        $today = date('Y-m-d');
        $q = trim(mb_substr((string) $request->query('suche', ''), 0, 60));
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $all = $all->filter(fn (Invoice $i) => str_contains(mb_strtolower((string) $i->number), $needle) || str_contains(mb_strtolower((string) (((array) $i->buyer)['name'] ?? '')), $needle))->values();
        }
        $open = $all->filter(fn (Invoice $i) => in_array($i->status, ['festgeschrieben', 'versendet'], true));
        $tabs = [
            'alle' => ['Alle', $all],
            'entwurf' => ['Entwürfe', $all->filter(fn (Invoice $i) => $i->isDraft())],
            'offen' => ['Offen', $open],
            'angenommen' => ['Angenommen', $all->filter(fn (Invoice $i) => $i->status === 'angenommen')],
            'abgelehnt' => ['Abgelehnt', $all->filter(fn (Invoice $i) => $i->status === 'abgelehnt')],
            'abgerechnet' => ['In Rechnung gestellt', $all->filter(fn (Invoice $i) => $i->status === 'abgerechnet')],
        ];
        $tab = isset($tabs[(string) $request->query('stand')]) ? (string) $request->query('stand') : 'alle';
        $won = $all->filter(fn (Invoice $i) => in_array($i->status, ['angenommen', 'abgerechnet'], true));

        return view('invoices.offers', [
            'offers' => $tabs[$tab][1]->values(), 'tabs' => $tabs, 'tab' => $tab, 'today' => $today, 'q' => $q,
            'openSum' => (float) $open->sum('gross'), 'openCount' => $open->count(), 'wonSum' => (float) $won->sum('gross'), 'wonCount' => $won->count(),
        ]);
    }

    public function createOffer()
    {
        return view('invoices.form', $this->formData(null) + ['defaults' => ['due_days' => 30], 'docType' => Invoice::TYPE_OFFER]);
    }

    /** Angebot: angenommen, abgelehnt oder wieder offen */
    public function offerStatus(Request $request, Invoice $invoice)
    {
        try {
            Fakturierung::setOfferStatus($invoice, (string) $request->input('status'), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['finalize' => $e->getMessage()]);
        }

        return back()->with('status', 'Angebot '.$invoice->number.': '.$invoice->refresh()->statusLabel().'.');
    }

    /** Angebot in Rechnung umwandeln */
    public function offerToInvoice(Request $request, Invoice $invoice)
    {
        try {
            $inv = Fakturierung::offerToInvoice($invoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['finalize' => $e->getMessage()]);
        }

        return redirect()->route('invoices.edit', $inv)->with('status', 'Rechnungsentwurf aus Angebot '.$invoice->number.' angelegt. Prüfe ihn und schreibe ihn dann fest.');
    }

    public function store(Request $request)
    {
        $errors = [];
        $data = $this->parse($request, $errors);
        if ($errors !== []) {
            return back()->withInput()->withErrors($errors);
        }
        $type = $request->input('doc_type') === Invoice::TYPE_OFFER ? Invoice::TYPE_OFFER : '380';
        $inv = Fakturierung::save(null, $data, $request->user(), $type);
        if ($request->input('go') === 'stay') {
            return redirect()->route('invoices.edit', $inv)->with('status', 'Zwischengespeichert.');
        }

        return redirect()->route('invoices.show', $inv)->with('status', $inv->isOffer() ? 'Das Angebot ist als Entwurf gespeichert. Prüfe es und stelle es dann fertig.' : 'Der Entwurf ist gespeichert. Prüfe ihn und schreibe ihn dann fest.');
    }

    public function edit(Invoice $invoice)
    {
        abort_unless($invoice->isDraft(), 404);

        return view('invoices.form', $this->formData($invoice) + ['defaults' => ['due_days' => $invoice->isOffer() ? 30 : (int) Aussteller::data()['inv_due_days']], 'docType' => $invoice->type]);
    }

    public function update(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->isDraft(), 404);
        $errors = [];
        $data = $this->parse($request, $errors);
        if ($errors !== []) {
            return back()->withInput()->withErrors($errors);
        }
        Fakturierung::save($invoice, $data, $request->user());
        if ($request->input('go') === 'stay') {
            return redirect()->route('invoices.edit', $invoice)->with('status', 'Zwischengespeichert.');
        }
        if ($invoice->isTemplate() && ($rec = \App\Models\RecurringInvoice::query()->where('template_id', $invoice->id)->first())) {
            return redirect()->route('recurring_invoices.edit', $rec)->with('status', 'Die Vorlage ist gespeichert.');
        }

        return redirect()->route('invoices.show', $invoice)->with('status', 'Gespeichert.');
    }

    public function show(Invoice $invoice)
    {
        if ($invoice->isTemplate() && ($rec = \App\Models\RecurringInvoice::query()->where('template_id', $invoice->id)->first())) {
            return redirect()->route('recurring_invoices.edit', $rec);
        }
        $invoice->load('lines');
        $seller = $invoice->seller ?: Aussteller::snapshot();

        // Zahlungen und passende Kontoumsätze (offene Gutschriften der letzten 12 Monate)
        $matches = [];
        if (Zahlungen::ready()) {
            $invoice->load('payments.transaction');
            if ($invoice->openAmount() > 0.004) {
                $since = date('Y-m-d', strtotime(($invoice->issued_on?->format('Y-m-d') ?? date('Y-m-d')).' -30 days'));
                $txs = \App\Models\BankTransaction::query()->whereIn('status', ['offen', 'teilweise'])->where('amount', '>', 0)
                    ->where('booking_date', '>=', max($since, date('Y-m-d', strtotime('-12 months'))))->with('invoicePayments')->orderByDesc('booking_date')->limit(500)->get();
                $matches = \App\Support\Rechnung\ZahlungMatcher::forInvoice($invoice, $txs);
            }
        }

        return view('invoices.show', [
            'inv' => $invoice, 'sum' => Fakturierung::totals($invoice), 'seller' => $seller,
            'matches' => $matches, 'paymentsReady' => Zahlungen::ready(),
            'problems' => $invoice->isDraft() && ! $invoice->isOffer() ? Pflicht::check($invoice, $seller, date('Y-m-d')) : [],
            'original' => $invoice->original_id ? Invoice::query()->find($invoice->original_id) : null,
            'credit' => $invoice->isCredit() || $invoice->isOffer() ? null : Invoice::query()->where('original_id', $invoice->id)->first(),
            'fromOffer' => $invoice->quote_id ? Invoice::query()->find($invoice->quote_id) : null,
            'offerInvoice' => $invoice->isOffer() ? Invoice::query()->where('quote_id', $invoice->id)->latest('id')->first() : null,
        ]);
    }

    public function finalize(Request $request, Invoice $invoice)
    {
        $date = $request->input('issued_on');
        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;
        try {
            if ($invoice->isOffer()) {
                $inv = Fakturierung::finalizeOffer($invoice, $request->user(), $date);

                return redirect()->route('invoices.show', $inv)->with('status', 'Das Angebot '.$inv->number.' ist fertig. Du kannst es jetzt als PDF herunterladen oder per E-Mail senden.');
            }
            abort_if($invoice->isTemplate(), 404);
            $inv = Fakturierung::finalize($invoice, $request->user(), $date);
        } catch (RuntimeException $e) {
            return back()->withErrors(['finalize' => $e->getMessage()]);
        }

        return redirect()->route('invoices.show', $inv)->with('status', 'Die Rechnung '.$inv->number.' ist festgeschrieben und kann nicht mehr geändert werden.');
    }

    public function destroy(Invoice $invoice)
    {
        abort_unless($invoice->isDraft() && ! $invoice->isTemplate(), 404);
        $offer = $invoice->isOffer();
        $invoice->delete();

        return redirect()->route($offer ? 'offers.index' : 'invoices.index')->with('status', 'Der Entwurf wurde gelöscht.');
    }

    public function credit(Request $request, Invoice $invoice)
    {
        try {
            $c = Fakturierung::credit($invoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['finalize' => $e->getMessage()]);
        }

        return redirect()->route('invoices.show', $c)->with('status', 'Die Gutschrift '.$c->number.' ist erstellt. Die Rechnung '.$invoice->number.' gilt als storniert.');
    }

    /** Neuer Entwurf als Kopie (Empfänger und Positionen übernehmen). */
    public function duplicate(Request $request, Invoice $invoice)
    {
        abort_if($invoice->isTemplate(), 404);
        $copy = Fakturierung::duplicate($invoice->load('lines'), $request->user(), $invoice->isOffer() ? Invoice::TYPE_OFFER : '380');

        return redirect()->route('invoices.edit', $copy)->with('status', 'Kopie von '.$invoice->kindLabel().' '.($invoice->number ?? '(Entwurf)').' als neuer Entwurf angelegt. Prüfe Datum und Positionen und speichere.');
    }

    public function paid(Request $request, Invoice $invoice)
    {
        abort_if($invoice->number === null || $invoice->isCredit() || $invoice->isOffer(), 404);
        try {
            $msg = Zahlungen::togglePaid($invoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', $msg);
    }

    public function sent(Invoice $invoice)
    {
        abort_if($invoice->number === null, 404);
        Fakturierung::markSent($invoice);

        return back()->with('status', 'Als versendet markiert.');
    }

    public function mail(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['to' => ['required', 'email', 'max:190'], 'subject' => ['required', 'string', 'max:190'], 'body' => ['required', 'string', 'max:5000']]);
        $err = Fakturierung::sendMail($invoice, $request->user(), $data['to'], $data['subject'], $data['body']);
        if ($err !== null) {
            return back()->withInput()->withErrors(['mail' => $err]);
        }

        return back()->with('status', 'Die E-Mail mit der '.$invoice->kindLabel().' ist versendet.');
    }

    public function pdf(Invoice $invoice)
    {
        return response(Fakturierung::pdf($invoice), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.Fakturierung::fileName($invoice, 'pdf').'"']);
    }

    public function xml(Invoice $invoice)
    {
        abort_if($invoice->xml === null, 404);

        return response((string) $invoice->xml, 200, ['Content-Type' => 'application/xml; charset=utf-8', 'Content-Disposition' => 'attachment; filename="'.Fakturierung::fileName($invoice, 'xml').'"']);
    }

    public function view(Invoice $invoice)
    {
        $invoice->load('lines');

        return view('invoices.print', ['inv' => $invoice, 'sum' => Fakturierung::totals($invoice)]);
    }

    public function settings()
    {
        return view('invoices.settings', ['d' => Aussteller::data(), 'issues' => Aussteller::issues()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'inv_name' => ['nullable', 'string', 'max:190'], 'inv_street' => ['nullable', 'string', 'max:190'], 'inv_zip' => ['nullable', 'string', 'max:10'],
            'inv_city' => ['nullable', 'string', 'max:120'], 'inv_phone' => ['nullable', 'string', 'max:60'], 'inv_email' => ['nullable', 'email', 'max:190'],
            'inv_vat_id' => ['nullable', 'string', 'max:20'], 'inv_tax_number' => ['nullable', 'string', 'max:30'], 'inv_iban' => ['nullable', 'string', 'max:40'],
            'inv_bic' => ['nullable', 'string', 'max:15'], 'inv_holder' => ['nullable', 'string', 'max:190'], 'inv_due_days' => ['nullable', 'integer', 'min:0', 'max:180'],
            'inv_tax_mode' => ['required', 'in:regel,klein'], 'inv_note' => ['nullable', 'string', 'max:1000'],
            'inv_brand' => ['nullable', 'string', 'max:40'], 'inv_brand_sub' => ['nullable', 'string', 'max:40'], 'inv_bank_name' => ['nullable', 'string', 'max:120'],
            'inv_intro' => ['nullable', 'string', 'max:300'], 'inv_thanks' => ['nullable', 'string', 'max:300'], 'inv_next_number' => ['nullable', 'integer', 'min:1', 'max:999999'],
        ]);
        $values = [];
        foreach (array_keys(Aussteller::FIELDS) as $k) {
            $values[$k] = isset($data[$k]) ? trim((string) $data[$k]) : '';
        }
        $values['inv_vat_id'] = strtoupper(preg_replace('/\s+/', '', $values['inv_vat_id']) ?? '');
        $values['inv_iban'] = strtoupper(preg_replace('/\s+/', '', $values['inv_iban']) ?? '');
        Settings::putMany($values);

        return redirect()->route('invoices.settings')->with('status', 'Die Rechnungsdaten sind gespeichert.');
    }

    private function formData(?Invoice $inv): array
    {
        $user = request()->user();

        return [
            'inv' => $inv, 'lines' => $inv?->lines ?? collect(),
            'tenants' => Tenant::query()->visibleTo($user)->orderBy('display_name')->get(['id', 'display_name', 'company_name', 'type']),
            'owners' => Owner::query()->visibleTo($user)->orderBy('name')->get(['id', 'name', 'vat_id']),
            'mode' => Aussteller::data()['inv_tax_mode'], 'introDefault' => Aussteller::data()['inv_intro'], 'nextNumber' => Fakturierung::nextNumber('380'),
            'customers' => InvoiceCustomer::query()->orderBy('name')->get(['id', 'number', 'name', 'city', 'business']),
            'preCustomer' => $inv === null ? InvoiceCustomer::query()->find((int) request()->query('customer')) : null,
            'articles' => \Illuminate\Support\Facades\Schema::hasTable('articles') ? \App\Models\Article::query()->where('active', true)->orderBy('name')->get() : collect(),
        ];
    }

    /** Formular lesen und prüfen. Fehler kommen in $errors, damit nichts Halbes gespeichert wird. */
    private function parse(Request $request, array &$errors): array
    {
        $user = $request->user();
        $kind = in_array($request->input('recipient_kind'), ['tenant', 'owner', 'customer', 'free'], true) ? $request->input('recipient_kind') : 'free';
        $tenantId = null;
        $ownerId = null;
        $customerId = null;
        $buyer = [
            'name' => trim((string) $request->input('b_name')), 'street' => trim((string) $request->input('b_street')), 'zip' => trim((string) $request->input('b_zip')),
            'city' => trim((string) $request->input('b_city')), 'email' => trim((string) $request->input('b_email')),
            'vat_id' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('b_vat_id')) ?? ''), 'business' => $request->boolean('b_business'),
            'country' => mb_substr(trim((string) $request->input('b_country')), 0, 60),
        ];
        if ($kind === 'tenant') {
            $t = Tenant::query()->visibleTo($user)->find((int) $request->input('tenant_id'));
            if ($t === null) {
                $errors['tenant_id'] = 'Bitte einen Mieter wählen.';
            } else {
                $tenantId = $t->id;
                $buyer = array_merge(Fakturierung::buyerFromTenant($t), ['business' => $request->boolean('b_business'), 'country' => $buyer['country']]);
            }
        } elseif ($kind === 'owner') {
            $o = Owner::query()->visibleTo($user)->find((int) $request->input('owner_id'));
            if ($o === null) {
                $errors['owner_id'] = 'Bitte einen Eigentümer wählen.';
            } else {
                $ownerId = $o->id;
                $buyer = array_merge(Fakturierung::buyerFromOwner($o), ['business' => $request->boolean('b_business'), 'country' => $buyer['country']]);
            }
        } elseif ($kind === 'customer') {
            $c = InvoiceCustomer::query()->find((int) $request->input('customer_id'));
            if ($c === null) {
                $errors['customer_id'] = 'Bitte einen gespeicherten Kunden wählen.';
            } else {
                $customerId = $c->id;
                $buyer = $c->toBuyer();
            }
        } elseif ($buyer['name'] === '') {
            $errors['b_name'] = 'Bitte den Namen des Empfängers eingeben.';
        }

        $date = function (string $key, ?string $value = null) use ($request, &$errors): ?string {
            $v = trim($value ?? (string) $request->input($key));
            if ($v === '') {
                return null;
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) !== 1 || strtotime($v) === false) {
                $errors[$key] = 'Bitte ein gültiges Datum eingeben.';

                return null;
            }

            return $v;
        };
        $lines = [];
        foreach ((array) $request->input('lines', []) as $i => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $priceRaw = trim((string) ($row['price'] ?? ''));
            if ($name === '' && $priceRaw === '') {
                continue;
            }
            $n = count($lines) + 1;
            $price = $priceRaw === '' ? null : Money::parse($priceRaw);
            $qtyRaw = str_replace(',', '.', trim((string) ($row['qty'] ?? '')));
            $qty = $qtyRaw === '' ? 1.0 : (is_numeric($qtyRaw) ? (float) $qtyRaw : null);
            if ($name === '') {
                $errors['lines.'.$i.'.name'] = 'Position '.$n.': Bezeichnung fehlt.';
            }
            if ($price === null) {
                $errors['lines.'.$i.'.price'] = 'Position '.$n.': Bitte einen Preis eingeben.';
            }
            if ($qty === null || $qty <= 0 || $qty > 999999) {
                $errors['lines.'.$i.'.qty'] = 'Position '.$n.': Die Menge muss größer als null sein.';
            }
            $persRaw = str_replace(',', '.', trim((string) ($row['persons'] ?? '')));
            $persons = $persRaw === '' ? null : (is_numeric($persRaw) ? (float) $persRaw : -1.0);
            if ($persons !== null && ($persons <= 0 || $persons > 9999)) {
                $errors['lines.'.$i.'.persons'] = 'Position '.$n.': Personen müssen eine Zahl größer als null sein (oder leer).';
            }
            $pFrom = $date('lines.'.$i.'.from', (string) ($row['from'] ?? ''));
            $pTo = $date('lines.'.$i.'.to', (string) ($row['to'] ?? ''));
            if ($pFrom === null && $pTo !== null) {
                [$pFrom, $pTo] = [$pTo, null];
            }
            if ($pFrom !== null && $pTo !== null && $pTo < $pFrom) {
                $errors['lines.'.$i.'.to'] = 'Position '.$n.': Das Ende des Zeitraums liegt vor dem Beginn.';
            }
            $detail = trim(preg_replace("/\R{2,}/", "\n", str_replace("\r", '', (string) ($row['detail'] ?? ''))) ?? '');
            $rate = (int) ($row['rate'] ?? 19);
            $unit = array_key_exists((string) ($row['unit'] ?? ''), Berechnung::UNITS) ? (string) $row['unit'] : 'C62';
            $lines[] = [
                'name' => mb_substr($name, 0, 300), 'quantity' => $qty ?? 1, 'persons' => $persons !== null && $persons > 0 ? $persons : null, 'unit' => $unit, 'unit_net' => $price ?? '0.00',
                'period_from' => $pFrom, 'period_to' => $pTo, 'detail' => mb_substr($detail, 0, 300) ?: null, 'extra' => ! empty($row['extra']),
                'vat_rate' => in_array($rate, Berechnung::RATES, true) ? $rate : 19, 'exemption' => mb_substr(trim((string) ($row['exempt'] ?? '')), 0, 190) ?: null,
            ];
        }
        if ($lines === []) {
            $errors['lines'] = 'Bitte mindestens eine Position eintragen.';
        }

        return [
            'recipient_kind' => $kind, 'tenant_id' => $tenantId, 'owner_id' => $ownerId, 'customer_id' => $customerId, 'buyer' => $buyer,
            'save_customer' => $kind === 'free' && $request->boolean('save_customer'), 'issued_on' => $date('issued_on'), 'due_on' => $date('due_on'),
            'delivery_from' => $date('delivery_from'), 'delivery_to' => $date('delivery_to'), 'buyer_reference' => mb_substr(trim((string) $request->input('buyer_reference')), 0, 100) ?: null,
            'note' => mb_substr(trim((string) $request->input('note')), 0, 2000) ?: null, 'lines' => $lines,
            // Einleitung: nur speichern, wenn sie vom Standard aus den Rechnungsdaten abweicht
            'intro' => ($intro = mb_substr(trim((string) $request->input('intro')), 0, 500)) !== '' && $intro !== Aussteller::data()['inv_intro'] ? $intro : null,
        ];
    }
}
