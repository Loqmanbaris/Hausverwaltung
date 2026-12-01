@extends('layouts.app')
@section('title', $c ? 'Kunde bearbeiten' : 'Neuer Kunde')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  $box = 'padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit;width:100%;box-sizing:border-box';
  $v = fn (string $k) => old($k, $c?->{$k} ?? '');
@endphp
<div class="sd-head"><h1>{{ $c ? 'Kunde bearbeiten' : 'Neuer Kunde' }}</h1></div>
@if ($errors->any())<div class="alert error"><ul style="margin:0 0 0 1.1rem">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $c ? route('invoices.customers.update', $c) : route('invoices.customers.store') }}" class="sd-card" style="display:grid;gap:.8rem;max-width:720px">
  @csrf
  @if ($c) @method('PUT') @endif
  <div><label>Kundennummer</label><input value="{{ $number }}{{ $c ? '' : ' (wird beim Speichern vergeben)' }}" readonly style="{{ $box }};background:var(--paper)"></div>
  <div><label for="name">Name oder Firma *</label><input id="name" name="name" value="{{ $v('name') }}" maxlength="190" required style="{{ $box }}"></div>
  <div><label for="street">Straße und Hausnummer</label><input id="street" name="street" value="{{ $v('street') }}" maxlength="190" style="{{ $box }}"></div>
  <div style="display:grid;grid-template-columns:1fr 2fr;gap:.7rem">
    <div><label for="zip">PLZ</label><input id="zip" name="zip" value="{{ $v('zip') }}" maxlength="10" style="{{ $box }}"></div>
    <div><label for="city">Ort</label><input id="city" name="city" value="{{ $v('city') }}" maxlength="120" style="{{ $box }}"></div>
  </div>
  <div><label for="country">Land (leer = Deutschland)</label><input id="country" name="country" list="country-list" value="{{ $v('country') }}" maxlength="60" style="{{ $box }}"></div>
  <datalist id="country-list">@foreach (array_keys(\App\Support\Rechnung\Berechnung::COUNTRIES) as $cn)<option value="{{ $cn }}">@endforeach</datalist>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
    <div><label for="email">E-Mail</label><input id="email" name="email" type="email" value="{{ $v('email') }}" maxlength="190" style="{{ $box }}"></div>
    <div><label for="phone">Telefon</label><input id="phone" name="phone" value="{{ $v('phone') }}" maxlength="60" style="{{ $box }}"></div>
  </div>
  <div><label for="vat_id">USt-IdNr. (falls Firma)</label><input id="vat_id" name="vat_id" value="{{ $v('vat_id') }}" maxlength="20" style="{{ $box }}"></div>
  <label><input type="checkbox" name="business" value="1" @checked(old('business', $c?->business ?? false))> Kunde ist ein <strong>Unternehmen</strong> (Rechnungen dann mit E-Rechnung als XML)</label>
  <div><label for="note">Notiz (nur intern)</label><textarea id="note" name="note" rows="3" maxlength="2000" style="{{ $box }}">{{ $v('note') }}</textarea></div>
  <div class="sd-actions"><button class="sd-btn" type="submit">Speichern</button> <a class="sd-btn sec" href="{{ route('invoices.customers.index') }}">Abbrechen</a></div>
</form>
@if ($c)
  <form method="POST" action="{{ route('invoices.customers.destroy', $c) }}" onsubmit="return confirm('Kunden löschen? Seine Rechnungen bleiben erhalten.')" style="margin-top:.8rem">@csrf @method('DELETE')<button class="sd-btn sec" type="submit">Kunden löschen</button></form>
@endif
@endsection
