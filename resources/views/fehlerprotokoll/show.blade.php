@extends('layouts.app')
@section('title', 'Fehler Nr. '.$row->id)
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php($fmt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone('Europe/Berlin')->format('d.m.Y H:i:s') : '–')
<div class="sd-head">
  <h1>Fehler Nr. {{ $row->id }}</h1>
  <a class="sd-btn sec small" href="{{ route('errors.index') }}">Zurück zur Liste</a>
</div>

<div class="sd-card">
  <h2 style="margin-top:0">{{ $row->summary }}</h2>
  <p style="margin:.2rem 0 1rem">
    @if ($row->status === 'offen')
      <span class="status-off">Offen</span>
    @else
      <span class="status-ok">Erledigt</span>
      <span class="sd-muted">am {{ $fmt($row->resolved_at) }}{{ $row->resolved_by ? ' von '.$row->resolved_by : '' }}</span>
    @endif
  </p>
  <dl class="sd-dl">
    <dt>Zuerst aufgetreten</dt><dd>{{ $fmt($row->first_seen_at) }}</dd>
    <dt>Zuletzt aufgetreten</dt><dd>{{ $fmt($row->last_seen_at) }}</dd>
    <dt>Wie oft</dt><dd>{{ $row->count }}×</dd>
    <dt>Wo</dt><dd style="overflow-wrap:anywhere">
      @if ($row->source === 'hintergrund')
        Nächtlicher Lauf / Hintergrund <span class="sd-muted">({{ $row->url }})</span>
      @else
        @if ($row->method === 'GET' && $row->url)
          <a href="{{ url($row->url) }}">{{ $row->url }}</a>
        @else
          {{ $row->url }} <span class="sd-muted">(beim {{ $row->method === 'POST' ? 'Speichern/Absenden' : 'Absenden' }})</span>
        @endif
      @endif
    </dd>
    <dt>Benutzer</dt><dd>{{ $row->user_label ?: '–' }}</dd>
    @if ($row->note)<dt>Notiz</dt><dd>{{ $row->note }}</dd>@endif
  </dl>
</div>

<div class="sd-card">
  <h2 style="margin-top:0">Zum Beheben weitergeben</h2>
  <p class="sd-muted">Diesen Text kopieren und an den schicken, der den Fehler beheben soll (oder in den Chat mit Claude einfügen).</p>
  <textarea id="fp-text" readonly rows="10" style="width:100%;font:13px/1.45 ui-monospace,Menlo,monospace;white-space:pre;overflow:auto">{{ $text }}</textarea>
  <div class="sd-actions" style="margin-top:.6rem">
    <button class="sd-btn small" type="button" id="fp-copy">Text kopieren</button>
    <span id="fp-copied" class="sd-muted" hidden>Kopiert.</span>
  </div>
</div>

<div class="sd-card">
  @if ($row->status === 'offen')
    <h2 style="margin-top:0">Als erledigt markieren</h2>
    <form method="POST" action="{{ route('errors.resolve', $row->id) }}">
      @csrf
      <label for="fp-note" class="sd-muted">Notiz (freiwillig), z. B. was gemacht wurde</label>
      <input type="text" id="fp-note" name="note" maxlength="1000" value="{{ $row->note }}" style="width:100%;margin:.3rem 0 .6rem">
      <button class="sd-btn" type="submit">Erledigt</button>
    </form>
    <p class="sd-muted" style="font-size:.88rem;margin-bottom:0">Tritt der Fehler danach noch einmal auf, steht er automatisch wieder unter „Offen“.</p>
  @else
    <form method="POST" action="{{ route('errors.reopen', $row->id) }}">
      @csrf
      <button class="sd-btn sec" type="submit">Wieder öffnen</button>
    </form>
  @endif
</div>

<script>
document.getElementById('fp-copy').addEventListener('click', async function () {
  var t = document.getElementById('fp-text');
  try { await navigator.clipboard.writeText(t.value); } catch (e) { t.select(); document.execCommand('copy'); }
  document.getElementById('fp-copied').hidden = false;
});
</script>
@endsection
