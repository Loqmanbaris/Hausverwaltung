{{-- Gutschrift einer oder mehreren Rechnungen zuordnen (nur Administratoren). Erwartet $r, $tx, $remaining, $openInvoices, $state, $accountId. --}}
@php
  $ivSug = $r['invoices'] ?? [];
  $ivTop = $ivSug[0] ?? null;
  $ivFmt = fn ($v) => \App\Support\Money::format($v);
  $ivIn = fn ($v) => \App\Support\Money::input($v);
@endphp
@if ($ivTop && (float) $tx->amount > 0)
  @php
    $ivAmt = min($ivTop['invoice']->openAmount(), $remaining);
  @endphp
  <div class="bk-sug" style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between">
    <span>
      @if ($ivTop['sure'])<span class="bk-sure">sicher</span>@else Rechnung passt:@endif
      <strong>{{ $ivTop['invoice']->number }} – {{ ((array) $ivTop['invoice']->buyer)['name'] ?? '' }}</strong>
      · offen {{ $ivFmt($ivTop['invoice']->openAmount()) }}
      <span class="sd-muted">({{ implode(', ', $ivTop['reasons']) }})</span>
    </span>
    <form method="POST" action="{{ route('bank.invoices.assign', $tx) }}" style="margin:0">
      @csrf
      <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
      <input type="hidden" name="alloc[{{ $ivTop['invoice']->id }}]" value="{{ $ivIn($ivAmt) }}">
      <button class="sd-btn small" type="submit">{{ $ivFmt($ivAmt) }} → {{ $ivTop['invoice']->number }}</button>
    </form>
  </div>
@endif
@if (($openInvoices ?? collect())->isNotEmpty() && (float) $tx->amount > 0)
  @php
    $ivIds = array_map(fn ($s) => $s['invoice']->id, $ivSug);
    $ivList = collect($ivSug)->pluck('invoice')->concat($openInvoices->reject(fn ($i) => in_array($i->id, $ivIds, true)));
    // Mehrere Rechnungsnummern im Verwendungszweck (Sammelzahlung): diese gleich vorauswählen
    $ivMulti = array_values(array_filter($ivSug, fn ($x) => in_array('Rechnungsnummer im Verwendungszweck', $x['reasons'], true)));
    $ivPre = count($ivMulti) >= 2 ? array_map(fn ($x) => $x['invoice']->id, $ivMulti) : [];
    $ivLeft = $remaining;
  @endphp
  <details class="iv-box" style="margin-top:.4rem" @if ($ivPre !== []) open @endif>
    <summary style="cursor:pointer">Rechnung(en) zuordnen … <span class="sd-muted">({{ $openInvoices->count() }} offen{{ $ivPre !== [] ? ', '.count($ivPre).' im Verwendungszweck genannt' : '' }})</span></summary>
    <form method="POST" action="{{ route('bank.invoices.assign', $tx) }}" class="iv-form" data-max="{{ number_format($remaining, 2, '.', '') }}">
      @csrf
      <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
      <div class="iv-list">
        @foreach ($ivList as $inv)
          <label class="iv-row">
            @php
              $ivOn = in_array($inv->id, $ivPre, true) && $ivLeft > 0.004;
              $ivVal = $ivOn ? min($inv->openAmount(), $ivLeft) : $inv->openAmount();
              $ivLeft -= $ivOn ? $ivVal : 0;
            @endphp
            <input type="checkbox" name="alloc[{{ $inv->id }}][on]" value="1" data-iv-on @checked($ivOn)>
            <span class="iv-name"><strong>{{ $inv->number }}</strong> {{ ((array) $inv->buyer)['name'] ?? '' }}
              <span class="sd-muted">· {{ $inv->issued_on?->format('d.m.Y') }} · offen {{ $ivFmt($inv->openAmount()) }}@if ($inv->payState() === 'ueberfaellig') · <span style="color:var(--danger)">überfällig</span>@endif</span></span>
            <input type="text" inputmode="decimal" name="alloc[{{ $inv->id }}][amount]" value="{{ $ivIn($ivVal) }}" data-iv-amt aria-label="Betrag für {{ $inv->number }}">
          </label>
        @endforeach
      </div>
      <div class="iv-foot"><span>Ausgewählt: <strong data-iv-sum>0,00 €</strong> von {{ $ivFmt($remaining) }} <span class="sd-muted" data-iv-hint></span></span>
        <button class="sd-btn small" type="submit" data-iv-save disabled>Zuordnen</button></div>
    </form>
  </details>
@endif
@once
<style>
.iv-list{display:flex;flex-direction:column;gap:.3rem;max-height:18rem;overflow-y:auto;margin:.5rem 0}
.iv-row{display:flex;gap:.5rem;align-items:center;border:1px solid var(--line);border-radius:.45rem;padding:.4rem .6rem;background:var(--surface);font-weight:400;margin:0}
.iv-name{flex:1 1 auto;min-width:0}
.iv-row input[data-iv-amt]{width:7rem;padding:.35rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;text-align:right}
.iv-foot{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;justify-content:space-between}
.iv-foot .bad{color:var(--danger)}
</style>
<script>
(function () {
  function cents(v) { v = String(v || '').trim().replace(/\s/g, ''); if (v.indexOf(',') >= 0) v = v.replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : Math.round(n * 100); }
  function eur(c) { return (c / 100).toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; }
  function calc(f) {
    var max = Math.round(parseFloat(f.dataset.max) * 100), sum = 0;
    f.querySelectorAll('.iv-row').forEach(function (row) { if (row.querySelector('[data-iv-on]').checked) sum += cents(row.querySelector('[data-iv-amt]').value); });
    var s = f.querySelector('[data-iv-sum]'); s.textContent = eur(sum); s.classList.toggle('bad', sum > max);
    f.querySelector('[data-iv-hint]').textContent = sum > max ? '(zu hoch)' : (sum > 0 && sum < max ? '(Rest ' + eur(max - sum) + ' bleibt offen)' : '');
    f.querySelector('[data-iv-save]').disabled = sum <= 0 || sum > max;
  }
  document.addEventListener('change', function (e) {
    var f = e.target.closest('.iv-form'); if (!f) return;
    if (e.target.matches('[data-iv-on]') && e.target.checked) {
      // Betrag auf den noch freien Rest begrenzen
      var max = Math.round(parseFloat(f.dataset.max) * 100), used = 0, amt = e.target.closest('.iv-row').querySelector('[data-iv-amt]');
      f.querySelectorAll('.iv-row').forEach(function (row) { var on = row.querySelector('[data-iv-on]'); if (on.checked && on !== e.target) used += cents(row.querySelector('[data-iv-amt]').value); });
      var free = max - used; if (free > 0 && cents(amt.value) > free) amt.value = (free / 100).toFixed(2).replace('.', ',');
    }
    calc(f);
  });
  document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('.iv-form').forEach(calc); });
  document.addEventListener('input', function (e) { var f = e.target.closest('.iv-form'); if (f) { var row = e.target.closest('.iv-row'); if (row && e.target.matches('[data-iv-amt]')) row.querySelector('[data-iv-on]').checked = true; calc(f); } });
})();
</script>
@endonce
