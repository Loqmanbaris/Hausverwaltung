{{-- Aussehen und Verhalten des Darlehens-Formulars (Seite und Pop-up). Einmal je Seite einbinden. --}}
<style>
.ld-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem 1rem}
.ld-full{grid-column:1/-1}
.ld-form .fi-hide{display:none}
.ld-form label{display:block;font-weight:600;font-size:.88rem;margin:0 0 .3rem;color:var(--ink)}
.ld-form input,.ld-form select,.ld-form textarea{width:100%;font:inherit;font-size:1rem;padding:.6rem .75rem;border:1px solid var(--line-strong);border-radius:10px;background:var(--surface);color:var(--ink);box-sizing:border-box}
.ld-form input:focus,.ld-form select:focus,.ld-form textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px color-mix(in srgb,var(--primary) 18%,transparent)}
.ld-unit{position:relative;display:flex;align-items:center}
.ld-unit input{padding-right:5.2rem}
.ld-unit span{position:absolute;right:.75rem;color:var(--muted);font-size:.9rem;pointer-events:none}
.ld-form small{display:block;color:var(--muted);font-size:.8rem;margin-top:.25rem}
.ld-form small.ld-err{color:var(--danger)}
.ld-hint{margin:0;padding:.65rem .8rem;border-radius:10px;background:var(--surface-2);color:var(--muted);font-size:.9rem}
.ld-hint strong{color:var(--ink)}
.ld-more{margin-top:1.1rem;border-top:1px solid var(--line);padding-top:.9rem}
.ld-more summary{cursor:pointer;font-weight:600;list-style:none;display:flex;align-items:baseline;gap:.5rem}
.ld-more summary::-webkit-details-marker{display:none}
.ld-more summary::before{content:"+";display:inline-grid;place-items:center;width:1.3rem;height:1.3rem;border-radius:50%;background:var(--surface-2);font-weight:700}
.ld-more[open] summary::before{content:"−"}
.ld-more summary span{color:var(--muted);font-weight:400;font-size:.88rem}
.ld-more .ld-grid{margin-top:.9rem}
.ld-dlg{border:0;padding:0;border-radius:18px;width:min(640px,calc(100vw - 2rem));max-height:calc(100dvh - 3rem);background:var(--surface);color:var(--ink);box-shadow:0 24px 60px rgba(15,23,42,.25)}
.ld-dlg::backdrop{background:rgba(15,23,42,.45)}
.ld-dlg form{display:flex;flex-direction:column;max-height:calc(100dvh - 3rem)}
.ld-dlg header{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.1rem 1.3rem .9rem;border-bottom:1px solid var(--line)}
.ld-dlg header h2{margin:0;font-size:1.2rem}
.ld-dlg header p{margin:.15rem 0 0;color:var(--muted);font-size:.88rem}
.ld-x{border:0;background:var(--surface-2);width:2.2rem;height:2.2rem;border-radius:50%;font-size:1.3rem;line-height:1;cursor:pointer;color:var(--ink)}
.ld-body{padding:1.1rem 1.3rem;overflow:auto}
.ld-dlg footer{display:flex;justify-content:flex-end;gap:.5rem;padding:.9rem 1.3rem;border-top:1px solid var(--line);background:var(--surface)}
.ld-errs{margin:0 0 1rem;padding:.6rem .8rem;border-radius:10px;background:var(--danger-bg);color:var(--danger);font-size:.9rem}
@media (max-width:640px){
  .ld-grid{grid-template-columns:minmax(0,1fr)}
  .ld-dlg{width:100vw;max-width:100vw;height:100dvh;max-height:100dvh;margin:0;border-radius:0}
  .ld-dlg form{height:100dvh;max-height:100dvh}
  .ld-body{flex:1}
  .ld-dlg footer .sd-btn{flex:1;justify-content:center;text-align:center}
}
</style>
<script>
(function () {
  function num(v) { v = String(v || '').replace(/[\s€%]/g, ''); if (v.indexOf(',') >= 0 || /^\d{1,3}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? null : n; }
  function eur(n) { return n.toLocaleString('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; }
  window.hvLoanFields = function (root) {
    if (!root || root.dataset.ready) return; root.dataset.ready = '1';
    var q = function (s) { return root.querySelector(s); };
    var kind = q('#l-kind'), owner = q('#l-owner'), prop = q('#l-prop'), iv = q('#l-int'), prev = q('[data-loan-preview]');
    var ivNames = { 1: '€ / Monat', 3: '€ / Quartal', 6: '€ / Halbjahr', 12: '€ / Jahr' };
    function upd() {
      var k = kind.value;
      root.querySelectorAll('[data-show]').forEach(function (el) { el.classList.toggle('fi-hide', el.getAttribute('data-show').split(' ').indexOf(k) < 0); });
      root.querySelectorAll('[data-label-tilgung]').forEach(function (el) { el.classList.toggle('fi-hide', k !== 'tilgung'); });
      root.querySelectorAll('[data-label-annuitaet]').forEach(function (el) { el.classList.toggle('fi-hide', k === 'tilgung'); });
      root.querySelectorAll('[data-interval-label]').forEach(function (el) { el.textContent = ivNames[iv.value] || '€'; });
      preview();
    }
    function preview() {
      var p = num(q('#l-principal').value), r = num(q('#l-rate').value), inst = num(q('#l-inst').value), m = parseInt(iv.value, 10) || 1;
      if (!p || r === null || !inst || kind.value === 'endfaellig') { prev.hidden = true; return; }
      var zins = Math.round(p * r / 100 * m / 12 * 100) / 100, tilg = kind.value === 'tilgung' ? inst : inst - zins;
      prev.hidden = false;
      prev.innerHTML = tilg > 0
        ? 'Erste Rate: <strong>' + eur(zins) + '</strong> Zinsen und <strong>' + eur(tilg) + '</strong> Tilgung.'
        : 'Die Rate deckt nicht einmal die Zinsen (' + eur(zins) + '). Bitte Rate oder Zinssatz prüfen.';
    }
    prop.addEventListener('change', function () { var o = prop.selectedOptions[0]; if (o && o.dataset.owner) owner.value = o.dataset.owner; });
    kind.addEventListener('change', upd); iv.addEventListener('change', upd);
    ['#l-principal', '#l-rate', '#l-inst'].forEach(function (s) { q(s).addEventListener('input', preview); });
    if (prop.value) prop.dispatchEvent(new Event('change'));
    upd();
  };
  document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('[data-loan-fields]').forEach(window.hvLoanFields); });
})();
</script>
