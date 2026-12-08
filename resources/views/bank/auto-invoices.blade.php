{{-- Zahlungen automatisch Rechnungen zuordnen (Wunsch Inhaber 08.12.2026): Hinweis, wenn eindeutige Treffer warten.
     Neue Umsätze werden beim Einlesen und im täglichen Lauf von selbst zugeordnet; der Knopf holt das sofort nach. --}}
@if (auth()->user()?->isAdmin() && ($autoPending = \App\Support\Rechnung\AutoZuordnung::pending()) > 0)
  <form method="POST" action="{{ route('bank.invoices.auto') }}" class="sd-card" style="display:flex;flex-wrap:wrap;gap:.6rem;align-items:center">
    @csrf
    <input type="hidden" name="zurueck" value="{{ url()->full() }}">
    <span><strong>{{ $autoPending }} {{ $autoPending === 1 ? 'Zahlung passt' : 'Zahlungen passen' }} eindeutig zu Rechnungen</strong> (Rechnungsnummer und Betrag stimmen).</span>
    <button class="sd-btn" type="submit">Jetzt zuordnen</button>
  </form>
@endif
