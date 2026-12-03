@extends('layouts.app')
@section('title', 'Rechnungen')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  $eur = fn ($v) => number_format((float) $v, 2, ',', '.').' €';
@endphp
<div class="sd-head">
  <h1>Rechnungen</h1>
  <div class="sd-actions"><a class="sd-btn" href="{{ route('invoices.create') }}">Neue Rechnung</a> <a class="sd-btn sec" href="{{ route('invoices.customers.index') }}">Kunden</a> <a class="sd-btn sec" href="{{ route('invoices.settings') }}">Rechnungsdaten</a></div>
</div>
@if (count($issues) > 0)
  <div class="alert warn"><strong>Bevor du Rechnungen festschreiben kannst, fehlt bei den Rechnungsdaten noch:</strong>
    <ul style="margin:.3rem 0 .4rem 1.1rem">@foreach ($issues as $i)<li>{{ $i }}</li>@endforeach</ul>
    <a class="sd-btn sec small" href="{{ route('invoices.settings') }}">Rechnungsdaten ergänzen</a>
  </div>
@endif
@php
  $payChip = ['entwurf' => '#6b7280', 'gutschrift' => '#6b7280', 'storniert' => '#b42318', 'bezahlt' => '#15803d', 'teilbezahlt' => '#b45309', 'ueberfaellig' => '#b42318', 'offen' => '#1d4ed8'];
@endphp
<div class="iv-stats">
  <a class="sd-card iv-stat" href="{{ route('invoices.index', ['stand' => 'offen']) }}"><span class="sd-muted">Offene Posten</span><strong>{{ $eur($openSum) }}</strong><span class="sd-muted">{{ $openCount }} Rechnung(en)</span></a>
  <a class="sd-card iv-stat" href="{{ route('invoices.index', ['stand' => 'ueberfaellig']) }}"><span class="sd-muted">davon überfällig</span><strong style="{{ $overdueCount > 0 ? 'color:var(--danger)' : '' }}">{{ $eur($overdueSum) }}</strong><span class="sd-muted">{{ $overdueCount }} Rechnung(en)</span></a>
  <a class="sd-card iv-stat" href="{{ route('bank.transactions') }}"><span class="sd-muted">Zahlungen zuordnen</span><strong>Umsätze →</strong><span class="sd-muted">Eingänge mit Rechnungen abgleichen</span></a>
</div>
<style>
.iv-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));gap:.7rem;margin:0 0 1rem}
.iv-stat{display:flex;flex-direction:column;gap:.15rem;text-decoration:none;color:var(--ink);margin:0}
.iv-stat strong{font-size:1.3rem}
.iv-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.iv-tabs a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.iv-tabs a.on{background:var(--primary);color:var(--on-primary);border-color:var(--ink)}
</style>
<nav class="iv-tabs">
  @foreach ($tabs as $k => [$label, $list])
    <a href="{{ route('invoices.index', $k === 'alle' ? [] : ['stand' => $k]) }}" @class(['on' => $tab === $k])>{{ $label }} ({{ $list->count() }})</a>
  @endforeach
</nav>
<p class="sd-muted">Mietrechnungen an Gewerbemieter mit Umsatzsteuer stellst du weiter unter <a href="{{ route('erechnung.index') }}">E-Rechnung ausstellen</a> aus.</p>
<div class="sd-card" style="overflow-x:auto">
  @if ($invoices->isEmpty())
    <p class="sd-muted" style="margin:0">{{ $tab === 'alle' ? 'Noch keine Rechnung. Tippe oben auf „Neue Rechnung".' : 'Keine Rechnungen in dieser Ansicht.' }}</p>
  @else
    <table style="width:100%;min-width:720px">
      <thead><tr><th>Nummer</th><th>Datum</th><th>Fällig</th><th>Empfänger</th><th style="text-align:right">Brutto</th><th style="text-align:right">Offen</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($invoices as $i)
          @php($ps = $i->payState($today))
          <tr>
            <td>{{ $i->number ?? 'Entwurf' }}@if ($i->isCredit()) <span class="sd-muted">(Gutschrift)</span>@endif</td>
            <td>{{ $i->issued_on?->format('d.m.Y') ?? '–' }}</td>
            <td>{{ $i->isPayable() ? ($i->due_on?->format('d.m.Y') ?? '–') : '' }}</td>
            <td>{{ ((array) $i->buyer)['name'] ?? '' }}</td>
            <td style="text-align:right;white-space:nowrap">{{ $i->isCredit() ? "−" : "" }}{{ $eur($i->gross) }}</td>
            <td style="text-align:right;white-space:nowrap">{{ $i->isPayable() && $i->openAmount() > 0.004 ? $eur($i->openAmount()) : '' }}</td>
            <td><span class="st-dot" style="color:{{ $payChip[$ps] ?? '#6b7280' }};font-weight:600">{{ \App\Models\Invoice::PAY_STATES[$ps] }}</span>@if ($ps === 'bezahlt' && $i->paid_on) <span class="sd-muted">· {{ $i->paid_on->format('d.m.') }}</span>@endif @if ($i->status === 'versendet' && $ps !== 'bezahlt') <span class="sd-muted">· versendet</span>@endif</td>
            <td><a class="sd-btn sec small" href="{{ route('invoices.show', $i) }}">Öffnen</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
