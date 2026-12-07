@extends('layouts.app')
@section('title', 'Wiederkehrende Rechnung')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  use App\Models\RecurringInvoice;
  use App\Support\Rechnung\Wiederkehrend;
  $box = 'padding:.5rem;border:1px solid var(--line-strong);border-radius:9px;font:inherit;width:100%;box-sizing:border-box;background:var(--surface);color:var(--ink)';
  $b = (array) ($tpl?->buyer ?? []);
  $eur = fn ($c) => number_format($c / 100, 2, ',', '.').' €';
  $preview = $rec->next_on->format('Y-m-d');
@endphp
<div class="sd-head">
  <h1>{{ $rec->name }}</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route('recurring_invoices.index') }}">Zur Liste</a></div>
</div>
@if ($errors->any())<div class="alert error"><ul style="margin:0 0 0 1.1rem">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
@if ($rec->last_message)<p class="sd-muted">Zuletzt: {{ $rec->last_on?->format('d.m.Y') }} – {{ $rec->last_message }}@if ($rec->lastInvoice) · <a href="{{ route('invoices.show', $rec->lastInvoice) }}">ansehen</a>@endif</p>@endif

<div class="sd-card">
  <h2 style="margin-top:0">Vorlage</h2>
  @if ($tpl)
    <p style="margin:0 0 .6rem"><strong>{{ $b['name'] ?: 'Empfänger fehlt noch' }}</strong>@if (! empty($b['email'])) · {{ $b['email'] }}@endif</p>
    <table style="width:100%">
      <thead><tr><th>Position (beim nächsten Termin)</th><th style="text-align:right">Anzahl</th><th style="text-align:right">Netto</th><th style="text-align:right">USt</th></tr></thead>
      <tbody>
        @foreach ($tpl->lines as $l)
          <tr><td>{{ Wiederkehrend::fill($l->name, $preview, (int) $rec->interval_months) }}@if ($l->detail)<br><span class="sd-muted">{{ Wiederkehrend::fill($l->detail, $preview, (int) $rec->interval_months) }}</span>@endif</td><td style="text-align:right">{{ rtrim(rtrim(number_format((float) $l->quantity, 3, ',', '.'), '0'), ',') }} {{ \App\Support\Rechnung\Berechnung::UNITS[$l->unit] ?? '' }}</td><td style="text-align:right">{{ $eur($l->netCents()) }}</td><td style="text-align:right">{{ (int) $l->vat_rate }} %</td></tr>
        @endforeach
        @if ($sum)<tr><td colspan="3" style="text-align:right"><strong>Gesamt brutto</strong></td><td style="text-align:right;white-space:nowrap"><strong>{{ $eur($sum['gross']) }}</strong></td></tr>@endif
      </tbody>
    </table>
    <p style="margin:.8rem 0 0"><a class="sd-btn sec" href="{{ route('invoices.edit', $tpl) }}">Empfänger und Positionen ändern</a></p>
    <p class="sd-muted" style="margin:.5rem 0 0">Platzhalter in Texten: [Monat], [Jahr], [Zeitraum]. Die Vorschau oben zeigt sie für den nächsten Termin.</p>
  @endif
</div>

<div class="sd-card">
  <h2 style="margin-top:0">Rhythmus und Versand</h2>
  <form method="POST" action="{{ route('recurring_invoices.update', $rec) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));gap:.7rem;align-items:end">
    @csrf @method('PUT')
    <label style="display:grid;gap:.2rem;grid-column:1 / -1">Name (nur für dich)<input name="name" required maxlength="190" value="{{ old('name', $rec->name) }}" style="{{ $box }}"></label>
    <label style="display:grid;gap:.2rem">Rhythmus<select name="interval_months" style="{{ $box }}">@foreach (RecurringInvoice::INTERVALS as $k => $l)<option value="{{ $k }}" @selected((int) old('interval_months', $rec->interval_months) === $k)>{{ $l }}</option>@endforeach</select></label>
    <label style="display:grid;gap:.2rem">Nächste Rechnung am<input type="date" name="next_on" required value="{{ old('next_on', $rec->next_on->format('Y-m-d')) }}" style="{{ $box }}"></label>
    <label style="display:grid;gap:.2rem">Endet am (freiwillig)<input type="date" name="end_on" value="{{ old('end_on', $rec->end_on?->format('Y-m-d')) }}" style="{{ $box }}"></label>
    <label style="display:grid;gap:.2rem;grid-column:1 / -1">Was passiert am Termin?<select name="mode" style="{{ $box }}">@foreach (RecurringInvoice::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', $rec->mode) === $k)>{{ $l }}</option>@endforeach</select></label>
    <label style="grid-column:1 / -1"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $rec->active))> <strong>Aktiv</strong> (ohne Haken pausiert)</label>
    <div style="grid-column:1 / -1;display:flex;gap:.6rem;flex-wrap:wrap"><button class="sd-btn" type="submit">Speichern</button></div>
  </form>
</div>

<div class="sd-card">
  <h2 style="margin-top:0">Weitere Aktionen</h2>
  <div class="sd-actions">
    <form method="POST" action="{{ route('recurring_invoices.run', $rec) }}" style="display:inline" onsubmit="return confirm('Jetzt eine Rechnung mit Datum heute anlegen? Der nächste Termin bleibt.')">@csrf<button class="sd-btn sec" type="submit">Jetzt eine Rechnung anlegen</button></form>
    <form method="POST" action="{{ route('recurring_invoices.destroy', $rec) }}" style="display:inline" onsubmit="return confirm('Wiederkehrende Rechnung löschen? Erstellte Rechnungen bleiben.')">@csrf @method('DELETE')<button class="sd-btn sec" type="submit">Löschen</button></form>
  </div>
</div>
@endsection
