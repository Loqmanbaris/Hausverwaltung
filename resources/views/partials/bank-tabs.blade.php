{{-- Umsätze (Kontoauszüge): eine Seite mit Reitern (Alle Umsätze, Eingänge, Ausgaben, Wiederkehrende Ausgaben, Einlesen) --}}
@php
  $kzUser = auth()->user();
  $kzCount = function (callable $f) { try { return (int) $f(); } catch (\Throwable) { return 0; } };
  $kzTabs = [
      ...(\Illuminate\Support\Facades\Route::has('bank.list') ? [['Alle Umsätze', 'bank.list', ['bank.list'], 0]] : []),
      ['Eingänge zuordnen', 'bank.transactions', ['bank.transactions'], $kzCount(fn () => \App\Support\Bank\BankService::openCountFor($kzUser))],
      ['Ausgaben zuordnen', 'bank.expenses', ['bank.expenses*'], $kzCount(fn () => \App\Support\Bank\ExpenseMatcher::openCountFor($kzUser))],
      ...(\Illuminate\Support\Facades\Route::has('receipts.index') ? [['Belege', 'receipts.index', ['receipts.index'], 0]] : []),
      ...(\Illuminate\Support\Facades\Route::has('erechnung.index') ? [['E-Rechnung (Mieten)', 'erechnung.index', ['erechnung.index'], 0]] : []),
      ['Wiederkehrende Ausgaben', 'recurring.index', ['recurring.*'], 0],
      ['Kontoauszug einlesen', 'bank.index', ['bank.index'], 0],
      ...(\Illuminate\Support\Facades\Route::has('bank.abruf') && $kzUser?->isAdmin() ? [['Kontoabruf', 'bank.abruf', ['bank.abruf'], $kzCount(fn () => \App\Models\BankConnection::query()->whereIn('status', ['tan', 'fehler'])->where('active', true)->count())]] : []),
  ];
@endphp
<style>
.kz-tabs{display:flex;gap:.2rem;margin:0 0 1.1rem;border-bottom:1px solid var(--line);overflow-x:auto}
.kz-tabs a{display:flex;align-items:center;gap:.45rem;padding:.6rem .9rem;margin-bottom:-1px;border-bottom:3px solid transparent;color:var(--muted,#6b7280);text-decoration:none;font-weight:500;white-space:nowrap}
.kz-tabs a:hover{color:var(--ink,#111827)}
.kz-tabs a.on{color:var(--ink,#111827);border-bottom-color:var(--brand,#f97316);font-weight:600}
.kz-tabs .kz-n{background:var(--brand,#f97316);color:#fff;border-radius:1rem;font-size:.72rem;font-weight:700;padding:.05rem .45rem;line-height:1.4}
</style>
<div class="sd-head">
  <h1>{{ $kzTitle ?? 'Umsätze' }}</h1>
  @isset($kzActions)<div class="sd-actions">{!! $kzActions !!}</div>@endisset
</div>
<nav class="kz-tabs" aria-label="Umsätze und Belege">
  @foreach ($kzTabs as [$kzLabel, $kzRoute, $kzActive, $kzN])
    <a href="{{ route($kzRoute) }}" @class(['on' => request()->routeIs(...$kzActive)])>{{ $kzLabel }}@if ($kzN > 0)<span class="kz-n">{{ $kzN }}</span>@endif</a>
  @endforeach
</nav>
