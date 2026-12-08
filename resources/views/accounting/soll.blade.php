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
<div class="sd-card">
  <p class="sd-muted" style="margin:0 0 .8rem">Was laut System kommen müsste und was an die Bank geht, unabhängig von den Kontoumsätzen.</p>
  <div class="rt-stats" style="margin:0 0 .8rem">
    <div class="rt-stat"><strong class="rt-ok">{{ $eur0($sn['gesamt']) }}</strong><span>Miete im {{ Monatsuebersicht::MONTHS[$sn['month']] }}</span></div>
    <div class="rt-stat"><strong class="rt-late">{{ $eur0($sn['bank']) }}</strong><span>An die Bank im {{ Monatsuebersicht::MONTHS[$sn['month']] }}</span></div>
    <div class="rt-stat"><strong @class(['rt-late' => $sn['bleibt'] < 0])>{{ $eur0($sn['bleibt']) }}</strong><span>Bleibt im Monat</span></div>
  </div>
  <div class="rt-stats" style="margin:0 0 1rem">
    <div class="rt-stat"><strong class="rt-ok">{{ $eur0($sv['gesamt']) }}</strong><span>Miete {{ $year }}</span></div>
    <div class="rt-stat"><strong class="rt-late">{{ $eur0($sv['bank']) }}</strong><span>An die Bank {{ $year }}</span></div>
    <div class="rt-stat"><strong @class(['rt-late' => $sv['bleibt'] < 0])>{{ $eur0($sv['bleibt']) }}</strong><span>Bleibt {{ $year }}</span></div>
    <div class="rt-stat"><strong>{{ $sv['gesamt'] > 0 ? number_format($sv['bank'] / $sv['gesamt'] * 100, 0, ',', '.').' %' : '–' }}</strong><span>der Miete geht an die Bank</span></div>
  </div>
  @if ($soll['objects'] === [])
    <p class="sd-muted" style="margin:0">Für {{ $year }} sind noch keine Mietverträge mit Miete und keine Darlehen hinterlegt.</p>
  @else
    <div class="sd-table-wrap"><table class="sd">
      <thead><tr><th>Objekt</th><th class="bo-n">Miete / Monat</th><th class="bo-n">Bank / Monat</th><th class="bo-n">Bleibt / Monat</th><th class="bo-n">Miete {{ $year }}</th><th class="bo-n">Bank {{ $year }}</th><th class="bo-n">Bleibt {{ $year }}</th></tr></thead>
      <tbody>
        @foreach ($soll['objects'] as $o)
          <tr>
            <td>{{ $o['name'] }}@if ($o['units'] > 0) <span class="sd-muted">· {{ $o['units'] }} {{ $o['units'] === 1 ? 'Vertrag' : 'Verträge' }}</span>@endif</td>
            <td class="bo-n">{{ $cell($o['month_miete']) }}</td>
            <td class="bo-n">{{ $o['month_bank'] > 0 ? '−'.$eur($o['month_bank']) : '–' }}</td>
            <td class="bo-n" style="font-weight:600;{{ $o['month_miete'] - $o['month_bank'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $eur($o['month_miete'] - $o['month_bank']) }}</td>
            <td class="bo-n">{{ $cell($o['gesamt']) }}</td>
            <td class="bo-n">{{ $o['bank'] > 0 ? '−'.$eur($o['bank']) : '–' }}</td>
            <td class="bo-n" style="font-weight:700;{{ $o['bleibt'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $eur($o['bleibt']) }}</td>
          </tr>
        @endforeach
        <tr class="rt-sum">
          <td><strong>Summe</strong></td>
          <td class="bo-n"><strong>{{ $eur($sn['gesamt']) }}</strong></td>
          <td class="bo-n"><strong>{{ $sn['bank'] > 0 ? '−'.$eur($sn['bank']) : $eur(0) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($sn['bleibt']) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($sv['gesamt']) }}</strong></td>
          <td class="bo-n"><strong>{{ $sv['bank'] > 0 ? '−'.$eur($sv['bank']) : $eur(0) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($sv['bleibt']) }}</strong></td>
        </tr>
      </tbody>
    </table></div>
    <details open style="margin-top:.8rem">
      <summary style="cursor:pointer;font-weight:600">Alle Monate {{ $year }}, mit Vergleich zu den Umsätzen</summary>
      <div class="sd-table-wrap" style="margin-top:.6rem"><table class="sd">
        <thead><tr><th>Monat</th><th class="bo-n">Kaltmiete</th><th class="bo-n">NK-Vorauszahlung</th>@if ($sv['ust'] > 0)<th class="bo-n">USt</th>@endif<th class="bo-n">Miete gesamt</th><th class="bo-n">Bank (Zinsen / Tilgung)</th><th class="bo-n">Bleibt</th><th class="bo-n">Miete laut Umsätzen</th><th class="bo-n">Bank laut Umsätzen</th></tr></thead>
        <tbody>
          @foreach ($soll['months'] as $mi => $r)
            <tr>
              <td style="white-space:nowrap">{{ Monatsuebersicht::MONTHS[$mi] }} {{ $year }}</td>
              <td class="bo-n">{{ $cell($r['miete']) }}</td>
              <td class="bo-n">{{ $cell($r['nk']) }}</td>
              @if ($sv['ust'] > 0)<td class="bo-n">{{ $cell($r['ust']) }}</td>@endif
              <td class="bo-n" style="color:var(--st-ok);font-weight:600">{{ $cell($r['gesamt']) }}</td>
              <td class="bo-n">{{ $r['bank'] > 0 ? '−'.$eur($r['bank']) : '–' }}@if ($r['bank'] > 0)<br><span class="sd-muted" style="font-size:.85em">{{ $eur($r['zinsen']) }} / {{ $eur($r['tilgung']) }}</span>@endif</td>
              <td class="bo-n" style="font-weight:700;{{ $r['bleibt'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $eur($r['bleibt']) }}</td>
              <td class="bo-n sd-muted">{{ $cell($m[$mi]['in_miete']) }}</td>
              <td class="bo-n sd-muted">{{ $m[$mi]['out_darlehen'] > 0 ? '−'.$eur($m[$mi]['out_darlehen']) : '–' }}</td>
            </tr>
          @endforeach
          <tr class="rt-sum">
            <td><strong>Summe</strong></td>
            <td class="bo-n"><strong>{{ $eur($sv['miete']) }}</strong></td>
            <td class="bo-n"><strong>{{ $eur($sv['nk']) }}</strong></td>
            @if ($sv['ust'] > 0)<td class="bo-n"><strong>{{ $eur($sv['ust']) }}</strong></td>@endif
            <td class="bo-n"><strong>{{ $eur($sv['gesamt']) }}</strong></td>
            <td class="bo-n"><strong>{{ $sv['bank'] > 0 ? '−'.$eur($sv['bank']) : $eur(0) }}</strong><br><span class="sd-muted" style="font-size:.85em">{{ $eur($sv['zinsen']) }} / {{ $eur($sv['tilgung']) }}</span></td>
            <td class="bo-n"><strong>{{ $eur($sv['bleibt']) }}</strong></td>
            <td class="bo-n"><strong>{{ $eur($t['in_miete']) }}</strong></td>
            <td class="bo-n"><strong>{{ $t['out_darlehen'] > 0 ? '−'.$eur($t['out_darlehen']) : $eur(0) }}</strong></td>
          </tr>
        </tbody>
      </table></div>
    </details>
  @endif
  <p class="sd-muted" style="margin:.8rem 0 0">Miete = Kaltmiete, Stellplatz, Garage, Möblierung und Nebenkosten-Vorauszahlungen laut Mietstand der Verträge (bei Ein- oder Auszug anteilig). Bank = Raten laut den hinterlegten aktiven Darlehen unter „Finanzierung“, ohne Sondertilgungen.</p>
</div>
@endsection
