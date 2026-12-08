{{--
  Pop-up „Darlehen eintragen“ (Wunsch Inhaber 08.12.2026). Links mit data-loan-new (optional data-objekt="ID") öffnen es.
  Nach dem Speichern geht es zurück auf diese Seite. Ohne JavaScript führen die Links zur normalen Formularseite.
--}}
@php
  $dlgOwners = \App\Models\Owner::visibleTo(auth()->user())->orderBy('name')->get(['owners.id', 'owners.name']);
  $dlgProps = \App\Models\Property::visibleTo(auth()->user())->orderBy('name')->get(['properties.id', 'properties.name', 'properties.owner_id']);
  $dlgOpen = old('_dialog') === 'darlehen' && $errors->any();
@endphp
@if ($dlgOwners->isNotEmpty())
@include('finance.loan-assets')
<dialog class="ld-dlg" id="darlehen-dialog" aria-labelledby="darlehen-dialog-titel" @if ($dlgOpen) data-open @endif>
  <form method="POST" action="{{ route('loans.store') }}">
    @csrf
    <input type="hidden" name="_dialog" value="darlehen">
    <input type="hidden" name="zurueck" value="{{ old('zurueck', request()->fullUrl()) }}">
    <header>
      <div><h2 id="darlehen-dialog-titel">Darlehen eintragen</h2><p>Die sechs Angaben oben reichen. Alles andere kannst du später ergänzen.</p></div>
      <button type="button" class="ld-x" data-loan-close aria-label="Schließen">×</button>
    </header>
    <div class="ld-body">
      @if ($dlgOpen)<div class="ld-errs">Bitte die markierten Felder prüfen.</div>@endif
      @include('finance.loan-fields', ['loan' => new \App\Models\Loan(['kind' => 'annuitaet', 'interval_months' => 1, 'owner_id' => $dlgOwners->first()->id]), 'owners' => $dlgOwners, 'properties' => $dlgProps])
    </div>
    <footer>
      <button type="button" class="sd-btn sec" data-loan-close>Abbrechen</button>
      <button type="submit" class="sd-btn">Darlehen speichern</button>
    </footer>
  </form>
</dialog>
<script>
(function () {
  var dlg = document.getElementById('darlehen-dialog');
  if (!dlg || typeof dlg.showModal !== 'function') return;
  var prop = dlg.querySelector('#l-prop');
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-loan-new]');
    if (a) {
      e.preventDefault();
      if (a.dataset.objekt !== undefined) { prop.value = a.dataset.objekt; prop.dispatchEvent(new Event('change')); }
      dlg.showModal();
      return;
    }
    if (e.target.closest('[data-loan-close]')) { dlg.close(); }
  });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  if (dlg.hasAttribute('data-open')) { document.addEventListener('DOMContentLoaded', function () { dlg.showModal(); }); }
})();
</script>
@endif
