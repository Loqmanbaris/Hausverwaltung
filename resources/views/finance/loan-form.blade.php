@extends('layouts.app')
@section('title', $loan->exists ? 'Darlehen bearbeiten' : 'Darlehen anlegen')
@section('content')
@include('partials.sd-styles')
@include('finance.styles')
@include('finance.loan-assets')
<div class="sd-head">
  <h1>{{ $loan->exists ? 'Darlehen bearbeiten' : 'Darlehen anlegen' }}</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ $loan->exists ? route('loans.show', $loan) : route('finance.index') }}">Abbrechen</a></div>
</div>
<form method="POST" action="{{ $loan->exists ? route('loans.update', $loan) : route('loans.store') }}">
  @csrf
  @if ($loan->exists) @method('PUT') @endif
  <div class="sd-card" style="max-width:760px">
    @include('finance.loan-fields')
    <div class="sd-actions" style="margin-top:1.2rem"><button class="sd-btn" type="submit">Speichern</button></div>
  </div>
</form>
@if ($loan->exists)
  <form method="POST" action="{{ route('loans.destroy', $loan) }}" style="margin-top:1.2rem" onsubmit="return confirm('Darlehen mit allen Einträgen löschen? Zugeordnete Abbuchungen werden wieder offen.')">
    @csrf @method('DELETE')
    <button class="sd-btn danger" type="submit">Darlehen löschen</button>
  </form>
@endif
@endsection
