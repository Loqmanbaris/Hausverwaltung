{{-- „✨ KI“ an Textfeldern (Wunsch Inhaber 03.12.2026, gleich wie im Telemaster-Portal): ein schwebender Knopf am gerade bearbeiteten Textfeld –
     Korrigieren, Umschreiben, Besser erklären, Kürzer, Rückgängig. Ausnahmen: data-ki-off am Feld oder einem Eltern-Element. --}}
<style>
    .tm-ki{position:fixed;z-index:2147483000;display:none;font:600 12.5px/1 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
    .tm-ki-btn{display:inline-flex;align-items:center;gap:5px;border:1px solid #d9c37a;background:#fffaf0;color:#7a5d00;border-radius:999px;padding:5px 10px;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.12)}
    .tm-ki-btn:hover{background:#fff3d6}
    .tm-ki-btn[disabled]{opacity:.7;cursor:wait}
    .tm-ki-menu{position:absolute;right:0;bottom:calc(100% + 6px);min-width:190px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.18);padding:4px;display:none}
    .tm-ki.below .tm-ki-menu{bottom:auto;top:calc(100% + 6px)}
    .tm-ki-menu button{display:flex;width:100%;align-items:center;gap:8px;border:0;background:transparent;color:#1f2937;text-align:left;padding:8px 10px;border-radius:7px;font:inherit;font-weight:500;font-size:13.5px;cursor:pointer}
    .tm-ki-menu button:hover{background:#f3f4f6}
    .tm-ki-menu .sep{height:1px;background:#e5e7eb;margin:4px 2px}
    .tm-ki-err{position:absolute;right:0;bottom:calc(100% + 6px);width:240px;background:#fef2f2;color:#991b1b;border:1px solid #fecaca;border-radius:8px;padding:8px 10px;font-weight:500;line-height:1.35;display:none}
    html[data-theme=dark] .tm-ki-btn{background:#3a3320;border-color:#6b5a24;color:#f0d77a}
    html[data-theme=dark] .tm-ki-menu{background:#1f2937;border-color:#374151}html[data-theme=dark] .tm-ki-menu button{color:#f3f4f6}html[data-theme=dark] .tm-ki-menu button:hover{background:#374151}
</style>
<script>
(() => {
    if (window.tmKi) return;
    const URL = @js(route('ai.improve')), CSRF = @js(csrf_token());
    // Ohne Schlüssel bleibt der Knopf sichtbar und sagt, was fehlt (vorher war er unsichtbar – 10.12.2026)
    const READY = @js(\App\Support\Ai\TextImprover::configured()), MISSING = @js(\App\Support\Ai\TextImprover::notConfiguredText());
    const MODES = [['korrigieren', '✓ Korrigieren'], ['umschreiben', '✎ Umschreiben'], ['erklaeren', '💡 Besser erklären'], ['kuerzer', '✂ Kürzer']];
    const undo = new WeakMap();
    let ta = null, busy = false, hideT = null;

    const box = document.createElement('div');
    box.className = 'tm-ki';
    box.innerHTML = '<div class="tm-ki-menu"></div><div class="tm-ki-err"></div><button type="button" class="tm-ki-btn" title="Text mit KI verbessern">✨ KI</button>';
    const btn = box.querySelector('.tm-ki-btn'), menu = box.querySelector('.tm-ki-menu'), err = box.querySelector('.tm-ki-err');
    // Fokus im Textfeld lassen, wenn man auf Knopf oder Menü tippt
    box.addEventListener('mousedown', e => e.preventDefault());

    const usable = el => el instanceof HTMLTextAreaElement && ! el.readOnly && ! el.disabled && ! el.closest('[data-ki-off]') && el.offsetParent !== null;

    function place() {
        if (! ta || ! document.contains(ta)) return hide(true);
        const r = ta.getBoundingClientRect();
        if (r.bottom < 0 || r.top > innerHeight) { box.style.display = 'none'; return; }
        box.style.display = 'block';
        const w = box.offsetWidth || 70, h = box.offsetHeight || 28;
        box.style.left = Math.max(4, Math.min(innerWidth - w - 4, r.right - w - 6)) + 'px';
        box.style.top = Math.max(4, Math.min(innerHeight - h - 4, r.bottom - h - 6)) + 'px';
        box.classList.toggle('below', r.top < 200);
    }
    function hide(now) {
        clearTimeout(hideT);
        const go = () => { if (busy) return; box.style.display = 'none'; menu.style.display = 'none'; err.style.display = 'none'; ta = null; };
        now ? go() : (hideT = setTimeout(go, 200));
    }
    function showMenu() {
        err.style.display = 'none';
        menu.innerHTML = MODES.map(([k, l]) => `<button type="button" data-k="${k}">${l}</button>`).join('')
            + (undo.has(ta) ? '<div class="sep"></div><button type="button" data-k="undo">↶ Rückgängig</button>' : '');
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }
    function setValue(el, v) {
        el.value = v;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
        el.focus();
    }
    function fail(msg) { err.textContent = msg; err.style.display = 'block'; setTimeout(() => { err.style.display = 'none'; }, 6000); }

    async function run(mode) {
        menu.style.display = 'none';
        const el = ta;
        if (! el) return;
        if (mode === 'undo') { if (undo.has(el)) { setValue(el, undo.get(el)); undo.delete(el); } return; }
        if (! READY) return fail(MISSING);
        const text = el.value;
        if (text.trim().length < 3) return fail('Bitte zuerst etwas Text eingeben.');
        busy = true; btn.disabled = true; btn.textContent = '✨ Denke …';
        try {
            const res = await fetch(URL, { method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ text, mode }) });
            const data = await res.json().catch(() => ({}));
            if (! res.ok || ! data.text) throw new Error(data.message || (res.status === 429 ? 'Zu viele Anfragen – bitte kurz warten.' : 'KI gerade nicht erreichbar.'));
            if (el.value === text) { undo.set(el, text); setValue(el, data.text); }
        } catch (e) { fail(e.message); }
        finally { busy = false; btn.disabled = false; btn.textContent = '✨ KI'; ta = el; place(); }
    }

    btn.addEventListener('click', () => ta && showMenu());
    menu.addEventListener('click', e => { const k = e.target.closest('button')?.dataset.k; if (k) run(k); });
    document.addEventListener('focusin', e => { if (busy) return; if (usable(e.target)) { clearTimeout(hideT); if (ta !== e.target) { menu.style.display = 'none'; err.style.display = 'none'; } ta = e.target; place(); } });
    document.addEventListener('focusout', e => { if (e.target === ta) hide(false); });
    addEventListener('scroll', () => ta && place(), true);
    addEventListener('resize', () => ta && place());
    document.addEventListener('input', e => { if (e.target === ta) place(); });
    const mount = () => document.body.appendChild(box);
    document.body ? mount() : document.addEventListener('DOMContentLoaded', mount);
    window.tmKi = { run };
})();
</script>
