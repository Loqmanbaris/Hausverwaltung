@extends('layouts.app')
@section('title', 'Wiederkehrende Rechnungen')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php($eur = fn ($v) => number_format((float) $v, 2, ',', '.').' €')
<div class="sd-head">
  <h1>Wiederkehrende Rechnungen</h1>
  <div class="sd-actions"><form method="POST" action="{{ route('recurring_invoices.create') }}" style="display:inline">@csrf<button class="sd-btn" type="submit">Neue wiederkehrende Rechnung</button></form> <a class="sd-btn sec" href="{{ route('invoices.index') }}">Rechnungen</a></div>
</div>
<p class="sd-muted">Rechnungen, die regelmäßig gleich rausgehen (z. B. monatliche Miete eines Monteurzimmers an eine Firma). Der tägliche Lauf schreibt sie am Termin, als Entwurf, festgeschrieben oder gleich per E-Mail. Am schnellsten richtest du eine ein über „Wiederkehrend einrichten“ in einer fertigen Rechnung.</p>
<div class="rt-stats" style="margin:0 0 1rem">
  <div class="rt-stat"><strong>{{ $items->where('active', true)->count() }}</strong><span>aktiv</span></div>
  <div class="rt-stat"><strong class="rt-ok">{{ $eur($monthly) }}</strong><span>pro Monat (brutto)</span></div>
</div>
<div class="sd-card" style="overflow-x:auto">
  @if ($items->isEmpty())
    <p class="sd-muted" style="margin:0">Noch keine wiederkehrende Rechnung.</p>
  @else
    <table style="width:100%;min-width:720px">
      <thead><tr><th>Name</th><th>Empfänger</th><th>Rhythmus</th><th>Nächste</th><th style="text-align:right">Brutto</th><th>Zuletzt</th><th></th></tr></thead>
      <tbody>
        @foreach ($items as $r)
          <tr>
            <td><a href="{{ route('recurring_invoices.edit', $r) }}" style="font-weight:600;color:inherit">{{ $r->name }}</a><br><span class="st-dot" style="color:{{ $r->active ? 'var(--st-ok)' : 'var(--muted)' }}">{{ $r->active ? 'aktiv' : 'pausiert' }}</span></td>
            <td>{{ ((array) ($r->template?->buyer ?? []))['name'] ?? '–' }}</td>
            <td>{{ $r->intervalLabel() }}<br><span class="sd-muted">{{ ['entwurf' => 'als Entwurf', 'fest' => 'festschreiben', 'senden' => 'festschreiben + senden'][$r->mode] ?? $r->mode }}</span></td>
            <td>{{ $r->active ? $r->next_on->format('d.m.Y') : '–' }}@if ($r->end_on)<br><span class="sd-muted">bis {{ $r->end_on->format('d.m.Y') }}</span>@endif</td>
            <td style="text-align:right;white-space:nowrap">{{ $eur($r->template?->gross ?? 0) }}</td>
            <td>@if ($r->lastInvoice)<a href="{{ route('invoices.show', $r->lastInvoice) }}">{{ $r->lastInvoice->number ?? 'Entwurf' }}</a> <span class="sd-muted">{{ $r->last_on?->format('d.m.Y') }}</span>@else <span class="sd-muted">–</span>@endif
              @if ($r->last_message && str_starts_with($r->last_message, 'Fehler'))<br><span style="color:var(--st-late)">{{ $r->last_message }}</span>@endif</td>
            <td style="text-align:right"><a class="sd-btn sec small" href="{{ route('recurring_invoices.edit', $r) }}">Öffnen</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
