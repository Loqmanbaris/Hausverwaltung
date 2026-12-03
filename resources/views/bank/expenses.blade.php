@extends('layouts.app')
@section('title', 'Umsätze – Ausgaben')
@section('content')
@include('partials.sd-styles')
@include('partials.rent-styles')
@include('partials.sd-flash')
@php
  use App\Support\Money;
  use App\Support\Bank\ExpenseMatcher;
  $tabs = ['offen' => 'Ohne Beleg', 'zugeordnet' => 'Mit Beleg', 'kein_beleg' => 'Kein Beleg nötig', 'darlehen' => 'Darlehen', 'alle' => 'Alle'];
  $tabCount = ['offen' => $counts['ausgabe'] ?? 0, 'zugeordnet' => $counts['beleg'] ?? 0, 'kein_beleg' => $counts['kein_beleg'] ?? 0, 'darlehen' => $counts['darlehen'] ?? 0, 'alle' => $counts->sum()];
  $sureIds = collect($rows)->filter(fn ($r) => $r['sure'])->map(fn ($r) => $r['tx']->id)->values();
@endphp
<style>
.bk-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.bk-tabs a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.bk-tabs a.on{background:var(--primary);color:var(--on-primary);border-color:var(--ink)}
.bk-tx{border:1px solid var(--line);border-radius:.6rem;padding:.8rem 1rem;margin:0 0 .8rem;background:var(--surface)}
.bk-tx.bk-target{border-color:#e0b100;background:var(--brass-bg)}
.bk-top{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem}
.bk-right{display:flex;flex-direction:column;align-items:flex-end;gap:.2rem}
.bk-edit{font-size:.85rem;color:var(--muted);text-decoration:none;border:1px solid var(--line-strong);border-radius:1rem;padding:.1rem .6rem;white-space:nowrap;background:var(--surface)}
.bk-edit:hover{color:var(--ink);border-color:var(--ink)}
.bk-amt{font-size:1.15rem;font-weight:700;white-space:nowrap;color:var(--danger)}
.bk-sug{background:var(--surface-2);border-radius:.45rem;padding:.5rem .7rem;margin:.4rem 0}
.bk-form{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin-top:.4rem}
.bk-form select{flex:1 1 16rem;min-width:0;width:auto;padding:.4rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;background:var(--surface)}
.bk-form input[type=text]{width:7rem;padding:.4rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit}
.bk-sure{display:inline-block;background:var(--ok-bg);color:var(--ok);border-radius:1rem;padding:.05rem .5rem;font-size:.85rem;font-weight:600}
</style>

@php
  $kzActions = '<a class="sd-btn sec" href="'.e(route('receipts.index')).'">Belege</a>';
@endphp
@include('partials.bank-tabs')
<p class="sd-muted">Hier stehen die Abbuchungen aus den eingelesenen Kontoauszügen. Zu jeder gehört ein Beleg (Rechnung, Bescheid, Vertrag). Passt ein vorhandener Beleg, wird er vorgeschlagen. Fehlt er, kannst du ihn direkt aus der Abbuchung heraus erfassen; Datum, Betrag und Lieferant sind dann schon ausgefüllt.</p>

@php($filterRoute = 'bank.expenses')
@include('partials.bank-filter')

<nav class="bk-tabs">
  @foreach ($tabs as $k => $label)
    <a href="{{ route('bank.expenses', array_filter(['stand' => $k, 'konto' => $accountId ?: null])) }}" @class(['on' => $state === $k])>{{ $label }} ({{ $tabCount[$k] }})</a>
  @endforeach
</nav>

@if ($state === 'offen' && $sureIds->isNotEmpty())
  <form method="POST" action="{{ route('bank.expenses.accept') }}" class="sd-card" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center">
    @csrf
    <input type="hidden" name="konto" value="{{ $accountId ?: '' }}">
    @foreach ($sureIds as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
    <span><strong>{{ $sureIds->count() }} sichere Vorschl{{ $sureIds->count() === 1 ? 'ag' : 'äge' }}</strong> (grün markiert).</span>
    <button class="sd-btn" type="submit">Alle sicheren Vorschläge übernehmen</button>
  </form>
@endif

@if (count($rows) === 0)
  <div class="sd-card"><p class="sd-muted" style="margin:0">@if ($state === 'offen') Zu allen Abbuchungen gibt es einen Beleg oder einen Vermerk. @else Keine Abbuchungen. @endif</p></div>
@endif

@foreach ($rows as $r)
  @php($tx = $r['tx'])
  @php($best = $r['suggestions'][0] ?? null)
  <div class="bk-tx" id="abbuchung-{{ $tx->id }}">
    @include('bank.debit-body')
  </div>
@endforeach
<script>
(function () { var h = location.hash; if (h && h.indexOf('#abbuchung-') === 0) { var r = document.querySelector(h); if (r) r.classList.add('bk-target'); } })();
</script>
@endsection
