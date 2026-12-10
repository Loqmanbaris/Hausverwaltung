@extends('layouts.app')
@section('title', 'E-Mail einrichten')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
<div class="sd-head">
  <h1>E-Mail einrichten</h1>
  <div class="sd-actions"><a class="sd-btn sec" href="{{ route('inbox.index') }}">Posteingang</a><a class="sd-btn sec" href="{{ route('mail.index') }}">Gesendete E-Mails</a></div>
</div>

@if ($configured)
  <div class="sd-card" style="border-left:4px solid #067647"><strong style="color:var(--ok)">Der E-Mail-Versand ist eingerichtet.</strong> Mit einer Test-E-Mail prüfst du, ob die Verbindung klappt, mit „Verbindung prüfen“ den Empfang.</div>
@else
  <div class="sd-card" style="border-left:4px solid #b54708"><strong>Noch nicht eingerichtet.</strong> Trage hier die Zugangsdaten deines Postfachs ein. Bei IONOS: Benutzername ist die vollständige E-Mail-Adresse, Passwort ist das Passwort des Postfachs. Server und Ports sind schon richtig vorbelegt.</div>
@endif

<form method="POST" action="{{ route('mail.settings.update') }}">
  @csrf
  @method('PUT')
  <div class="sd-card">
    <h2>Postfach</h2>
    <div class="sd-grid">
      @include('partials.sd-field', ['name' => 'mail_from_address', 'label' => 'Absender-Adresse', 'type' => 'email', 'value' => $v['mail_from_address'], 'required' => true, 'hint' => 'z. B. info@baris-verwaltung.de'])
      @include('partials.sd-field', ['name' => 'mail_from_name', 'label' => 'Absender-Name', 'value' => $v['mail_from_name'], 'hint' => 'So erscheint der Absender beim Mieter, z. B. „Baris Hausverwaltung“.'])
      @include('partials.sd-field', ['name' => 'mail_username', 'label' => 'Benutzername', 'value' => $v['mail_username'], 'required' => true, 'autocomplete' => 'off', 'hint' => 'Bei IONOS die vollständige E-Mail-Adresse.'])
      <div class="sd-field">
        <label for="f-mail_password">Passwort des Postfachs{{ $hasPassword ? '' : ' *' }}</label>
        <input id="f-mail_password" name="mail_password" type="password" autocomplete="new-password" @if (! $hasPassword) required @endif placeholder="{{ $hasPassword ? 'gespeichert – nur zum Ändern ausfüllen' : '' }}">
        <small class="sd-muted">Wird verschlüsselt gespeichert und nie wieder angezeigt.</small>
      </div>
      @include('partials.sd-field', ['name' => 'mail_host', 'label' => 'Postausgangsserver (SMTP)', 'value' => $v['mail_host'], 'required' => true, 'hint' => 'IONOS: smtp.ionos.de'])
      <div class="sd-field">
        <label for="f-mail_port">Port *</label>
        <select id="f-mail_port" name="mail_port">
          @foreach (['587' => '587 (STARTTLS, empfohlen)', '465' => '465 (SSL/TLS)', '25' => '25', '2525' => '2525'] as $p => $pl)
            <option value="{{ $p }}" @selected(old('mail_port', $v['mail_port']) == $p)>{{ $pl }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>

  <div class="sd-card">
    <h2>Posteingang (E-Mails empfangen)</h2>
    <p class="sd-muted" style="margin-top:0">Das CRM holt neue E-Mails alle 5 Minuten aus dem Postfach (gleicher Benutzername und gleiches Passwort wie oben). Im Postfach bleibt alles unverändert, die E-Mails bleiben dort auch ungelesen. Beim ersten Abruf werden die E-Mails der letzten {{ \App\Support\Mail\Inbox::FIRST_DAYS }} Tage übernommen.</p>
    <div class="sd-grid">
      @include('partials.sd-field', ['name' => 'imap_host', 'label' => 'Posteingangsserver (IMAP)', 'value' => $v['imap_host'], 'hint' => 'IONOS: imap.ionos.de'])
      <div class="sd-field">
        <label for="f-imap_port">Port</label>
        <select id="f-imap_port" name="imap_port">
          @foreach (['993' => '993 (SSL/TLS, empfohlen)', '143' => '143 (STARTTLS)'] as $p => $pl)
            <option value="{{ $p }}" @selected(old('imap_port', $v['imap_port']) == $p)>{{ $pl }}</option>
          @endforeach
        </select>
      </div>
      <label style="display:flex;gap:.5rem;align-items:center;font-weight:500;grid-column:1/-1">
        <input type="checkbox" name="imap_enabled" value="1" @checked(old('imap_enabled', $v['imap_enabled']) === '1')>
        E-Mails aus dem Postfach im CRM empfangen
      </label>
    </div>
    @if ($lastFetch)
      <p class="sd-muted" style="margin:.6rem 0 0;font-size:.88rem">Letzter Abruf: {{ \Illuminate\Support\Carbon::parse($lastFetch)->timezone('Europe/Berlin')->format('d.m.Y H:i') }} Uhr @if ($lastError)<br><span style="color:var(--danger)">Fehler: {{ $lastError }}</span>@endif</p>
    @endif
  </div>

  <div class="sd-card">
    <h2>Kopie und Unterschrift</h2>
    <div class="sd-grid">
      @include('partials.sd-field', ['name' => 'mail_bcc', 'label' => 'Blindkopie jeder E-Mail an', 'type' => 'email', 'value' => $v['mail_bcc'], 'hint' => 'Leer lassen = an die Absender-Adresse. So liegt jede gesendete E-Mail auch in deinem Postfach.'])
      <div class="sd-field" style="grid-column:1/-1">
        <label for="f-mail_signature">Zusatz unter jeder E-Mail (Signatur)</label>
        <textarea id="f-mail_signature" name="mail_signature" rows="4" style="width:100%;font:inherit;padding:.55rem .7rem;border:1px solid var(--line-strong);border-radius:8px" placeholder="z. B. Telefon, Anschrift, Webseite">{{ old('mail_signature', $v['mail_signature']) }}</textarea>
      </div>
      <label style="display:flex;gap:.5rem;align-items:center;font-weight:500;grid-column:1/-1">
        <input type="checkbox" name="mail_notify" value="1" @checked(old('mail_notify', $v['mail_notify']) === '1')>
        Bei neuen Anfragen über die Webseite eine Nachricht an die Kopie-Adresse schicken
      </label>
    </div>
  </div>
  <div class="sd-actions"><button class="sd-btn" type="submit">Speichern</button></div>
</form>

@if ($hasPassword)
  <form method="POST" action="{{ route('mail.test.receive') }}" class="sd-card" style="margin-top:1rem">
    @csrf
    <h2>Empfang prüfen</h2>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">
      <span class="sd-muted" style="flex:1 1 16rem">Meldet sich am Posteingangsserver an und zeigt, wie viele E-Mails im Postfach liegen. Es wird nichts abgeholt.</span>
      <button class="sd-btn sec" type="submit">Verbindung prüfen</button>
    </div>
  </form>
@endif

@if ($configured)
  <form method="POST" action="{{ route('mail.test') }}" class="sd-card" style="margin-top:1rem">
    @csrf
    <h2>Test-E-Mail</h2>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end">
      <div class="sd-field" style="margin:0;flex:1 1 16rem"><label for="f-test_to">An</label><input id="f-test_to" name="test_to" type="email" required value="{{ old('test_to', $v['mail_bcc'] ?: $v['mail_from_address']) }}"></div>
      <button class="sd-btn sec" type="submit">Test-E-Mail senden</button>
    </div>
  </form>
@endif

@php($kiSource = \App\Support\Ai\TextImprover::keySource())
<div class="sd-card" id="ki" style="margin-top:1rem">
  <h2>✨ KI-Assistent (Antworten entwerfen, Text korrigieren)</h2>
  @if ($kiSource === 'env')
    <p><strong style="color:var(--ok)">Eingerichtet</strong> – der Schlüssel steht in der .env auf dem Server.</p>
  @elseif ($kiSource === 'einstellung')
    <p><strong style="color:var(--ok)">Eingerichtet</strong> – Schlüssel ist verschlüsselt gespeichert.</p>
  @else
    <p><strong style="color:#b54708">Noch nicht eingerichtet.</strong> Ohne Schlüssel gibt es keine KI-Antworten und keine Textkorrektur. Den Schlüssel bekommst du unter <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener">console.anthropic.com → API Keys</a> (beginnt mit „sk-ant-“).</p>
  @endif
  @if ($kiSource !== 'env')
    <form method="POST" action="{{ route('ai.key') }}" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end">
      @csrf
      @method('PUT')
      <div class="sd-field" style="margin:0;flex:1 1 16rem"><label for="f-ai_key">Anthropic-Schlüssel</label><input id="f-ai_key" name="ai_key" type="password" autocomplete="off" data-ki-off placeholder="{{ $kiSource ? 'gespeichert – nur zum Ändern einfügen' : 'sk-ant-…' }}"></div>
      <button class="sd-btn" type="submit">Speichern</button>
      @if ($kiSource)<button class="sd-btn sec" type="submit" name="ai_key_clear" value="1" onclick="return confirm('KI-Schlüssel wirklich entfernen?')">Entfernen</button>@endif
    </form>
  @endif
  @if ($kiSource)
    <form method="POST" action="{{ route('ai.test') }}" style="margin-top:.6rem">
      @csrf
      <button class="sd-btn sec" type="submit">KI prüfen</button>
      <span class="sd-muted">Schickt einen kurzen Testsatz an die KI.</span>
    </form>
  @endif
  <small class="sd-muted">So geht’s: Beim Antworten im Posteingang oben auf „✨ KI-Antwort“ tippen – optional vorher Stichpunkte ins Textfeld schreiben. In jedem Textfeld erscheint unten rechts „✨ KI“ zum Korrigieren, Umschreiben oder Kürzen.</small>
</div>
@endsection
