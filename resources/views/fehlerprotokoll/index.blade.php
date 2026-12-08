@extends('layouts.app')
@section('title', 'Fehlerprotokoll')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
<style>
.fp-list{list-style:none;margin:0;padding:0;display:grid;gap:.6rem}
.fp-item a.fp-link{display:grid;grid-template-columns:1fr auto;gap:.25rem 1rem;padding:.8rem 1rem;border:1px solid var(--line-strong);border-radius:10px;background:var(--surface);color:inherit;text-decoration:none}
.fp-item a.fp-link:hover{border-color:var(--primary)}
.fp-item.offen a.fp-link{border-left:4px solid var(--danger)}
.fp-item.erledigt a.fp-link{border-left:4px solid var(--line-strong);opacity:.85}
.fp-sum{font-weight:600}
.fp-meta{grid-column:1/-1;font-size:.88rem;color:var(--muted,#6b7280);display:flex;flex-wrap:wrap;gap:.2rem .9rem}
.fp-msg{grid-column:1/-1;font-size:.85rem;color:var(--muted,#6b7280);font-family:ui-monospace,Menlo,monospace;overflow-wrap:anywhere}
.fp-count{white-space:nowrap;font-size:.88rem;font-weight:600}
.fp-filter{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin-bottom:1rem}
.fp-filter form{display:flex;gap:.4rem;flex:1 1 16rem}
.fp-filter input[type=text]{flex:1;min-width:0}
</style>

<div class="sd-head">
  <h1>Fehlerprotokoll</h1>
  @if ($counts['offen'] > 0 && $filter === 'offen')
    <form method="POST" action="{{ route('errors.resolve-all') }}" onsubmit="return confirm('Alle offenen Fehler als erledigt markieren? Tritt einer wieder auf, ist er wieder offen.')">
      @csrf
      <button class="sd-btn sec small" type="submit">Alle als erledigt markieren</button>
    </form>
  @endif
</div>

<p class="sd-muted" style="margin-top:-.4rem">Hier steht jeder Fehler, der auf der Seite oder im nächtlichen Lauf aufgetreten ist. Gleiche Fehler werden zusammengefasst und gezählt. Tippe einen Eintrag an, um die Einzelheiten zu sehen und sie zum Beheben weiterzugeben.</p>

<div class="fp-filter">
  <a class="sd-btn small {{ $filter === 'offen' ? '' : 'sec' }}" href="{{ route('errors.index', ['zeige' => 'offen']) }}">Offen ({{ $counts['offen'] }})</a>
  <a class="sd-btn small {{ $filter === 'erledigt' ? '' : 'sec' }}" href="{{ route('errors.index', ['zeige' => 'erledigt']) }}">Erledigt ({{ $counts['erledigt'] }})</a>
  <a class="sd-btn small {{ $filter === 'alle' ? '' : 'sec' }}" href="{{ route('errors.index', ['zeige' => 'alle']) }}">Alle</a>
  <form method="GET" action="{{ route('errors.index') }}" role="search">
    <input type="hidden" name="zeige" value="{{ $filter }}">
    <input type="text" name="q" value="{{ $q }}" placeholder="Suchen (Nr., Seite, Meldung, Benutzer)" aria-label="Fehlerprotokoll durchsuchen">
    <button class="sd-btn sec small" type="submit">Suchen</button>
  </form>
</div>

@if ($rows->isEmpty())
  <div class="sd-card">
    @if ($filter === 'offen' && $q === '')
      <p style="margin:0"><span class="status-ok">Keine offenen Fehler.</span> Alles läuft.</p>
    @else
      <p class="sd-muted" style="margin:0">Keine Einträge gefunden.</p>
    @endif
  </div>
@else
  <ul class="fp-list">
    @foreach ($rows as $r)
      <li class="fp-item {{ $r->status }}">
        <a class="fp-link" href="{{ route('errors.show', $r->id) }}">
          <span class="fp-sum">{{ $r->summary }}</span>
          <span class="fp-count">{{ $r->count }}×</span>
          <span class="fp-meta">
            <span>Nr. {{ $r->id }}</span>
            <span>zuletzt {{ \Illuminate\Support\Carbon::parse($r->last_seen_at)->timezone('Europe/Berlin')->format('d.m.Y H:i') }}</span>
            <span>{{ $r->source === 'hintergrund' ? 'Nächtlicher Lauf / Hintergrund' : 'Seite '.\Illuminate\Support\Str::limit((string) $r->url, 60) }}</span>
            <span>{{ $r->user_label ?: '–' }}</span>
            @if ($r->status === 'erledigt')<span>erledigt</span>@endif
          </span>
          <span class="fp-msg">{{ \Illuminate\Support\Str::limit((string) $r->message, 160) }}</span>
        </a>
      </li>
    @endforeach
  </ul>
@endif

<div class="pager" style="display:flex;justify-content:space-between;margin-top:1rem">
  @if ($rows->previousPageUrl())
    <a class="sd-btn sec small" href="{{ $rows->previousPageUrl() }}">Neuere</a>
  @else
    <span></span>
  @endif
  @if ($rows->nextPageUrl())
    <a class="sd-btn sec small" href="{{ $rows->nextPageUrl() }}">Ältere</a>
  @endif
</div>

@if ($filter === 'erledigt' && $counts['erledigt'] > 0)
  <form method="POST" action="{{ route('errors.purge') }}" style="margin-top:1.2rem" onsubmit="return confirm('Alle erledigten Einträge endgültig löschen?')">
    @csrf
    @method('DELETE')
    <button class="sd-btn danger small" type="submit">Erledigte löschen</button>
  </form>
@endif
<p class="sd-muted" style="font-size:.88rem;margin-top:1rem">Erledigte Einträge werden nach {{ \App\Support\Fehlerprotokoll::KEEP_DAYS }} Tagen automatisch gelöscht. Nicht aufgeführt sind „Seite nicht gefunden“, abgelaufene Anmeldungen und falsche Eingaben in Formularen – das sind keine Programmfehler.</p>
@endsection
