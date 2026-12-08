<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesOwners;
use App\Models\BankImport;
use App\Models\BankTransaction;
use App\Models\BankTransactionItem;
use App\Models\Lease;
use App\Models\LeasePayerAccount;
use App\Models\OwnerBankAccount;
use App\Models\RentPayment;
use App\Support\Audit;
use App\Support\Bank\BankImportException;
use App\Support\Bank\BankMatcher;
use App\Support\Bank\BankService;
use App\Support\Bank\Monatsfilter;
use App\Support\Documents\DocumentStore;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kontoauszug-Import und Zuordnung der Gutschriften zu Mietverträgen (Paket 5b).
 * Mitarbeiter nur für freigegebene Eigentümer. Einen Import löschen kann nur der Administrator.
 */
class BankController extends Controller
{
    use ScopesOwners;

    public function index()
    {
        $ownerIds = $this->visibleOwnerIds();
        $accounts = OwnerBankAccount::query()->whereIn('owner_id', $ownerIds)->with('owner')->get()
            ->sortBy(fn ($a) => [$a->owner?->name, $a->label])->values();

        $imports = BankImport::query()->whereIn('owner_id', $ownerIds)->with(['owner', 'account', 'creator'])
            ->orderByDesc('id')->limit(30)->get();

        $open = BankTransaction::query()->whereIn('owner_id', $ownerIds)->whereIn('status', ['offen', 'teilweise'])
            ->selectRaw('owner_bank_account_id, count(*) as c')->groupBy('owner_bank_account_id')->pluck('c', 'owner_bank_account_id');

        $last = BankTransaction::query()->whereIn('owner_id', $ownerIds)
            ->selectRaw('owner_bank_account_id, max(booking_date) as d')->groupBy('owner_bank_account_id')->pluck('d', 'owner_bank_account_id');

        return view('bank.index', compact('accounts', 'imports', 'open', 'last'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'datei' => ['required', 'file', 'max:5120'],
            'account_id' => ['nullable', 'integer'],
        ], [
            'datei.required' => 'Bitte eine Datei auswählen.',
            'datei.file' => 'Die Datei konnte nicht hochgeladen werden.',
            'datei.max' => 'Die Datei ist zu groß (höchstens 5 MB).',
        ]);

        $file = $request->file('datei');
        try {
            $import = BankService::import(
                (string) file_get_contents($file->getRealPath()),
                (string) $file->getClientOriginalName(),
                $request->integer('account_id') ?: null,
                $this->me()
            );
        } catch (BankImportException $e) {
            return back()->withErrors(['datei' => $e->getMessage()]);
        }

        $open = BankTransaction::query()->where('bank_import_id', $import->id)->where('status', 'offen')->count();

        // Alle Monate zeigen, damit die neuen Umsätze nicht von einer gespeicherten Monatsauswahl verdeckt werden
        return redirect()->route('bank.transactions', ['konto' => $import->owner_bank_account_id, 'monat' => ''])
            ->with('status', 'Kontoauszug eingelesen: '.$import->rows_new.' neue Umsätze'
                .($import->rows_duplicate > 0 ? ', '.$import->rows_duplicate.' waren schon vorhanden' : '')
                .($import->rows_skipped > 0 ? ', '.$import->rows_skipped.' vorgemerkte übersprungen' : '')
                .'. '.$open.' Gutschrift'.($open === 1 ? '' : 'en').' zum Zuordnen.'
                .(($auto = \App\Support\Rechnung\AutoZuordnung::message(\App\Support\Rechnung\AutoZuordnung::$last ?? ['count' => 0])) !== '' ? ' '.$auto : ''));
    }

    public function transactions(Request $request)
    {
        $ownerIds = $this->visibleOwnerIds();
        $state = (string) $request->query('stand', 'offen');
        $accountId = (int) $request->query('konto');
        $month = Monatsfilter::current($request);

        $query = Monatsfilter::apply(BankTransaction::query()->whereIn('owner_id', $ownerIds), $month)
            ->when($accountId > 0, fn ($q) => $q->where('owner_bank_account_id', $accountId))
            ->with(['payments.lease.unit', 'payments.lease.tenant', 'account', 'owner']);
        if (\Illuminate\Support\Facades\Schema::hasTable('bank_transaction_items')) {
            $query->with(['items.lease.unit', 'items.lease.tenant']);
        }
        // Rechnungen (nur Administratoren): Zahlungen zeigen, offene Rechnungen vorschlagen
        $withInvoices = $this->me()->isAdmin() && \App\Support\Rechnung\Zahlungen::ready();
        if ($withInvoices) {
            $query->with('invoicePayments.invoice');
        }
        $openInvoices = $withInvoices ? \App\Support\Rechnung\Zahlungen::openInvoices() : collect();

        match ($state) {
            'zugeordnet' => $query->whereIn('status', ['zugeordnet', 'teilweise']),
            'ignoriert' => $query->where('status', 'ignoriert'),
            'ausgaben' => $query->where('status', 'ausgabe'),
            'alle' => $query,
            default => $query->whereIn('status', ['offen', 'teilweise']),
        };

        $txs = $query->orderByDesc('booking_date')->orderByDesc('id')->limit(300)->get();

        [$rows, $leaseOptions] = $this->creditRows($txs, $openInvoices);
        $sureCount = count(array_filter($rows, fn ($r) => $r['sure'] && $r['tx']->status === 'offen'));

        $accounts = OwnerBankAccount::query()->whereIn('owner_id', $ownerIds)->with('owner')->get();
        $counts = Monatsfilter::apply(BankTransaction::query()->whereIn('owner_id', $ownerIds), $month)
            ->when($accountId > 0, fn ($q) => $q->where('owner_bank_account_id', $accountId))
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $months = Monatsfilter::options($ownerIds, $month);

        return view('bank.transactions', compact('rows', 'leaseOptions', 'state', 'accountId', 'accounts', 'counts', 'sureCount', 'month', 'months', 'openInvoices'));
    }

    /**
     * Vorschläge (Mietverträge, Rechnungen) und Vertragsauswahl je Gutschrift. Auch für „Alle Umsätze“.
     *
     * @param  \Illuminate\Support\Collection<int, BankTransaction>  $txs
     * @return array{0: array<int, array>, 1: array<int, mixed>}
     */
    private function creditRows($txs, $openInvoices): array
    {
        $rows = [];
        $leaseOptions = [];
        $dataCache = [];
        foreach ($txs as $tx) {
            $suggestions = [];
            $sure = false;
            $open = in_array($tx->status, ['offen', 'teilweise'], true);
            if ($open) {
                $key = $tx->owner_id.'|'.$tx->booking_date->format('Y-m');
                $dataCache[$key] ??= BankMatcher::leaseData((int) $tx->owner_id, $tx->booking_date->format('Y-m-15'));
                $suggestions = array_values(array_filter(BankMatcher::suggestions($tx, $dataCache[$key]), fn ($s) => $s['score'] >= BankMatcher::MIN));
                $sure = $suggestions !== []
                    && $suggestions[0]['score'] >= BankMatcher::SURE
                    && (count($suggestions) === 1 || $suggestions[1]['score'] < $suggestions[0]['score']);

                $leaseOptions[$tx->owner_id] ??= Lease::query()->where('owner_id', $tx->owner_id)->with(['unit.property', 'tenant'])->get()
                    ->sortBy(fn ($l) => [$l->unit?->property?->name, $l->unit?->label, $l->start_date->format('Y-m-d')])->values();
            }
            $invoiceSuggestions = $openInvoices->isNotEmpty() && $open && (float) $tx->amount > 0
                ? \App\Support\Rechnung\ZahlungMatcher::forTransaction($tx, $openInvoices) : [];
            // Ein sicherer Rechnungs-Vorschlag geht vor: dann keinen Mietvertrag automatisch übernehmen
            if ($sure && ($invoiceSuggestions[0]['score'] ?? 0) >= \App\Support\Rechnung\ZahlungMatcher::SURE) {
                $sure = false;
            }
            $rows[] = ['tx' => $tx, 'suggestions' => $suggestions, 'sure' => $sure, 'invoices' => $invoiceSuggestions];
        }

        return [$rows, $leaseOptions];
    }

    /**
     * „Umsätze“ als Liste wie in Buchhaltungsprogrammen: oben „Vorschläge prüfen“, „Umsätze zuordnen“, „Alle Umsätze“,
     * darunter Filter und die Tabelle mit Spalte „Zuordnung“. Ein Tipp auf einen Umsatz öffnet rechts die Zuordnung.
     */
    public function all(Request $request)
    {
        $ownerIds = $this->visibleOwnerIds();
        $accountId = (int) $request->query('konto');
        [$from, $to, $period] = self::period((string) $request->query('zeitraum', ''));
        $mode = in_array($request->query('ansicht'), ['vorschlaege', 'offen'], true) ? (string) $request->query('ansicht') : 'alle';
        $types = ['ein' => 'Positive Umsätze', 'aus' => 'Negative Umsätze', 'zugeordnet' => 'Zugeordnete Umsätze', 'teilweise' => 'Teilzugeordnete Umsätze', 'ausgeblendet' => 'Ausgeblendete Umsätze'];
        $dir = array_key_exists((string) $request->query('typ'), $types) ? (string) $request->query('typ') : 'alle';
        $q = trim(mb_substr((string) $request->query('suche', ''), 0, 60));
        $withInvoices = $this->me()->isAdmin() && \App\Support\Rechnung\Zahlungen::ready();
        $openStates = ['offen', 'teilweise', 'ausgabe'];

        $query = BankTransaction::query()->whereIn('owner_id', $ownerIds)
            ->when($from !== null, fn ($x) => $x->whereBetween('booking_date', [$from, $to]))
            ->when($accountId > 0, fn ($x) => $x->where('owner_bank_account_id', $accountId))
            ->when($dir === 'ein', fn ($x) => $x->where('amount', '>', 0))
            ->when($dir === 'aus', fn ($x) => $x->where('amount', '<', 0))
            ->when($dir === 'zugeordnet', fn ($x) => $x->whereIn('status', ['zugeordnet', 'beleg', 'darlehen']))
            ->when($dir === 'teilweise', fn ($x) => $x->where(fn ($w) => $w->where('status', 'teilweise')
                ->orWhere(fn ($v) => $v->where('status', 'ausgabe')->whereIn('id', DB::table('bank_transaction_receipts')->select('bank_transaction_id')))))
            ->when($dir === 'ausgeblendet', fn ($x) => $x->whereIn('status', ['ignoriert', 'kein_beleg']))
            ->when($q !== '', function ($x) use ($q) {
                $amount = \App\Support\Money::parse($q);
                $x->where(function ($w) use ($q, $amount) {
                    $w->where('counterparty_name', 'like', '%'.$q.'%')->orWhere('purpose', 'like', '%'.$q.'%');
                    if ($amount !== null) {
                        $w->orWhere('amount', $amount)->orWhere('amount', '-'.ltrim($amount, '-'));
                    }
                });
            })
            ->with(['payments.lease.unit', 'account', 'owner']);
        if (\Illuminate\Support\Facades\Schema::hasTable('bank_transaction_items')) {
            $query->with('items');
        }
        if ($withInvoices) {
            $query->with('invoicePayments.invoice');
        }
        $all = $query->orderByDesc('booking_date')->orderByDesc('id')->limit(500)->get();
        $receiptCount = DB::table('bank_transaction_receipts')->whereIn('bank_transaction_id', $all->pluck('id'))
            ->selectRaw('bank_transaction_id, count(*) as c')->groupBy('bank_transaction_id')->pluck('c', 'bank_transaction_id');

        // Vorschläge für alle offenen Umsätze der Auswahl (Mietvertrag, Rechnung oder Beleg)
        $openTx = $all->filter(fn ($t) => in_array($t->status, $openStates, true));
        $openInvoices = $withInvoices ? \App\Support\Rechnung\Zahlungen::openInvoices() : collect();
        $hints = [];
        [$creditRows] = $this->creditRows($openTx->filter(fn ($t) => (float) $t->amount > 0)->values(), $openInvoices);
        foreach ($creditRows as $r) {
            $inv = $r['invoices'][0] ?? null;
            $lease = $r['suggestions'][0] ?? null;
            if ($inv && (! $lease || $inv['score'] >= $lease['score'])) {
                $hints[$r['tx']->id] = ['text' => 'Rechnung '.$inv['invoice']->number.' – '.(((array) $inv['invoice']->buyer)['name'] ?? ''), 'sure' => $inv['sure']];
            } elseif ($lease) {
                $hints[$r['tx']->id] = ['text' => trim(($lease['lease']->unit?->label ?? '').' – '.($lease['lease']->tenant?->display_name ?? ''), ' –'), 'sure' => $r['sure']];
            }
        }
        foreach (BankExpenseController::rows($openTx->filter(fn ($t) => $t->status === 'ausgabe')->values(), $ownerIds) as $r) {
            if ($best = $r['suggestions'][0] ?? null) {
                $hints[$r['tx']->id] = ['text' => 'Beleg Nr. '.$best['receipt']->id.' '.($best['receipt']->vendor_name ?? ''), 'sure' => $r['sure']];
            } elseif ($r['loanSug']) {
                $hints[$r['tx']->id] = ['text' => 'Darlehen '.$r['loanSug']['loan']->name, 'sure' => false];
            }
        }
        $counts = ['vorschlaege' => count($hints), 'offen' => $openTx->count(), 'alle' => $all->count()];
        $txs = match ($mode) {
            'vorschlaege' => $all->filter(fn ($t) => isset($hints[$t->id]))->values(),
            'offen' => $openTx->values(),
            default => $all,
        };

        // Gewählter Umsatz (rechte Seite), nur wenn angetippt
        $selId = (int) $request->query('umsatz');
        $sel = $selId > 0 ? BankTransaction::query()->whereIn('owner_id', $ownerIds)->find($selId) : null;
        $panel = null;
        if ($sel !== null) {
            $sel->load(['payments.lease.unit', 'payments.lease.tenant', 'account', 'owner']);
            if (\Illuminate\Support\Facades\Schema::hasTable('bank_transaction_items')) {
                $sel->load(['items.lease.unit', 'items.lease.tenant']);
            }
            if ($withInvoices) {
                $sel->load('invoicePayments.invoice');
            }
            if ((float) $sel->amount > 0) {
                [$rows, $leaseOptions] = $this->creditRows(collect([$sel]), $openInvoices);
                $panel = ['kind' => 'ein', 'r' => $rows[0], 'leaseOptions' => $leaseOptions, 'openInvoices' => $openInvoices];
            } else {
                $panel = ['kind' => 'aus', 'r' => BankExpenseController::rows(collect([$sel]), $ownerIds)[0]];
            }
        }

        $accounts = OwnerBankAccount::query()->whereIn('owner_id', $ownerIds)->with('owner')->get();
        $years = range((int) date('Y'), max(2000, (int) substr((string) (BankTransaction::query()->whereIn('owner_id', $ownerIds)->min('booking_date') ?? date('Y')), 0, 4)));
        $filter = array_filter(['ansicht' => $mode !== 'alle' ? $mode : null, 'typ' => $dir !== 'alle' ? $dir : null, 'zeitraum' => $period !== '' ? $period : null, 'suche' => $q !== '' ? $q : null, 'konto' => $accountId ?: null]);

        return view('bank.list', compact('txs', 'sel', 'panel', 'mode', 'dir', 'types', 'q', 'accountId', 'accounts', 'period', 'years', 'counts', 'hints', 'receiptCount', 'filter'));
    }

    /**
     * Zeitraum aus der Adresse: „2026“ (ganzes Jahr), „2026-Q2“ (Quartal) oder „2026-03“ (Monat). Leer = alle.
     *
     * @return array{0: ?string, 1: ?string, 2: string}  von, bis, bereinigter Wert
     */
    public static function period(string $v): array
    {
        if (preg_match('/^(\d{4})$/', $v, $m) === 1) {
            return [$m[1].'-01-01', $m[1].'-12-31', $v];
        }
        if (preg_match('/^(\d{4})-Q([1-4])$/', $v, $m) === 1) {
            $start = sprintf('%s-%02d-01', $m[1], ((int) $m[2] - 1) * 3 + 1);

            return [$start, date('Y-m-t', strtotime($start.' +2 months')), $v];
        }
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $v, $m) === 1) {
            return [$v.'-01', date('Y-m-t', strtotime($v.'-01')), $v];
        }

        return [null, null, ''];
    }

    public function assign(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        $data = $request->validate([
            'lease_id' => ['required', 'integer'],
            'amount' => ['required', 'string', 'max:20'],
        ], ['lease_id.required' => 'Bitte einen Mietvertrag auswählen.', 'amount.required' => 'Bitte einen Betrag eintragen.']);

        $lease = Lease::query()->find((int) $data['lease_id']);
        $amount = Money::parse($data['amount']);
        if ($lease === null || $amount === null) {
            return $this->back($request, $tx)->withErrors(['tx' => 'Bitte Mietvertrag und Betrag prüfen.']);
        }
        $this->assertOwnerAccess((int) $lease->owner_id);

        try {
            BankService::assign($tx, $lease, $amount, $request->boolean('merken'), $this->me());
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        $tx->refresh();
        $msg = Money::format($amount).' vom '.$tx->booking_date->format('d.m.Y').' wurde '.$lease->load(['unit', 'tenant'])->unit?->label.' – '.$lease->tenant?->display_name.' zugeordnet.';
        if ($tx->status === 'teilweise') {
            $msg .= ' Rest '.Money::format($tx->remaining()).' noch zuordnen.';
        }

        return $this->back($request, $tx)->with('status', $msg);
    }

    /** Alle sicheren Vorschläge der Seite auf einmal übernehmen (nur ganze, noch offene Gutschriften). */
    public function acceptSure(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $ownerIds = $this->visibleOwnerIds();
        $done = 0;
        $sum = 0.0;

        foreach (BankTransaction::query()->whereIn('id', $ids)->whereIn('owner_id', $ownerIds)->where('status', 'offen')->get() as $tx) {
            $s = BankMatcher::suggestions($tx);
            if ($s === [] || $s[0]['score'] < BankMatcher::SURE || (isset($s[1]) && $s[1]['score'] >= $s[0]['score'])) {
                continue;
            }
            try {
                BankService::assign($tx, $s[0]['lease'], number_format((float) $tx->amount, 2, '.', ''), true, $this->me());
                $done++;
                $sum += (float) $tx->amount;
            } catch (BankImportException) {
                continue;
            }
        }

        return redirect()->route('bank.transactions', array_filter(['konto' => $request->integer('konto') ?: null]))
            ->with('status', $done.' Gutschrift'.($done === 1 ? '' : 'en').' über zusammen '.Money::format($sum).' zugeordnet.');
    }

    public function ignore(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        try {
            BankService::ignore($tx, trim((string) $request->input('note')));
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->back($request, $tx)->with('status', 'Umsatz vom '.$tx->booking_date->format('d.m.Y').' über '.Money::format($tx->amount).' als „keine Miete“ markiert.');
    }

    /** Gutschrift aufteilen (Fenster „Aufteilen“): mehrere Zeilen mit Einnahmeart, Vertrag, Monat, Betrag, Notiz. */
    public function split(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        try {
            $r = BankService::split($tx, array_values((array) $request->input('rows', [])), $request->boolean('merken'), $this->me());
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()])->withInput();
        }
        $tx->refresh();
        $msg = Money::format($r['sum']).' vom '.$tx->booking_date->format('d.m.Y').' in '.$r['count'].' Posten aufgeteilt.';
        if ($tx->status === 'teilweise') {
            $msg .= ' Rest '.Money::format($tx->remaining()).' noch zuordnen.';
        }

        return $this->back($request, $tx)->with('status', $msg);
    }

    /** Einen Teil ohne Mietzahlung (Kaution, Sonstiges) entfernen. */
    public function itemRemove(Request $request, BankTransaction $tx, BankTransactionItem $item)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        try {
            BankService::removeItem($tx, $item, $this->me());
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->back($request, $tx)->with('status', $item->kindLabel().' über '.Money::format($item->amount).' entfernt.');
    }

    public function reset(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        try {
            BankService::reset($tx);
        } catch (BankImportException $e) {
            return $this->back($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->back($request, $tx)->with('status', 'Umsatz vom '.$tx->booking_date->format('d.m.Y').' ist wieder offen. Zugeordnete Zahlungen wurden storniert.');
    }

    /** Umsatz bearbeiten: Angaben korrigieren und Zuordnungen einzeln ändern. */
    public function edit(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        $tx->load(['payments.lease.unit.property', 'payments.lease.tenant', 'account', 'owner', 'import']);
        if (\Illuminate\Support\Facades\Schema::hasTable('bank_transaction_items')) {
            $tx->load(['items.lease.unit.property', 'items.lease.tenant']);
        }
        if ($this->me()->isAdmin() && \App\Support\Rechnung\Zahlungen::ready()) {
            $tx->load('invoicePayments.invoice');
        }

        $leases = Lease::query()->where('owner_id', $tx->owner_id)->with(['unit.property', 'tenant'])->get()
            ->sortBy(fn ($l) => [$l->unit?->property?->name, $l->unit?->label, $l->start_date->format('Y-m-d')])->values();
        $suggestions = [];
        if (in_array($tx->status, ['offen', 'teilweise'], true)) {
            $suggestions = array_values(array_filter(BankMatcher::suggestions($tx), fn ($s) => $s['score'] >= BankMatcher::MIN));
        }
        $exported = \Illuminate\Support\Facades\Schema::hasTable('datev_export_rent_items')
            ? DB::table('datev_export_rent_items')->whereIn('rent_payment_id', $tx->payments->pluck('id'))->distinct()->pluck('rent_payment_id')->flip()->all()
            : [];
        $receipts = (float) DB::table('bank_transaction_receipts')->where('bank_transaction_id', $tx->id)->sum('amount');
        $loan = \Illuminate\Support\Facades\Schema::hasTable('loan_events') && DB::table('loan_events')->where('bank_transaction_id', $tx->id)->exists();

        return view('bank.edit', [
            'tx' => $tx,
            'leases' => $leases,
            'suggestions' => $suggestions,
            'exported' => $exported,
            'receipts' => $receipts,
            'loan' => $loan,
            'backUrl' => $this->listUrl($request, $tx),
            'stand' => (string) $request->query('stand', ''),
            'konto' => (string) $request->query('konto', ''),
        ]);
    }

    public function update(Request $request, BankTransaction $tx)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        $data = $request->validate([
            'booking_date' => ['required', 'date_format:Y-m-d'],
            'value_date' => ['nullable', 'date_format:Y-m-d'],
            'amount' => ['required', 'string', 'max:20'],
            'counterparty_name' => ['nullable', 'string', 'max:190'],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'booking_text' => ['nullable', 'string', 'max:190'],
        ], [
            'booking_date.required' => 'Bitte den Buchungstag eintragen.',
            'booking_date.date_format' => 'Bitte einen gültigen Buchungstag eintragen.',
            'value_date.date_format' => 'Bitte eine gültige Wertstellung eintragen.',
            'amount.required' => 'Bitte einen Betrag eintragen.',
        ]);
        $amount = Money::parse($data['amount']);
        if ($amount === null) {
            return back()->withInput()->withErrors(['amount' => 'Bitte einen gültigen Betrag eintragen, z. B. 750,00 oder -120,50.']);
        }
        $data['amount'] = $amount;
        $data += ['value_date' => null, 'counterparty_name' => null, 'purpose' => null, 'booking_text' => null];

        try {
            BankService::updateDetails($tx, $data, $this->me());
        } catch (BankImportException $e) {
            return back()->withInput()->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->toEdit($request, $tx)->with('status', 'Umsatz gespeichert.');
    }

    public function paymentUpdate(Request $request, BankTransaction $tx, RentPayment $payment)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        $data = $request->validate([
            'lease_id' => ['required', 'integer'],
            'amount' => ['required', 'string', 'max:20'],
        ], ['lease_id.required' => 'Bitte einen Mietvertrag auswählen.', 'amount.required' => 'Bitte einen Betrag eintragen.']);
        $lease = Lease::query()->find((int) $data['lease_id']);
        $amount = Money::parse($data['amount']);
        if ($lease === null || $amount === null) {
            return $this->toEdit($request, $tx)->withErrors(['tx' => 'Bitte Mietvertrag und Betrag prüfen.']);
        }
        $this->assertOwnerAccess((int) $lease->owner_id);

        try {
            BankService::changePayment($tx, $payment, $lease, $amount, $this->me());
        } catch (BankImportException $e) {
            return $this->toEdit($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->toEdit($request, $tx)->with('status', 'Zuordnung geändert: '.Money::format($amount).' an '.$lease->title().'.');
    }

    public function paymentRemove(Request $request, BankTransaction $tx, RentPayment $payment)
    {
        $this->assertOwnerAccess((int) $tx->owner_id);
        try {
            BankService::removePayment($tx, $payment, $this->me());
        } catch (BankImportException $e) {
            return $this->toEdit($request, $tx)->withErrors(['tx' => $e->getMessage()]);
        }

        return $this->toEdit($request, $tx)->with('status', 'Zuordnung über '.Money::format($payment->amount).' entfernt. Der Betrag ist wieder offen.');
    }

    private function toEdit(Request $request, BankTransaction $tx)
    {
        return redirect()->route('bank.edit', array_filter([
            'tx' => $tx->id,
            'stand' => $request->input('stand') ?: null,
            'konto' => $request->input('konto') ?: null,
        ]));
    }

    private function listUrl(Request $request, BankTransaction $tx): string
    {
        if ($tx->status === 'ausgabe' || (float) $tx->amount < 0) {
            return route('bank.expenses', array_filter(['konto' => $request->input('konto') ?: null])).'#abbuchung-'.$tx->id;
        }

        return route('bank.transactions', array_filter(['stand' => $request->input('stand') ?: null, 'konto' => $request->input('konto') ?: null])).'#umsatz-'.$tx->id;
    }

    public function destroyImport(BankImport $import)
    {
        $hasPayments = RentPayment::withTrashed()
            ->whereIn('bank_transaction_id', BankTransaction::query()->where('bank_import_id', $import->id)->select('id'))
            ->whereNull('deleted_at')->exists()
            || (\App\Support\Rechnung\Zahlungen::ready() && DB::table('invoice_payments')
                ->whereIn('bank_transaction_id', BankTransaction::query()->where('bank_import_id', $import->id)->select('id'))->exists());
        if ($hasPayments) {
            return back()->withErrors(['import' => 'Aus diesem Kontoauszug sind schon Zahlungen zugeordnet. Bitte diese zuerst zurücksetzen.']);
        }

        DB::transaction(function () use ($import) {
            Audit::log('bank.import_deleted', $import, 'Kontoauszug gelöscht: '.$import->filename.' ('.$import->rows_new.' Umsätze)');
            DB::table('bank_transactions')->where('bank_import_id', $import->id)->delete();
            $import->delete();
        });
        if ($import->storage_path) {
            DocumentStore::forget($import->storage_path);
        }

        return redirect()->route('bank.index')->with('status', 'Kontoauszug „'.$import->filename.'“ wurde gelöscht.');
    }

    public function payerDestroy(Lease $lease, LeasePayerAccount $payer)
    {
        $this->assertOwnerAccess((int) $lease->owner_id);
        abort_unless((int) $payer->lease_id === (int) $lease->id, 404);

        Audit::log('bank.payer_removed', $lease, 'Zahlerkonto entfernt: '.$payer->maskedIban().' ('.($payer->name ?? '–').')');
        $payer->delete();

        return redirect()->route('leases.show', $lease)->with('status', 'Zahlerkonto wurde entfernt. Es wird nicht mehr automatisch vorgeschlagen.');
    }

    private function back(Request $request, BankTransaction $tx)
    {
        if ($to = \App\Support\Bank\Ruecksprung::redirect($request)) {
            return $to;
        }
        // Aktion kam von „Umsatz bearbeiten“: dorthin zurück
        if ($request->input('ziel') === 'bearbeiten') {
            return $this->toEdit($request, $tx);
        }
        $params = array_filter([
            'stand' => $request->input('stand') ?: null,
            'konto' => $request->input('konto') ?: null,
        ]);

        return redirect()->to(route('bank.transactions', $params).'#umsatz-'.$tx->id);
    }
}
