@extends('layouts.app')
@php
  use App\Support\Mail\MailView as MV;
  use App\Http\Controllers\InboxController as IC;
  use App\Support\Mail\MailTriage as MT;
  $right = $open || $sent || $compose;   // am Handy: Lesebereich statt Liste
  $back = route('inbox.index', array_filter(['ordner' => $folder, 'gruppe' => $group ?: null, 'q' => $q, 'seite' => $page > 1 ? $page : null]));
  // Versteckte Felder für Kennzeichnen/Löschen/Erledigt: danach zurück in dieselbe Liste
  $keep = '<input type="hidden" name="ordner" value="'.e($folder).'"><input type="hidden" name="q" value="'.e($q).'"><input type="hidden" name="gruppe" value="'.e($group).'"><input type="hidden" name="seite" value="'.$page.'"><input type="hidden" name="offen" value="'.($open?->id ?? '').'">';
  $folderName = $group !== '' ? MT::GROUPS[$group][0] : IC::FOLDERS[$folder];
  $isHere = fn ($k) => $k === $folder && $group === '';
  $title = $compose ? 'Neue E-Mail' : ($open ? $open->subject : ($sent ? $sent->subject : $folderName));
  $listUrl = fn (array $extra = []) => route('inbox.index', array_filter(['ordner' => $folder, 'gruppe' => $group ?: null, 'q' => $q, 'seite' => $page > 1 ? $page : null] + $extra, fn ($v) => $v !== null && $v !== ''));
@endphp
@section('title', $title)
@section('main_class', 'wide')
@section('content')
@include('partials.sd-flash')
{{-- Aufbau wie die E-Mail-Seite im Telemaster-Portal (Wunsch Inhaber 03.12.2026): Befehlsleiste, Ordner links, schlanke Liste,
     Lesebereich mit Symbolleiste und Nachricht als Karte. Tablet: Ordner als Leiste oben. Handy: Liste ODER E-Mail. --}}
<style>
.ml{--ol-blue:#0f6cbd;--ol-blue-h:#115ea3;--ol-bg:#fff;--ol-app:#f5f5f5;--ol-hover:#f5f5f5;--ol-sel:#ebf3fc;--ol-sel-b:#cfe4fa;--ol-line:#e0e0e0;--ol-text:#242424;--ol-muted:#616161;--ol-faint:#8a8a8a;--ol-red:#c50f1f;--ol-green:#107c10;
  font-family:"Segoe UI","Segoe UI Web (West European)",-apple-system,BlinkMacSystemFont,Roboto,"Helvetica Neue",Arial,sans-serif;color:var(--ol-text);display:flex;flex-direction:column;
  background:var(--ol-bg);border:1px solid var(--ol-line);border-radius:8px;overflow:hidden;box-shadow:0 1.6px 3.6px rgba(0,0,0,.08),0 .3px .9px rgba(0,0,0,.06)}
html[data-theme=dark] .ml{--ol-blue:#479ef5;--ol-blue-h:#62abf5;--ol-bg:#1f1f1f;--ol-app:#141414;--ol-hover:#2b2b2b;--ol-sel:#1d2d3f;--ol-sel-b:#2b4a6b;--ol-line:#333;--ol-text:#f0f0f0;--ol-muted:#adadad;--ol-faint:#858585;--ol-red:#f1707b;--ol-green:#54b054}
.ml *,.ml *::before,.ml *::after{box-sizing:border-box}
.ml a{text-decoration:none}
.ml form{margin:0}
.ml .ic{margin:0;width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}
/* Befehlsleiste */
.ol-cmd{display:flex;align-items:center;gap:8px 10px;flex-wrap:wrap;padding:8px 12px;background:var(--ol-app);border-bottom:1px solid var(--ol-line)}
.ol-title{font-size:16px;font-weight:600;margin-right:6px;display:flex;flex-direction:column;line-height:1.2}
.ol-title small{font-size:11px;font-weight:400;color:var(--ol-muted)}
.ol-new{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border-radius:4px;background:var(--ol-blue);color:#fff!important;font-size:14px;font-weight:600}
.ol-new:hover{background:var(--ol-blue-h)}
.ol-search{flex:1;min-width:200px;max-width:560px;position:relative;margin:0 auto!important;display:block}
.ol-search input[type=search]{width:100%;height:34px;border:1px solid transparent!important;border-radius:4px!important;padding:0 12px 0 34px!important;background:var(--ol-bg)!important;color:inherit;font-size:14px;box-shadow:inset 0 -1px 0 var(--ol-line)!important;margin:0}
.ol-search input[type=search]:focus{outline:none;border-color:var(--ol-line)!important;box-shadow:inset 0 -2px 0 var(--ol-blue)!important}
.ol-search .ic{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--ol-blue)}
.ol-search a{position:absolute;right:8px;top:50%;transform:translateY(-50%);color:var(--ol-muted);display:inline-flex}
.ol-cbtn{display:inline-flex;align-items:center;gap:6px;height:32px;border:0;background:transparent;color:var(--ol-text)!important;border-radius:4px;padding:0 10px;font:inherit;font-size:13px;cursor:pointer;white-space:nowrap}
.ol-cbtn:hover{background:var(--ol-hover)}
.ol-cbtn .ic{color:var(--ol-blue)}
.ol-cbtn.rot .ic{color:var(--ol-red)}
.ol-cbtn:disabled{opacity:.55;cursor:default}
/* Drei Bereiche */
.ol-shell{display:grid;grid-template-columns:210px minmax(300px,380px) minmax(0,1fr);height:calc(100dvh - 190px);min-height:520px}
.ol-nav{border-right:1px solid var(--ol-line);background:var(--ol-app);padding:8px 6px;display:flex;flex-direction:column;gap:1px;overflow-y:auto}
.ol-navh{font-size:12px;font-weight:600;color:var(--ol-muted);padding:12px 10px 4px}
.ol-f{display:flex;align-items:center;gap:10px;width:100%;border:0;background:transparent;color:var(--ol-text)!important;border-radius:4px;padding:7px 10px;font:inherit;font-size:14px;cursor:pointer;text-align:left;position:relative}
.ol-f:hover{background:var(--ol-hover)}
.ol-f.on{background:var(--ol-sel);font-weight:600}
.ol-f.on::before{content:"";position:absolute;left:0;top:7px;bottom:7px;width:3px;border-radius:2px;background:var(--ol-blue)}
.ol-f .ic{color:var(--ol-blue)}
.ol-f .t{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ol-f .n{font-size:12px;font-weight:600;color:var(--ol-blue)}
.ol-f.klein{font-size:13px;color:var(--ol-muted)!important}
.ol-navfuss{margin-top:auto;padding-top:10px}
.ol-stand{font-size:11.5px;color:var(--ol-muted);padding:2px 10px}
.ml-dot{width:9px;height:9px;border-radius:50%;flex:none;display:inline-block}
/* Liste */
.ml-list{border-right:1px solid var(--ol-line);overflow-y:auto;background:var(--ol-bg);min-height:0}
.ol-lh{display:flex;align-items:baseline;gap:8px;padding:12px 14px 6px}
.ol-lh b{font-size:18px;font-weight:600}
.ol-lh span{font-size:12px;color:var(--ol-muted)}
.ml-row{position:relative}
.ml-item{display:flex;align-items:flex-start;gap:10px;width:100%;text-align:left;border-bottom:1px solid var(--ol-line);background:transparent;padding:9px 12px 9px 14px;cursor:pointer;color:var(--ol-text)!important;position:relative}
.ml-item:hover{background:var(--ol-hover)}
.ml-item.on{background:var(--ol-sel-b)}
.ml-item.unread::before{content:"";position:absolute;left:0;top:0;bottom:0;width:3px;background:var(--ol-blue)}
.ml .pf-avatar{width:32px;height:32px;border-radius:50%;flex:none;display:grid;place-items:center;font-size:12px;font-weight:600;color:#fff;background:var(--av,#0f6cbd)}
.ml .pf-avatar.gross{width:40px;height:40px;font-size:14px}
.ml-ib{flex:1;min-width:0;display:block}
.ml-row1{display:flex;align-items:baseline;gap:8px}
.ml-from{flex:1;min-width:0;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ml-time{font-size:12px;color:var(--ol-muted);flex:none;font-variant-numeric:tabular-nums}
.ml-subj{display:block;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.ml-prev{display:block;font-size:13px;color:var(--ol-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.ml-item.unread .ml-from{font-weight:600}
.ml-item.unread .ml-subj{font-weight:600;color:var(--ol-blue)}
.ml-item.unread .ml-time{color:var(--ol-blue);font-weight:600}
.ml-meta{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
.ml-chip{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;border-radius:3px;padding:1px 6px;background:var(--ol-app);color:var(--ol-muted)!important;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ml-chip.done{background:#f1faf1;color:var(--ol-green)!important}
.ml-chip.err{background:#fdf3f4;color:var(--ol-red)!important}
a.ml-chip{color:var(--ol-blue)!important}
html[data-theme=dark] .ml-chip.done{background:#0f2a1a}
html[data-theme=dark] .ml-chip.err{background:#3b1217}
.ml-mtag{font-size:11px;font-weight:600;border-radius:3px;padding:1px 6px;background:var(--ol-sel);color:var(--ol-blue);margin-right:4px}
/* Kennzeichnen und Löschen beim Darüberfahren, Gekennzeichnete gelb */
.ml-acts{position:absolute;right:56px;top:7px;display:flex;gap:0}
.ml-flag{border:0;background:transparent;padding:3px;border-radius:4px;cursor:pointer;color:var(--ol-muted);opacity:0;display:inline-flex}
.ml-flag .ic{width:14px;height:14px}
.ml-row:hover .ml-flag,.ml-flag:focus-visible,.ml-flag.is{opacity:1}
.ml-flag:hover{background:var(--ol-hover)}
.ml-flag.is{color:#c4314b}.ml-flag.is .ic{fill:#c4314b}
.ml-del:hover{color:#c4314b}
@media (hover:none){.ml-flag{opacity:.45}}
.ml-row.flagged .ml-item:not(.on){background:#fff9e5}
.ml-row.flagged .ml-item:not(.on):hover{background:#fff4ce}
html[data-theme=dark] .ml-row.flagged .ml-item:not(.on){background:#3a3320}
.ml-more{display:flex;justify-content:space-between;align-items:center;padding:12px 14px;font-size:13px;color:var(--ol-muted)}
.ml-more a{color:var(--ol-blue)!important;font-weight:600}
.ml-empty{padding:48px 20px;text-align:center;color:var(--ol-muted);font-size:14px}
.ml-empty .big{font-size:40px;margin-bottom:8px;opacity:.8}
.ml-alert{border-bottom:1px solid #fde7e9;background:#fdf3f4;color:var(--ol-red);padding:8px 14px;font-size:13px}
html[data-theme=dark] .ml-alert{background:#2a1214;border-color:#5b1d25}
/* Lesebereich */
.ml-read{min-width:0;background:var(--ol-bg);overflow-y:auto;min-height:0;display:flex;flex-direction:column}
.ml-bar{position:sticky;top:0;z-index:3;display:flex;flex-wrap:wrap;gap:2px 4px;align-items:center;padding:6px 10px;border-bottom:1px solid var(--ol-line);background:var(--ol-bg)}
.ml-bar .sp{flex:1}
.ml-bar .ol-sep{width:1px;height:20px;background:var(--ol-line);margin:0 4px}
.ml-select{height:32px;border:1px solid var(--ol-line)!important;border-radius:4px!important;padding:0 8px!important;font-size:13px;background:var(--ol-bg)!important;color:var(--ol-text);max-width:200px;margin:0!important;width:auto}
.ml-done{display:inline-flex;align-items:center;gap:6px;height:32px;border-radius:4px;padding:0 12px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;border:1px solid var(--ol-green);color:var(--ol-green);background:transparent}
.ml-done:hover{background:#f1faf1}
.ml-done.is{background:var(--ol-green);color:#fff}
.ml-rhead{padding:18px 22px 10px}
.ml-back{display:none;color:var(--ol-blue)!important;font-weight:600;font-size:14px;padding:0 0 10px}
.ml-rsubj{font-size:20px;font-weight:600;line-height:1.3;overflow-wrap:anywhere;margin:0}
.ml-rmeta{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;align-items:center}
.ml-rmeta .ml-chip{font-size:12px;padding:2px 8px}
.ml-msg{margin:0 16px 12px;border:1px solid var(--ol-line);border-radius:6px;background:var(--ol-bg);box-shadow:0 .3px .9px rgba(0,0,0,.05)}
.ml-mhead{display:flex;gap:12px;align-items:flex-start;padding:12px 16px}
.ml-mwho{flex:1;min-width:0}
.ml-mwho b{font-size:14px;font-weight:600}
.ml-mwho .em{font-size:13px;color:var(--ol-muted);margin-left:4px}
.ml-mwho small{display:block;font-size:12px;color:var(--ol-muted);overflow-wrap:anywhere;margin-top:2px}
.ml-body{padding:4px 20px 18px 68px}
.ml-files{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px;padding-bottom:12px;border-bottom:1px solid var(--ol-line)}
.ml-files:empty{display:none}
.ml-file{display:inline-flex;align-items:center;gap:10px;border:1px solid var(--ol-line);border-radius:4px;padding:6px 12px 6px 6px;font-size:13px;color:var(--ol-text)!important;background:var(--ol-bg);max-width:100%;width:240px}
.ml-file:hover{border-color:#0f6cbd;background:var(--ol-hover)}
.ml-fic{flex:none;width:34px;height:34px;border-radius:3px;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;background:#0f6cbd;color:#fff;letter-spacing:.02em}
.ml-fname{display:flex;flex-direction:column;min-width:0}
.ml-fname span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
.ml-fname small{color:var(--ol-muted)}
.ml-hint{background:var(--ol-app);border-radius:4px;padding:8px 12px;font-size:13px;margin-bottom:10px}
.ml-hint a{color:var(--ol-blue)!important;text-decoration:underline}
.ml-hint.err{background:#fdf3f4;color:var(--ol-red)}
.ml-frame{width:100%;border:0;min-height:200px;height:420px;background:#fff;display:block;border-radius:4px}
.ml-text{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.55;font-size:14.5px}
.ml-text blockquote{margin:6px 0 6px 2px;padding-left:12px;border-left:2px solid var(--ol-line);color:var(--ol-muted);white-space:pre-wrap}
.ml-text hr,.pf-trenner{border:0;border-top:1px solid var(--ol-line);margin:10px 0 4px}
/* Schreiben */
.ml-send{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 14px;border-radius:4px;border:0;background:var(--ol-blue);color:#fff;font:inherit;font-size:13.5px;font-weight:600;cursor:pointer;margin-right:4px}
.ml-send .ic{color:#fff}
.ml-send:hover{background:var(--ol-blue-h)}
.ml-send:disabled{opacity:.6;cursor:default}
.pf-datei{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden}
.pf-schreibform{flex:1;display:flex;flex-direction:column;min-height:0;margin:0}
.pf-feld{display:flex;align-items:center;gap:10px;border-bottom:1px solid var(--ol-line);padding:0 16px;position:relative}
.pf-feld label{width:30px;color:var(--ol-muted);font-size:14px;margin:0;font-weight:400}
.pf-feld input{flex:1;min-width:0;border:0!important;background:transparent!important;padding:11px 0!important;color:var(--ol-text);font-size:14.5px;outline:none;box-shadow:none!important;border-radius:0!important;margin:0}
.pf-feld-betreff input{font-size:15.5px;font-weight:600}
.pf-feld-haken{padding:9px 16px;font-size:13.5px;gap:8px}
.pf-feld-haken input{flex:none;width:auto}
.pf-texteingabe{flex:1;min-height:340px;border:0!important;background:transparent!important;padding:14px 16px!important;font:inherit;font-size:14.5px;line-height:1.55;color:var(--ol-text);resize:vertical;outline:none;box-shadow:none!important;border-radius:0!important;margin:0}
.pf-anhaenge{display:flex;flex-wrap:wrap;gap:8px;padding:8px 16px 0}
.pf-anhaenge:empty{display:none}
.pf-anhang{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border:1px solid var(--ol-line);border-radius:4px;font-size:13px}
.pf-absenderzeile{padding:8px 16px;border-top:1px solid var(--ol-line);font-size:12px;color:var(--ol-muted)}
/* Empfänger-Vorschläge wie Outlook */
.pf-vorschlaege{position:absolute;left:52px;right:16px;top:100%;z-index:20;background:var(--ol-bg);border:1px solid var(--ol-line);border-radius:8px;box-shadow:0 10px 30px rgba(0,0,0,.16);padding:4px;max-height:340px;overflow:auto}
.pf-vs{display:flex;align-items:center;gap:10px;padding:7px 9px;border-radius:6px;cursor:pointer}
.pf-vs.aktiv,.pf-vs:hover{background:var(--ol-hover)}
.pf-vs .pf-avatar{width:32px;height:32px;font-size:12.5px;border-radius:50%;display:grid;place-items:center;color:#fff;background:var(--av,#0f6cbd);flex:none}
.pf-vs-text{display:flex;flex-direction:column;min-width:0}
.pf-vs-text b,.pf-vs-text small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pf-vs-text b{font-weight:600;font-size:14px;color:var(--ol-text)}
.pf-vs-text small{font-size:12.5px;color:var(--ol-muted)}
.pf-vs mark{background:none;color:inherit;text-decoration:underline}
/* Tablet: Ordner als Leiste oben */
@media (max-width:1279px){
  .ol-shell{grid-template-columns:minmax(300px,380px) minmax(0,1fr);grid-template-rows:auto minmax(0,1fr);height:calc(100dvh - 160px)}
  .ol-nav{grid-column:1/-1;flex-direction:row;flex-wrap:wrap;gap:4px;border-right:0;border-bottom:1px solid var(--ol-line);padding:6px 8px;overflow:visible}
  .ol-navh,.ol-navfuss{display:none}
  .ol-f{width:auto;padding:6px 10px}
  .ol-f.on::before{left:8px;right:8px;top:auto;bottom:0;width:auto;height:2px}
}
/* Handy: Liste ODER E-Mail */
@media (max-width:900px){
  .ml{border-radius:0;border-left:0;border-right:0;margin:-1rem -1.25rem 0}
  .ol-shell{grid-template-columns:1fr;grid-template-rows:auto;height:auto;min-height:0}
  .ol-nav{flex-wrap:nowrap;overflow-x:auto}
  .ol-f{flex:none}
  .ml-list,.ml-read{overflow:visible;border-right:0}
  .ml.has-open .ml-list,.ml.has-open .ol-nav,.ml.has-open .ol-cmd{display:none}
  .ml:not(.has-open) .ml-read{display:none}
  .ml-back{display:inline-block}
  .ml-msg{margin:0 8px 10px}
  .ml-body{padding:0 12px 14px}
  .ml-rsubj{font-size:18px}
  .ml-rhead{padding:14px 14px 8px}
  .ol-search{order:5;flex-basis:100%;max-width:none}
  .ml-bar .ol-cbtn span,.ml-bar .ml-done span{display:none}
}
</style>

<div class="ml{{ $right ? ' has-open' : '' }}">
  {{-- Befehlsleiste --}}
  <div class="ol-cmd">
    <div class="ol-title">E-Mails @if ($receive && $lastFetch)<small>abgerufen {{ \Illuminate\Support\Carbon::parse($lastFetch)->locale('de')->diffForHumans() }} · {{ $account }}</small>@elseif ($account)<small>{{ $account }}</small>@endif</div>
    <a class="ol-new" href="{{ route('inbox.index', ['schreiben' => 1]) }}">{!! MV::icon('pen') !!}Neue E-Mail</a>
    <form class="ol-search" method="GET" action="{{ route('inbox.index') }}" role="search">
      <input type="hidden" name="ordner" value="{{ $folder }}">
      @if ($group !== '')<input type="hidden" name="gruppe" value="{{ $group }}">@endif
      {!! MV::icon('search') !!}<input name="q" type="search" value="{{ $q }}" placeholder="In „{{ $folderName }}“ suchen (Betreff, Name, Adresse, Text)" aria-label="E-Mails suchen">
      @if ($q !== '')<a href="{{ route('inbox.index', array_filter(['ordner' => $folder, 'gruppe' => $group ?: null])) }}" title="Suche aufheben" aria-label="Suche aufheben">{!! MV::icon('x') !!}</a>@endif
    </form>
    @if ($receive)
      <form method="POST" action="{{ route('inbox.fetch') }}">@csrf<button class="ol-cbtn" type="submit" title="Neue E-Mails abrufen">{!! MV::icon('refresh') !!}<span>Abrufen</span></button></form>
    @endif
  </div>
  @if ($receive && $lastError)
    <div class="ml-alert">⚠ Beim letzten Abruf gab es einen Fehler: {{ $lastError }}@if (auth()->user()->isAdmin()) · <a href="{{ route('mail.settings') }}" style="color:inherit;text-decoration:underline">E-Mail einrichten</a>@endif</div>
  @endif

  <div class="ol-shell">
    {{-- Ordner --}}
    <nav class="ol-nav" aria-label="Ordner">
      <div class="ol-navh">Ordner</div>
      @foreach (IC::FOLDERS as $k => $n)
        <a class="ol-f{{ $isHere($k) ? ' on' : '' }}" href="{{ route('inbox.index', ['ordner' => $k]) }}" @if ($isHere($k)) aria-current="page" @endif>{!! MV::icon(IC::FOLDER_ICONS[$k]) !!}<span class="t">{{ $n }}</span>@if ($k === 'eingang' && $unread)<span class="n">{{ $unread }}</span>@elseif ($k === 'markiert' && ($counts['markiert'] ?? 0))<span class="n">{{ $counts['markiert'] }}</span>@endif</a>
      @endforeach
      {{-- Sortiert ohne KI (MailTriage): nur Filter, nichts wird verschoben --}}
      <div class="ol-navh">Sortiert</div>
      @foreach (MT::GROUPS as $k => [$n, $c])
        <a class="ol-f{{ $group === $k ? ' on' : '' }}" href="{{ route('inbox.index', ['ordner' => 'eingang', 'gruppe' => $k]) }}" @if ($group === $k) aria-current="page" @endif><span class="ml-dot" style="background:{{ $c }}"></span><span class="t">{{ $n }}</span>@if ($counts[$k] ?? 0)<span class="n">{{ $counts[$k] }}</span>@endif</a>
      @endforeach
      <div class="ol-navfuss">
        @if (auth()->user()->isAdmin())<a class="ol-f klein" href="{{ route('mail.settings') }}">{!! MV::icon('gear') !!}<span class="t">Postfach und Signatur</span></a>@endif
        @if ($receive)<div class="ol-stand">Abruf automatisch alle 5 Min.</div>@endif
      </div>
    </nav>

    {{-- Liste --}}
    <section class="ml-list" aria-label="{{ $folderName }}">
      <div class="ol-lh"><b>{{ $q !== '' ? 'Suchergebnisse' : $folderName }}</b><span>{{ number_format($total ?? 0, 0, ',', '.') }}</span></div>
      @if (! $receive && $folder !== 'gesendet')
        <div class="ml-empty"><div class="big">📭</div>Der E-Mail-Empfang ist noch nicht eingerichtet.@if (auth()->user()->isAdmin())<div style="margin-top:10px"><a href="{{ route('mail.settings') }}" style="color:var(--ol-blue);font-weight:600">Jetzt einrichten →</a></div>@else Bitte den Administrator fragen.@endif</div>
      @elseif ($list->isEmpty())
        <div class="ml-empty"><div class="big">{{ $q !== '' ? '🔎' : ($folder === 'papierkorb' ? '🗑️' : ($folder === 'archiv' ? '🗂️' : '🎉')) }}</div>{{ $q !== '' ? 'Nichts gefunden.' : match ($folder) { 'markiert' => 'Keine gekennzeichneten E-Mails.', 'archiv' => 'Noch nichts erledigt.', 'papierkorb' => 'Keine gelöschten E-Mails.', 'gesendet' => 'Noch nichts gesendet.', default => 'Alles erledigt – keine E-Mails.' } }}</div>
      @endif
      @foreach ($list as $m)
        @if ($folder === 'gesendet')
          @php($first = \App\Support\Mail\Imap\MimeParser::firstAddress(explode(' · Cc:', (string) $m->recipients)[0]))
          @php($active = $sent && $sent->id === $m->id)
          <div class="ml-row">
            <a class="ml-item{{ $active ? ' on' : '' }}" href="{{ $listUrl(['id' => $m->id]) }}" @if ($active) aria-current="true" @endif>
              {!! MV::avatar('', $first[0] ?: '?') !!}
              <span class="ml-ib">
                <span class="ml-row1"><span class="ml-from"><span class="ml-mtag">gesendet</span>An: {{ $m->recipients ?: '–' }}</span><span class="ml-time">{{ MV::shortTime($m->created_at) }}</span></span>
                <span class="ml-subj">{{ $m->subject ?: '(ohne Betreff)' }}</span>
                <span class="ml-prev">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $m->body), 140) }}</span>
                @if ($m->status !== 'gesendet' || ($m->kind !== 'frei' && $m->kind !== 'antwort') || $m->attachments)
                  <span class="ml-meta">@if ($m->status !== 'gesendet')<span class="ml-chip err">Fehler</span>@elseif ($m->kind !== 'frei' && $m->kind !== 'antwort')<span class="ml-chip">{{ $m->kindLabel() }}</span>@endif @if ($m->attachments)<span class="ml-chip">📎</span>@endif</span>
                @endif
              </span>
            </a>
          </div>
        @else
          @php($files = array_values(array_filter($m->attachments ?? [], fn ($a) => empty($a['inline']))))
          @php($active = $open && $open->id === $m->id)
          @php($tg = ! $m->replied_at && ! $m->archived && ! $m->trashed_at ? (MT::GROUPS[$m->triage ?? 'woche'] ?? null) : null)
          <div class="ml-row{{ $m->flagged_at ? ' flagged' : '' }}">
            <a class="ml-item{{ $m->read_at ? '' : ' unread' }}{{ $active ? ' on' : '' }}" href="{{ $listUrl(['id' => $m->id]) }}" @if ($active) aria-current="true" @endif>
              {!! MV::avatar((string) $m->from_name, $m->from_address) !!}
              <span class="ml-ib">
                <span class="ml-row1"><span class="ml-from">{{ $m->senderLabel() }}</span><span class="ml-time">{{ MV::shortTime($m->received_at ?? $m->created_at) }}</span></span>
                <span class="ml-subj">{{ $m->subject ?: '(ohne Betreff)' }}</span>
                <span class="ml-prev">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $m->body), 140) }}</span>
                @if (($tg && ($m->triage ?? 'woche') !== 'woche' && $group === '') || $m->tenant_id || $m->owner_id || $m->vendor_id || $m->applicant_id || $m->replied_at || $files || ($m->archived && $folder === 'alle'))
                  <span class="ml-meta">
                    @if ($tg && ($m->triage ?? 'woche') !== 'woche' && $group === '')<span class="ml-chip" style="color:{{ $tg[1] }}!important;font-weight:700">● {{ $tg[0] }}</span>@endif
                    @if ($m->tenant_id)<span class="ml-chip">👤 Mieter</span>@elseif ($m->owner_id)<span class="ml-chip">👤 Eigentümer</span>@elseif ($m->vendor_id)<span class="ml-chip">🔧 Lieferant</span>@elseif ($m->applicant_id)<span class="ml-chip">👤 Interessent</span>@endif
                    @if ($m->replied_at)<span class="ml-chip">↩ beantwortet</span>@endif
                    @if ($files)<span class="ml-chip">📎</span>@endif
                    @if ($m->archived && $folder === 'alle')<span class="ml-chip done">✓ erledigt</span>@endif
                  </span>
                @endif
              </span>
            </a>
            <div class="ml-acts">
              <form method="POST" action="{{ route('inbox.trash', $m->id) }}">@csrf{!! $keep !!}<button class="ml-flag ml-del" type="submit" title="{{ $m->trashed_at ? 'Wiederherstellen' : 'Löschen' }}" aria-label="{{ $m->trashed_at ? 'Wiederherstellen' : 'Löschen' }}">{!! MV::icon($m->trashed_at ? 'undo' : 'trash') !!}</button></form>
              <form method="POST" action="{{ route('inbox.flag', $m->id) }}">@csrf{!! $keep !!}<button class="ml-flag{{ $m->flagged_at ? ' is' : '' }}" type="submit" title="{{ $m->flagged_at ? 'Kennzeichnung entfernen' : 'Kennzeichnen' }}" aria-label="{{ $m->flagged_at ? 'Kennzeichnung entfernen' : 'Kennzeichnen' }}">{!! MV::icon('flag') !!}</button></form>
            </div>
          </div>
        @endif
      @endforeach
      @if ($pages > 1)
        <div class="ml-more">
          @if ($page > 1)<a href="{{ route('inbox.index', array_filter(['ordner' => $folder, 'gruppe' => $group ?: null, 'q' => $q, 'seite' => $page - 1])) }}">‹ Neuer</a>@else<span></span>@endif
          <span>Seite {{ $page }} von {{ $pages }}</span>
          @if ($page < $pages)<a href="{{ route('inbox.index', array_filter(['ordner' => $folder, 'gruppe' => $group ?: null, 'q' => $q, 'seite' => $page + 1])) }}">Älter ›</a>@else<span></span>@endif
        </div>
      @endif
    </section>

    {{-- Lesebereich --}}
    <section class="ml-read" aria-label="Lesebereich">
    @if ($compose)
      @php($c = $compose)
      @php($isReply = in_array($c['mode'], ['antworten', 'allen'], true))
      @php($cancel = $c['ref'] ? route('inbox.index', ['ordner' => $c['ref']->folderKey(), 'id' => $c['ref']->id]) : $back)
      <form class="pf-schreibform" method="POST" action="{{ $isReply ? route('inbox.reply', $c['ref']->id) : route('mail.write.send') }}" enctype="multipart/form-data">
        @csrf
        @if ($c['mode'] === 'weiter')<input type="hidden" name="weiter" value="{{ $c['ref']->id }}">@endif
        <div class="ml-bar">
          <button class="ml-send pf-senden" type="submit" @disabled(! $send)>{!! MV::icon('send') !!}<span>Senden</span></button>
          <label class="ol-cbtn">{!! MV::icon('clip') !!}<span>Datei anfügen</span><input class="pf-datei" name="dateien[]" type="file" multiple data-dateien="pf-dateiliste"></label>
          @if ($isReply)<button class="ol-cbtn" type="button" id="pf-ki-antwort" data-url="{{ route('ai.reply', $c['ref']->id) }}" title="Antwort von der KI entwerfen lassen – vorher optional Stichpunkte ins Textfeld schreiben">✨ <span>KI-Antwort</span></button>@endif
          @if (auth()->user()->isAdmin())<a class="ol-cbtn" href="{{ route('mail.settings') }}#f-mail_signature">{!! MV::icon('sign') !!}<span>Signatur</span></a>@endif
          <span class="sp"></span>
          <a class="ol-cbtn rot" href="{{ $cancel }}" data-verwerfen>{!! MV::icon('trash') !!}<span>Verwerfen</span></a>
        </div>
        @unless ($send)<div class="ml-alert">Der E-Mail-Versand ist noch nicht eingerichtet.@if (auth()->user()->isAdmin()) <a href="{{ route('mail.settings') }}" style="color:inherit;text-decoration:underline">Jetzt einrichten</a>@endif</div>@endunless
        <div class="pf-feld"><label for="pf-an">An</label><input id="pf-an" name="to" type="text" inputmode="email" autocomplete="off" data-empfaenger required value="{{ old('to', $c['to']) }}" @if (old('to', $c['to']) === '') autofocus @endif></div>
        <div class="pf-feld"><label for="pf-cc">Cc</label><input id="pf-cc" name="cc" type="text" inputmode="email" autocomplete="off" data-empfaenger value="{{ old('cc', $c['cc']) }}"></div>
        <div class="pf-feld pf-feld-betreff"><input name="subject" type="text" required maxlength="200" value="{{ old('subject', $c['subject']) }}" placeholder="Betreff hinzufügen" aria-label="Betreff"></div>
        @if ($c['mode'] === 'weiter' && collect($c['ref']->attachments ?? [])->where('inline', '!=', true)->isNotEmpty())
          <label class="pf-feld pf-feld-haken"><input type="checkbox" name="mit_anhaengen" value="1" @checked(old('mit_anhaengen', '1') === '1')> Anhänge mitschicken ({{ collect($c['ref']->attachments)->where('inline', '!=', true)->pluck('name')->implode(', ') }})</label>
        @endif
        <div id="pf-dateiliste" class="pf-anhaenge"></div>
        <script type="application/json" id="pf-kontakte">@json($contacts ?? [])</script>
        @if ($isReply)<div id="pf-ki-hinweis" class="pf-absenderzeile" style="border-top:0;font-weight:600" hidden></div>@endif
        <textarea name="body" class="pf-texteingabe" aria-label="Nachricht" required @if (old('to', $c['to']) !== '') autofocus @endif>{{ old('body', $c['body']) }}</textarea>
        <div class="pf-absenderzeile">Von: {{ $fromName }} &lt;{{ $account }}&gt; · Eine Kopie geht an die Kopie-Adresse aus „E-Mail einrichten“.</div>
      </form>
    @elseif ($open)
      @php($files = array_values(array_filter(array_map(fn ($a, $i) => $a + ['i' => $i], $open->attachments ?? [], array_keys($open->attachments ?? [])), fn ($a) => empty($a['inline']))))
      @php($hasHtml = (string) $open->body_html !== '')
      @php($here = ['ordner' => $folder, 'id' => $open->id])
      <div class="ml-bar">
        <a class="ol-cbtn" href="{{ route('inbox.index', ['schreiben' => 1, 'wie' => 'antworten'] + $here) }}">{!! MV::icon('reply') !!}<span>Antworten</span></a>
        <a class="ol-cbtn" href="{{ route('inbox.index', ['schreiben' => 1, 'wie' => 'allen'] + $here) }}">{!! MV::icon('replyall') !!}<span>Allen antworten</span></a>
        <a class="ol-cbtn" href="{{ route('inbox.index', ['schreiben' => 1, 'wie' => 'weiter'] + $here) }}">{!! MV::icon('forward') !!}<span>Weiterleiten</span></a>
        <span class="ol-sep"></span>
        @if ($open->trashed_at)
          <form method="POST" action="{{ route('inbox.trash', $open->id) }}">@csrf{!! $keep !!}<button class="ol-cbtn" type="submit" title="Wiederherstellen">{!! MV::icon('undo') !!}<span>Wiederherstellen</span></button></form>
          <form method="POST" action="{{ route('inbox.destroy', $open->id) }}" onsubmit="return confirm('Diese E-Mail endgültig löschen? Das lässt sich nicht rückgängig machen.')">@csrf @method('DELETE')<button class="ol-cbtn rot" type="submit" title="Endgültig löschen">{!! MV::icon('trash') !!}<span>Endgültig löschen</span></button></form>
        @else
          <form method="POST" action="{{ route('inbox.trash', $open->id) }}">@csrf{!! $keep !!}<button class="ol-cbtn rot" type="submit" title="Löschen">{!! MV::icon('trash') !!}<span>Löschen</span></button></form>
        @endif
        <form method="POST" action="{{ route('inbox.unread', $open->id) }}">@csrf<button class="ol-cbtn" type="submit" title="Als ungelesen markieren">{!! MV::icon('mail') !!}<span>Ungelesen</span></button></form>
        <span class="sp"></span>
        @unless ($open->trashed_at || $open->archived)
          <form method="POST" action="{{ route('inbox.triage', $open->id) }}">@csrf{!! $keep !!}
            @php($og = $open->replied_at ? 'wartet' : ($open->triage ?: 'woche'))
            <select class="ml-select" name="gruppe" onchange="this.form.submit()" title="Gruppe ändern (bleibt dann so)" aria-label="Gruppe">
              @foreach (MT::GROUPS as $k => [$n])
                @if ($k !== 'wartet' || $og === 'wartet')<option value="{{ $k }}" @selected($k === $og) @disabled($k === 'wartet')>● {{ $n }}</option>@endif
              @endforeach
            </select>
          </form>
        @endunless
        <form method="POST" action="{{ route('inbox.archive', $open->id) }}">@csrf{!! $keep !!}<button class="ml-done{{ $open->archived ? ' is' : '' }}" type="submit" title="{{ $open->archived ? 'Wieder offen (zurück in den Posteingang)' : 'Als erledigt ablegen' }}">✓ <span>Erledigt</span></button></form>
      </div>
      <div class="ml-rhead">
        <a class="ml-back" href="{{ $back }}">‹ Zurück zur Liste</a>
        <h2 class="ml-rsubj">{{ $open->subject ?: '(ohne Betreff)' }}</h2>
        <div class="ml-rmeta">
          @if ($open->archived)<span class="ml-chip done">✓ erledigt</span>@endif
          @if ($open->trashed_at)<span class="ml-chip err">🗑 gelöscht am {{ $open->trashed_at->timezone('Europe/Berlin')->format('d.m.Y') }}</span>@endif
          @if ($open->flagged_at)<span class="ml-chip" style="color:#c4314b!important">🚩 gekennzeichnet</span>@endif
          @if ($open->tenant && \Illuminate\Support\Facades\Route::has('tenants.show'))<a class="ml-chip" href="{{ route('tenants.show', $open->tenant_id) }}">👤 Mieter: {{ $open->tenant->display_name }}</a>@endif
          @if ($open->owner && \Illuminate\Support\Facades\Route::has('owners.show'))<a class="ml-chip" href="{{ route('owners.show', $open->owner_id) }}">👤 Eigentümer: {{ $open->owner->name }}</a>@endif
          @if ($open->vendor && \Illuminate\Support\Facades\Route::has('vendors.show'))<a class="ml-chip" href="{{ route('vendors.show', $open->vendor_id) }}">🔧 Lieferant: {{ $open->vendor->name }}</a>@endif
          @if ($open->applicant && \Illuminate\Support\Facades\Route::has('applicants.show'))<a class="ml-chip" href="{{ route('applicants.show', $open->applicant_id) }}">👤 Interessent</a>@endif
          @if ($open->replied_at)<span class="ml-chip">↩ beantwortet am {{ $open->replied_at->timezone('Europe/Berlin')->format('d.m.Y H:i') }}</span>@endif
        </div>
      </div>
      <div class="ml-msg">
        <div class="ml-mhead">
          {!! MV::avatar((string) $open->from_name, $open->from_address, 'gross') !!}
          <span class="ml-mwho">
            <b>{{ $open->from_name ?: $open->from_address }}</b>@if ($open->from_name)<span class="em">&lt;{{ $open->from_address }}&gt;</span>@endif
            <small>An: {{ $open->to_addresses ?: '–' }}</small>
            @if ($open->cc)<small>Cc: {{ $open->cc }}</small>@endif
            @if ($open->reply_to)<small>Antwort an: {{ $open->reply_to }}</small>@endif
          </span>
          <span class="ml-time">{{ MV::longTime($open->received_at) }}</span>
        </div>
        <div class="ml-body">
          @if ($files)
            <div class="ml-files">
              @foreach ($files as $a)
                <a class="ml-file" href="{{ route('inbox.attachment', [$open->id, $a['i']]) }}" target="_blank" rel="noopener" title="{{ $a['name'] }}"><span class="ml-fic">{{ mb_strtoupper(\Illuminate\Support\Str::limit(pathinfo((string) $a['name'], PATHINFO_EXTENSION) ?: '📎', 4, '')) }}</span><span class="ml-fname"><span>{{ $a['name'] }}</span><small>{{ MV::size((int) ($a['size'] ?? 0)) }}</small></span></a>
              @endforeach
            </div>
          @endif
          @if ($hasHtml && MV::hasExternalImages((string) $open->body_html) && ! $images)
            <div class="ml-hint">Bilder aus dem Internet wurden zum Schutz der Privatsphäre nicht geladen. <a href="{{ route('inbox.index', $here + ['bilder' => 1]) }}">Bilder anzeigen</a></div>
          @endif
          @if ($hasHtml)
            <iframe class="ml-frame" title="Inhalt der E-Mail" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" data-mail-html src="{{ route('inbox.html', ['id' => $open->id] + ($images ? ['bilder' => 1] : [])) }}"></iframe>
          @else
            <div class="ml-text">{!! trim((string) $open->body) !== '' ? MV::textHtml((string) $open->body) : '<span style="color:var(--ol-muted)">(kein Text)</span>' !!}</div>
          @endif
        </div>
      </div>
    @elseif ($sent)
      @php($firstTo = \App\Support\Mail\Imap\MimeParser::firstAddress(explode(' · Cc:', (string) $sent->recipients)[0])[0])
      <div class="ml-bar">
        @if ($firstTo !== '')<a class="ol-cbtn" href="{{ route('inbox.index', ['schreiben' => 1, 'an' => $firstTo]) }}">{!! MV::icon('pen') !!}<span>Neue E-Mail an Empfänger</span></a>@endif
        <span class="sp"></span>
      </div>
      <div class="ml-rhead">
        <a class="ml-back" href="{{ $back }}">‹ Zurück zur Liste</a>
        <h2 class="ml-rsubj">{{ $sent->subject ?: '(ohne Betreff)' }}</h2>
        <div class="ml-rmeta">
          <span class="ml-chip">{{ $sent->kindLabel() }}</span>
          @if ($sent->tenant && \Illuminate\Support\Facades\Route::has('tenants.show'))<a class="ml-chip" href="{{ route('tenants.show', $sent->tenant_id) }}">👤 Mieter: {{ $sent->tenant->display_name }}</a>@endif
          @if ($sent->status !== 'gesendet')<span class="ml-chip err">Nicht gesendet</span>@endif
        </div>
      </div>
      <div class="ml-msg">
        <div class="ml-mhead">
          {!! MV::avatar($fromName, (string) $account, 'gross') !!}
          <span class="ml-mwho">
            <b>{{ $fromName }}</b><span class="em">&lt;{{ $account }}&gt;</span><span class="ml-mtag" style="margin-left:6px">gesendet</span>
            <small>An: {{ $sent->recipients ?: '–' }}</small>
            @if ($sent->user)<small>gesendet von {{ $sent->user->name }}</small>@endif
          </span>
          <span class="ml-time">{{ MV::longTime($sent->created_at) }}</span>
        </div>
        <div class="ml-body">
          @if ($sent->status !== 'gesendet')<div class="ml-hint err">Nicht gesendet: {{ $sent->error }}</div>@endif
          @if ($sent->attachments)
            <div class="ml-files">@foreach ($sent->attachments as $a)<span class="ml-file"><span class="ml-fic">{{ mb_strtoupper(\Illuminate\Support\Str::limit(pathinfo((string) $a, PATHINFO_EXTENSION) ?: '📎', 4, '')) }}</span><span class="ml-fname"><span>{{ $a }}</span></span></span>@endforeach</div>
          @endif
          <div class="ml-text">{!! MV::textHtml((string) $sent->body) !!}</div>
        </div>
      </div>
    @else
      <div class="ml-empty" style="padding-top:120px"><div class="big">✉️</div>Wählen Sie ein Element aus, um es zu lesen.</div>
    @endif
    </section>
  </div>
</div>

<script>
(function () {
  // „✨ KI-Antwort“ (10.12.2026): Was über „Mit freundlichen Grüßen“ steht, gilt als Stichpunkte; Gruß, Signatur und Zitat bleiben stehen.
  var kb = document.getElementById('pf-ki-antwort');
  if (kb) {
    var ta = kb.form.querySelector('textarea[name=body]'), info = document.getElementById('pf-ki-hinweis'), before = null;
    var say = function (t, err) { info.hidden = ! t; info.textContent = t || ''; info.style.color = err ? 'var(--ol-red, #b42318)' : ''; };
    kb.addEventListener('click', async function () {
      if (before !== null && ta.value === before.after) { ta.value = before.text; before = null; kb.querySelector('span').textContent = 'KI-Antwort'; say(''); return; }
      var text = ta.value, m = text.match(/\n?[ \t]*Mit freundlichen Grüßen/), cut = m ? m.index : -1;
      var notes = cut >= 0 ? text.slice(0, cut).trim() : '', rest = cut >= 0 ? text.slice(cut).replace(/^\n+/, '') : text.replace(/^\n+/, '');
      kb.disabled = true; kb.querySelector('span').textContent = 'Schreibe …'; say(notes ? 'KI schreibt die Antwort aus deinen Stichpunkten …' : 'KI schreibt einen Antwortvorschlag …');
      try {
        var res = await fetch(kb.dataset.url, { method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': @js(csrf_token()) },
          body: JSON.stringify({ notes: notes }) });
        var data = await res.json().catch(function () { return {}; });
        if (! res.ok || ! data.text) throw new Error(data.message || (res.status === 429 ? 'Zu viele Anfragen – bitte kurz warten.' : 'KI gerade nicht erreichbar.'));
        if (ta.value !== text) return say('');
        var after = data.text.trim() + '\n\n' + rest;
        before = { text: text, after: after };
        ta.value = after; ta.dispatchEvent(new Event('input', { bubbles: true }));
        ta.focus(); ta.setSelectionRange(0, 0); ta.scrollTop = 0;
        kb.querySelector('span').textContent = 'Rückgängig';
        say('Entwurf von der KI – bitte lesen und anpassen, bevor du sendest. Platzhalter in [ ] ersetzen.');
      } catch (e) { kb.querySelector('span').textContent = 'KI-Antwort'; say(e.message, true); }
      finally { kb.disabled = false; }
    });
  }
  document.querySelectorAll('iframe[data-mail-html]').forEach(function (f) {
    var fit = function () {
      try { var d = f.contentDocument; if (d && d.documentElement && d.body) f.style.height = Math.max(200, d.documentElement.scrollHeight, d.body.scrollHeight) + 8 + 'px'; } catch (e) {}
    };
    f.addEventListener('load', function () { fit(); setTimeout(fit, 400); setTimeout(fit, 1500); });
    fit();
    window.addEventListener('resize', fit);
  });
  document.querySelectorAll('input[data-dateien]').forEach(function (i) {
    var box = document.getElementById(i.getAttribute('data-dateien'));
    if (!box) return;
    i.addEventListener('change', function () {
      box.textContent = '';
      Array.prototype.forEach.call(i.files, function (d) {
        var s = document.createElement('span');
        s.className = 'pf-anhang';
        s.textContent = '📎 ' + d.name + ' · ' + (d.size >= 1048576 ? (d.size / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(d.size / 1024)) + ' KB');
        box.appendChild(s);
      });
    });
  });
  var form = document.querySelector('.pf-schreibform');
  if (form) {
    var changed = false, sending = false;
    form.addEventListener('input', function () { changed = true; });
    form.addEventListener('submit', function () { sending = true; var k = form.querySelector('.pf-senden'); if (k) setTimeout(function () { k.disabled = true; k.lastChild.textContent = 'Wird gesendet …'; }, 0); });
    var drop = form.querySelector('[data-verwerfen]');
    if (drop) drop.addEventListener('click', function (e) { if (changed && !confirm('Diesen Entwurf verwerfen?')) e.preventDefault(); else sending = true; });
    window.addEventListener('beforeunload', function (e) { if (changed && !sending) { e.preventDefault(); e.returnValue = ''; } });
  }
  // Empfänger-Vorschläge wie Outlook: Bild, Name fett, Adresse grau; Pfeiltasten, Enter/Tab übernimmt, Esc schließt
  var kj = document.getElementById('pf-kontakte');
  var contacts = [];
  try { contacts = kj ? JSON.parse(kj.textContent || '[]') : []; } catch (e) {}
  var farben = ['#0f6cbd', '#c239b3', '#038387', '#8764b8', '#ca5010', '#498205', '#986f0b', '#d13438', '#5c2e91', '#00666d'];
  var ini = function (k) {
    var w = (k.n || k.e.split('@')[0]).replace(/[^0-9A-Za-zÀ-ÿ\s]+/g, ' ').trim().split(/\s+/);
    return ((w[0] || '?').charAt(0) + (w.length > 1 ? w[w.length - 1].charAt(0) : '')).toUpperCase();
  };
  var farbe = function (k) { var h = 0; for (var i = 0; i < k.e.length; i++) h = (h * 31 + k.e.charCodeAt(i)) >>> 0; return farben[h % farben.length]; };
  var mark = function (el, text, t) {
    var i = t ? text.toLowerCase().indexOf(t) : -1;
    if (i < 0) { el.textContent = text; return; }
    el.appendChild(document.createTextNode(text.slice(0, i)));
    var m = document.createElement('mark'); m.textContent = text.slice(i, i + t.length); el.appendChild(m);
    el.appendChild(document.createTextNode(text.slice(i + t.length)));
  };
  if (contacts.length) document.querySelectorAll('input[data-empfaenger]').forEach(function (inp) {
    var box = document.createElement('div');
    box.className = 'pf-vorschlaege'; box.setAttribute('role', 'listbox'); box.hidden = true;
    inp.parentNode.appendChild(box);
    var hits = [], sel = 0, t = '';
    var teile = function () { var v = inp.value, i = Math.max(v.lastIndexOf(','), v.lastIndexOf(';')); return { pre: v.slice(0, i + 1), t: v.slice(i + 1).trim().toLowerCase() }; };
    var close = function () { box.hidden = true; hits = []; };
    var show = function () {
      box.textContent = '';
      hits.forEach(function (k, i) {
        var row = document.createElement('div');
        row.className = 'pf-vs' + (i === sel ? ' aktiv' : ''); row.setAttribute('role', 'option');
        var av = document.createElement('span'); av.className = 'pf-avatar'; av.style.setProperty('--av', farbe(k)); av.textContent = ini(k);
        var tx = document.createElement('span'); tx.className = 'pf-vs-text';
        var b = document.createElement('b'); mark(b, k.n || k.e, t);
        var sm = document.createElement('small'); mark(sm, k.e, t);
        tx.appendChild(b); if (k.n) tx.appendChild(sm); row.appendChild(av); row.appendChild(tx);
        row.addEventListener('mousedown', function (e) { e.preventDefault(); pick(k); });
        box.appendChild(row);
      });
      box.hidden = hits.length === 0;
      var a = box.querySelector('.aktiv'); if (a && a.scrollIntoView) a.scrollIntoView({ block: 'nearest' });
    };
    var find = function () {
      var p = teile(); t = p.t; hits = []; sel = 0;
      if (t === '') return close();
      var have = inp.value.toLowerCase();
      for (var i = 0; i < contacts.length && hits.length < 8; i++) {
        var k = contacts[i], n = (k.n || '').toLowerCase();
        if (p.pre.toLowerCase().indexOf(k.e) >= 0) continue;
        var treffer = k.e.indexOf(t) === 0 || n.indexOf(t) === 0 || n.indexOf(' ' + t) >= 0 || n.indexOf(',' + t) >= 0 || n.indexOf('-' + t) >= 0
          || (t.length >= 3 && (k.e.indexOf(t) >= 0 || n.indexOf(t) >= 0));
        if (treffer) hits.push(k);
      }
      show();
    };
    var pick = function (k) {
      var p = teile();
      inp.value = p.pre + (p.pre ? ' ' : '') + k.e + ', ';
      close(); inp.focus();
      inp.dispatchEvent(new Event('input', { bubbles: true }));
    };
    inp.addEventListener('input', find);
    inp.addEventListener('focus', find);
    inp.addEventListener('blur', function () { setTimeout(close, 150); });
    inp.addEventListener('keydown', function (e) {
      if (box.hidden || !hits.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = (sel + 1) % hits.length; show(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = (sel - 1 + hits.length) % hits.length; show(); }
      else if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); pick(hits[sel]); }
      else if (e.key === 'Escape') { e.preventDefault(); close(); }
    });
  });
  // „Jetzt abrufen“: nur einmal abschicken, solange der Abruf läuft
  document.querySelectorAll('form[action$="/posteingang/abrufen"]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (f.dataset.laeuft) { e.preventDefault(); return; }
      f.dataset.laeuft = '1';
      var k = f.querySelector('button'); if (k) setTimeout(function () { k.disabled = true; k.style.opacity = '.6'; }, 0);
    });
  });
  var active = document.querySelector('.ml-item.on');
  if (active && active.scrollIntoView) active.scrollIntoView({ block: 'nearest' });
})();
</script>
@endsection
