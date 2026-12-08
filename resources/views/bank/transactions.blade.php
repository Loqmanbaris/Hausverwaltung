@extends('layouts.app')
@section('title', 'Umsätze – Eingänge')
@section('content')
@include('partials.sd-styles')
@include('partials.rent-styles')
@include('partials.sd-flash')
@php
  use App\Support\Money;
  $tabs = ['offen' => 'Zuzuordnen', 'zugeordnet' => 'Zugeordnet', 'ignoriert' => 'Keine Miete', 'alle' => 'Alle'];
  $tabCount = [
    'offen' => ($counts['offen'] ?? 0) + ($counts['teilweise'] ?? 0),
    'zugeordnet' => ($counts['zugeordnet'] ?? 0) + ($counts['teilweise'] ?? 0),
    'ignoriert' => $counts['ignoriert'] ?? 0,
    'ausgaben' => $counts['ausgabe'] ?? 0,
    'alle' => $counts->sum(),
  ];
@endphp
@include('bank.styles')

@php
  $kzActions = '<a class="sd-btn sec" href="'.e(route('rent.month')).'">Mieteingang</a>';
@endphp
@include('partials.bank-tabs')

@php($filterRoute = 'bank.transactions')
@include('partials.bank-filter')

<nav class="bk-tabs">
  @foreach ($tabs as $k => $label)
    <a href="{{ $k === 'ausgaben' ? route('bank.expenses', array_filter(['konto' => $accountId ?: null])) : route('bank.transactions', array_filter(['stand' => $k, 'konto' => $accountId ?: null])) }}" @class(['on' => $state === $k])>{{ $label }} ({{ $tabCount[$k] }})</a>
  @endforeach
</nav>

@include('bank.auto-invoices')

@if ($state === 'offen' && $sureCount > 0)
  <form method="POST" action="{{ route('bank.accept') }}" class="sd-card" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center">
    @csrf
    <input type="hidden" name="konto" value="{{ $accountId ?: '' }}">
    @foreach ($rows as $r)
      @if ($r['sure'] && $r['tx']->status === 'offen')<input type="hidden" name="ids[]" value="{{ $r['tx']->id }}">@endif
    @endforeach
    <span><strong>{{ $sureCount }} sichere Vorschl{{ $sureCount === 1 ? 'ag' : 'äge' }}</strong> (grün markiert).</span>
    <button class="sd-btn" type="submit">Alle sicheren Vorschläge übernehmen</button>
  </form>
@endif

@if (count($rows) === 0)
  <div class="sd-card"><p class="sd-muted" style="margin:0">@if ($state === 'offen') Alles zugeordnet. Neue Umsätze kommen mit dem nächsten Kontoauszug. @else Keine Umsätze. @endif</p></div>
@endif

@foreach ($rows as $r)
  @php($tx = $r['tx'])
  @php($best = $r['suggestions'][0] ?? null)
  <div class="bk-tx" id="umsatz-{{ $tx->id }}">
    @include('bank.credit-body')
  </div>
@endforeach
@include('bank.split-assets')
@endsection
