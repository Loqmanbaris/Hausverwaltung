{{-- Gemeinsame Darstellung der Umsätze (Eingänge, Ausgaben, Alle Umsätze). --}}
<style>
.bk-tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 1rem}
.bk-tabs a{padding:.4rem .8rem;border:1px solid var(--line-strong);border-radius:2rem;text-decoration:none;color:var(--ink);background:var(--surface)}
.bk-tabs a.on{background:var(--primary);color:var(--on-primary);border-color:var(--ink)}
.bk-tx{border:1px solid var(--line);border-radius:.6rem;padding:.8rem 1rem;margin:0 0 .8rem;background:var(--surface)}
.bk-tx.bk-target{border-color:#e0b100;background:var(--brass-bg)}
.bk-top{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem}
.bk-amt{font-size:1.15rem;font-weight:700;white-space:nowrap}
.bk-amt.in{color:var(--ok)}.bk-amt.out{color:var(--danger)}
.bk-purpose{margin:.25rem 0 .4rem;word-break:break-word}
.bk-sug{background:var(--surface-2);border-radius:.45rem;padding:.5rem .7rem;margin:.4rem 0}
.bk-form{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;margin-top:.4rem}
.bk-form select{flex:1 1 16rem;min-width:0;width:auto;padding:.4rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;background:var(--surface)}
.bk-form input[name=amount]{width:7rem;padding:.4rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit;text-align:right}
.bk-form input[name=note]{flex:1 1 10rem;width:auto;padding:.4rem;border:1px solid var(--line-strong);border-radius:.4rem;font:inherit}
.bk-right{display:flex;flex-direction:column;align-items:flex-end;gap:.2rem}
.bk-edit{font-size:.85rem;color:var(--muted);text-decoration:none;border:1px solid var(--line-strong);border-radius:1rem;padding:.1rem .6rem;white-space:nowrap;background:var(--surface)}
.bk-edit:hover{color:var(--ink);border-color:var(--ink)}
.bk-sure{display:inline-block;background:var(--ok-bg);color:var(--ok);border-radius:1rem;padding:.05rem .5rem;font-size:.85rem;font-weight:600}
</style>
