@extends('layouts.app')
@section('title', 'Soll-Übersicht '.$year)
@section('content')
@include('partials.sd-styles')
@include('partials.rent-styles')
@php
  use App\Support\Finance\Monatsuebersicht;
  $eur = fn ($v) => number_format((float) $v, 2, ',', '.').' €';
  $eur0 = fn ($v) => number_format((float) $v, 0, ',', '.').' €';
  $t = $d['total'];
  $m = $d['months'];
  $cur = (int) date('Y') === $year ? (int) date('n') : 12;   // im laufenden Jahr nur bis zum aktuellen Monat zeigen
  $params = fn (array $x) => array_filter(array_merge(['jahr' => $year, 'konto' => $accountId ?: null], $x));
  // Diagramm: Einnahmen und Ausgaben je Monat als Balkenpaar
  $max = max(1, max(array_map(fn ($r) => max($r['in'], $r['out']), $m)));
  $step = $max > 40000 ? 10000 : ($max > 16000 ? 5000 : ($max > 8000 ? 2000 : ($max > 4000 ? 1000 : ($max > 2000 ? 500 : 250))));
  $top = (int) (ceil($max / $step) * $step);
  $W = 760; $H = 240; $L = 56; $B = 26; $T = 10;
  $plotH = $H - $B - $T; $plotW = $W - $L - 6; $slot = $plotW / 12; $bw = min(18, $slot * .32);
  $y = fn ($v) => $T + $plotH - ($v / $top) * $plotH;
  $fmtAx = fn ($v) => number_format($v, 0, ',', '.').' €';
  $cell = fn ($v) => abs((float) $v) < 0.005 ? '–' : number_format((float) $v, 2, ',', '.').' €';
@endphp
<style>
.bo-filter{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin:0 0 1rem}
.bo-years{display:flex;gap:.3rem;flex-wrap:wrap}
.bo-years a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.bo-years a.on{background:var(--primary);color:var(--on-primary);border-color:var(--primary)}
.bo-filter select{padding:.45rem .6rem;border:1px solid var(--line-strong);border-radius:9px;font:inherit;background:var(--surface);color:var(--ink)}
.bo-chart{width:100%;height:auto;display:block}
.bo-legend{display:flex;gap:1.2rem;flex-wrap:wrap;font-size:.9rem;color:var(--muted);margin:.4rem 0 0}
.bo-legend i{display:inline-block;width:.75rem;height:.75rem;border-radius:3px;margin-right:.4rem;vertical-align:-1px}
.bo-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:1rem;align-items:start;margin-bottom:1rem}
.bo-grid>.sd-card{margin:0}
td.bo-n,th.bo-n{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
tr.bo-future td{color:var(--muted)}
.bo-cat{display:grid;grid-template-columns:1fr auto;gap:.15rem .8rem;align-items:center;margin:0 0 .55rem}
.bo-cat .bar{grid-column:1/-1;height:6px;border-radius:99px;background:var(--surface-2);overflow:hidden}
.bo-cat .bar i{display:block;height:100%;background:var(--hv-dark)}
@media (max-width:900px){.bo-grid{grid-template-columns:minmax(0,1fr)}}
</style>

<div class="sd-head">
  <h1>Soll-Übersicht {{ $year }}</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route('accounting.overview', ['jahr' => $year]) }}">Monatsübersicht</a> <a class="sd-btn sec" href="{{ route('finance.index', ['jahr' => $year]) }}">Finanzierung</a></div>
</div>

<nav class="bo-years" aria-label="Jahr" style="margin:0 0 1rem">@foreach ($years as $yy)<a href="{{ route('accounting.soll', ['jahr' => $yy]) }}" @class(['on' => $yy === $year])>{{ $yy }}</a>@endforeach</nav>

@php($sv = $soll['total'])
@php($sn = $soll['now'])
@php($mn = Monatsuebersicht::MONTHS[$sn['month']])
<style>
.so-houses{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1rem;margin:0 0 1rem}
.so-house{margin:0;display:flex;flex-direction:column;gap:.55rem;border-top:4px solid var(--line-strong)}
.so-house.ok{border-top-color:var(--st-ok)}
.so-house.bad{border-top-color:var(--st-late)}
.so-house h3{margin:0;font-size:1.1rem;display:flex;justify-content:space-between;gap:.6rem;align-items:baseline}
.so-verdict{font-weight:700;font-size:1.05rem}
.so-verdict i{display:inline-block;width:.7rem;height:.7rem;border-radius:50%;margin-right:.45rem;vertical-align:1px;background:var(--line-strong)}
.so-house.ok .so-verdict{color:var(--st-ok)}.so-house.ok .so-verdict i{background:var(--st-ok)}
.so-house.bad .so-verdict{color:var(--st-late)}.so-house.bad .so-verdict i{background:var(--st-late)}
.so-lines{display:grid;grid-template-columns:1fr auto;gap:.25rem .8rem;margin:0;font-variant-numeric:tabular-nums}
.so-lines dd{margin:0;text-align:right;white-space:nowrap}
.so-lines .sub{color:var(--muted);font-size:.9rem;padding-left:.8rem}
.so-lines .sum{border-top:1px solid var(--line);padding-top:.3rem;font-weight:700}
.so-house .sd-actions{margin-top:auto;display:flex;gap:.4rem;flex-wrap:wrap}
</style>
<p class="sd-muted" style="margin:0 0 .8rem">Was laut System kommen müsste, was an die Bank geht und was an laufenden Kosten anfällt, unabhängig von den Kontoumsätzen.</p>
<div class="rt-stats" style="margin:0 0 .8rem">
  <div class="rt-stat"><strong>{{ $eur0($sn['kalt']) }}</strong><span>Kaltmiete im {{ $mn }}</span></div>
  <div class="rt-stat"><strong class="rt-ok">{{ $eur0($sn['gesamt']) }}</strong><span>Miete gesamt im {{ $mn }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($sn['bank']) }}</strong><span>An die Bank im {{ $mn }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($sn['kosten']) }}</strong><span>Laufende Kosten im {{ $mn }}</span></div>
  <div class="rt-stat"><strong @class(['rt-late' => $sn['bleibt'] < 0, 'rt-ok' => $sn['bleibt'] >= 0])>{{ $eur0($sn['bleibt']) }}</strong><span>Bleibt im Monat</span></div>
</div>
<div class="rt-stats" style="margin:0 0 1.2rem">
  <div class="rt-stat"><strong>{{ $eur0($sv['kalt']) }}</strong><span>Kaltmiete {{ $year }}</span></div>
  <div class="rt-stat"><strong class="rt-ok">{{ $eur0($sv['gesamt']) }}</strong><span>Miete gesamt {{ $year }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($sv['bank']) }}</strong><span>An die Bank {{ $year }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($sv['kosten']) }}</strong><span>Laufende Kosten {{ $year }}</span></div>
  <div class="rt-stat"><strong @class(['rt-late' => $sv['bleibt'] < 0, 'rt-ok' => $sv['bleibt'] >= 0])>{{ $eur0($sv['bleibt']) }}</strong><span>Bleibt {{ $year }}</span></div>
</div>

<h2 style="margin:0 0 .6rem">Trägt sich das Haus?</h2>
@if ($soll['objects'] === [])
  <div class="sd-card"><p class="sd-muted" style="margin:0">Es sind noch keine Objekte angelegt.</p></div>
@else
  <div class="so-houses">
    @foreach ($soll['objects'] as $o)
      @php($hasData = $o['month_miete'] > 0 || $o['month_bank'] > 0 || $o['month_kosten'] > 0)
      <div @class(['sd-card', 'so-house', 'ok' => $hasData && $o['month_bleibt'] >= 0, 'bad' => $hasData && $o['month_bleibt'] < 0])>
        <h3><span>{{ $o['name'] }}</span>@if ($o['units'] > 0)<span class="sd-muted" style="font-size:.85rem;font-weight:400">{{ $o['units'] }} {{ $o['units'] === 1 ? 'Vertrag' : 'Verträge' }}</span>@endif</h3>
        <div class="so-verdict"><i></i>@if (! $hasData)Noch keine Miete, Darlehen oder Kosten @elseif ($o['month_bleibt'] >= 0)Trägt sich: +{{ $eur0($o['month_bleibt']) }} im Monat @else Trägt sich nicht: {{ $eur0($o['month_bleibt']) }} im Monat @endif</div>
        <dl class="so-lines">
          <dt>Miete im {{ $mn }}</dt><dd>{{ $eur($o['month_miete']) }}</dd>
          @if ($o['month_miete'] > 0)
            <dt class="sub">Kaltmiete</dt><dd class="sub">{{ $eur($o['month_kalt']) }}</dd>
            @if ($o['month_zusatz'] > 0)<dt class="sub">Stellplatz, Garage, Möblierung</dt><dd class="sub">{{ $eur($o['month_zusatz']) }}</dd>@endif
            @if ($o['month_nk'] > 0)<dt class="sub">NK-Vorauszahlung</dt><dd class="sub">{{ $eur($o['month_nk']) }}</dd>@endif
            @if ($o['month_miete'] - $o['month_kalt'] - $o['month_zusatz'] - $o['month_nk'] > 0.005)<dt class="sub">USt</dt><dd class="sub">{{ $eur($o['month_miete'] - $o['month_kalt'] - $o['month_zusatz'] - $o['month_nk']) }}</dd>@endif
          @endif
          <dt>Darlehen</dt><dd>{{ $o['month_bank'] > 0 ? '−'.$eur($o['month_bank']) : '–' }}</dd>
          @foreach ($o['loans'] as $ln)
            <dt class="sub"><a href="{{ route('loans.show', $ln['id']) }}">{{ $ln['name'] }}</a></dt><dd class="sub">{{ $ln['month'] > 0 ? '−'.$eur($ln['month']) : '–' }}</dd>
          @endforeach
          <dt>Laufende Kosten</dt><dd>{{ $o['month_kosten'] > 0 ? '−'.$eur($o['month_kosten']) : '–' }}</dd>
          <dt class="sum">Bleibt im Monat</dt><dd class="sum" style="{{ $o['month_bleibt'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $eur($o['month_bleibt']) }}</dd>
          <dt class="sub">Bleibt {{ $year }}</dt><dd class="sub">{{ $eur($o['bleibt']) }}</dd>
        </dl>
        @if ($o['id'])
          <div class="sd-actions"><a class="sd-btn" data-loan-new data-objekt="{{ $o['id'] }}" href="{{ route('loans.create', ['objekt' => $o['id']]) }}">+ Darlehen eintragen</a><a class="sd-btn sec" href="{{ route('recurring.create') }}">+ Laufende Kosten</a></div>
        @endif
      </div>
    @endforeach
  </div>
@endif

<div class="sd-card">
    <details>
      <summary style="cursor:pointer;font-weight:600">Alle Monate {{ $year }}, mit Vergleich zu den Umsätzen</summary>
      <div class="sd-table-wrap" style="margin-top:.6rem"><table class="sd">
        <thead><tr><th>Monat</th><th class="bo-n">Kaltmiete</th>@if ($sv['zusatz'] > 0)<th class="bo-n">Stellplatz, Garage, Möbl.</th>@endif<th class="bo-n">NK-Vorauszahlung</th>@if ($sv['ust'] > 0)<th class="bo-n">USt</th>@endif<th class="bo-n">Miete gesamt</th><th class="bo-n">Bank (Zinsen / Tilgung)</th><th class="bo-n">Laufende Kosten</th><th class="bo-n">Bleibt</th><th class="bo-n">Miete laut Umsätzen</th><th class="bo-n">Bank laut Umsätzen</th></tr></thead>
        <tbody>
          @foreach ($soll['months'] as $mi => $r)
            <tr>
              <td style="white-space:nowrap">{{ Monatsuebersicht::MONTHS[$mi] }} {{ $year }}</td>
              <td class="bo-n">{{ $cell($r['kalt']) }}</td>
              @if ($sv['zusatz'] > 0)<td class="bo-n">{{ $cell($r['zusatz']) }}</td>@endif
              <td class="bo-n">{{ $cell($r['nk']) }}</td>
              @if ($sv['ust'] > 0)<td class="bo-n">{{ $cell($r['ust']) }}</td>@endif
              <td class="bo-n" style="color:var(--st-ok);font-weight:600">{{ $cell($r['gesamt']) }}</td>
              <td class="bo-n">{{ $r['bank'] > 0 ? '−'.$eur($r['bank']) : '–' }}@if ($r['bank'] > 0)<br><span class="sd-muted" style="font-size:.85em">{{ $eur($r['zinsen']) }} / {{ $eur($r['tilgung']) }}</span>@endif</td>
              <td class="bo-n">{{ $r['kosten'] > 0 ? '−'.$eur($r['kosten']) : '–' }}</td>
              <td class="bo-n" style="font-weight:700;{{ $r['bleibt'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $eur($r['bleibt']) }}</td>
              <td class="bo-n sd-muted">{{ $cell($m[$mi]['in_miete']) }}</td>
              <td class="bo-n sd-muted">{{ $m[$mi]['out_darlehen'] > 0 ? '−'.$eur($m[$mi]['out_darlehen']) : '–' }}</td>
            </tr>
          @endforeach
          <tr class="rt-sum">
            <td><strong>Summe</strong></td>
            <td class="bo-n"><strong>{{ $eur($sv['kalt']) }}</strong></td>
            @if ($sv['zusatz'] > 0)<td class="bo-n"><strong>{{ $eur($sv['zusatz']) }}</strong></td>@endif
            <td class="bo-n"><strong>{{ $eur($sv['nk']) }}</strong></td>
            @if ($sv['ust'] > 0)<td class="bo-n"><strong>{{ $eur($sv['ust']) }}</strong></td>@endif
            <td class="bo-n"><strong>{{ $eur($sv['gesamt']) }}</strong></td>
            <td class="bo-n"><strong>{{ $sv['bank'] > 0 ? '−'.$eur($sv['bank']) : $eur(0) }}</strong><br><span class="sd-muted" style="font-size:.85em">{{ $eur($sv['zinsen']) }} / {{ $eur($sv['tilgung']) }}</span></td>
            <td class="bo-n"><strong>{{ $sv['kosten'] > 0 ? '−'.$eur($sv['kosten']) : $eur(0) }}</strong></td>
            <td class="bo-n"><strong>{{ $eur($sv['bleibt']) }}</strong></td>
            <td class="bo-n"><strong>{{ $eur($t['in_miete']) }}</strong></td>
            <td class="bo-n"><strong>{{ $t['out_darlehen'] > 0 ? '−'.$eur($t['out_darlehen']) : $eur(0) }}</strong></td>
          </tr>
        </tbody>
      </table></div>
    </details>
  <p class="sd-muted" style="margin:.8rem 0 0">Miete = Kaltmiete, Stellplatz, Garage, Möblierung und Nebenkosten-Vorauszahlungen laut Mietstand der Verträge (bei Ein- oder Auszug anteilig). Bank = Raten laut den hinterlegten aktiven Darlehen unter „Finanzierung“, ohne Sondertilgungen. Laufende Kosten = aktive Wiederkehrende Ausgaben, die einem Objekt zugeordnet sind, auf den Monat umgerechnet. Ein Haus trägt sich, wenn nach Raten und Kosten im Monat etwas übrig bleibt.</p>
</div>
@include('finance.loan-dialog')
@endsection
