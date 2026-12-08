@extends('layouts.app')
@section('title', 'Umsätze')
@section('content')
@include('partials.sd-styles')
@include('partials.rent-styles')
@include('partials.sd-flash')
@include('bank.styles')
@php
  use App\Support\Money;
  $listUrl = fn (array $p = []) => route('bank.list', array_filter(array_merge($filter, $p), fn ($v) => $v !== null && $v !== ''));
  $zurueck = $sel ? $listUrl(['umsatz' => $sel->id]) : $listUrl();
  $openStates = ['offen', 'teilweise', 'ausgabe'];
  $done = [
    'zugeordnet' => 'Zugeordnet', 'teilweise' => 'Teilweise', 'ignoriert' => 'Keine Miete', 'beleg' => 'Beleg', 'kein_beleg' => 'Kein Beleg nötig', 'darlehen' => 'Darlehen',
  ];
  $what = function ($t) use ($receiptCount) {
      $out = [];
      foreach ($t->payments as $p) { $out[] = $p->incomeLabel().' '.($p->lease?->unit?->label ?? ''); }
      if ($t->relationLoaded('items')) { foreach ($t->items as $it) { $out[] = $it->kindLabel(); } }
      if ($t->relationLoaded('invoicePayments')) { foreach ($t->invoicePayments as $ip) { $out[] = 'Rechnung '.$ip->invoice?->number.($ip->source === 'auto' ? ' (automatisch)' : ''); } }
      if (($n = (int) ($receiptCount[$t->id] ?? 0)) > 0) { $out[] = $n === 1 ? 'Beleg' : $n.' Belege'; }
      if ($out === [] && $t->status_note) { $out[] = $t->status_note; }
      return implode(', ', array_unique(array_map('trim', $out)));
  };
  $bankInitial = fn ($t) => mb_strtoupper(mb_substr((string) ($t->account?->bank_name ?: $t->account?->label ?: 'B'), 0, 1));
@endphp
<style>
.ul-modes{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border:1px solid var(--line);border-radius:.6rem;overflow:hidden;background:var(--surface);margin:0 0 .9rem}
.ul-modes a{display:flex;align-items:center;gap:.55rem;padding:.8rem 1rem;text-decoration:none;color:var(--ink);font-weight:600;font-size:1.05rem;border-right:1px solid var(--line)}
.ul-modes a:last-child{border-right:0}
.ul-modes a.on{background:var(--ok-bg);box-shadow:inset 0 -3px 0 var(--ok)}
.ul-modes .n{border-radius:1rem;font-size:.8rem;font-weight:700;padding:.05rem .55rem;color:#fff;background:var(--brand,#f97316)}
.ul-modes .n.blue{background:var(--hv-dark)}
.ul-modes svg{width:1.2rem;height:1.2rem;flex:0 0 auto}
.ul-filter{display:grid;grid-template-columns:1fr .8fr 1fr 1.4fr;gap:.6rem;margin:0 0 .9rem}
.ul-filter label,.ul-flabel{display:flex;flex-direction:column;gap:.15rem;font-size:.78rem;color:var(--muted);margin:0;position:relative}
.ul-zr summary{list-style:none;display:flex;justify-content:space-between;align-items:center;padding:.55rem .65rem;border:1px solid var(--line-strong);border-radius:.5rem;background:var(--surface);color:var(--ink);font-size:.95rem;cursor:pointer}
.ul-zr summary::-webkit-details-marker{display:none}
.ul-zr summary svg{width:1.1rem;height:1.1rem;color:var(--muted)}
.ul-zr-pop{position:absolute;z-index:30;top:calc(100% + .3rem);left:0;width:min(20rem,90vw);background:var(--surface);border:1px solid var(--line);border-radius:.5rem;box-shadow:0 10px 30px rgba(0,0,0,.18);padding:.7rem;color:var(--ink);font-size:.9rem}
/* Handy: Auswahlfenster am rechten Rand ausrichten, sonst ragt es aus dem Bild (08.12.2026) */
@@media (max-width:560px){.ul-zr-pop{left:auto;right:0}}
.ul-zr-top{display:flex;justify-content:space-between;align-items:center;margin:0 0 .4rem}
.ul-zr-top button{border:0;background:none;font-size:1.3rem;cursor:pointer;padding:0 .5rem;color:var(--ink)}
.ul-zr-top button:disabled{opacity:.3;cursor:default}
.ul-zr-all{display:block;text-align:center;padding:.45rem;text-decoration:none;color:var(--ink);border-radius:.4rem;text-transform:uppercase;font-size:.82rem;letter-spacing:.02em}
.ul-zr-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:.2rem;padding:.3rem 0;border-bottom:1px solid var(--line)}
.ul-zr-months{border-bottom:0}
.ul-zr-grid a{text-align:center;padding:.5rem 0;text-decoration:none;color:var(--ink);border-radius:.4rem;font-size:.85rem}
.ul-zr-grid a:hover,.ul-zr-all:hover{background:var(--surface-2)}
.ul-zr-grid a.on,.ul-zr-all.on{background:var(--primary);color:var(--on-primary)}
.ul-filter select,.ul-filter input{padding:.55rem .65rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit;font-size:.95rem;background:var(--surface);width:100%;min-width:0;color:var(--ink)}
.ul-wrap{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;align-items:start}
.ul-wrap.has-sel{grid-template-columns:minmax(0,1.25fr) minmax(0,1fr)}
.ul-table{background:var(--surface);border:1px solid var(--line);border-radius:.6rem;overflow:hidden}
.ul-head,.ul-row{display:grid;grid-template-columns:3rem minmax(0,1fr) 8rem minmax(11rem,.55fr);align-items:stretch}
.ul-head{font-weight:600;font-size:.9rem;border-bottom:1px solid var(--line)}
.ul-head span{padding:.6rem .7rem}
.ul-row{border-bottom:1px solid var(--line);text-decoration:none;color:var(--ink)}
.ul-row:last-child{border-bottom:0}
.ul-row:hover .ul-cell{background:var(--surface-2)}
.ul-row.sel .ul-cell{background:var(--brass-bg)}
.ul-cell{padding:.65rem .7rem;min-width:0;display:flex;flex-direction:column;justify-content:center}
.ul-bank{align-items:center}
.ul-bank span{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;border-radius:50%;background:var(--primary);color:var(--on-primary);font-weight:700;font-size:.9rem}
.ul-name{font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ul-sub{color:var(--muted);font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ul-sub b{font-weight:400;margin-right:.8rem}
.ul-amt{text-align:right;align-items:flex-end;font-weight:600;white-space:nowrap}
.ul-amt.in{color:var(--ok)}.ul-amt.out{color:var(--danger)}
.ul-zu{flex-direction:row;align-items:center;justify-content:flex-start;gap:.6rem;font-size:.9rem}
.ul-zu .plus{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;flex:0 0 auto;border-radius:.35rem;background:var(--surface);color:var(--brand,#f97316);font-size:1.2rem;font-weight:600;border:1px solid var(--line)}
.ul-zu .t{min-width:0;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.ul-row .ul-zu.open{background:var(--brass-bg)}
.ul-row .ul-zu.hint{background:#eef4ff}
.ul-row .ul-zu.done{color:var(--ok)}
.ul-row .ul-zu.done .plus{color:var(--ok)}
:root[data-theme="dark"] .ul-row .ul-zu.hint{background:rgba(37,99,235,.15)}
@media (prefers-color-scheme:dark){:root:not([data-theme="light"]) .ul-row .ul-zu.hint{background:rgba(37,99,235,.15)}}
.ul-panel{position:sticky;top:1rem;max-height:calc(100vh - 2rem);overflow-y:auto}
.ul-panel .bk-tx{margin:0}
.ul-ph{display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin:0 0 .5rem}
.ul-ph h2{margin:0;font-size:1.05rem}
.ul-more{padding:.6rem .8rem;margin:0}
.ul-wrap.has-sel .ul-head,.ul-wrap.has-sel .ul-row{grid-template-columns:minmax(0,1fr) 7rem minmax(9rem,.7fr)}
.ul-wrap.has-sel .ul-bank{display:none}
@media (max-width:1100px){
  .ul-wrap.has-sel{grid-template-columns:1fr}
  .ul-wrap.has-sel .ul-panel{order:-1;position:static;max-height:none}
}
@media (max-width:760px){
  .ul-modes{grid-template-columns:1fr}
  .ul-modes a{border-right:0;border-bottom:1px solid var(--line);padding:.6rem .8rem;font-size:1rem}
  .ul-modes a:last-child{border-bottom:0}
  .ul-filter{grid-template-columns:1fr 1fr}
  .ul-head{display:none}
  .ul-head,.ul-row,.ul-wrap.has-sel .ul-row{grid-template-columns:minmax(0,1fr) auto}
  .ul-bank{display:none}
  .ul-zu{grid-column:1 / 3;padding-top:.4rem;padding-bottom:.4rem}
}
</style>

@php
  $kzActions = '<a class="sd-btn sec" href="'.e(route('bank.index')).'">Kontoauszug einlesen</a>'
    .(\Illuminate\Support\Facades\Route::has('bank.abruf') && auth()->user()?->isAdmin() ? ' <a class="sd-btn" href="'.e(route('bank.abruf')).'">Aktualisieren</a>' : '');
@endphp
@include('partials.bank-tabs')

@include('bank.auto-invoices')

<nav class="ul-modes" aria-label="Ansicht">
  <a href="{{ $listUrl(['ansicht' => 'vorschlaege', 'umsatz' => null]) }}" @class(['on' => $mode === 'vorschlaege'])>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2.2 2.2.8-2.2.8L19 21l-.8-2.2-2.2-.8 2.2-.8z"/></svg>
    Vorschläge prüfen <span class="n blue">{{ $counts['vorschlaege'] }}</span></a>
  <a href="{{ $listUrl(['ansicht' => 'offen', 'umsatz' => null]) }}" @class(['on' => $mode === 'offen'])>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
    Umsätze zuordnen <span class="n">{{ $counts['offen'] }}</span></a>
  <a href="{{ $listUrl(['ansicht' => null, 'umsatz' => null]) }}" @class(['on' => $mode === 'alle'])>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
    Alle Umsätze</a>
</nav>

<form class="ul-filter" method="GET" action="{{ route('bank.list') }}">
  @if ($mode !== 'alle')<input type="hidden" name="ansicht" value="{{ $mode }}">@endif
  <label>Bankkonto
    <select name="konto" onchange="this.form.submit()">
      <option value="">Alle Konten</option>
      @foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($accountId === (int) $a->id)>{{ $a->owner?->name }} – {{ $a->label ?: $a->bank_name }} …{{ substr(preg_replace('/\s+/', '', (string) $a->iban), -4) }}</option>@endforeach
    </select></label>
  @php
    $mNames = ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];
    $pLabel = '';
    if ($period !== '') {
        if (preg_match('/^(\d{4})-Q(\d)$/', $period, $pm)) { $pLabel = 'Q'.$pm[2].' '.$pm[1]; }
        elseif (preg_match('/^(\d{4})-(\d{2})$/', $period, $pm)) { $pLabel = $mNames[(int) $pm[2] - 1].' '.$pm[1]; }
        else { $pLabel = 'Jahr '.$period; }
    }
    $pYear = $period !== '' ? (int) substr($period, 0, 4) : (int) date('Y');
    if (! in_array($pYear, $years, true)) { $years[] = $pYear; rsort($years); }
  @endphp
  <div class="ul-flabel">Zeitraum
    <details class="ul-zr">
      <summary><span>{{ $pLabel !== '' ? $pLabel : 'Zeitraum wählen' }}</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></summary>
      <div class="ul-zr-pop">
        @foreach ($years as $yi => $y)
          <div class="ul-zr-year" data-year="{{ $y }}" @if ($y !== $pYear) hidden @endif>
            <div class="ul-zr-top">
              <strong>{{ $y }}</strong>
              <span><button type="button" data-zr-go="{{ $years[$yi + 1] ?? '' }}" @disabled(! isset($years[$yi + 1])) aria-label="Jahr davor">‹</button><button type="button" data-zr-go="{{ $years[$yi - 1] ?? '' }}" @disabled(! isset($years[$yi - 1])) aria-label="Jahr danach">›</button></span>
            </div>
            <a class="ul-zr-all @if ($period === (string) $y) on @endif" href="{{ $listUrl(['zeitraum' => (string) $y, 'umsatz' => null]) }}">Ganzes Jahr wählen</a>
            <div class="ul-zr-grid">
              @for ($qq = 1; $qq <= 4; $qq++)<a @class(['on' => $period === $y.'-Q'.$qq]) href="{{ $listUrl(['zeitraum' => $y.'-Q'.$qq, 'umsatz' => null]) }}">Q{{ $qq }}</a>@endfor
            </div>
            <div class="ul-zr-grid ul-zr-months">
              @foreach ($mNames as $mi => $mn)<a @class(['on' => $period === sprintf('%d-%02d', $y, $mi + 1)]) href="{{ $listUrl(['zeitraum' => sprintf('%d-%02d', $y, $mi + 1), 'umsatz' => null]) }}">{{ mb_strtoupper($mn) }}</a>@endforeach
            </div>
          </div>
        @endforeach
        @if ($period !== '')<a class="ul-zr-all" href="{{ $listUrl(['zeitraum' => null, 'umsatz' => null]) }}">Alle Zeiträume</a>@endif
      </div>
    </details>
  </div>
  <label>Umsatztyp
    <select name="typ" onchange="this.form.submit()">
      <option value="">Umsatztyp wählen</option>
      @foreach ($types as $tk => $tl)<option value="{{ $tk }}" @selected($dir === $tk)>{{ $tl }}</option>@endforeach
    </select></label>
  @if ($period !== '')<input type="hidden" name="zeitraum" value="{{ $period }}">@endif
  <label>Suche
    <input type="search" name="suche" value="{{ $q }}" placeholder="Name, Zweck, Betrag"></label>
</form>

@php
  // Summen der angezeigten Umsätze (wie bei LexOffice unter der Filterzeile)
  $sumIn = round((float) $txs->filter(fn ($t) => (float) $t->amount > 0)->sum('amount'), 2);
  $sumOut = round((float) $txs->filter(fn ($t) => (float) $t->amount < 0)->sum('amount'), 2);
@endphp
@if ($txs->isNotEmpty())
  <div class="rt-stats" style="margin:0 0 1rem">
    <div class="rt-stat"><strong class="rt-ok">{{ Money::format($sumIn) }}</strong><span>Eingänge</span></div>
    <div class="rt-stat"><strong class="rt-late">{{ Money::format($sumOut) }}</strong><span>Ausgänge</span></div>
    <div class="rt-stat"><strong>{{ Money::format($sumIn + $sumOut) }}</strong><span>Saldo der Auswahl</span></div>
    <div class="rt-stat"><strong>{{ $txs->count() }}</strong><span>Umsätze</span></div>
  </div>
@endif
<div @class(['ul-wrap', 'has-sel' => $panel !== null])>
  <div class="ul-table">
    <div class="ul-head"><span class="ul-bank">Konto</span><span>Umsatz</span><span style="text-align:right">Betrag</span><span>Zuordnung</span></div>
    @forelse ($txs as $t)
      @php
        $in = (float) $t->amount > 0;
        $isOpen = in_array($t->status, $openStates, true);
        $hint = $hints[$t->id] ?? null;
        $w = $what($t);
        if (! $isOpen) { $zc = 'done'; $zt = $w !== '' ? $w : ($done[$t->status] ?? $t->status); $zi = '✓'; }
        elseif ($hint) { $zc = 'hint'; $zt = ($hint['sure'] ? 'Sicher: ' : 'Vorschlag: ').$hint['text']; $zi = '✦'; }
        else { $zc = 'open'; $zt = $t->status === 'teilweise' ? 'Rest '.Money::format($t->remaining()).' zuordnen'.($w !== '' ? ' ('.$w.')' : '') : 'Manuell zuordnen'; $zi = '+'; }
      @endphp
      <a class="ul-row @if ($sel && $sel->id === $t->id) sel @endif" href="{{ $listUrl(['umsatz' => $t->id]) }}#zuordnung" id="u-{{ $t->id }}">
        <span class="ul-cell ul-bank"><span title="{{ $t->account?->bank_name ?: $t->account?->label }}">{{ $bankInitial($t) }}</span></span>
        <span class="ul-cell"><span class="ul-name">{{ $t->counterparty_name ?: ($t->booking_text ?: '–') }}</span><span class="ul-sub"><b>{{ $t->booking_date->format('d.m.Y') }}</b>{{ $t->purpose }}</span></span>
        <span class="ul-cell ul-amt {{ $in ? 'in' : 'out' }}">{{ Money::format($t->amount) }}</span>
        <span class="ul-cell ul-zu {{ $zc }}"><span class="plus">{{ $zi }}</span><span class="t">{{ $zt }}</span></span>
      </a>
    @empty
      <p class="sd-muted ul-more">@if ($mode === 'vorschlaege') Keine Vorschläge offen. @elseif ($mode === 'offen') Alles zugeordnet. @else Keine Umsätze für diese Auswahl. @endif Neue Umsätze kommen über „Kontoauszug einlesen“ oder den Kontoabruf.</p>
    @endforelse
    @if ($counts['alle'] >= 500)<p class="sd-muted ul-more">Es werden die neuesten 500 Umsätze berücksichtigt. Wähle einen Zeitraum oder suche.</p>@endif
  </div>

  @if ($panel !== null)
    <div class="ul-panel" id="zuordnung">
      <div class="ul-ph"><h2>{{ $panel['kind'] === 'ein' ? 'Eingang zuordnen' : 'Ausgabe zuordnen' }}</h2><a class="sd-btn sec small" href="{{ $listUrl() }}#u-{{ $sel->id }}">✕ Schließen</a></div>
      @if ($errors->has('tx') || $errors->has('bank'))<div class="alert error">{{ $errors->first('tx') ?: $errors->first('bank') }}</div>@endif
      @php
        $tx = $sel;
        $r = $panel['r'];
        $best = $r['suggestions'][0] ?? null;
        $leaseOptions = $panel['leaseOptions'] ?? [];
        $openInvoices = $panel['openInvoices'] ?? collect();
        $state = 'offen';
      @endphp
      <div class="bk-tx">
        @if ($panel['kind'] === 'ein')
          @include('bank.credit-body')
        @else
          @include('bank.debit-body')
        @endif
      </div>
    </div>
  @endif
</div>
@include('bank.split-assets')
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-zr-go]'); if (b && b.dataset.zrGo) { var pop = b.closest('.ul-zr-pop'); pop.querySelectorAll('.ul-zr-year').forEach(function (y) { y.hidden = y.dataset.year !== b.dataset.zrGo; }); return; }
  document.querySelectorAll('details.ul-zr[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
});
</script>
@endsection
