@extends('layouts.app')
@section('title', 'Artikel')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  use App\Support\Rechnung\Berechnung;
  $box = 'padding:.5rem;border:1px solid var(--line-strong);border-radius:9px;font:inherit;width:100%;box-sizing:border-box;background:var(--surface);color:var(--ink)';
  $e = $edit;
@endphp
<div class="sd-head">
  <h1>Artikel</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route('invoices.index') }}">Rechnungen</a> <a class="sd-btn sec" href="{{ route('offers.index') }}">Angebote</a></div>
</div>
<p class="sd-muted">Leistungen, die du öfter berechnest (z. B. Übernachtung, Endreinigung, Stellplatz). In Rechnung und Angebot wählst du sie beim Tippen der Bezeichnung aus, Einheit, Preis und Steuersatz kommen dann von hier. Spätere Preisänderungen ändern keine fertigen Rechnungen.</p>
@if ($errors->any())<div class="alert error"><ul style="margin:0 0 0 1.1rem">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

<div class="sd-card" id="form">
  <h2 style="margin-top:0">{{ $e ? 'Artikel '.$e->number.' bearbeiten' : 'Neuer Artikel ('.$next.')' }}</h2>
  <form method="POST" action="{{ $e ? route('articles.update', $e) : route('articles.store') }}" style="display:grid;grid-template-columns:minmax(12rem,2fr) minmax(7rem,1fr) minmax(7rem,1fr) minmax(6rem,.8fr);gap:.6rem;align-items:end">
    @csrf @if ($e) @method('PUT') @endif
    <label style="display:grid;gap:.2rem">Bezeichnung<input name="name" required maxlength="300" value="{{ old('name', $e?->name) }}" style="{{ $box }}" placeholder="z. B. Übernachtung Monteurzimmer"></label>
    <label style="display:grid;gap:.2rem">Einheit<select name="unit" style="{{ $box }}">@foreach (Berechnung::UNITS as $k => $l)<option value="{{ $k }}" @selected(old('unit', $e?->unit ?? 'DAY') === $k)>{{ $l }}</option>@endforeach</select></label>
    <label style="display:grid;gap:.2rem">Preis netto (€)<input name="price" required inputmode="decimal" value="{{ old('price', $e ? number_format((float) $e->unit_net, 2, ',', '') : '') }}" style="{{ $box }};text-align:right" placeholder="0,00"></label>
    <label style="display:grid;gap:.2rem">USt<select name="rate" style="{{ $box }}">@foreach (Berechnung::RATES as $r)<option value="{{ $r }}" @selected((int) old('rate', $e ? (int) $e->vat_rate : 19) === $r)>{{ $r }} %</option>@endforeach</select></label>
    <label style="display:grid;gap:.2rem;grid-column:1 / -1">Zusatzzeile (freiwillig, steht unter der Bezeichnung)<input name="detail" maxlength="300" value="{{ old('detail', $e?->detail) }}" style="{{ $box }}"></label>
    <div style="grid-column:1 / -1;display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      @if ($e)<label class="sd-muted"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($e->active)> aktiv (wird in Rechnungen vorgeschlagen)</label>@endif
      <button class="sd-btn" type="submit">{{ $e ? 'Speichern' : 'Artikel anlegen' }}</button>
      @if ($e)<a class="sd-btn sec" href="{{ route('articles.index') }}">Abbrechen</a>@endif
    </div>
  </form>
</div>

<div class="sd-card" style="overflow-x:auto">
  <form method="GET" action="{{ route('articles.index') }}" style="margin:0 0 .8rem"><input type="search" name="suche" value="{{ $q }}" placeholder="Artikel suchen" aria-label="Artikel suchen" style="{{ $box }};max-width:20rem"></form>
  @if ($articles->isEmpty())
    <p class="sd-muted" style="margin:0">{{ $q !== '' ? 'Kein Artikel gefunden.' : 'Noch keine Artikel. Lege oben den ersten an.' }}</p>
  @else
    <table style="width:100%;min-width:620px">
      <thead><tr><th>Nr.</th><th>Bezeichnung</th><th>Einheit</th><th style="text-align:right">Netto</th><th style="text-align:right">USt</th><th style="text-align:right">Brutto</th><th></th></tr></thead>
      <tbody>
        @foreach ($articles as $a)
          <tr @if (! $a->active) style="opacity:.55" @endif>
            <td>{{ $a->number }}</td>
            <td>{{ $a->name }}@if ($a->detail)<br><span class="sd-muted">{{ $a->detail }}</span>@endif @if (! $a->active) <span class="sd-muted">(inaktiv)</span>@endif</td>
            <td>{{ $a->unitLabel() }}</td>
            <td style="text-align:right;white-space:nowrap">{{ number_format((float) $a->unit_net, 2, ',', '.') }} €</td>
            <td style="text-align:right">{{ (int) $a->vat_rate }} %</td>
            <td style="text-align:right;white-space:nowrap">{{ number_format(round((float) $a->unit_net * (1 + (float) $a->vat_rate / 100), 2), 2, ',', '.') }} €</td>
            <td style="text-align:right;white-space:nowrap">
              <a class="sd-btn sec small" href="{{ route('articles.index', ['bearbeiten' => $a->id]) }}#form">Bearbeiten</a>
              <form method="POST" action="{{ route('articles.destroy', $a) }}" style="display:inline" onsubmit="return confirm('Artikel löschen? Fertige Rechnungen bleiben unverändert.')">@csrf @method('DELETE')<button class="sd-btn sec small" type="submit">Löschen</button></form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
