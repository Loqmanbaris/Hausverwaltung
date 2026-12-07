<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $inv->kindLabel() }} {{ $inv->number ?? '(Entwurf)' }}</title>
{{-- Aussehen wie die Excel-Vorlage „Rechnungen Vorlage 2026“ (RE013), gleiches Bild wie das PDF (RechnungPdf) --}}
<style>
@page{size:A4;margin:18mm 22mm 14mm 18mm}
*{box-sizing:border-box}
body{font:9pt/1.35 Arial,Helvetica,sans-serif;color:#111;margin:0;background:#e9ecef;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.toolbar{position:sticky;top:0;background:#1f4e79;color:#fff;padding:.6rem 1rem;display:flex;gap:1rem;align-items:center;flex-wrap:wrap;z-index:2}
.toolbar button,.toolbar a{font:inherit;font-size:11pt;padding:.4rem .9rem;border:0;border-radius:.4rem;background:#fff;color:#1f4e79;cursor:pointer;text-decoration:none}
.sheet{background:#fff;width:210mm;min-height:297mm;margin:10mm auto;padding:20mm 23mm 16mm 18mm}
.bg{background:#eaf3fa}
.head{display:grid;grid-template-columns:96mm 1fr}
.brand div{color:#fff;font-weight:700;text-align:center;display:flex;align-items:center;justify-content:center}
.brand .b1{background:#000;height:13.8mm;font-size:17pt}
.brand .b2{background:#31798c;height:13.4mm;font-size:15pt}
.from{text-align:right;padding:1.6mm 1mm 0 0;line-height:6.9mm}
.from a{color:#1155cc}
.addr{display:grid;grid-template-columns:1fr 50mm;margin-top:9mm;padding:0 .7mm;line-height:6.7mm}
.meta{display:grid;grid-template-columns:1fr auto;align-self:start}
.meta .r{text-align:right}
.draft{color:#b42318}
.intro{padding:5mm .7mm 0}
.intro p{margin:0 0 1mm}
table{width:100%;border-collapse:collapse;margin-top:8mm;color:#1f3b57;font-size:9.5pt}
th{font-weight:700;text-align:center;padding:1mm .5mm 1.4mm}
td{background:#fff;border:.5pt solid #a6a6a6;padding:1.2mm 1.4mm;height:7mm;text-align:center;vertical-align:middle}
td.l{text-align:left}
td.r{text-align:right;white-space:nowrap}
col.c1{width:16.6mm}col.c2{width:30mm}col.c3{width:49.7mm}col.c4{width:22.2mm}col.c5{width:19.4mm}
.sums{margin-top:9mm;color:#1f4e79;font-size:10pt;padding:0 1mm 0 .7mm}
.sums div{display:flex;justify-content:space-between;line-height:6.7mm}
.total{border-top:1.2pt solid #000;margin-top:2.8mm;padding-top:.6mm}
.total b{font-weight:700}
.notes{font-size:8pt;color:#444;padding:6mm .7mm 0}
.notes p{margin:0 0 1mm}
.pay{color:#1f4e79;padding:4mm .7mm 0;line-height:6.7mm}
.pay p{margin:0}
.foot{display:flex;justify-content:space-between;align-items:flex-end;color:#1f3b57;padding:6.5mm 1mm 3mm .7mm;line-height:4.8mm}
@media print{body{background:#fff}.toolbar{display:none}.sheet{margin:0;width:auto;min-height:auto;padding:0}}
@media screen and (max-width:820px){.sheet{width:auto;margin:0;padding:4mm}.head{grid-template-columns:1fr}.from{text-align:left}.addr{grid-template-columns:1fr}table{font-size:8pt}}
</style>
</head>
<body>
@php
  use App\Support\Rechnung\Aussteller;
  use App\Support\Rechnung\Berechnung;
  use App\Support\Rechnung\RechnungPdf;
  $s = (array) ($inv->seller ?: Aussteller::snapshot());
  $s += ['brand' => Aussteller::DEFAULTS['inv_brand'], 'brand_sub' => Aussteller::DEFAULTS['inv_brand_sub'], 'bank_name' => '', 'intro' => Aussteller::DEFAULTS['inv_intro'], 'thanks' => Aussteller::DEFAULTS['inv_thanks']];
  $b = (array) $inv->buyer;
  $credit = $inv->isCredit();
  $sign = $credit ? '-' : '';
  $eur = fn (int $c) => RechnungPdf::signed($sign, $c);
  $t = RechnungPdf::split($sum, RechnungPdf::extraNet($inv));
  $country = trim((string) ($b['country'] ?? ''));
  $hasPeriods = $inv->lines->contains(fn ($l) => $l->period_from !== null);
  $orig = $inv->original_id ? \App\Models\Invoice::query()->find($inv->original_id) : null;
  $rows = 0;
  $klein = ($s['tax_mode'] ?? 'regel') === 'klein';
  $due = $inv->due_on;
  $pay = ($due === null || ($inv->issued_on !== null && $due <= $inv->issued_on)) ? 'Zahlbar sofort, rein netto.' : 'Zahlbar bis '.$due->format('d.m.Y').', rein netto.';
  if ($inv->isOffer()) { $pay = $due ? 'Dieses Angebot gilt bis zum '.$due->format('d.m.Y').'.' : 'Dieses Angebot ist freibleibend.'; }
@endphp
<div class="toolbar"><button type="button" onclick="window.print()">Drucken</button><a href="{{ route('invoices.pdf', $inv) }}">PDF herunterladen</a><span>{{ $inv->kindLabel() }} {{ $inv->number ?? '(Entwurf)' }}</span></div>
<div class="sheet"><div class="bg">
  <div class="head">
    <div class="brand"><div class="b1">{{ trim((string) $s['brand']) !== '' ? $s['brand'] : $s['name'] }}</div><div class="b2">{{ $s['brand_sub'] }}</div></div>
    <div class="from">{{ $s['name'] }}<br>{{ $s['street'] }}<br>{{ $s['zip'] }} {{ $s['city'] }}@if (! empty($s['email']))<br><a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@endif</div>
  </div>
  <div class="addr">
    <div>{{ $b['name'] ?? '' }}<br>{{ $b['street'] ?? '' }}<br>{{ $b['zip'] ?? '' }} {{ $b['city'] ?? '' }}@if ($country !== '' && Berechnung::countryCode($country) !== 'DE')<br>{{ $country }}@endif @if (! empty($b['vat_id']))<br>USt-IdNr. {{ $b['vat_id'] }}@endif</div>
    <div class="meta">
      <span>{{ $credit ? 'Gs-Nr.:' : ($inv->isOffer() ? 'Ang.-Nr.:' : 'Re-Nr.:') }}</span><span class="r {{ $inv->number ? '' : 'draft' }}">{{ $inv->number ?? 'Entwurf' }}</span>
      <span>Datum:</span><span class="r">{{ $inv->issued_on?->format('d.m.Y') ?? date('d.m.Y') }}</span>
      @if ($orig?->number)<span>zu Re-Nr.:</span><span class="r">{{ $orig->number }}</span>@endif
    </div>
  </div>
  <div class="intro">
    <p>{{ $credit ? 'Wir schreiben Ihnen den folgenden Betrag gut.' : (trim((string) $inv->intro) !== '' ? $inv->intro : $s['intro']) }}</p>
    @if (! $hasPeriods && $inv->delivery_from)<p>Leistungszeitraum: {{ $inv->delivery_from->format('d.m.Y') }}@if ($inv->delivery_to && $inv->delivery_to != $inv->delivery_from) bis {{ $inv->delivery_to->format('d.m.Y') }}@endif</p>@endif
    @if ($inv->buyer_reference)<p>Ihre Referenz: {{ $inv->buyer_reference }}</p>@endif
    @if ($inv->note)<p style="white-space:pre-line">{{ $inv->note }}</p>@endif
  </div>
  <table>
    <colgroup><col class="c1"><col class="c2"><col class="c3"><col class="c4"><col class="c5"><col></colgroup>
    <thead><tr><th>Anzahl</th><th>Bezeichnung</th><th>Zeitraum</th><th>Personen</th><th>a</th><th>Preis</th></tr></thead>
    <tbody>
      @foreach ($inv->lines as $l)
        @php($rows++)
        <tr><td>{{ RechnungPdf::num($l->quantity) }}</td><td class="l">{{ $l->name }}</td><td>{{ $l->periodText() }}</td><td>{{ $l->persons !== null && (float) $l->persons > 0 ? RechnungPdf::num($l->persons, 2) : '' }}</td><td class="r">{{ $sign }}{{ number_format((float) $l->unit_net, 2, ',', '.') }} €</td><td class="r">{{ $eur($l->netCents()) }}</td></tr>
        @if (trim((string) $l->detail) !== '')
          @php($rows++)
          <tr><td></td><td></td><td style="white-space:pre-line">{{ trim((string) $l->detail) }}</td><td></td><td></td><td class="r">-&nbsp;&nbsp;&nbsp;€</td></tr>
        @endif
      @endforeach
      @for ($i = $rows; $i < 3; $i++)
        <tr><td></td><td></td><td></td><td></td><td></td><td class="r">-&nbsp;&nbsp;&nbsp;€</td></tr>
      @endfor
    </tbody>
  </table>
  <div class="sums">
    <div><span>Zwischensumme</span><span>{{ $eur($t['sub']) }}</span></div>
    @foreach ($t['taxes'] as $tx)<div><span>Steuersatz&nbsp; {{ RechnungPdf::num($tx['rate'], 2) }} %</span><span>{{ $eur($tx['vat']) }}</span></div>@endforeach
    <div><span>Zusätzliche Kosten</span><span>{{ $eur($t['extra']) }}</span></div>
    <div class="total"><span>{{ $credit ? 'Gutschriftbetrag' : 'Gesamtbetrag' }}</span><b>{{ $eur($t['gross']) }}</b></div>
  </div>
  <div class="notes">
    @foreach ($sum['groups'] as $g)@if ($g['rate'] <= 0 && ! empty($g['exemption']) && ! $klein)<p>Positionen mit 0 % Umsatzsteuer: {{ $g['exemption'] }}.</p>@endif @endforeach
    @if ($klein)<p>Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.</p>@endif
    @if (! empty($s['note']))<p>{{ $s['note'] }}</p>@endif
    @if ($inv->xml)<p>Die maßgebliche Rechnung ist die beigefügte E-Rechnung (XRechnung, XML).</p>@endif
  </div>
  <div class="pay">
    @unless ($credit)<p>{{ $pay }}</p>@endunless
    @if (trim((string) $s['thanks']) !== '')<p>{{ $s['thanks'] }}</p>@endif
  </div>
  <div class="foot">
    <div>{{ $s['holder'] ?? $s['name'] }}@if (trim((string) $s['bank_name']) !== '')<br>{{ $s['bank_name'] }}@endif<br>IBAN: {{ trim(chunk_split((string) ($s['iban'] ?? ''), 4, ' ')) }}@if (! empty($s['bic'])) &nbsp; BIC: {{ $s['bic'] }}@endif</div>
    <div style="text-align:right">@if (! empty($s['vat_id']) && ! empty($s['tax_number']))Ust.Nr. {{ $s['tax_number'] }}<br>@endif{{ ! empty($s['vat_id']) ? 'USt-IdNr. '.$s['vat_id'] : (! empty($s['tax_number']) ? 'Ust.Nr. '.$s['tax_number'] : '') }}</div>
  </div>
</div></div>
</body>
</html>
