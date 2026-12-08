@extends('layouts.app')
@section('title', 'Buchhaltung – Übersicht '.$year)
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
  <h1>Buchhaltung {{ $year }}</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route('bank.list', ['zeitraum' => (string) $year]) }}">Umsätze {{ $year }}</a> <a class="sd-btn sec" href="{{ route('finance.index', ['jahr' => $year]) }}">Finanzierung</a>@if ($isAdmin) <a class="sd-btn" href="{{ route('invoices.create') }}">Neue Rechnung</a>@endif</div>
</div>

<form class="bo-filter" method="GET" action="{{ route('accounting.overview') }}">
  <nav class="bo-years" aria-label="Jahr">@foreach ($d['years'] as $yy)<a href="{{ route('accounting.overview', $params(['jahr' => $yy])) }}" @class(['on' => $yy === $year])>{{ $yy }}</a>@endforeach</nav>
  <input type="hidden" name="jahr" value="{{ $year }}">
  @if ($accounts->count() > 1)
    <select name="konto" onchange="this.form.submit()" aria-label="Bankkonto">
      <option value="">Alle Konten</option>
      @foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($accountId === (int) $a->id)>{{ $a->owner?->name }} – {{ $a->label ?: $a->bank_name }} …{{ substr(preg_replace('/\s+/', '', (string) $a->iban), -4) }}</option>@endforeach
    </select>
  @endif
</form>

@php($sv = $soll['total'])
@php($sn = $soll['now'])
<div class="sd-card">
  <h2 style="margin-top:0">Laut Verträgen und Darlehen {{ $year }}</h2>
  <p class="sd-muted" style="margin:-.3rem 0 .8rem">Was laut System kommen müsste und was an die Bank geht, unabhängig von den Kontoumsätzen.</p>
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
    <details style="margin-top:.8rem">
      <summary style="cursor:pointer;font-weight:600">Alle Monate {{ $year }}, mit Vergleich zum Konto</summary>
      <div class="sd-table-wrap" style="margin-top:.6rem"><table class="sd">
        <thead><tr><th>Monat</th><th class="bo-n">Kaltmiete</th><th class="bo-n">NK-Vorauszahlung</th>@if ($sv['ust'] > 0)<th class="bo-n">USt</th>@endif<th class="bo-n">Miete gesamt</th><th class="bo-n">Bank (Zinsen / Tilgung)</th><th class="bo-n">Bleibt</th><th class="bo-n">Miete laut Konto</th><th class="bo-n">Bank laut Konto</th></tr></thead>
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

<h2 style="margin:1.4rem 0 .6rem">Laut Konto</h2>
<div class="rt-stats" style="margin:0 0 1rem">
  <div class="rt-stat"><strong class="rt-ok">{{ $eur0($t['in']) }}</strong><span>Einnahmen {{ $year }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($t['out']) }}</strong><span>Ausgaben {{ $year }}</span></div>
  <div class="rt-stat"><strong @class(['rt-late' => $t['saldo'] < 0])>{{ $eur0($t['saldo']) }}</strong><span>Ergebnis (Saldo)</span></div>
  @if ($isAdmin)
    <a class="rt-stat" href="{{ route('invoices.index', ['stand' => 'offen']) }}" style="text-decoration:none;color:inherit"><strong>{{ $eur0($openSum) }}</strong><span>Offene Rechnungen · {{ $openCount }}</span></a>
  @endif
</div>

<div class="rt-stats" style="margin:0 0 1rem">
  <div class="rt-stat"><strong class="rt-ok">{{ $eur0($t['in_miete']) }}</strong><span>Miete eingegangen {{ $year }}</span></div>
  <div class="rt-stat"><strong class="rt-late">{{ $eur0($t['out_darlehen']) }}</strong><span>Darlehen abgebucht {{ $year }}</span></div>
  <div class="rt-stat"><strong @class(['rt-late' => $t['in_miete'] - $t['out_darlehen'] < 0])>{{ $eur0($t['in_miete'] - $t['out_darlehen']) }}</strong><span>Miete nach Darlehen</span></div>
  <div class="rt-stat"><strong>{{ $t['in_miete'] > 0 ? number_format($t['out_darlehen'] / $t['in_miete'] * 100, 0, ',', '.').' %' : '–' }}</strong><span>der Miete geht an die Bank</span></div>
</div>

<div class="sd-card">
  <h2 style="margin-top:0">Einnahmen und Ausgaben je Monat</h2>
  @if ($t['count'] <= 0)
    <p class="sd-muted" style="margin:0">Für {{ $year }} gibt es noch keine Kontoumsätze. Sie kommen über „Kontoauszug einlesen“ oder den Kontoabruf unter Umsätze.</p>
  @else
    <svg class="bo-chart" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Einnahmen und Ausgaben je Monat {{ $year }}">
      @for ($g = 0; $g <= $top; $g += $step)
        <line x1="{{ $L }}" x2="{{ $W - 4 }}" y1="{{ $y($g) }}" y2="{{ $y($g) }}" stroke="var(--line)" />
        <text x="{{ $L - 8 }}" y="{{ $y($g) + 4 }}" text-anchor="end" font-size="12" fill="var(--muted)">{{ $fmtAx($g) }}</text>
      @endfor
      @foreach ($m as $mi => $r)
        @php($cx = $L + $slot * ($mi - 1) + $slot / 2)
        <g>
          <title>{{ Monatsuebersicht::MONTHS[$mi] }} {{ $year }}: Einnahmen {{ $eur($r['in']) }}, Ausgaben {{ $eur($r['out']) }}, Saldo {{ $eur($r['saldo']) }}</title>
          <rect x="{{ $cx - $bw - 1 }}" y="{{ $y($r['in']) }}" width="{{ $bw }}" height="{{ max(0, $T + $plotH - $y($r['in'])) }}" rx="3" fill="var(--st-ok)" />
          <rect x="{{ $cx + 1 }}" y="{{ $y($r['out']) }}" width="{{ $bw }}" height="{{ max(0, $T + $plotH - $y($r['out'])) }}" rx="3" fill="var(--st-late)" />
          <text x="{{ $cx }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="12" fill="var(--muted)">{{ Monatsuebersicht::MONTHS[$mi] }}</text>
        </g>
      @endforeach
    </svg>
    <div class="bo-legend"><span><i style="background:var(--st-ok)"></i>Einnahmen</span><span><i style="background:var(--st-late)"></i>Ausgaben</span><span>Tippe auf einen Monat in der Tabelle, um seine Umsätze zu sehen.</span></div>
  @endif
</div>

  <div class="sd-card">
    <h2 style="margin-top:0">Monate</h2>
    <div class="sd-table-wrap"><table class="sd">
      <thead><tr><th>Monat</th><th class="bo-n">Mieten</th><th class="bo-n">Rechnungen</th><th class="bo-n">Sonstiges</th><th class="bo-n">Einnahmen</th><th class="bo-n">Darlehen</th><th class="bo-n">Ausgaben gesamt</th><th class="bo-n">Saldo</th></tr></thead>
      <tbody>
        @foreach ($m as $mi => $r)
          @continue($mi > $cur && $r['count'] <= 0)
          <tr>
            <td><a href="{{ route('bank.list', array_filter(['zeitraum' => sprintf('%d-%02d', $year, $mi), 'konto' => $accountId ?: null])) }}" style="white-space:nowrap">{{ Monatsuebersicht::MONTHS[$mi] }} {{ $year }}</a></td>
            <td class="bo-n">{{ $cell($r['in_miete']) }}</td>
            <td class="bo-n">{{ $cell($r['in_rechnung']) }}</td>
            <td class="bo-n">{{ $cell($r['in_sonst']) }}</td>
            <td class="bo-n" style="color:var(--st-ok);font-weight:600">{{ $cell($r['in']) }}</td>
            <td class="bo-n">{{ $r['out_darlehen'] > 0 ? '−'.$eur($r['out_darlehen']) : '–' }}</td>
            <td class="bo-n" style="color:var(--st-late)">{{ $r['out'] > 0 ? '−'.$eur($r['out']) : '–' }}</td>
            <td class="bo-n" style="font-weight:700;{{ $r['saldo'] < 0 ? 'color:var(--st-late)' : '' }}">{{ $r['count'] > 0 ? $eur($r['saldo']) : '–' }}</td>
          </tr>
        @endforeach
        <tr class="rt-sum">
          <td><strong>Summe</strong></td>
          <td class="bo-n"><strong>{{ $eur($t['in_miete']) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($t['in_rechnung']) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($t['in_sonst']) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($t['in']) }}</strong></td>
          <td class="bo-n"><strong>{{ $t['out_darlehen'] > 0 ? '−'.$eur($t['out_darlehen']) : $eur(0) }}</strong></td>
          <td class="bo-n"><strong>{{ $t['out'] > 0 ? '−'.$eur($t['out']) : $eur(0) }}</strong></td>
          <td class="bo-n"><strong>{{ $eur($t['saldo']) }}</strong></td>
        </tr>
      </tbody>
    </table></div>
  </div>

<div class="bo-grid">
  <div class="sd-card">
    <h2 style="margin-top:0">Ausgaben {{ $year }}</h2>
    @php($outMax = max(1, $t['out_beleg'], $t['out_darlehen'], $t['out_sonst']))
    @foreach ([['Mit Beleg', $t['out_beleg']], ['Darlehensraten', $t['out_darlehen']], ['Noch ohne Beleg', $t['out_sonst']]] as [$lbl, $val])
      <div class="bo-cat"><span>{{ $lbl }}</span><strong class="bo-n">{{ $eur($val) }}</strong><span class="bar"><i style="width:{{ round($val / $outMax * 100, 1) }}%"></i></span></div>
    @endforeach
    @if ($t['out_sonst'] > 0.004)<p class="sd-muted" style="margin:.2rem 0 .8rem">Ausgaben ohne Beleg ordnest du unter <a href="{{ route('bank.list', ['ansicht' => 'offen', 'typ' => 'aus', 'zeitraum' => (string) $year]) }}">Umsätze zuordnen</a> zu.</p>@endif
  </div>
  <div class="sd-card">
    <h2 style="margin-top:0">Ausgaben nach Kostenart</h2>
    @if ($d['categories'] === [])
      <p class="sd-muted" style="margin:0">Noch keine Ausgaben mit Beleg in {{ $year }}. Sobald du Abbuchungen Belegen zuordnest, stehen sie hier nach Kostenart.</p>
    @else
      @php($catMax = max(1, $d['categories'][0]['amount']))
      @foreach ($d['categories'] as $c)
        <div class="bo-cat"><span>{{ $c['label'] }}</span><strong class="bo-n">{{ $eur($c['amount']) }}</strong><span class="bar"><i style="width:{{ round($c['amount'] / $catMax * 100, 1) }}%"></i></span></div>
      @endforeach
    @endif
  </div>
</div>
<p class="sd-muted">Gezählt wird nach dem Buchungstag auf dem Konto. Mieten und Rechnungen sind die zugeordneten Beträge, der Rest eines Eingangs steht unter „Sonstiges“ (z. B. Kaution oder noch nicht zugeordnet). Umbuchungen zwischen eigenen Konten zählen mit. Darlehensraten sind Abbuchungen, die unter Umsätze → Ausgaben zuordnen als Darlehen gebucht sind. Restschuld, Zinsbindung und Rendite stehen unter „Finanzierung“.</p>
@endsection
