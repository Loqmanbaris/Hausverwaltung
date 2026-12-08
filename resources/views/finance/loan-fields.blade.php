{{--
  Felder des Darlehens-Formulars (Seite „Darlehen anlegen/bearbeiten“ und Pop-up). Wichtiges zuerst, Rest aufklappbar.
  Erwartet: $loan, $owners, $properties. Wunsch Inhaber 08.12.2026: übersichtlicher, als Pop-up.
--}}
@php
  $val = fn ($k, $fmt = null) => old($k, $fmt ? $fmt($loan->{$k}) : $loan->{$k});
  $money = fn ($v) => $v === null ? '' : \App\Support\Money::input($v);
  $pct = fn ($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, ',', ''), '0'), ',');
  $date = fn ($v) => $v?->format('Y-m-d');
  $more = ['kind', 'interval_months', 'owner_id', 'lender', 'account_no', 'lender_iban', 'paid_out_on', 'fixed_until', 'initial_repayment', 'free_until', 'end_date', 'special_repayment_pct', 'status', 'note'];
  $openMore = $loan->exists || collect($more)->contains(fn ($k) => $errors->has($k));
  $err = fn ($k) => $errors->has($k) ? '<small class="ld-err">'.e($errors->first($k)).'</small>' : '';
  $ownerNames = $owners->pluck('name', 'id');
@endphp
<div class="ld-form" data-loan-fields>
  <div class="ld-grid">
    <div class="ld-full"><label for="l-name">Bezeichnung</label><input id="l-name" name="name" required maxlength="120" value="{{ $val('name') }}" placeholder="z. B. Sparkasse Hauptstraße" autocomplete="off">{!! $err('name') !!}</div>
    <div class="ld-full"><label for="l-prop">Haus</label>
      <select id="l-prop" name="property_id">
        <option value="">Kein bestimmtes Haus</option>
        @foreach ($properties as $p)<option value="{{ $p->id }}" data-owner="{{ $p->owner_id }}" @selected((int) $val('property_id') === (int) $p->id)>{{ $p->name }}{{ $owners->count() > 1 ? ' · '.($ownerNames[$p->owner_id] ?? '') : '' }}</option>@endforeach
      </select>{!! $err('property_id') !!}</div>
    <div><label for="l-principal">Darlehensbetrag</label><div class="ld-unit"><input id="l-principal" name="principal" required inputmode="decimal" value="{{ $val('principal', $money) }}" placeholder="200.000,00"><span>€</span></div>{!! $err('principal') !!}</div>
    <div><label for="l-rate">Zinssatz</label><div class="ld-unit"><input id="l-rate" name="interest_rate" required inputmode="decimal" value="{{ $val('interest_rate', $pct) }}" placeholder="3,25"><span>% p. a.</span></div>{!! $err('interest_rate') !!}</div>
    <div data-show="annuitaet tilgung privat"><label for="l-inst"><span data-label-annuitaet data-label-privat>Rate (Zins + Tilgung)</span><span data-label-tilgung class="fi-hide">Tilgung je Zahlung</span></label><div class="ld-unit"><input id="l-inst" name="installment" inputmode="decimal" value="{{ $val('installment', $money) }}" placeholder="1.100,00"><span data-interval-label>€ / Monat</span></div>{!! $err('installment') !!}</div>
    <div><label for="l-first">Erste Rate am</label><input id="l-first" type="date" name="first_payment_on" required value="{{ $val('first_payment_on', $date) }}">{!! $err('first_payment_on') !!}</div>
    <p class="ld-hint ld-full" data-loan-preview hidden></p>
  </div>

  <details class="ld-more" @if ($openMore) open @endif>
    <summary>Weitere Angaben <span>Art, Bank, Zinsbindung, Notiz</span></summary>
    <div class="ld-grid">
      <div><label for="l-kind">Art</label>
        <select id="l-kind" name="kind" required>@foreach (\App\Models\Loan::KINDS as $k => $l)<option value="{{ $k }}" @selected($val('kind') === $k)>{{ $l }}</option>@endforeach</select>{!! $err('kind') !!}</div>
      <div><label for="l-int">Zahlweise</label><select id="l-int" name="interval_months">@foreach (\App\Models\Loan::INTERVALS as $m => $l)<option value="{{ $m }}" @selected((int) $val('interval_months') === (int) $m)>{{ $l }}</option>@endforeach</select></div>
      <div @if ($owners->count() < 2) hidden @endif><label for="l-owner">Darlehensnehmer</label>
        <select id="l-owner" name="owner_id" required>@foreach ($owners as $o)<option value="{{ $o->id }}" @selected((int) $val('owner_id') === (int) $o->id)>{{ $o->name }}</option>@endforeach</select>{!! $err('owner_id') !!}</div>
      <div data-show="annuitaet"><label for="l-rep">Anfängliche Tilgung</label><div class="ld-unit"><input id="l-rep" name="initial_repayment" inputmode="decimal" value="{{ $val('initial_repayment', $pct) }}" placeholder="2"><span>%</span></div><small>Nur nötig, wenn du die Rate nicht kennst.</small>{!! $err('initial_repayment') !!}</div>
      <div><label for="l-lender">Bank</label><input id="l-lender" name="lender" maxlength="120" value="{{ $val('lender') }}" placeholder="z. B. Sparkasse"></div>
      <div><label for="l-acc">Darlehensnummer</label><input id="l-acc" name="account_no" maxlength="60" value="{{ $val('account_no') }}"><small>Hilft, die Raten im Kontoauszug zu erkennen.</small></div>
      <div><label for="l-iban">IBAN der Bank</label><input id="l-iban" name="lender_iban" maxlength="40" value="{{ old('lender_iban', $loan->lender_iban) }}" autocomplete="off"></div>
      <div><label for="l-paid">Ausgezahlt am</label><input id="l-paid" type="date" name="paid_out_on" value="{{ $val('paid_out_on', $date) }}"></div>
      <div><label for="l-fixed">Zinsbindung bis</label><input id="l-fixed" type="date" name="fixed_until" value="{{ $val('fixed_until', $date) }}"></div>
      <div data-show="annuitaet tilgung endfaellig privat"><label for="l-free">Tilgungsfrei bis</label><input id="l-free" type="date" name="free_until" value="{{ $val('free_until', $date) }}"><small>z. B. KfW: bis dahin nur Zinsen.</small></div>
      <div data-show="endfaellig privat"><label for="l-end">Rückzahlung am</label><input id="l-end" type="date" name="end_date" value="{{ $val('end_date', $date) }}"></div>
      <div><label for="l-sp">Sondertilgung erlaubt</label><div class="ld-unit"><input id="l-sp" name="special_repayment_pct" inputmode="decimal" value="{{ $val('special_repayment_pct', $pct) }}" placeholder="5"><span>% / Jahr</span></div></div>
      @if ($loan->exists)
        <div><label for="l-status">Status</label><select id="l-status" name="status"><option value="aktiv" @selected($loan->status === 'aktiv')>läuft</option><option value="getilgt" @selected($loan->status === 'getilgt')>getilgt / abgelöst</option></select></div>
      @endif
      <div class="ld-full"><label for="l-note">Notiz</label><textarea id="l-note" name="note" rows="2" maxlength="2000">{{ $val('note') }}</textarea></div>
    </div>
  </details>
</div>
