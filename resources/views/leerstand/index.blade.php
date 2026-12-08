@extends('layouts.app')
@section('title', 'Wohnungsstatus')
@section('content')
@include('partials.sd-styles')
@include('partials.rent-styles')
@include('partials.sd-flash')
@php
  $eur = fn ($v) => number_format((float) $v, 0, ',', '.').' €';
  $qm = fn ($v) => number_format((float) $v, 1, ',', '.').' m²';
  $rate = number_format($d['rate'], 2, ',', '.');
  // Farben je Nutzungsart (Wunsch Inhaber 08.12.2026: „bisschen farbig“)
  $col = ['alle' => 'var(--brand)', 'wohnen' => '#0e8f8f', 'gewerbe' => '#7357c4', 'montage' => '#c98a12', 'selbst' => '#4f8a3c'];
  $grp = fn (?string $usage) => str_starts_with((string) $usage, 'gewerbe') ? 'gewerbe' : ($usage ?: 'wohnen');
  $cur = $col[$group ?? 'alle'];
  $short = ['wohnen' => 'Wohnen', 'gewerbe_option' => 'Gewerbe mit USt', 'gewerbe_ohne_option' => 'Gewerbe ohne USt', 'montage' => 'Montage-Wohnung', 'selbst' => 'Selbstnutzung'];
@endphp
<div class="sd-head"><h1>Wohnungsstatus</h1></div>
<p class="sd-muted"><strong>Leerstand und Mietverlust:</strong> alle Einheiten, die heute keinen laufenden Mietvertrag haben. Die entgangene Kaltmiete ist Fläche × Preis pro m² und Monat. Den Preis kannst du je Wohnung eintragen; leer gilt der allgemeine Satz von {{ $rate }} €. „Bisher entgangen“ zählt ab dem Tag nach dem Auszug des letzten Mieters.</p>

@if ($owners->count() > 1)
  <form method="GET" class="sd-card" style="padding:.6rem .8rem">
    <select name="eigentuemer" onchange="this.form.submit()" aria-label="Eigentümer" style="padding:.35rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit"><option value="">Alle Eigentümer</option>@foreach ($owners as $o)<option value="{{ $o->id }}" @selected($ownerId === $o->id)>{{ $o->name }}</option>@endforeach</select>
  </form>
@endif

<style>
.ls-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));gap:.6rem;margin:0 0 1rem}
.ls-tile{--c:var(--brand);display:block;background:color-mix(in srgb,var(--c) 7%,var(--surface));border:1px solid color-mix(in srgb,var(--c) 25%,var(--line));border-top:4px solid var(--c);border-radius:var(--radius,10px);padding:.7rem .9rem .75rem;text-decoration:none;color:var(--ink)}
.ls-tile:hover{background:color-mix(in srgb,var(--c) 13%,var(--surface))}
.ls-tile.on{background:color-mix(in srgb,var(--c) 16%,var(--surface));border:2px solid var(--c);border-top-width:4px;box-shadow:0 2px 8px color-mix(in srgb,var(--c) 25%,transparent)}
.ls-tile strong{color:var(--c)}
.ls-dot{display:inline-block;width:.6rem;height:.6rem;border-radius:50%;margin-right:.4rem;vertical-align:middle}
.ls-stats{border-top:4px solid var(--c)}
.ls-stats .rt-stat strong{color:var(--c)}
.ls-stats .rt-stat strong.ls-loss{color:#c03030}
table.ls-table tbody tr td:first-child{border-left:4px solid var(--c)}
.ls-tile b{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
.ls-tile strong{display:block;font-size:1.4rem;line-height:1.2;margin-top:.15rem;font-variant-numeric:tabular-nums}
.ls-tile span{font-size:.9rem;color:var(--muted)}
.ls-ad{display:inline-flex;align-items:center;gap:.3rem;margin-top:.35rem;padding:.3rem .6rem;border-radius:999px;font-size:.85rem;font-weight:600;text-decoration:none;background:var(--brand);color:#fff;white-space:nowrap}
.ls-ad.has{background:var(--surface);color:var(--ink);border:1px solid var(--line-strong)}
.ls-ad i{display:inline-block;width:.55rem;height:.55rem;border-radius:50%;background:#9aa3ad}
.ls-ad i.on{background:#2e9e5b}
</style>
<div class="ls-tiles">
  @foreach ($tiles as $k => [$label, $n, $loss, $counts])
    <a href="{{ route('vacancy.index', array_filter(['eigentuemer' => $ownerId, 'nutzung' => $k === 'alle' ? null : $k])) }}" @class(['ls-tile', 'on' => ($group ?? 'alle') === $k]) style="--c:{{ $col[$k] }}">
      <b>{{ $label }}</b>
      <strong>{{ $n }}</strong>
      <span>{{ $counts ? 'leer · '.$eur($loss).' / Monat' : 'zählt nicht als Leerstand' }}</span>
    </a>
  @endforeach
</div>

@if ($group !== null && ! $tiles[$group][3])
  @php($nv = true)
@endif

@if (empty($nv))
<div class="rt-stats ls-stats" style="--c:{{ $cur }}">
  <div class="rt-stat"><strong>{{ $d['vacant'] }} von {{ $d['units'] }}</strong><span>Einheiten leer</span></div>
  <div class="rt-stat"><strong>{{ $qm($d['vacant_area']) }}</strong><span>leere Fläche</span></div>
  <div class="rt-stat"><strong @class(['ls-loss' => $d['monthly'] > 0])>{{ $eur($d['monthly']) }}</strong><span>fehlen pro Monat</span></div>
  <div class="rt-stat"><strong @class(['ls-loss' => $d['yearly'] > 0])>{{ $eur($d['yearly']) }}</strong><span>fehlen pro Jahr</span></div>
  <div class="rt-stat"><strong>{{ $eur($d['accrued']) }}</strong><span>bisher entgangen</span></div>
</div>
@endif

@if (empty($nv))
<div class="sd-card">
  @if ($d['rows'] === [])
    <p class="rt-ok" style="margin:0">Keine Einheit steht leer.</p>
  @else
    <form method="POST" action="{{ route('vacancy.prices') }}">
    @csrf @method('PUT')
    @if ($ownerId)<input type="hidden" name="eigentuemer" value="{{ $ownerId }}">@endif
    @if ($group)<input type="hidden" name="nutzung_filter" value="{{ $group }}">@endif
    <div class="sd-table-wrap"><table class="sd rt-stack ls-table">
      <thead><tr><th>Einheit</th><th>Nutzung</th><th class="rt-num">Fläche</th><th class="rt-num">Preis pro m²</th><th>Leer seit</th><th class="rt-num">Fehlt pro Monat</th><th class="rt-num">Bisher entgangen</th></tr></thead>
      <tbody>
        @foreach ($d['rows'] as $r)
          @php($u = $r['unit'])
          <tr style="--c:{{ $col[$grp($u->usage_type)] ?? $col['wohnen'] }}">
            <td data-label="Einheit"><a href="{{ route('properties.show', $u->property_id) }}">{{ $u->label }}</a><br><span class="sd-muted">{{ $u->property?->name }}</span>
              @php($ad = $listings->get($u->id))
              <br><a @class(['ls-ad', 'has' => $ad]) href="{{ route('listings.prepare', $u) }}">@if ($ad)<i @class(['on' => $ad->isOnline()])></i>Inserat {{ $ad->statusLabel() }} · posten @else Inserat vorbereiten @endif</a></td>
            <td data-label="Nutzung"><select name="nutzung[{{ $u->id }}]" aria-label="Nutzungsart für {{ $u->label }}" style="padding:.25rem .25rem .25rem .45rem;border:1px solid var(--line-strong);border-left:5px solid var(--c);background:color-mix(in srgb,var(--c) 7%,var(--surface));border-radius:.4rem;font:inherit;font-size:.9rem;min-width:9.5rem">@foreach ($short as $k => $t)<option value="{{ $k }}" @selected(old('nutzung.'.$u->id, $u->usage_type) === $k)>{{ $t }}</option>@endforeach</select></td>
            <td data-label="Fläche" class="rt-num">@if ($r['area'] !== null){{ $qm($r['area']) }}@else<a class="rt-part" href="{{ route('units.edit', $u) }}">Fläche fehlt</a>@endif</td>
            <td data-label="Preis pro m²" class="rt-num"><input name="preis[{{ $u->id }}]" inputmode="decimal" aria-label="Preis pro m² für {{ $u->label }}" value="{{ old('preis.'.$u->id, $u->rent_per_sqm !== null ? number_format((float) $u->rent_per_sqm, 2, ',', '') : '') }}" placeholder="{{ $rate }}" style="width:5.5rem;padding:.3rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;text-align:right"> €</td>
            <td data-label="Leer seit">
              @if ($r['since']){{ $r['since']->format('d.m.Y') }} <span class="sd-muted">({{ number_format($r['months'], 1, ',', '.') }} Mon.)</span>@else<span class="sd-muted">noch nie vermietet</span>@endif
              @if ($r['next'])<br><span class="rt-ok">vermietet ab {{ $r['next']->format('d.m.Y') }}</span>@endif
            </td>
            <td data-label="Fehlt pro Monat" class="rt-num">{{ $r['monthly'] !== null ? $eur($r['monthly']) : '–' }}</td>
            <td data-label="Bisher entgangen" class="rt-num">{{ $r['accrued'] !== null ? $eur($r['accrued']) : '–' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    <div style="margin-top:.6rem"><button class="sd-btn small" type="submit">Speichern</button> <span class="sd-muted">Preis leer = allgemeiner Satz ({{ $rate }} €). Montage-Wohnung oder Selbstnutzung wählen, dann zählt die Wohnung nicht mehr als Leerstand.</span></div>
    </form>
    @if ($d['missing_area'] > 0)
      <p class="rt-part" style="margin:.6rem 0 0">Bei {{ $d['missing_area'] }} {{ $d['missing_area'] === 1 ? 'Einheit fehlt' : 'Einheiten fehlt' }} die Wohnfläche. Ohne Fläche kann der Verlust nicht gerechnet werden.</p>
    @endif
  @endif
</div>

@endif

@if (! empty($nv) && $d['excluded']->isEmpty())
  <div class="sd-card"><p class="sd-muted" style="margin:0">Keine {{ $tiles[$group][0] }} vorhanden.</p></div>
@endif

@if ($d['excluded']->isNotEmpty())
  <div class="sd-card">
    <h2 style="margin-top:0">Nicht als Leerstand gezählt</h2>
    <p class="sd-muted" style="margin-top:0">Montage-Wohnungen (tageweise vermietet) und selbst genutzte Wohnungen. Zurückstellen über „ändern“ und Nutzungsart „Wohnen“.</p>
    <ul style="margin:0;padding-left:1.1rem">
      @foreach ($d['excluded'] as $u)
        <li style="list-style:none;margin-left:-1.1rem"><span class="ls-dot" style="background:{{ $col[$grp($u->usage_type)] ?? $col['selbst'] }}"></span>{{ $u->label }}, {{ $u->property?->name }} <span class="sd-muted">· {{ $u->usageLabel() }}</span> · <a href="{{ route('units.edit', $u) }}">ändern</a> · <a href="{{ route('listings.prepare', $u) }}">{{ $listings->has($u->id) ? 'Inserat posten' : 'Inserat vorbereiten' }}</a></li>
      @endforeach
    </ul>
  </div>
@endif

@if ($isAdmin)
  <form method="POST" action="{{ route('vacancy.rate') }}" class="sd-card" style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
    @csrf @method('PUT')
    <label for="satz">Allgemeiner Satz (Kaltmiete pro m² und Monat, gilt wenn bei der Wohnung kein Preis steht)</label>
    <input id="satz" name="satz" inputmode="decimal" value="{{ old('satz', number_format($d['rate'], 2, ',', '')) }}" style="width:6rem;padding:.35rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;text-align:right"> €
    <button class="sd-btn small" type="submit">Speichern</button>
  </form>
@endif
@endsection
