<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Support\Audit;
use App\Support\Rechnung\Fakturierung;
use App\Support\Rechnung\Wiederkehrend;
use Illuminate\Http\Request;
use RuntimeException;

/** Wiederkehrende Rechnungen (wie bei LexOffice): Vorlage, Rhythmus, nächster Termin. Nur Administratoren. */
class RecurringInvoiceController extends Controller
{
    public function index()
    {
        $items = RecurringInvoice::query()->with(['template', 'lastInvoice'])->orderByDesc('active')->orderBy('next_on')->get();
        $monthly = $items->where('active', true)->sum(fn ($r) => (float) ($r->template?->gross ?? 0) / max(1, (int) $r->interval_months));

        return view('invoices.recurring', ['items' => $items, 'monthly' => $monthly]);
    }

    /** Neue wiederkehrende Rechnung: aus einer Rechnung (?aus=ID) oder leer. Legt die Vorlage an und öffnet die Einstellungen. */
    public function create(Request $request)
    {
        $src = Invoice::query()->find((int) $request->input('aus'));
        if ($src !== null && ! $src->isTemplate()) {
            $tpl = Wiederkehrend::templateFrom($src, $request->user());
            $name = (((array) $src->buyer)['name'] ?? 'Rechnung').' – '.($src->lines()->value('name') ?? '');
        } else {
            $tpl = Fakturierung::save(null, [
                'recipient_kind' => 'free', 'buyer' => ['name' => '', 'street' => '', 'zip' => '', 'city' => '', 'email' => '', 'vat_id' => '', 'business' => false, 'country' => ''],
                'issued_on' => null, 'due_on' => null, 'delivery_from' => null, 'delivery_to' => null, 'buyer_reference' => null, 'note' => null, 'intro' => null,
                'lines' => [['name' => 'Miete [Monat]', 'quantity' => 1, 'persons' => null, 'unit' => 'MON', 'unit_net' => '0.00', 'period_from' => null, 'period_to' => null, 'detail' => null, 'extra' => false, 'vat_rate' => 19, 'exemption' => null]],
            ], $request->user(), Invoice::TYPE_TEMPLATE);
            $name = 'Neue wiederkehrende Rechnung';
        }
        $next = date('Y-m-01', strtotime('first day of next month'));
        $rec = RecurringInvoice::query()->create(['name' => mb_substr(trim($name, ' –'), 0, 190), 'template_id' => $tpl->id, 'interval_months' => 1, 'next_on' => $next,
            'mode' => 'entwurf', 'active' => false, 'created_by' => $request->user()->id]);
        Audit::log('recurring.created_setup', $rec, 'Wiederkehrende Rechnung „'.$rec->name.'“ angelegt');

        return redirect()->route($src ? 'recurring_invoices.edit' : 'invoices.edit', $src ? $rec : $tpl)
            ->with('status', $src ? 'Vorlage aus '.$src->kindLabel().' '.($src->number ?? '').' angelegt. Lege jetzt Rhythmus und Start fest und schalte sie ein.' : 'Trage Empfänger und Positionen der Vorlage ein. Danach legst du Rhythmus und Start fest.');
    }

    public function edit(RecurringInvoice $recurring)
    {
        $recurring->load(['template.lines', 'lastInvoice']);

        return view('invoices.recurring-edit', ['rec' => $recurring, 'tpl' => $recurring->template, 'sum' => $recurring->template ? Fakturierung::totals($recurring->template) : null]);
    }

    public function update(Request $request, RecurringInvoice $recurring)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'interval_months' => ['required', 'in:1,3,6,12'],
            'next_on' => ['required', 'date_format:Y-m-d'],
            'end_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:next_on'],
            'mode' => ['required', 'in:'.implode(',', array_keys(RecurringInvoice::MODES))],
        ], ['next_on.required' => 'Bitte das Datum der nächsten Rechnung eintragen.', 'end_on.after_or_equal' => 'Das Ende liegt vor der nächsten Rechnung.']);
        $active = $request->boolean('active');
        $tpl = $recurring->template;
        if ($active && ($tpl === null || trim((string) (((array) $tpl->buyer)['name'] ?? '')) === '' || (float) $tpl->gross <= 0)) {
            return back()->withInput()->withErrors(['active' => 'Bitte zuerst in der Vorlage Empfänger und Positionen mit Preis eintragen.']);
        }
        if ($active && $d['mode'] === 'senden' && trim((string) (((array) $tpl->buyer)['email'] ?? '')) === '') {
            return back()->withInput()->withErrors(['mode' => 'Zum automatischen Senden braucht der Empfänger in der Vorlage eine E-Mail-Adresse.']);
        }
        $recurring->update(['name' => trim($d['name']), 'interval_months' => (int) $d['interval_months'], 'next_on' => $d['next_on'], 'end_on' => $d['end_on'] ?: null,
            'mode' => $d['mode'], 'active' => $active]);
        Audit::log('recurring.updated', $recurring, 'Wiederkehrende Rechnung „'.$recurring->name.'“: '.$recurring->intervalLabel().', nächste am '.$recurring->next_on->format('d.m.Y').($active ? '' : ' (pausiert)'));

        return redirect()->route('recurring_invoices.index')->with('status', '„'.$recurring->name.'“ gespeichert. '.($active ? 'Nächste Rechnung am '.$recurring->next_on->format('d.m.Y').'.' : 'Sie ist pausiert.'));
    }

    /** Jetzt eine Rechnung anlegen (Stichtag heute). Der nächste Termin bleibt. */
    public function runNow(Request $request, RecurringInvoice $recurring)
    {
        try {
            $r = Wiederkehrend::create($recurring, date('Y-m-d'), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['active' => $e->getMessage()]);
        }
        $recurring->update(['last_invoice_id' => $r['invoice']->id, 'last_on' => date('Y-m-d'), 'last_message' => mb_substr($r['message'], 0, 300)]);

        return redirect()->route('invoices.show', $r['invoice'])->with('status', $r['message'].'.');
    }

    public function destroy(RecurringInvoice $recurring)
    {
        $tpl = $recurring->template;
        Audit::log('recurring.deleted', $recurring, 'Wiederkehrende Rechnung „'.$recurring->name.'“ gelöscht');
        $recurring->delete();
        $tpl?->delete();

        return redirect()->route('recurring_invoices.index')->with('status', 'Gelöscht. Bereits erstellte Rechnungen bleiben erhalten.');
    }
}
