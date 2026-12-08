@extends('layouts.app')
@section('title', $inv->kindLabel().' '.($inv->number ?? 'Entwurf'))
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  $eur = fn ($cents) => number_format($cents / 100, 2, ',', '.').' €';
  $de = fn ($x) => $x ? $x->format('d.m.Y') : '–';
  $b = (array) $inv->buyer;
  $sign = $inv->isCredit() ? '−' : '';
  $num = fn ($v, $d = 2) => rtrim(rtrim(number_format((float) $v, $d, ',', '.'), '0'), ',');
  $units = \App\Support\Rechnung\Berechnung::UNITS;
  $offer = $inv->isOffer();
  $mailBody = $offer ? "Guten Tag,\n\nvielen Dank für Ihre Anfrage. Anbei erhalten Sie unser Angebot ".$inv->number.' über '.$eur($sum['gross']).".\n".($inv->due_on ? 'Das Angebot gilt bis zum '.$de($inv->due_on).".\n" : '')."\nFür Rückfragen sind wir gerne für Sie da.\n\nMit freundlichen Grüßen\n".($seller['name'] ?? '') : "Guten Tag,\n\nanbei erhalten Sie die ".$inv->kindLabel().' '.$inv->number.' über '.$sign.$eur($sum['gross']).".\n".($inv->isCredit() ? '' : 'Bitte überweisen Sie den Betrag bis zum '.$de($inv->due_on).".\n")."\nMit freundlichen Grüßen\n".($seller['name'] ?? '');
  // Zahlungserinnerung (wie bei LexOffice): bei offener Rechnung nach Fälligkeit vorbelegt, sonst über den Knopf wählbar
  $openNow = $inv->isPayable() ? $inv->openAmount() : 0.0;
  $remind = $openNow > 0.004 && (request()->query('vorlage') === 'erinnerung' || (request()->query('vorlage') !== 'rechnung' && $inv->due_on !== null && $inv->due_on->format('Y-m-d') < date('Y-m-d')));
  if ($remind) {
      $mailSubject = 'Zahlungserinnerung zur Rechnung '.$inv->number;
      $mailBody = "Guten Tag,\n\nsicher ist es Ihrer Aufmerksamkeit entgangen: Zur Rechnung ".$inv->number.' vom '.$de($inv->issued_on).' ist noch ein Betrag von '.$eur(round($openNow * 100)).' offen'
          .($inv->due_on ? ' (fällig seit '.$de($inv->due_on).')' : '').".\nBitte überweisen Sie den Betrag in den nächsten 7 Tagen. Die Rechnung finden Sie noch einmal im Anhang.\n\nSollten Sie inzwischen bezahlt haben, betrachten Sie diese E-Mail bitte als gegenstandslos.\n\nMit freundlichen Grüßen\n".($seller['name'] ?? '');
  } else {
      $mailSubject = $inv->kindLabel().' '.$inv->number;
  }
@endphp
<div class="sd-head">
  <h1>{{ $inv->kindLabel() }} {{ $inv->number ?? '(Entwurf)' }}</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route($offer ? 'offers.index' : 'invoices.index') }}">Zur Liste</a></div>
</div>
@if ($errors->has('finalize'))<div class="alert error" style="white-space:pre-line">{{ $errors->first('finalize') }}</div>@endif
@if ($errors->has('payment'))<div class="alert error">{{ $errors->first('payment') }}</div>@endif
@if ($errors->has('tx'))<div class="alert error">{{ $errors->first('tx') }}</div>@endif
@if ($errors->has('mail'))<div class="alert error">{{ $errors->first('mail') }}</div>@endif
<p class="sd-muted">Status: <strong>{{ $inv->statusLabel() }}</strong>@if ($offer && $inv->offerExpired()) · <strong style="color:var(--st-late)">abgelaufen seit {{ $de($inv->due_on) }}</strong>@elseif ($offer && $inv->due_on && ! $inv->isDraft()) · gültig bis {{ $de($inv->due_on) }}@endif @if ($fromOffer) · aus Angebot <a href="{{ route('invoices.show', $fromOffer) }}">{{ $fromOffer->number }}</a>@endif @if ($offerInvoice) · Rechnung: <a href="{{ route('invoices.show', $offerInvoice) }}">{{ $offerInvoice->number ?? 'Entwurf' }}</a>@endif @if ($inv->isPayable()) · <strong>{{ $inv->payStateLabel() }}</strong>@if ($inv->payState() === 'teilbezahlt' && $inv->due_on && $inv->due_on->format('Y-m-d') < date('Y-m-d')) · <strong style="color:var(--st-late)">überfällig seit {{ $de($inv->due_on) }}</strong>@endif @endif @if ($inv->paid_on) · bezahlt am {{ $de($inv->paid_on) }}@elseif ($inv->isPayable() && $inv->paidAmount() > 0.004) · offen {{ $eur(round($inv->openAmount() * 100)) }}@endif @if ($original) · Gutschrift zu <a href="{{ route('invoices.show', $original) }}">{{ $original->number }}</a>@endif @if ($credit) · storniert durch <a href="{{ route('invoices.show', $credit) }}">{{ $credit->number }}</a>@endif</p>

@if (! $inv->isDraft() && ! $inv->isCredit() && ! $offer && $paymentsReady)
  @php($stOpen = $inv->isPayable() ? $inv->openAmount() : 0.0)
  @php($stLate = $stOpen > 0.004 && $inv->due_on && $inv->due_on->format('Y-m-d') < date('Y-m-d'))
  <div class="rt-stats" style="margin:0 0 1rem">
    <div class="rt-stat"><strong>{{ $eur($sum['gross']) }}</strong><span>Rechnungsbetrag</span></div>
    <div class="rt-stat"><strong class="rt-ok">{{ $eur(round($inv->paidAmount() * 100)) }}</strong><span>Bezahlt</span></div>
    <div class="rt-stat"><strong @class(['rt-late' => $stOpen > 0.004])>{{ $eur(round($stOpen * 100)) }}</strong><span>Offen</span></div>
    <div class="rt-stat"><strong @class(['rt-late' => $stLate])>{{ $inv->status === 'storniert' ? '–' : $de($inv->due_on) }}</strong><span>{{ $stLate ? 'Überfällig seit' : 'Fällig am' }}</span></div>
  </div>
@endif

@if ($inv->isDraft() && ! $offer)
  @if (count($problems) > 0)
    <div class="alert warn"><strong>Vor dem Festschreiben fehlt noch:</strong><ul style="margin:.3rem 0 0 1.1rem">@foreach ($problems as $p)<li>{{ $p }}</li>@endforeach</ul></div>
  @else
    <div class="alert ok">Alle Pflichtangaben sind vorhanden. Du kannst die Rechnung festschreiben.</div>
  @endif
@endif

<div class="sd-card">
  <h2 style="margin-top:0">Empfänger</h2>
  <p style="margin:0">{{ $b['name'] ?? '' }}<br>{{ $b['street'] ?? '' }}<br>{{ $b['zip'] ?? '' }} {{ $b['city'] ?? '' }}@if (! empty($b['country']))<br>{{ $b['country'] }}@endif @if (! empty($b['email']))<br>{{ $b['email'] }}@endif @if (! empty($b['vat_id']))<br>USt-IdNr. {{ $b['vat_id'] }}@endif</p>
  @unless ($offer)<p class="sd-muted" style="margin:.4rem 0 0">{{ ! empty($b['business']) ? 'Unternehmen: mit E-Rechnung (XML)' : 'Privatperson: Rechnung als PDF, keine E-Rechnung nötig' }}</p>@endunless
</div>

<div class="sd-card" style="overflow-x:auto">
  <h2 style="margin-top:0">Positionen</h2>
  <p class="sd-muted" style="margin-top:0">Leistung: {{ $de($inv->delivery_from) }}@if ($inv->delivery_to && $inv->delivery_to != $inv->delivery_from) bis {{ $de($inv->delivery_to) }}@endif · {{ $offer ? 'Angebotsdatum' : 'Rechnungsdatum' }} {{ $de($inv->issued_on) }} · {{ $offer ? 'gültig bis' : 'zahlbar bis' }} {{ $de($inv->due_on) }}</p>
  <table style="width:100%;min-width:680px">
    <thead><tr><th style="text-align:right">Anzahl</th><th>Bezeichnung</th><th>Zeitraum</th><th style="text-align:right">Personen</th><th style="text-align:right">a</th><th style="text-align:right">USt</th><th style="text-align:right">Preis</th></tr></thead>
    <tbody>
      @foreach ($inv->lines as $l)
        <tr><td style="text-align:right">{{ $num($l->quantity, 3) }} {{ $units[$l->unit] ?? '' }}</td><td>{{ $l->name }}@if ($l->extra) <span class="sd-muted">(Zusätzliche Kosten)</span>@endif @if ($l->exemption)<br><span class="sd-muted">{{ $l->exemption }}</span>@endif</td><td>{{ $l->periodText() }}@if ($l->detail)<br><span class="sd-muted" style="white-space:pre-line">{{ $l->detail }}</span>@endif</td><td style="text-align:right">{{ $l->persons !== null ? $num($l->persons) : '' }}</td><td style="text-align:right">{{ number_format((float) $l->unit_net, 2, ',', '.') }} €</td><td style="text-align:right">{{ $num($l->vat_rate) }} %</td><td style="text-align:right">{{ $eur($l->netCents()) }}</td></tr>
      @endforeach
      <tr><td colspan="6" style="text-align:right">Summe netto</td><td style="text-align:right">{{ $sign }}{{ $eur($sum['net']) }}</td></tr>
      @foreach ($sum['groups'] as $g)@if ($g['rate'] > 0)<tr><td colspan="6" style="text-align:right">Umsatzsteuer {{ $num($g['rate']) }} %</td><td style="text-align:right">{{ $sign }}{{ $eur($g['vat']) }}</td></tr>@endif @endforeach
      <tr><td colspan="6" style="text-align:right"><strong>{{ $inv->isCredit() ? 'Gutschriftbetrag' : ($offer ? 'Angebotssumme' : 'Rechnungsbetrag') }}</strong></td><td style="text-align:right"><strong>{{ $sign }}{{ $eur($sum['gross']) }}</strong></td></tr>
    </tbody>
  </table>
  @if ($inv->note)<p style="margin-bottom:0">{{ $inv->note }}</p>@endif
</div>

@if ($paymentsReady && ! $inv->isDraft() && ! $inv->isCredit() && ! $offer)
  @php($open = $inv->openAmount())
  <div class="sd-card" id="zahlungen">
    <h2 style="margin-top:0">Zahlungen</h2>

    @if ($inv->payments->isNotEmpty())
      <table style="width:100%">
        <thead><tr><th>Datum</th><th>Herkunft</th><th style="text-align:right">Betrag</th><th></th></tr></thead>
        <tbody>
          @foreach ($inv->payments as $p)
            <tr>
              <td>{{ $p->paid_on->format('d.m.Y') }}</td>
              <td>@if ($p->transaction)<a href="{{ route('bank.edit', $p->bank_transaction_id) }}">Kontoumsatz: {{ $p->transaction->counterparty_name ?: '–' }}</a> @if ($p->source === 'auto')<span class="sd-muted" title="Rechnungsnummer und Betrag haben gepasst. Falsch? Einfach entfernen, dann wird dieser Umsatz nicht noch einmal automatisch zugeordnet."> · automatisch zugeordnet</span> @endif @else {{ $p->sourceLabel() }}@endif @if ($p->note && ! $p->transaction)<span class="sd-muted"> · {{ $p->note }}</span>@endif</td>
              <td style="text-align:right">{{ number_format((float) $p->amount, 2, ',', '.') }} €</td>
              <td style="text-align:right"><form method="POST" action="{{ route('invoices.payments.destroy', [$inv, $p]) }}" style="display:inline" onsubmit="return confirm('Zahlung entfernen?{{ $p->bank_transaction_id ? ' Der Betrag ist danach beim Kontoumsatz wieder offen.' : '' }}')">@csrf @method('DELETE')<button class="sd-btn sec small" type="submit">Entfernen</button></form></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="sd-muted">Noch keine Zahlung.</p>
    @endif

    @if ($inv->isPayable() && $open > 0.004)
      @if (count($matches) > 0)
        <h3 style="margin:1rem 0 .4rem">Passende Kontoumsätze</h3>
        @foreach ($matches as $m)
          @php($t = $m['tx'])
          @php($amt = min($open, $t->remaining()))
          <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between;border:1px solid var(--line);border-radius:.5rem;padding:.5rem .7rem;margin:0 0 .4rem">
            <span><strong>{{ $t->booking_date->format('d.m.Y') }} · {{ number_format((float) $t->amount, 2, ',', '.') }} €</strong> · {{ $t->counterparty_name ?: '–' }}
              @if ($t->purpose)<br><span class="sd-muted">{{ \Illuminate\Support\Str::limit($t->purpose, 120) }}</span>@endif
              <br><span class="sd-muted">{{ implode(', ', $m['reasons']) }}</span></span>
            <form method="POST" action="{{ route('bank.invoices.assign', $t) }}" style="margin:0">
              @csrf
              <input type="hidden" name="ziel" value="rechnung"><input type="hidden" name="invoice" value="{{ $inv->id }}">
              <input type="hidden" name="alloc[{{ $inv->id }}]" value="{{ number_format($amt, 2, ',', '') }}">
              <button class="sd-btn small" type="submit">{{ number_format($amt, 2, ',', '.') }} € zuordnen</button>
            </form>
          </div>
        @endforeach
      @endif
      <details style="margin-top:.8rem">
        <summary style="cursor:pointer">Zahlung von Hand erfassen (bar, Verrechnung, anderes Konto)</summary>
        <form method="POST" action="{{ route('invoices.payments.store', $inv) }}" style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-top:.5rem">
          @csrf
          <input name="paid_on" type="date" required value="{{ old('paid_on', date('Y-m-d')) }}" style="padding:.45rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
          <input name="amount" inputmode="decimal" required value="{{ old('amount', number_format($open, 2, ',', '')) }}" style="width:8rem;text-align:right;padding:.45rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit" aria-label="Betrag">
          <input name="note" maxlength="190" value="{{ old('note') }}" placeholder="Notiz, z. B. bar erhalten" style="flex:1 1 12rem;padding:.45rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
          <button class="sd-btn small" type="submit">Erfassen</button>
        </form>
      </details>
    @endif
  </div>
@endif

<div class="sd-card">
  <h2 style="margin-top:0">Aktionen</h2>
  @if ($inv->isDraft())
    <div class="sd-actions" style="margin-bottom:.8rem">
      <a class="sd-btn sec" href="{{ route('invoices.edit', $inv) }}">Bearbeiten</a>
      <a class="sd-btn sec" href="{{ route('invoices.view', $inv) }}" target="_blank" rel="noopener">Vorschau / Drucken</a>
      <a class="sd-btn sec" href="{{ route('invoices.pdf', $inv) }}">PDF (Entwurf)</a>
      <form method="POST" action="{{ route('invoices.duplicate', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit">Kopieren</button></form>
      <form method="POST" action="{{ route('invoices.destroy', $inv) }}" style="display:inline" onsubmit="return confirm('Entwurf löschen?')">@csrf @method('DELETE')<button class="sd-btn sec" type="submit">Löschen</button></form>
    </div>
    <form method="POST" action="{{ route('invoices.finalize', $inv) }}" style="display:grid;gap:.5rem" onsubmit="return confirm('{{ $offer ? 'Angebot fertigstellen? Es bekommt seine Nummer und kann danach als PDF oder per E-Mail raus.' : 'Festschreiben? Danach ist die Rechnung unveränderlich und bekommt ihre Nummer.' }}')">
      @csrf
      <label for="issued_on">{{ $offer ? 'Angebotsdatum' : 'Rechnungsdatum' }}</label>
      <input id="issued_on" name="issued_on" type="date" value="{{ $inv->issued_on?->format('Y-m-d') ?? date('Y-m-d') }}" style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
      @if ($offer)
        <button class="sd-btn" type="submit">Angebot fertigstellen und Nummer vergeben</button>
        <small class="sd-muted">Ein fertiges Angebot änderst du nicht mehr. Für eine neue Fassung tippe auf „Kopieren“.</small>
      @else
      <button class="sd-btn" type="submit" @disabled(count($problems) > 0)>Festschreiben und Nummer vergeben</button>
      <small class="sd-muted">Festgeschriebene Rechnungen werden nicht geändert und nicht gelöscht (Aufbewahrung 8 Jahre). Fehler korrigierst du mit einer Gutschrift und einer neuen Rechnung.</small>
      @endif
    </form>
  @elseif ($offer)
    <div class="sd-actions" style="margin-bottom:.8rem">
      @if (in_array($inv->status, ['festgeschrieben', 'versendet', 'angenommen'], true))
        <form method="POST" action="{{ route('invoices.offer_to_invoice', $inv) }}" style="display:inline">@csrf<button class="sd-btn" type="submit">In Rechnung umwandeln</button></form>
      @endif
      <a class="sd-btn sec" href="{{ route('invoices.pdf', $inv) }}">PDF herunterladen</a>
      <a class="sd-btn sec" href="{{ route('invoices.view', $inv) }}" target="_blank" rel="noopener">Ansicht / Drucken</a>
      <form method="POST" action="{{ route('invoices.duplicate', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit">Kopieren</button></form>
      @if ($inv->status === 'festgeschrieben')<form method="POST" action="{{ route('invoices.sent', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit">Als versendet markieren</button></form>@endif
    </div>
    @if ($inv->status !== 'abgerechnet')
      <div class="sd-actions" style="margin-bottom:.8rem">
        <span class="sd-muted" style="align-self:center">Antwort des Kunden:</span>
        @foreach (['angenommen' => 'Angenommen', 'abgelehnt' => 'Abgelehnt', 'festgeschrieben' => 'Wieder offen'] as $st => $lbl)
          @continue($inv->status === $st || ($st === 'festgeschrieben' && in_array($inv->status, ['festgeschrieben', 'versendet'], true)))
          <form method="POST" action="{{ route('invoices.offer_status', $inv) }}" style="display:inline">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="sd-btn sec small" type="submit">{{ $lbl }}</button></form>
        @endforeach
      </div>
    @endif
    <h3 style="margin:.4rem 0" id="mail">Angebot per E-Mail senden</h3>
    <form method="POST" action="{{ route('invoices.mail', $inv) }}" style="display:grid;gap:.5rem">
      @csrf
      <input name="to" type="email" required value="{{ old('to', $b['email'] ?? '') }}" placeholder="E-Mail-Adresse" style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
      <input name="subject" required value="{{ old('subject', 'Angebot '.$inv->number) }}" style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
      <textarea name="body" rows="6" required style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">{{ old('body', $mailBody) }}</textarea>
      <button class="sd-btn" type="submit">Angebot senden mit PDF</button>
    </form>
  @else
    <div class="sd-actions" style="margin-bottom:.8rem">
      <a class="sd-btn" href="{{ route('invoices.pdf', $inv) }}">PDF herunterladen</a>
      <a class="sd-btn sec" href="{{ route('invoices.view', $inv) }}" target="_blank" rel="noopener">Ansicht / Drucken</a>
      @if ($inv->xml)<a class="sd-btn sec" href="{{ route('invoices.xml', $inv) }}">E-Rechnung (XML)</a>@endif
      <form method="POST" action="{{ route('invoices.duplicate', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit" title="Neuer Entwurf mit demselben Empfänger und denselben Positionen">Kopieren als neue Rechnung</button></form>
      @unless ($inv->isCredit())<form method="POST" action="{{ route('recurring_invoices.create') }}" style="display:inline">@csrf<input type="hidden" name="aus" value="{{ $inv->id }}"><button class="sd-btn sec" type="submit" title="Diese Rechnung regelmäßig neu schreiben lassen">Wiederkehrend einrichten</button></form>@endunless
      @unless ($inv->isCredit())
        @if ($inv->isPayable() || $inv->paid_on)
          <form method="POST" action="{{ route('invoices.paid', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit">{{ $inv->openAmount() > 0.004 ? 'Als bezahlt markieren' : 'Wieder als offen markieren' }}</button></form>
        @endif
      @endunless
      @if ($inv->status === 'festgeschrieben')<form method="POST" action="{{ route('invoices.sent', $inv) }}" style="display:inline">@csrf<button class="sd-btn sec" type="submit">Als versendet markieren</button></form>@endif
      @if (! $inv->isCredit() && $inv->status !== 'storniert')
        <form method="POST" action="{{ route('invoices.credit', $inv) }}" style="display:inline" onsubmit="return confirm('Stornieren? Es wird eine Gutschrift über den ganzen Betrag erstellt.')">@csrf<button class="sd-btn sec" type="submit">Stornieren (Gutschrift)</button></form>
      @endif
    </div>
    <h3 style="margin:.4rem 0" id="mail">{{ $remind ? 'Zahlungserinnerung per E-Mail senden' : 'Per E-Mail senden' }}</h3>
    @if ($openNow > 0.004)
      <p class="sd-muted" style="margin:0 0 .5rem">Vorlage:
        <a href="{{ route('invoices.show', ['invoice' => $inv, 'vorlage' => 'rechnung']) }}#mail" @if (! $remind) style="font-weight:700" @endif>Rechnung</a> ·
        <a href="{{ route('invoices.show', ['invoice' => $inv, 'vorlage' => 'erinnerung']) }}#mail" @if ($remind) style="font-weight:700" @endif>Zahlungserinnerung</a></p>
    @endif
    <form method="POST" action="{{ route('invoices.mail', $inv) }}" style="display:grid;gap:.5rem">
      @csrf
      <input name="to" type="email" required value="{{ old('to', $b['email'] ?? '') }}" placeholder="E-Mail-Adresse" style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
      <input name="subject" required value="{{ old('subject', $mailSubject) }}" style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
      <textarea name="body" rows="6" required style="padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">{{ old('body', $mailBody) }}</textarea>
      <button class="sd-btn" type="submit">{{ $remind ? 'Zahlungserinnerung senden' : 'Senden' }} mit PDF{{ $inv->xml ? ' und XML' : '' }}</button>
    </form>
  @endif
</div>
@endsection
