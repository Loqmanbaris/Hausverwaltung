@extends('layouts.app')
@section('title', 'Kunden')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
<div class="sd-head">
  <h1>Kunden</h1>
  <div class="sd-actions"><a class="sd-btn" href="{{ route('invoices.customers.create') }}">Neuer Kunde</a> <a class="sd-btn sec" href="{{ route('invoices.index') }}">Zu den Rechnungen</a></div>
</div>
<p class="sd-muted">Firmen oder Personen, denen du Rechnungen schreibst, z. B. für eine Monteurwohnung. In „Rechnung erstellen“ wählst du sie unter „Kunde aus → Gespeicherter Kunde“.</p>
<form method="GET" action="{{ route('invoices.customers.index') }}" class="sd-card" style="display:flex;gap:.5rem">
  <input name="q" value="{{ $q }}" placeholder="Suchen: Name, Kundennummer, Ort" style="flex:1;padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit">
  <button class="sd-btn sec" type="submit">Suchen</button>
</form>
<div class="sd-card" style="overflow-x:auto">
  @if ($customers->isEmpty())
    <p class="sd-muted" style="margin:0">{{ $q !== '' ? 'Kein Kunde gefunden.' : 'Noch kein Kunde gespeichert. Tippe oben auf „Neuer Kunde“ oder setze beim Schreiben einer Rechnung den Haken „als Kunde speichern“.' }}</p>
  @else
    <table style="width:100%;min-width:560px">
      <thead><tr><th>Nr.</th><th>Name</th><th>Anschrift</th><th style="text-align:right">Rechnungen</th><th></th></tr></thead>
      <tbody>
        @foreach ($customers as $c)
          <tr>
            <td>{{ $c->number }}</td>
            <td>{{ $c->name }}@if ($c->business) <span class="sd-muted">(Firma)</span>@endif</td>
            <td>{{ trim($c->street.', '.$c->zip.' '.$c->city, ', ') }}@if ($c->country) · {{ $c->country }}@endif</td>
            <td style="text-align:right">{{ $c->invoices_count }}</td>
            <td style="white-space:nowrap"><a class="sd-btn sec small" href="{{ route('invoices.create', ['customer' => $c->id]) }}">Rechnung</a> <a class="sd-btn sec small" href="{{ route('invoices.customers.edit', $c) }}">Bearbeiten</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
