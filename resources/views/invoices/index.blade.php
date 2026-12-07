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
  <div class="sd-actions"><a class="sd-btn" href="{{ route('invoices.create') }}">Neue Rechnung</a> <a class="sd-btn sec" href="{{ route('recurring_invoices.index') }}">Wiederkehrend</a> <a class="sd-btn sec" href="{{ route('articles.index') }}">Artikel</a> <a class="sd-btn sec" href="{{ route('invoices.customers.index') }}">Kunden</a> <a class="sd-btn sec" href="{{ route('invoices.settings') }}">Rechnungsdaten</a></div>
</div>
@if (count($issues) > 0)
  <div class="alert warn"><strong>Bevor du Rechnungen festschreiben kannst, fehlt bei den Rechnungsdaten noch:</strong>
    <ul style="margin:.3rem 0 .4rem 1.1rem">@foreach ($issues as $i)<li>{{ $i }}</li>@endforeach</ul>
    <a class="sd-btn sec small" href="{{ route('invoices.settings') }}">Rechnungsdaten ergänzen</a>
  </div>
@endif
@php
  $payChip = ['entwurf' => '#6b7280', 'gutschrift' => '#6b7280', 'storniert' => 'var(--muted)', 'bezahlt' => 'var(--st-ok)', 'teilbezahlt' => 'var(--brass)', 'ueberfaellig' => 'var(--st-late)', 'offen' => 'var(--ink)'];
@endphp
<div class="rt-stats" style="margin:0 0 1rem">
  <a class="rt-stat" href="{{ route('invoices.index', ['stand' => 'offen']) }}" style="text-decoration:none;color:inherit"><strong>{{ $eur($openSum) }}</strong><span>Offene Posten · {{ $openCount }}</span></a>
  <a class="rt-stat" href="{{ route('invoices.index', ['stand' => 'ueberfaellig']) }}" style="text-decoration:none;color:inherit"><strong @class(['rt-late' => $overdueCount > 0])>{{ $eur($overdueSum) }}</strong><span>davon überfällig · {{ $overdueCount }}</span></a>
  <div class="rt-stat"><strong class="rt-ok">{{ $eur($paidYear) }}</strong><span>Bezahlt {{ date('Y') }}</span></div>
  <a class="rt-stat" href="{{ route('bank.list', ['ansicht' => 'vorschlaege']) }}" style="text-decoration:none;color:inherit"><strong>Umsätze →</strong><span>Zahlungen zuordnen</span></a>
</div>
<style>
.iv-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem;align-items:center}
.iv-tabs a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.iv-tabs a.on{background:var(--primary);color:var(--on-primary);border-color:var(--primary)}
.iv-tabs form{margin-left:auto}
.iv-tabs input[type=search]{padding:.45rem .8rem;min-width:15rem;border:1px solid var(--line-strong);border-radius:2rem;background:var(--surface);font:inherit;color:var(--ink)}
tr.iv-row{cursor:pointer}
.iv-num{font-weight:600;font-variant-numeric:tabular-nums}
td.iv-amt{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
@media (max-width:700px){.iv-tabs form{margin-left:0;width:100%}.iv-tabs input[type=search]{width:100%;min-width:0}}
</style>
<nav class="iv-tabs">
  @foreach ($tabs as $k => [$label, $list])
    <a href="{{ route('invoices.index', array_filter(['stand' => $k === 'alle' ? null : $k, 'suche' => $q !== '' ? $q : null])) }}" @class(['on' => $tab === $k])>{{ $label }} ({{ $list->count() }})</a>
  @endforeach
  <form method="GET" action="{{ route('invoices.index') }}" role="search">
    @if ($tab !== 'alle')<input type="hidden" name="stand" value="{{ $tab }}">@endif
    <input type="search" name="suche" value="{{ $q }}" placeholder="Nummer, Empfänger, Betrag" aria-label="Rechnungen durchsuchen">
  </form>
</nav>
<p class="sd-muted">Mietrechnungen an Gewerbemieter mit Umsatzsteuer stellst du weiter unter <a href="{{ route('erechnung.index') }}">E-Rechnung ausstellen</a> aus.</p>
<div class="sd-card" style="overflow-x:auto">
  @if ($invoices->isEmpty())
    <p class="sd-muted" style="margin:0">{{ $q !== '' ? 'Keine Rechnung zu „'.$q.'“ gefunden.' : ($tab === 'alle' ? 'Noch keine Rechnung. Tippe oben auf „Neue Rechnung".' : 'Keine Rechnungen in dieser Ansicht.') }}</p>
  @else
    <table style="width:100%;min-width:720px">
      <thead><tr><th>Nummer</th><th>Datum</th><th>Fällig</th><th>Empfänger</th><th style="text-align:right">Brutto</th><th style="text-align:right">Offen</th><th>Status</th><th></th></tr></thead>
      <tbody>
        @foreach ($invoices as $i)
          @php($ps = $i->payState($today))
          <tr class="iv-row" onclick="if (!event.target.closest('a,button')) location.href='{{ route('invoices.show', $i) }}'">
            <td class="iv-num"><a href="{{ route('invoices.show', $i) }}" style="color:inherit;text-decoration:none">{{ $i->number ?? 'Entwurf' }}</a>@if ($i->isCredit()) <span class="sd-muted">(Gutschrift)</span>@endif</td>
            <td>{{ $i->issued_on?->format('d.m.Y') ?? '–' }}</td>
            <td @if ($i->openAmount() > 0.004 && $i->due_on && $i->due_on->format('Y-m-d') < $today) style="color:var(--st-late);font-weight:600" @endif>{{ $i->isPayable() ? ($i->due_on?->format('d.m.Y') ?? '–') : '' }}</td>
            <td>{{ ((array) $i->buyer)['name'] ?? '' }}</td>
            <td class="iv-amt">{{ $i->isCredit() ? "−" : "" }}{{ $eur($i->gross) }}</td>
            <td class="iv-amt">{{ $i->isPayable() && $i->openAmount() > 0.004 ? $eur($i->openAmount()) : '' }}</td>
            <td><span class="st-dot" style="color:{{ $payChip[$ps] ?? '#6b7280' }};font-weight:600">{{ \App\Models\Invoice::PAY_STATES[$ps] }}</span>@if ($ps === 'bezahlt' && $i->paid_on) <span class="sd-muted">· {{ $i->paid_on->format('d.m.') }}</span>@endif @if ($ps === 'teilbezahlt' && $i->due_on && $i->due_on->format('Y-m-d') < $today) <span style="color:var(--st-late);font-weight:600">· überfällig</span>@endif @if ($i->status === 'versendet' && $ps !== 'bezahlt') <span class="sd-muted">· versendet</span>@endif</td>
            <td style="text-align:right;color:var(--muted)" aria-hidden="true">›</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
