{{-- Inhalt einer Abbuchung (Liste „Ausgaben zuordnen“ und rechte Seite von „Alle Umsätze“). --}}
@use('App\Support\Money')
@use('App\Support\Bank\ExpenseMatcher')
    <div class="bk-top">
      <div><strong>{{ $tx->counterparty_name ?: '–' }}</strong> <span class="sd-muted">· {{ $tx->booking_date->format('d.m.Y') }} · {{ $tx->booking_text }}</span>
        @if ($accounts->count() > 1 && ! $accountId)<br><span class="sd-muted">{{ $tx->owner?->name }}</span>@endif</div>
      <div class="bk-right"><div class="bk-amt out">{{ Money::format($tx->amount) }}</div>
        <a class="bk-edit" href="{{ route('bank.edit', array_filter(['tx' => $tx->id, 'konto' => $accountId ?: null])) }}">✎ Bearbeiten</a></div>
    </div>
    @if ($tx->purpose)<div style="margin:.25rem 0;word-break:break-word">{{ $tx->purpose }}</div>@endif

    @foreach ($r['links'] as $l)
      <div class="sd-muted">Beleg: <a href="{{ route('receipts.show', $l->receipt_id) }}">Nr. {{ $l->receipt_id }}</a> {{ $l->vendor_name }} {{ $l->receipt_date ? \Carbon\Carbon::parse($l->receipt_date)->format('d.m.Y') : '' }}, {{ Money::format($l->amount) }}</div>
    @endforeach
    @if ($tx->status === 'kein_beleg')<div class="sd-muted">ohne Beleg: {{ $tx->status_note }}</div>@endif
    @if ($tx->status === 'darlehen')
      <div class="sd-muted">{{ $tx->status_note }} @php($le = \App\Models\LoanEvent::query()->where('bank_transaction_id', $tx->id)->first()) @if ($le) · <a href="{{ route('loans.show', $le->loan_id) }}">Darlehen ansehen</a>@endif</div>
      <form class="bk-form" method="POST" action="{{ route('bank.expenses.loan.reset', $tx) }}" onsubmit="return confirm('Zuordnung zum Darlehen entfernen?')">
        @csrf
        <button class="sd-btn sec small" type="submit">Zurücksetzen</button>
      </form>
    @endif

    @if ($tx->status === 'ausgabe')
      @if ($r['remaining'] !== (int) round(abs((float) $tx->amount) * 100))<div class="rt-part">noch ohne Beleg: {{ Money::format($r['remaining'] / 100) }}</div>@endif
      @if ($best)
        <div class="bk-sug">@if ($r['sure'])<span class="bk-sure">sicher</span>@else Vorschlag:@endif
          <strong>Beleg Nr. {{ $best['receipt']->id }}</strong> {{ $best['receipt']->vendor_name }}, {{ $best['receipt']->receipt_date?->format('d.m.Y') }}, {{ Money::format($best['receipt']->amount_gross) }}
          <span class="sd-muted">({{ implode(', ', $best['reasons']) }})</span></div>
      @endif
      <form class="bk-form" method="POST" action="{{ route('bank.expenses.link', $tx) }}">
        @csrf
        <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
        @if (count($r['suggestions']) > 0)
          <select name="receipt_id" aria-label="Beleg">
            @foreach ($r['suggestions'] as $s)
              <option value="{{ $s['receipt']->id }}">Nr. {{ $s['receipt']->id }} · {{ $s['receipt']->vendor_name ?: 'ohne Lieferant' }} · {{ $s['receipt']->receipt_date?->format('d.m.Y') }} · {{ Money::format($s['receipt']->amount_gross) }}</option>
            @endforeach
          </select>
        @else
          <input type="text" name="receipt_id" inputmode="numeric" placeholder="Beleg-Nr." aria-label="Beleg-Nr.">
        @endif
        <input type="text" name="amount" inputmode="decimal" value="{{ Money::input($r['remaining'] / 100) }}" aria-label="Betrag">
        <button class="sd-btn small" type="submit">Beleg verknüpfen</button>
        <a class="sd-btn sec small" href="{{ route('receipts.create', array_filter(['umsatz' => $tx->id, 'wiederkehrend' => $r['recurring']?->id])) }}">Beleg erfassen</a>
      </form>
      @if ($r['recurring'])<div class="sd-muted" style="font-size:.9rem;margin-top:.2rem">Passt zur wiederkehrenden Ausgabe „{{ $r['recurring']->title() }}“, der neue Beleg wird damit vorbelegt.</div>@endif
      @if ($r['loans']->isNotEmpty())
        @if ($r['loanSug'])
          <div class="bk-sug">Darlehensrate? <strong>{{ $r['loanSug']['loan']->name }}</strong> <span class="sd-muted">({{ implode(', ', $r['loanSug']['reasons']) }})</span></div>
        @endif
        <details style="margin-top:.4rem" @if ($r['loanSug']) open @endif>
          <summary class="sd-muted" style="cursor:pointer">Darlehensrate</summary>
          <form class="bk-form" method="POST" action="{{ route('bank.expenses.loan', $tx) }}">
            @csrf
            <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
            <select name="loan_id" aria-label="Darlehen">
              @foreach ($r['loans'] as $ln)<option value="{{ $ln->id }}" @selected($r['loanSug'] && $r['loanSug']['loan']->id === $ln->id)>{{ $ln->name }}</option>@endforeach
            </select>
            <button class="sd-btn small" type="submit">Dem Darlehen zuordnen</button>
          </form>
        </details>
      @endif
      <details style="margin-top:.4rem">
        <summary class="sd-muted" style="cursor:pointer">Kein Beleg nötig</summary>
        <form class="bk-form" method="POST" action="{{ route('bank.expenses.none', $tx) }}">
          @csrf
          <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
          <select name="reason" aria-label="Grund">@foreach (ExpenseMatcher::NO_RECEIPT as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select>
          <input type="text" name="note" maxlength="150" placeholder="Notiz (optional)" style="width:12rem" aria-label="Notiz">
          <button class="sd-btn sec small" type="submit">Speichern</button>
        </form>
      </details>
    @endif

    @if ($tx->status === 'beleg' || $tx->status === 'kein_beleg' || ($tx->status === 'ausgabe' && $r['links']->isNotEmpty()))
      <form class="bk-form" method="POST" action="{{ route('bank.expenses.reset', $tx) }}" onsubmit="return confirm('Zuordnung zurücksetzen?')">
        @csrf
        <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
        <button class="sd-btn sec small" type="submit">Zurücksetzen</button>
      </form>
    @endif
