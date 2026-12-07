@extends('layouts.app')
@section('title', 'Angebote')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  $eur = fn ($v) => number_format((float) $v, 2, ',', '.').' €';
  $chip = ['entwurf' => 'var(--muted)', 'festgeschrieben' => 'var(--ink)', 'versendet' => 'var(--ink)', 'angenommen' => 'var(--st-ok)', 'abgelehnt' => 'var(--st-late)', 'abgerechnet' => 'var(--muted)'];
@endphp
<style>
.iv-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem;align-items:center}
.iv-tabs a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.iv-tabs a.on{background:var(--primary);color:var(--on-primary);border-color:var(--primary)}
.iv-tabs form{margin-left:auto}
.iv-tabs input[type=search]{padding:.45rem .8rem;min-width:15rem;border:1px solid var(--line-strong);border-radius:2rem;background:var(--surface);font:inherit;color:var(--ink)}
tr.iv-row{cursor:pointer}
td.iv-amt{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
@media (max-width:700px){.iv-tabs form{margin-left:0;width:100%}.iv-tabs input[type=search]{width:100%;min-width:0}}
</style>
<div class="sd-head">
  <h1>Angebote</h1>
  <div class="sd-actions"><a class="sd-btn" href="{{ route('offers.create') }}">Neues Angebot</a> <a class="sd-btn sec" href="{{ route('articles.index') }}">Artikel</a> <a class="sd-btn sec" href="{{ route('invoices.customers.index') }}">Kunden</a></div>
</div>
<div class="rt-stats" style="margin:0 0 1rem">
  <a class="rt-stat" href="{{ route('offers.index', ['stand' => 'offen']) }}" style="text-decoration:none;color:inherit"><strong>{{ $eur($openSum) }}</strong><span>Offene Angebote · {{ $openCount }}</span></a>
  <a class="rt-stat" href="{{ route('offers.index', ['stand' => 'angenommen']) }}" style="text-decoration:none;color:inherit"><strong class="rt-ok">{{ $eur($wonSum) }}</strong><span>Angenommen · {{ $wonCount }}</span></a>
</div>
<nav class="iv-tabs">
  @foreach ($tabs as $k => [$label, $list])
    <a href="{{ route('offers.index', array_filter(['stand' => $k === 'alle' ? null : $k, 'suche' => $q !== '' ? $q : null])) }}" @class(['on' => $tab === $k])>{{ $label }} ({{ $list->count() }})</a>
  @endforeach
  <form method="GET" action="{{ route('offers.index') }}" role="search">
    @if ($tab !== 'alle')<input type="hidden" name="stand" value="{{ $tab }}">@endif
    <input type="search" name="suche" value="{{ $q }}" placeholder="Nummer oder Empfänger" aria-label="Angebote durchsuchen">
  </form>
</nav>
<div class="sd-card" style="overflow-x:auto">
  @if ($offers->isEmpty())
    <p class="sd-muted" style="margin:0">{{ $tab === 'alle' && $q === '' ? 'Noch kein Angebot. Tippe oben auf „Neues Angebot“. Ein angenommenes Angebot machst du mit einem Tipp zur Rechnung.' : 'Keine Angebote in dieser Ansicht.' }}</p>
  @else
    <table style="width:100%;min-width:680px">
      <thead><tr><th>Nummer</th><th>Datum</th><th>Gültig bis</th><th>Empfänger</th><th style="text-align:right">Brutto</th><th>Stand</th><th></th></tr></thead>
      <tbody>
        @foreach ($offers as $o)
          @php($late = $o->offerExpired($today))
          <tr class="iv-row" onclick="if (!event.target.closest('a,button')) location.href='{{ route('invoices.show', $o) }}'">
            <td style="font-weight:600"><a href="{{ route('invoices.show', $o) }}" style="color:inherit;text-decoration:none">{{ $o->number ?? 'Entwurf' }}</a></td>
            <td>{{ $o->issued_on?->format('d.m.Y') ?? '–' }}</td>
            <td @if ($late) style="color:var(--st-late);font-weight:600" @endif>{{ $o->due_on?->format('d.m.Y') ?? '–' }}</td>
            <td>{{ ((array) $o->buyer)['name'] ?? '' }}</td>
            <td class="iv-amt">{{ $eur($o->gross) }}</td>
            <td><span class="st-dot" style="color:{{ $chip[$o->status] ?? 'var(--muted)' }}">{{ $o->statusLabel() }}</span>@if ($late) <span style="color:var(--st-late);font-weight:600">· abgelaufen</span>@endif</td>
            <td style="text-align:right;color:var(--muted)" aria-hidden="true">›</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
