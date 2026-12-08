@extends('layouts.app')
@section('title', 'Inserat vorbereiten')
@section('content')
@include('partials.sd-styles')
@include('partials.sd-flash')
<style>
.pt-box{position:relative;margin:0 0 .9rem}
.pt-box label{display:block;font-weight:600;margin-bottom:.25rem}
.pt-box textarea,.pt-box input{width:100%;padding:.5rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;font-size:16px;background:var(--surface-2)}
.pt-box textarea{min-height:7rem}
.pt-copy{margin-top:.3rem}
.pt-len{color:var(--muted);font-size:.85rem;margin-left:.4rem;font-weight:400}
.pt-facts{display:grid;grid-template-columns:max-content 1fr;gap:.25rem 1rem;margin:0}
.pt-facts dt{color:var(--muted)}
.pt-facts dd{margin:0}
.pt-step{display:inline-flex;align-items:center;justify-content:center;width:1.6rem;height:1.6rem;border-radius:50%;background:var(--brand);color:#fff;font-size:.9rem;margin-right:.4rem;vertical-align:middle}
.pt-row{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
.pt-dot{display:inline-block;width:.65rem;height:.65rem;border-radius:50%;background:#9aa3ad;margin-right:.35rem}
.pt-dot.on{background:#2e9e5b}
.pt-photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(5.5rem,1fr));gap:.4rem;margin:.2rem 0 .7rem}
.pt-photos a{position:relative;display:block;aspect-ratio:4/3;border-radius:.4rem;overflow:hidden;border:1px solid var(--line)}
.pt-photos img{width:100%;height:100%;object-fit:cover;display:block}
.pt-photos span{position:absolute;left:.2rem;top:.2rem;background:rgba(0,0,0,.6);color:#fff;font-size:.75rem;padding:0 .3rem;border-radius:.25rem}
.pt-open{margin-top:.2rem}
details.pt-more summary{cursor:pointer;font-weight:600}
</style>
<div class="sd-head">
  <h1>Inserat vorbereiten</h1>
  <div class="sd-actions">
    <a class="sd-btn sec" href="{{ route('listings.edit', $listing) }}">Inserat bearbeiten</a>
  </div>
</div>
<p class="sd-muted">{{ $listing->title }} · {{ $listing->unit?->label }}, {{ $listing->unit?->property?->name }}. Texte mit „Kopieren“ übernehmen, dann Kleinanzeigen oder Facebook öffnen und einfügen. Fotos in der Reihenfolge 01, 02 … hochladen, das erste ist das Titelbild.</p>
@if (! empty($missing))
  <div class="sd-err" style="background:var(--brass-bg);border-color:var(--brass-line);color:var(--brass)">Noch nicht vollständig: {{ implode(', ', $missing) }}. <a href="{{ route('listings.edit', $listing) }}">Jetzt ergänzen</a></div>
@endif

<div class="sd-card">
  <h2><span class="pt-step">1</span>Eigene Webseite</h2>
  <div class="pt-row">
    <span><span @class(['pt-dot', 'on' => $listing->isOnline()])></span>{{ $listing->isOnline() ? 'Wird auf der Webseite angezeigt.' : 'Noch nicht auf der Webseite.' }}</span>
    @if ($listing->isOnline())
      <a class="sd-btn sec small" href="{{ route('public.listing', $listing->slug) }}" target="_blank" rel="noopener">Ansehen</a>
      <form method="POST" action="{{ route('listings.status', $listing) }}" class="sd-inline">@csrf<input type="hidden" name="status" value="offline"><input type="hidden" name="zurueck" value="vorbereiten"><button class="sd-btn sec small" type="submit">Von der Webseite nehmen</button></form>
    @else
      <form method="POST" action="{{ route('listings.status', $listing) }}" class="sd-inline">@csrf<input type="hidden" name="status" value="online"><input type="hidden" name="zurueck" value="vorbereiten"><button class="sd-btn small" type="submit">Auf Webseite zeigen</button></form>
    @endif
  </div>
  @unless ($listing->isOnline())
    <p class="sd-muted" style="margin:.5rem 0 0">Tipp: zuerst auf die Webseite stellen. Dann funktioniert der Link „Mehr Fotos und Anfrage“ in den Texten unten.</p>
  @endunless
</div>

<div class="sd-card">
  <h2><span class="pt-step">2</span>Fotos</h2>
  @if ($listing->photos->isEmpty())
    <p class="sd-muted" style="margin:0">Noch keine Fotos. <a href="{{ route('listings.edit', $listing) }}#fotos">Fotos hinzufügen</a></p>
  @else
    <div class="pt-photos">
      @foreach ($listing->photos as $i => $p)
        <a href="{{ route('listings.photos.show', [$listing, $p, 'l']) }}" download="{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}.jpg" data-photo="{{ route('listings.photos.show', [$listing, $p, 'l']) }}"><img src="{{ route('listings.photos.show', [$listing, $p, 's']) }}" alt="Foto {{ $i + 1 }}" loading="lazy"><span>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span></a>
      @endforeach
    </div>
    <div class="pt-row">
      <button class="sd-btn small" type="button" id="pt-share" hidden>Fotos aufs Handy speichern</button>
      <a class="sd-btn sec small" href="{{ route('listings.photos.zip', $listing) }}">Alle Fotos herunterladen (ZIP)</a>
    </div>
    <p class="sd-muted" style="margin:.5rem 0 0">Am Handy: „Fotos aufs Handy speichern“ tippen und „Bilder sichern“ wählen. Dann sind sie beim Einstellen in der Fotoauswahl.</p>
  @endif
</div>

<div class="sd-card">
  <h2><span class="pt-step">3</span>Kleinanzeigen</h2>
  <div class="pt-box">
    <label for="ka-title">Titel <span class="pt-len">{{ mb_strlen($ka['title']) }} / 65 Zeichen</span></label>
    <input id="ka-title" type="text" readonly value="{{ $ka['title'] }}">
    <button class="sd-btn sec small pt-copy" type="button" data-copy="ka-title">Kopieren</button>
  </div>
  @if ($ka['price'] !== '')
    <div class="pt-box">
      <label for="ka-price">Preis (€) <span class="pt-len">{{ $listing->kind === 'montage' ? 'erster angegebener Preis' : 'Gesamtmiete' }}</span></label>
      <input id="ka-price" type="text" readonly value="{{ $ka['price'] }}">
      <button class="sd-btn sec small pt-copy" type="button" data-copy="ka-price">Kopieren</button>
    </div>
  @endif
  <div class="pt-box">
    <label for="ka-text">Beschreibung <span class="pt-len">{{ mb_strlen($ka['text']) }} / 4000 Zeichen</span></label>
    <textarea id="ka-text" readonly style="min-height:14rem">{{ $ka['text'] }}</textarea>
    <button class="sd-btn sec small pt-copy" type="button" data-copy="ka-text">Kopieren</button>
  </div>
  <a class="sd-btn pt-open" href="https://www.kleinanzeigen.de/p-anzeige-aufgeben.html" target="_blank" rel="noopener">Kleinanzeigen öffnen und einstellen</a>
</div>

<div class="sd-card">
  <h2><span class="pt-step">4</span>Facebook</h2>
  <p class="sd-muted" style="margin-top:0">Für den Marketplace (Rubrik „Zu vermieten“) und für Wohnungsgruppen. Den ganzen Text in die Beschreibung einfügen.</p>
  @if ($fb['price'] !== '')
    <div class="pt-box">
      <label for="fb-price">Preis (€)</label>
      <input id="fb-price" type="text" readonly value="{{ $fb['price'] }}">
      <button class="sd-btn sec small pt-copy" type="button" data-copy="fb-price">Kopieren</button>
    </div>
  @endif
  <div class="pt-box">
    <label for="fb-text">Text <span class="pt-len">{{ mb_strlen($fb['text']) }} Zeichen</span></label>
    <textarea id="fb-text" readonly style="min-height:14rem">{{ $fb['text'] }}</textarea>
    <button class="sd-btn sec small pt-copy" type="button" data-copy="fb-text">Kopieren</button>
  </div>
  <a class="sd-btn pt-open" href="https://www.facebook.com/marketplace/create/rental" target="_blank" rel="noopener">Facebook Marketplace öffnen</a>
</div>

<div class="sd-card">
  <details class="pt-more">
    <summary>ImmoScout24 und Eckdaten</summary>
    <dl class="pt-facts" style="margin:.8rem 0 1rem">
      @foreach ($facts as $k => $v)
        <dt>{{ $k }}</dt><dd>{{ $v }}</dd>
      @endforeach
    </dl>
    @foreach (['title' => ['Titel', 100], 'description' => ['Objektbeschreibung', 3999], 'equipment' => ['Ausstattung', 3999], 'location' => ['Lage', 3999], 'other' => ['Sonstiges', 3999]] as $k => [$label, $max])
      <div class="pt-box">
        <label for="is-{{ $k }}">{{ $label }} <span class="pt-len">{{ mb_strlen($is24[$k]) }} / {{ $max }} Zeichen</span></label>
        @if ($k === 'title')
          <input id="is-{{ $k }}" type="text" readonly value="{{ $is24[$k] }}">
        @else
          <textarea id="is-{{ $k }}" readonly>{{ $is24[$k] }}</textarea>
        @endif
        <button class="sd-btn sec small pt-copy" type="button" data-copy="is-{{ $k }}">Kopieren</button>
      </div>
    @endforeach
  </details>
</div>

<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var f = document.getElementById(b.dataset.copy);
    var done = function () { b.textContent = 'Kopiert ✓'; setTimeout(function () { b.textContent = 'Kopieren'; }, 1500); };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(f.value).then(done);
    } else {
      f.select(); document.execCommand('copy'); done();
    }
  });
});
// Fotos über das Teilen-Menü des Handys sichern (nur wenn das Gerät Dateien teilen kann)
(function () {
  var b = document.getElementById('pt-share');
  if (!b || !navigator.canShare || !window.File) { return; }
  try { if (!navigator.canShare({ files: [new File(['x'], 'x.jpg', { type: 'image/jpeg' })] })) { return; } } catch (e) { return; }
  b.hidden = false;
  // Fotos gleich vorladen, damit das Teilen-Menü beim Tippen sofort aufgeht (Safari verlangt das)
  var links = Array.prototype.slice.call(document.querySelectorAll('[data-photo]'));
  var ready = Promise.all(links.map(function (a, i) {
    return fetch(a.dataset.photo, { credentials: 'same-origin' }).then(function (r) { return r.blob(); })
      .then(function (blob) { return new File([blob], String(i + 1).padStart(2, '0') + '.jpg', { type: 'image/jpeg' }); });
  }));
  b.addEventListener('click', function () {
    ready.then(function (files) { return navigator.share({ files: files }); }).catch(function () {});
  });
})();
</script>
@endsection
