{{-- Inhalt einer Gutschrift (Liste „Eingänge zuordnen“ und rechte Seite von „Alle Umsätze“). --}}
@use('App\Support\Money')
    <div class="bk-top">
      <div>
        <strong>{{ $tx->counterparty_name ?: '–' }}</strong>
        <span class="sd-muted"> · {{ $tx->booking_date->format('d.m.Y') }} · {{ $tx->booking_text }}</span>
        @if ($accounts->count() > 1 && ! $accountId)<br><span class="sd-muted">{{ $tx->owner?->name }}</span>@endif
      </div>
      <div class="bk-right"><div class="bk-amt {{ (float) $tx->amount >= 0 ? 'in' : 'out' }}">{{ Money::format($tx->amount) }}</div>
        <a class="bk-edit" href="{{ route('bank.edit', array_filter(['tx' => $tx->id, 'stand' => $state, 'konto' => $accountId ?: null])) }}">✎ Bearbeiten</a></div>
    </div>
    @if ($tx->purpose)<div class="bk-purpose">{{ $tx->purpose }}</div>@endif

    @foreach ($tx->payments as $p)
      <div class="sd-muted">{{ $p->incomeLabel() }}: {{ Money::format($p->amount) }} an <a href="{{ route('leases.show', $p->lease_id) }}">{{ $p->lease?->unit?->label }} – {{ $p->lease?->tenant?->display_name }}</a></div>
    @endforeach
    @if ($tx->relationLoaded('items'))
      @foreach ($tx->items as $it)
        <div class="sd-muted">{{ $it->kindLabel() }}: {{ Money::format($it->amount) }}@if ($it->lease) an <a href="{{ route('leases.show', $it->lease_id) }}">{{ $it->lease->unit?->label }} – {{ $it->lease->tenant?->display_name }}</a>@endif{{ $it->note ? ' · '.$it->note : '' }}</div>
      @endforeach
    @endif
    @if ($tx->relationLoaded('invoicePayments'))
      @foreach ($tx->invoicePayments as $ip)
        <div class="sd-muted">Rechnung: {{ Money::format($ip->amount) }} an <a href="{{ route('invoices.show', $ip->invoice_id) }}">{{ $ip->invoice?->number }} – {{ ((array) $ip->invoice?->buyer)['name'] ?? '' }}</a>{{ $ip->source === 'auto' ? ' · automatisch' : '' }}</div>
      @endforeach
    @endif
    @if ($tx->status === 'ignoriert')<div class="sd-muted">keine Miete{{ $tx->status_note ? ': '.$tx->status_note : '' }}</div>@endif

    @if (in_array($tx->status, ['offen', 'teilweise'], true))
      @php($remaining = $tx->remaining())
      @include('bank.invoice-assign')
      @if ($best)
        <div class="bk-sug">
          @if ($r['sure'])<span class="bk-sure">sicher</span>@else Vorschlag:@endif
          <strong>{{ $best['lease']->unit?->label }} – {{ $best['lease']->tenant?->display_name }}</strong>
          <span class="sd-muted">({{ implode(', ', $best['reasons']) }})</span>
        </div>
      @endif
      <form class="bk-form" method="POST" action="{{ route('bank.assign', $tx) }}">
        @csrf
        <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
        <select name="lease_id" required aria-label="Mietvertrag">
          <option value="">– Mietvertrag wählen –</option>
          @if (count($r['suggestions']) > 0)
            <optgroup label="Vorschläge">
              @foreach ($r['suggestions'] as $i => $s)
                <option value="{{ $s['lease']->id }}" @selected($i === 0 && $s['score'] >= 55)>{{ $s['lease']->unit?->label }} – {{ $s['lease']->tenant?->display_name }}</option>
              @endforeach
            </optgroup>
          @endif
          <optgroup label="Alle Verträge">
            @foreach ($leaseOptions[$tx->owner_id] ?? [] as $l)
              <option value="{{ $l->id }}">{{ $l->unit?->property?->name }}, {{ $l->unit?->label }} – {{ $l->tenant?->display_name }}{{ $l->end_date && $l->end_date->format('Y-m-d') < date('Y-m-d') ? ' (beendet)' : '' }}</option>
            @endforeach
          </optgroup>
        </select>
        <input type="text" name="amount" inputmode="decimal" value="{{ Money::input($remaining) }}" required aria-label="Betrag">
        <label class="sd-check" style="margin:0;font-weight:400"><input type="checkbox" name="merken" value="1" checked> Konto merken</label>
        <button class="sd-btn small" type="submit">Zuordnen</button>
        <button class="sd-btn sec small" type="button" data-sp-open="aufteilen-{{ $tx->id }}">Aufteilen …</button>
      </form>
      @include('bank.split-dialog')
      @if ($tx->status === 'offen')
        <details style="margin-top:.4rem">
          <summary class="sd-muted" style="cursor:pointer">Keine Miete (z. B. Strom, Privates) – Kaution und Teilbeträge über „Aufteilen …“</summary>
          <form class="bk-form" method="POST" action="{{ route('bank.ignore', $tx) }}">
            @csrf
            <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
            <input type="text" name="note" maxlength="190" placeholder="Grund, z. B. Kaution oder Stromabschlag" aria-label="Grund">
            <button class="sd-btn sec small" type="submit">Als „keine Miete“ markieren</button>
          </form>
        </details>
      @endif
    @endif

    @if (in_array($tx->status, ['teilweise', 'zugeordnet', 'ignoriert'], true))
      <form class="bk-form" method="POST" action="{{ route('bank.reset', $tx) }}" onsubmit="return confirm('Zuordnung zurücksetzen? Zugeordnete Zahlungen werden storniert.')">
        @csrf
        <input type="hidden" name="stand" value="{{ $state }}"><input type="hidden" name="konto" value="{{ $accountId ?: '' }}">@include('bank.ruecksprung-feld')
        <button class="sd-btn sec small" type="submit">Zurücksetzen</button>
      </form>
    @endif
