@extends('layouts.app')
@php
  $docType = $docType ?? ($inv?->type ?? '380');
  $isOffer = $docType === \App\Models\Invoice::TYPE_OFFER;
  $isTpl = $docType === \App\Models\Invoice::TYPE_TEMPLATE;
  $docName = $isOffer ? 'Angebot' : ($isTpl ? 'Vorlage (wiederkehrende Rechnung)' : 'Rechnung');
@endphp
@section('title', $docName.($inv ? ' bearbeiten' : ' erstellen'))
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
@php
  use App\Support\Rechnung\Berechnung;
  $box = 'padding:.55rem;border:1px solid var(--line-strong);border-radius:.5rem;font:inherit;width:100%;box-sizing:border-box';
  $buyer = (array) ($inv?->buyer ?? []);
  $kind = old('recipient_kind', $inv?->recipient_kind ?? ($preCustomer ? 'customer' : 'free'));
  $custId = (int) old('customer_id', $inv?->customer_id ?? $preCustomer?->id);
  $b = fn (string $k) => old('b_'.$k, $buyer[$k] ?? '');
  $d = fn (string $k) => old($k, $inv?->{$k}?->format('Y-m-d') ?? '');
  $rows = [];
  if (old('lines') !== null) {
      foreach ((array) old('lines') as $r) { $rows[] = ['name' => $r['name'] ?? '', 'qty' => $r['qty'] ?? '', 'persons' => $r['persons'] ?? '', 'unit' => $r['unit'] ?? 'DAY', 'price' => $r['price'] ?? '', 'from' => $r['from'] ?? '', 'to' => $r['to'] ?? '', 'detail' => $r['detail'] ?? '', 'extra' => ! empty($r['extra']), 'rate' => $r['rate'] ?? 19, 'exempt' => $r['exempt'] ?? '']; }
  } else {
      foreach ($lines as $l) { $rows[] = ['name' => $l->name, 'qty' => rtrim(rtrim(number_format((float) $l->quantity, 3, ',', ''), '0'), ','), 'persons' => $l->persons !== null ? rtrim(rtrim(number_format((float) $l->persons, 2, ',', ''), '0'), ',') : '', 'unit' => $l->unit, 'price' => number_format((float) $l->unit_net, 2, ',', ''), 'from' => $l->period_from?->format('Y-m-d') ?? '', 'to' => $l->period_to?->format('Y-m-d') ?? '', 'detail' => (string) $l->detail, 'extra' => (bool) $l->extra, 'rate' => (int) $l->vat_rate, 'exempt' => $l->exemption]; }
  }
  while (count($rows) < 1) { $rows[] = ['name' => '', 'qty' => '', 'persons' => '', 'unit' => 'DAY', 'price' => '', 'from' => '', 'to' => '', 'detail' => '', 'extra' => false, 'rate' => 19, 'exempt' => '']; }
  $klein = $mode === 'klein';
@endphp
<style>
  /* Design wie Vorlage „Rechnung erstellen“ (Screenshot Inhaber 01.12.2026): Felder mit Beschriftung im Rahmen, dunkle Summenleiste */
  .rc{display:grid;gap:.75rem;max-width:980px}
  .rc-top{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap}
  .rc-top h1{margin:0;font-size:1.45rem}
  .rc-card{background:var(--surface);border:1px solid var(--line);border-radius:.4rem;padding:1rem;display:grid;gap:.9rem}
  .rc-cols{display:grid;grid-template-columns:1fr 1fr;gap:.9rem 2.5rem}
  .rc-col{display:grid;gap:.9rem;align-content:start}
  .rc-f{position:relative}
  .rc-f>label{position:absolute;top:-.55rem;left:.55rem;padding:0 .25rem;background:var(--surface);color:var(--muted);font-size:.68rem;line-height:1.1;pointer-events:none;z-index:1}
  .rc-f input,.rc-f select,.rc-f textarea{width:100%;box-sizing:border-box;font-size:.95rem!important;padding:.6rem .6rem;border:1px solid var(--line-strong);border-radius:.25rem;font:inherit;background:var(--surface);color:var(--ink)}
  .rc-f input[readonly]{background:var(--paper);color:var(--muted)}
  .rc-f .pre{position:absolute;left:.65rem;top:.66rem;color:var(--ink)}
  .rc-f .pre+input{padding-left:2.1rem}
  .rc-2{display:grid;grid-template-columns:1fr 2fr;gap:.6rem}
  .rc-2e{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
  .rc-chk{font-size:.85rem;color:var(--muted)}
  .rc-sw{display:inline-flex;border:1px solid var(--line-strong);border-radius:.25rem;overflow:hidden}
  .rc-sw label{padding:.35rem .7rem;font-size:.8rem;cursor:pointer;color:var(--ink)}
  .rc-sw input{display:none}
  .rc-sw input:checked+span{font-weight:700}
  .rc-sw label:has(input:checked){background:var(--line)}
  .rc-pos{border:0;padding:0;overflow:hidden}
  .rc-lines{padding:1rem 1rem .2rem}
  .rc-row{display:grid;grid-template-columns:1.8rem minmax(8rem,1fr) 4.2rem 5.4rem 5.8rem 4.4rem 6.6rem 1.4rem;gap:.55rem;align-items:start;padding:.65rem 0;border-bottom:1px dashed var(--line)}
  .rc-nr{width:1.6rem;height:1.6rem;border-radius:50%;background:var(--line);display:grid;place-items:center;font-size:.8rem;margin-top:.45rem}
  .rc-sum{text-align:right;font-weight:700;padding-top:.4rem}
  .rc-sum select{width:auto;margin-top:.3rem;font:inherit;font-size:.72rem;font-weight:700;border:1px solid var(--ink);border-radius:1rem;padding:.08rem .35rem;background:var(--surface);color:var(--ink)}
  .rc-del{background:none;border:0;cursor:pointer;color:var(--muted);font-size:1.05rem;padding:.45rem 0 0}
  .rc-more{grid-column:2 / -1}
  .rc-more summary{cursor:pointer;color:var(--muted);font-size:.82rem}
  .rc-more-in{display:grid;grid-template-columns:1fr 1fr;gap:.9rem .6rem;padding-top:.8rem}
  .rc-add{display:flex;justify-content:center;gap:1rem;padding:.8rem 1rem 1rem}
  .rc-add button{font:inherit;font-size:.8rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase;border:1px solid #1a9a55;color:#1a9a55;background:var(--surface);border-radius:.2rem;padding:.45rem .9rem;cursor:pointer}
  .rc-bar{background:#4a4a4a;color:#fff;display:flex;justify-content:flex-end;align-items:stretch}
  .rc-bar div{padding:.75rem 1.1rem;text-align:right}
  .rc-bar small{display:block;font-size:.68rem;opacity:.85}
  .rc-bar strong{font-size:1.45rem}
  .rc-bar .net{background:#5a5a5a}
  .rc-hint{font-size:.8rem;color:var(--muted);margin:0}
  .rc-foot{display:flex;justify-content:flex-end;align-items:center;gap:1rem;flex-wrap:wrap}
  .rc-foot .lnk{background:none;border:0;font:inherit;font-size:.8rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase;color:var(--ink);cursor:pointer;text-decoration:none}
  .rc-foot .go{background:#1a9a55;color:#fff;border:0;border-radius:.2rem;padding:.55rem 1rem;font:inherit;font-size:.8rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase;cursor:pointer}
  @@media (max-width:760px){
    .rc-cols{grid-template-columns:1fr}
    .rc-row{grid-template-columns:1.8rem 1fr 1fr 1.6rem}
    .rc-row .w-name{grid-column:2 / 4;grid-row:1}
    .rc-row .rc-del{grid-column:4;grid-row:1}
    .rc-row .w-qty{grid-column:2}.rc-row .w-unit{grid-column:3}
    .rc-row .w-price{grid-column:2}.rc-row .w-pers{grid-column:3}
    .rc-row .rc-sum{grid-column:2 / 4}
    .rc-more-in{grid-template-columns:1fr}
  }
</style>
<form method="POST" action="{{ $inv ? route('invoices.update', $inv) : route('invoices.store') }}" class="rc" id="rc-form">
  @csrf
  @if ($inv) @method('PUT') @endif
  <input type="hidden" name="doc_type" value="{{ $docType }}">
  <div class="rc-top">
    <h1>{{ $docName }} {{ $inv ? 'bearbeiten' : 'erstellen' }}</h1>
    <span class="rc-sw" title="Preise werden netto eingegeben"><label><input type="radio" checked><span>✓ Netto</span></label></span>
  </div>
  @if ($klein)<div class="alert warn">Die Rechnungsdaten stehen auf <strong>Kleinunternehmer (§ 19 UStG)</strong>. Alle Positionen werden ohne Umsatzsteuer geschrieben.</div>@endif
  @if ($errors->any())<div class="alert error"><ul style="margin:0 0 0 1.1rem">@foreach ($errors->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif

  <div class="rc-card rc-cols">
    <div class="rc-col">
      <div class="rc-f"><label for="recipient_kind">Kunde aus</label>
        <select id="recipient_kind" name="recipient_kind">
          <option value="customer" @selected($kind === 'customer')>Gespeicherter Kunde</option>
          <option value="free" @selected($kind === 'free')>Neuer Kunde (Anschrift eingeben)</option>
          <option value="tenant" @selected($kind === 'tenant')>Mieter</option>
          <option value="owner" @selected($kind === 'owner')>Eigentümer</option>
        </select></div>
      <div class="rc-f" data-kind="customer"><label for="customer_id">Kunde</label>
        <select id="customer_id" name="customer_id"><option value="">Bitte wählen</option>
          @foreach ($customers as $cu)<option value="{{ $cu->id }}" data-number="{{ $cu->number }}" data-business="{{ $cu->business ? 1 : 0 }}" @selected($custId === $cu->id)>{{ $cu->name }}@if ($cu->city) · {{ $cu->city }}@endif ({{ $cu->number }})</option>@endforeach
        </select></div>
      <p class="rc-hint" data-kind="customer">@if ($customers->isEmpty())Noch kein Kunde gespeichert. Wähle „Neuer Kunde“ und setze den Haken „als Kunde speichern“.@else Anschrift kommt aus der <a href="{{ route('invoices.customers.index') }}">Kundenliste</a>.@endif</p>
      <div class="rc-f" data-kind="tenant"><label for="tenant_id">Mieter</label>
        <select id="tenant_id" name="tenant_id"><option value="">Bitte wählen</option>
          @foreach ($tenants as $t)<option value="{{ $t->id }}" data-business="{{ $t->type === 'firma' ? 1 : 0 }}" @selected((int) old('tenant_id', $inv?->tenant_id) === $t->id)>{{ $t->type === 'firma' ? $t->company_name : $t->display_name }}@if ($t->type === 'firma') (Firma)@endif</option>@endforeach
        </select></div>
      <div class="rc-f" data-kind="owner"><label for="owner_id">Eigentümer</label>
        <select id="owner_id" name="owner_id"><option value="">Bitte wählen</option>
          @foreach ($owners as $o)<option value="{{ $o->id }}" data-business="{{ trim((string) $o->vat_id) !== '' ? 1 : 0 }}" @selected((int) old('owner_id', $inv?->owner_id) === $o->id)>{{ $o->name }}</option>@endforeach
        </select></div>
      <p class="rc-hint" data-kind="tenant owner">Anschrift und E-Mail kommen aus den Stammdaten.</p>
      <div class="rc-col" data-kind="free">
        <div class="rc-f"><label for="b_name">Kunde</label><input id="b_name" name="b_name" value="{{ $b('name') }}" placeholder="Name des Kunden"></div>
        <div class="rc-f"><label for="b_street">Straße</label><input id="b_street" name="b_street" value="{{ $b('street') }}" placeholder="Straße und Hausnummer"></div>
        <div class="rc-2"><div class="rc-f"><label for="b_zip">PLZ</label><input id="b_zip" name="b_zip" value="{{ $b('zip') }}"></div><div class="rc-f"><label for="b_city">Ort</label><input id="b_city" name="b_city" value="{{ $b('city') }}"></div></div>
        <div class="rc-f"><label for="b_email">E-Mail</label><input id="b_email" name="b_email" type="email" value="{{ $b('email') }}"></div>
        <div class="rc-f"><label for="b_vat_id">USt-IdNr. (falls Unternehmen)</label><input id="b_vat_id" name="b_vat_id" value="{{ $b('vat_id') }}"></div>
        <div class="rc-f"><label for="b_country">Land</label><input id="b_country" name="b_country" list="country-list" value="{{ $b('country') }}" maxlength="60" placeholder="🌐 Deutschland"></div>
        <label class="rc-chk"><input type="checkbox" name="save_customer" value="1" @checked(old('save_customer', ! $inv))> als Kunde speichern (bekommt eine Kundennummer)</label>
      </div>
      <datalist id="country-list">@foreach (array_keys(Berechnung::COUNTRIES) as $c)<option value="{{ $c }}">@endforeach</datalist>
      <label class="rc-chk" data-kind="tenant owner free"><input type="checkbox" name="b_business" value="1" id="b_business" @checked(old('b_business', $buyer['business'] ?? false))> Kunde ist ein <strong>Unternehmen</strong> (dann zusätzlich E-Rechnung als XML)</label>
    </div>
    <div class="rc-col">
      <div class="rc-f"><label>Kundennummer</label><input readonly id="cust-no" value="{{ ((array) ($inv?->buyer ?? []))['customer_no'] ?? 'wird automatisch vergeben' }}"></div>
      @unless ($isTpl)<div class="rc-f"><label>{{ $isOffer ? 'Angebotsnummer' : 'Rechnungsnummer' }}</label><input readonly value="{{ $inv?->number ?? ($isOffer ? 'AN… (wird beim Fertigstellen vergeben)' : $nextNumber.' (wird automatisch vergeben)') }}"></div>@endunless
      <div class="rc-f"><label for="buyer_reference">Referenz des Kunden</label><input id="buyer_reference" name="buyer_reference" maxlength="100" value="{{ old('buyer_reference', $inv?->buyer_reference) }}" placeholder="freiwillig, z. B. Bestellnummer"></div>
      @if ($isTpl)
        <p class="rc-hint">Datum und Fälligkeit setzt der Lauf an jedem Termin selbst. In Bezeichnung, Zusatzzeile und Texten kannst du <strong>[Monat]</strong> (z. B. Dezember 2026), <strong>[Jahr]</strong> und <strong>[Zeitraum]</strong> (01.12.2026 bis 31.12.2026) schreiben, das wird jedes Mal ersetzt.</p>
      @else
      <div class="rc-f"><label for="issued_on">{{ $isOffer ? 'Angebotsdatum' : 'Datum' }}</label><input id="issued_on" name="issued_on" type="date" value="{{ $d('issued_on') ?: date('Y-m-d') }}"></div>
      <div class="rc-f"><label for="due_on">{{ $isOffer ? 'Gültig bis' : 'Zahlbar bis' }}</label><input id="due_on" name="due_on" type="date" value="{{ $d('due_on') }}"></div>
      <p class="rc-hint">@if ($isOffer) Leer = 30 Tage nach dem Angebotsdatum. @else Leer = {{ $defaults['due_days'] === 0 ? 'zahlbar sofort' : $defaults['due_days'].' Tage' }}. Der Leistungszeitraum kommt aus den Zeiträumen der Positionen, ohne Zeitraum gilt das Rechnungsdatum.@endif</p>
      @endif
    </div>
  </div>

  <div class="rc-card">
    <div class="rc-f"><label for="intro">Einleitungstext</label><textarea id="intro" name="intro" rows="2" maxlength="500">{{ old('intro', $inv?->intro ?: ($isOffer ? 'Gerne bieten wir Ihnen die folgenden Leistungen an:' : $introDefault)) }}</textarea></div>
    <div class="rc-f"><label for="note">Weiterer Text (freiwillig, steht unter der Einleitung)</label><textarea id="note" name="note" rows="1" maxlength="2000">{{ old('note', $inv?->note) }}</textarea></div>
    <p class="rc-hint">Der Einleitungstext ist aus den <a href="{{ route('invoices.settings') }}">Rechnungsdaten</a> vorbelegt und lässt sich hier für diese Rechnung ändern.</p>
  </div>

  <div class="rc-card rc-pos">
    <div class="rc-lines" id="lines">
      @foreach ($rows as $i => $r)
        <div class="rc-row">
          <div class="rc-nr" data-nr>{{ $i + 1 }}</div>
          <div class="rc-f w-name"><label>Artikel / Bezeichnung</label><input name="lines[{{ $i }}][name]" value="{{ $r['name'] }}" maxlength="300" placeholder="{{ $articles->isNotEmpty() ? 'Artikel wählen oder Bezeichnung tippen' : 'Bezeichnung, z. B. Übernachtung' }}" list="article-list" autocomplete="off"></div>
          <div class="rc-f w-qty"><label>Anzahl</label><input name="lines[{{ $i }}][qty]" inputmode="decimal" value="{{ $r['qty'] }}" placeholder="1,00" data-calc></div>
          <div class="rc-f w-unit"><label>Einheit</label><select name="lines[{{ $i }}][unit]">@foreach (Berechnung::UNITS as $k => $label)<option value="{{ $k }}" @selected($r['unit'] === $k)>{{ $label }}</option>@endforeach</select></div>
          <div class="rc-f w-price"><label>a (netto €)</label><input name="lines[{{ $i }}][price]" inputmode="decimal" value="{{ $r['price'] }}" placeholder="0,00" data-calc></div>
          <div class="rc-f w-pers"><label>Personen</label><input name="lines[{{ $i }}][persons]" inputmode="decimal" value="{{ $r['persons'] }}" placeholder="–" data-calc></div>
          <div class="rc-sum"><div data-total>0,00 €</div>
            <select name="lines[{{ $i }}][rate]" aria-label="Umsatzsteuer" data-calc @disabled($klein)>@foreach (Berechnung::RATES as $rt)<option value="{{ $rt }}" @selected((int) $r['rate'] === $rt)>USt {{ $rt }} %</option>@endforeach</select>@if ($klein)<input type="hidden" name="lines[{{ $i }}][rate]" value="0">@endif
          </div>
          <button type="button" class="rc-del" data-del title="Position löschen" aria-label="Position löschen">🗑</button>
          <details class="rc-more" @if ($r['from'] || $r['to'] || $r['detail'] || $r['extra'] || $r['exempt']) open="open" @endif>
            <summary>Zeitraum (setzt die Nächte als Anzahl), Zusatzzeile, Zusätzliche Kosten</summary>
            <div class="rc-more-in">
              <div class="rc-f"><label>Zeitraum von</label><input name="lines[{{ $i }}][from]" type="date" value="{{ $r['from'] }}"></div>
              <div class="rc-f"><label>Zeitraum bis</label><input name="lines[{{ $i }}][to]" type="date" value="{{ $r['to'] }}"></div>
              <div class="rc-f"><label>Zusatzzeile unter dem Zeitraum (z. B. Anschrift)</label><textarea name="lines[{{ $i }}][detail]" rows="2" maxlength="300">{{ $r['detail'] }}</textarea></div>
              <div class="rc-f"><label>Grund bei 0 % (Steuerbefreiung)</label><input name="lines[{{ $i }}][exempt]" list="exempt-list" value="{{ $r['exempt'] }}" maxlength="190"></div>
              <label class="rc-chk"><input type="checkbox" name="lines[{{ $i }}][extra]" value="1" data-calc @checked($r['extra'])> zählt unter „Zusätzliche Kosten“</label>
            </div>
          </details>
        </div>
      @endforeach
    </div>
    <datalist id="article-list">@foreach ($articles as $ar)<option value="{{ $ar->name }}">{{ $ar->number }} · {{ number_format((float) $ar->unit_net, 2, ',', '.') }} € netto / {{ $ar->unitLabel() }}</option>@endforeach</datalist>
    <datalist id="exempt-list">@foreach (Berechnung::EXEMPTIONS as $x)<option value="{{ $x }}">@endforeach</datalist>
    <div class="rc-add"><button type="button" id="more">⊕ Position</button></div>
    <div class="rc-bar"><div class="net"><small>Summe (Netto)</small><strong id="sum-net">0,00 €</strong></div><div><small>Gesamtbetrag</small><strong id="sum-gross">0,00 €</strong></div></div>
  </div>
  <p class="rc-hint">@if ($articles->isNotEmpty())Tippe in „Artikel / Bezeichnung“ und wähle einen Artikel, dann kommen Einheit, Preis und Steuersatz aus der <a href="{{ route('articles.index') }}">Artikelliste</a>. @endif Preis = Anzahl × Personen × a (Personen leer = 1). Steuersatz je Position wählbar.@unless ($klein) Vermietung an Firmen meist 19 %, Beherbergung 7 %.@endunless</p>

  <div class="rc-foot">
    <a class="lnk" href="{{ $inv ? route('invoices.show', $inv) : route($isOffer ? 'offers.index' : 'invoices.index') }}">Abbrechen</a>
    <button class="lnk" type="submit" name="go" value="stay">Zwischenspeichern</button>
    <button class="go" type="submit" name="go" value="preview">{{ $isTpl ? 'Vorlage speichern' : 'Weiter zur Vorschau' }}</button>
  </div>
</form>
<script>
(function(){
  var kindSel=document.getElementById('recipient_kind');
  function show(){var k=kindSel.value;document.querySelectorAll('[data-kind]').forEach(function(el){el.style.display=el.dataset.kind.split(' ').indexOf(k)>=0?'':'none';});}
  kindSel.addEventListener('change',show);show();
  var cs=document.getElementById('customer_id'),cn=document.getElementById('cust-no');
  function custNo(){var o=cs.options[cs.selectedIndex];if(kindSel.value==='customer'&&o&&o.dataset.number){cn.value=o.dataset.number;}else if(kindSel.value!=='customer'&&!{{ ! empty(((array) ($inv?->buyer ?? []))['customer_no']) ? 'true' : 'false' }}){cn.value='wird automatisch vergeben';}}
  cs.addEventListener('change',custNo);kindSel.addEventListener('change',custNo);custNo();
  ['tenant_id','owner_id','customer_id'].forEach(function(id){var s=document.getElementById(id);
    if(s){s.addEventListener('change',function(){var o=s.options[s.selectedIndex];if(o&&o.dataset.business!==undefined){document.getElementById('b_business').checked=o.dataset.business==='1';}});}});
  var box=document.getElementById('lines'),n=box.children.length;
  function eur(c){return (c/100).toLocaleString('de-DE',{minimumFractionDigits:2,maximumFractionDigits:2})+' €';}
  function val(el){var v=(el&&el.value||'').trim().replace(/\./g,'').replace(',','.');return v===''?null:parseFloat(v);}
  function lineCents(row){
    var q=val(row.querySelector('[name$="[qty]"]')),p=val(row.querySelector('[name$="[persons]"]')),a=val(row.querySelector('[name$="[price]"]'));
    if(a===null||isNaN(a)){return 0;}
    return Math.round((q===null||isNaN(q)?1:q)*(p===null||isNaN(p)||p<=0?1:p)*a*100);
  }
  // Summenleiste wie auf der Rechnung: Steuer je Satz auf die Summe gerechnet
  function calc(){
    var net=0,groups={};
    Array.prototype.forEach.call(box.children,function(row,i){
      var c=lineCents(row),r=row.querySelector('select[name$="[rate]"]'),rate=r&&!r.disabled?parseFloat(r.value):0;
      row.querySelector('[data-total]').textContent=eur(c);row.querySelector('[data-nr]').textContent=i+1;
      net+=c;groups[rate]=(groups[rate]||0)+c;
    });
    var vat=0;Object.keys(groups).forEach(function(k){vat+=Math.round(groups[k]*parseFloat(k)/100);});
    document.getElementById('sum-net').textContent=eur(net);document.getElementById('sum-gross').textContent=eur(net+vat);
  }
  function clear(row){
    row.querySelectorAll('input,select,textarea').forEach(function(el){
      if(el.type==='checkbox'){el.checked=false;}
      else if((el.tagName==='INPUT'&&el.type!=='hidden')||el.tagName==='TEXTAREA'){el.value='';}
      if(el.tagName==='SELECT'&&el.name.indexOf('[unit]')>0){el.value='DAY';}
      if(el.tagName==='SELECT'&&el.name.indexOf('[rate]')>0){el.value='{{ $klein ? 0 : 19 }}';}
    });
    var d=row.querySelector('details');if(d){d.open=false;}
  }
  document.getElementById('more').addEventListener('click',function(){
    var c=box.children[box.children.length-1].cloneNode(true);
    c.querySelectorAll('[name]').forEach(function(el){el.name=el.name.replace(/lines\[\d+\]/,'lines['+n+']');});
    clear(c);box.appendChild(c);n++;calc();c.querySelector('[name$="[name]"]').focus();
  });
  box.addEventListener('click',function(e){
    if(!e.target.hasAttribute('data-del')){return;}
    var row=e.target.closest('.rc-row');
    if(box.children.length>1){row.remove();}else{clear(row);}
    calc();
  });
  // Zeitraum gewählt: Anzahl = Nächte (bis minus von), Einheit Tag. Anzahl bleibt danach von Hand änderbar.
  box.addEventListener('change',function(e){
    var n=e.target.name||'';if(!/\[(from|to)\]$/.test(n)){return;}
    var row=e.target.closest('.rc-row'),f=row.querySelector('[name$="[from]"]').value,t=row.querySelector('[name$="[to]"]').value;
    if(!f||!t){return;}
    var nights=Math.round((Date.parse(t+'T12:00:00Z')-Date.parse(f+'T12:00:00Z'))/86400000);
    if(nights>0){row.querySelector('[name$="[qty]"]').value=nights;row.querySelector('select[name$="[unit]"]').value='DAY';}
  });
  // Artikel aus der Artikelliste: Name gewählt → Einheit, Preis, Steuersatz und Zusatzzeile übernehmen
  var arts={!! json_encode($articles->mapWithKeys(fn ($a) => [$a->name => ['unit' => $a->unit, 'price' => number_format((float) $a->unit_net, 2, ',', ''), 'rate' => (int) $a->vat_rate, 'detail' => (string) $a->detail]])->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
  box.addEventListener('change',function(e){
    var n=e.target.name||'';if(!/\[name\]$/.test(n)){return;}
    var a=arts[e.target.value];if(!a){return;}
    var row=e.target.closest('.rc-row');
    row.querySelector('select[name$="[unit]"]').value=a.unit;row.querySelector('[name$="[price]"]').value=a.price;
    var r=row.querySelector('select[name$="[rate]"]');if(r&&!r.disabled){r.value=String(a.rate);}
    if(a.detail){var dt=row.querySelector('[name$="[detail]"]');if(dt&&!dt.value){dt.value=a.detail;row.querySelector('details').open=true;}}
    var q=row.querySelector('[name$="[qty]"]');if(!q.value){q.value='1';}
  });
  box.addEventListener('input',calc);box.addEventListener('change',calc);calc();
})();
</script>
@endsection
