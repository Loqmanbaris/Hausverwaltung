{{-- Design „Portal-Stil, aufgeräumt“ (03.12.2026, Wahl Inhaber aus drei Vorschlägen).
     Nur Aussehen: wird im Layout nach allen anderen Stilen geladen und überschreibt sie. Funktionen, Menü und Abläufe bleiben. --}}
<style>
:root{--paper:#eef0f3;--primary:#202c34;--primary-hover:#111a20;--line:#e3e7ec;--line-strong:#cfd5dc;--muted:#5d6773;--surface-2:#f6f7f9;--radius:10px;
  --st-ok:#1e8e5a;--st-late:#d64545;--st-part:#e0a100;--st-soon:#9aa3ad}
html[data-theme=dark]{--paper:#0f141a;--primary:#e6e9ee;--primary-hover:#ffffff;--st-ok:#4ade80;--st-late:#f87171;--st-part:#f5c26b;--st-soon:#6b7684}
body{background:var(--paper);font-family:"Roboto",system-ui,-apple-system,"Segoe UI","Helvetica Neue",Arial,sans-serif}

/* Kopfleiste hell, Menü bleibt anthrazit wie im Portal */
.topbar{background:var(--surface);color:var(--ink);border-bottom:1px solid var(--line)}
.topsearch input{background:var(--surface-2);border:1px solid var(--line);color:var(--ink)}
.topsearch input::placeholder{color:var(--muted)}
.topsearch input:focus{background:var(--surface);border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 15%,transparent)}
.usermenu .who{color:var(--ink)}
.usermenu .av{background:var(--hv-dark)}
html[data-theme=dark] .usermenu .av{background:var(--brand)}
.pm>summary:hover,.pm[open]>summary{background:var(--surface-2)}
.pm-caret{color:var(--muted)}
.pm-dot{border-color:var(--surface)}
.topbar .menu-btn:not(.sb-close){border-color:var(--line-strong);background:var(--surface);color:var(--ink)}
.sb-link.on{background:var(--brand);box-shadow:none;font-weight:500}
.sb-fold>summary.sb-title{font-size:11.5px;letter-spacing:.08em}

/* Seitenkopf */
.container{padding-top:1.6rem}
h1{font-size:1.6rem;letter-spacing:-.015em}
.sd-head{margin-bottom:1.1rem}

/* Knöpfe */
.btn,.sd-btn{border-radius:9px;font-weight:600;transition:background .12s,border-color .12s,box-shadow .12s}
.btn.primary,.sd-btn:not(.sec):not(.danger){background:var(--primary);border-color:var(--primary);color:var(--on-primary)}
.btn.primary:hover,.sd-btn:not(.sec):not(.danger):hover{background:var(--primary-hover);border-color:var(--primary-hover);color:var(--on-primary)}
.btn:not(.primary):not(.danger),.sd-btn.sec{background:var(--surface);border-color:var(--line-strong);color:var(--ink)}
.btn:not(.primary):not(.danger):hover,.sd-btn.sec:hover{border-color:var(--muted);box-shadow:0 1px 3px rgba(15,23,42,.08)}

/* Eingabefelder */
input[type=text],input[type=email],input[type=password],input[type=tel],input[type=number],input[type=date],input[type=month],input[type=search],select,textarea{border-color:var(--line-strong);border-radius:9px}

/* Karten: weiß, feiner Rahmen, kaum Schatten */
.panel,.sd-card,.card,.table-wrap{border:1px solid var(--line);border-radius:var(--radius)!important;box-shadow:0 1px 2px rgba(15,23,42,.04)!important}
.tile{border-radius:var(--radius)}
a.tile:hover{border-color:var(--brand)}

/* Tabellen: Kopf grau hinterlegt, Großbuchstaben, ruhige Linien */
th,table.sd th{background:var(--surface-2);color:var(--muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;padding-top:.65rem;padding-bottom:.65rem}
table.sd th,table.sd td,th,td{border-bottom-color:var(--line)}
table.sd td{vertical-align:middle}
table.sd tbody tr:hover td,.table-wrap tbody tr:hover td{background:color-mix(in srgb,var(--surface-2) 70%,var(--surface))}
.sd-card>.sd-table-wrap:first-child,.sd-card>.sd-table-wrap:last-child{margin-left:-1.2rem;margin-right:-1.2rem}
.sd-card>.sd-table-wrap table.sd th:first-child,.sd-card>.sd-table-wrap table.sd td:first-child{padding-left:1.2rem}
.sd-card>.sd-table-wrap table.sd th:last-child,.sd-card>.sd-table-wrap table.sd td:last-child{padding-right:1.2rem}
.sd-card>.sd-table-wrap:last-child{margin-bottom:-1.1rem}

/* Tabellen ohne Karte direkt auf der Seite bekommen selbst eine weiße Karte */
.container>.sd-table-wrap,.container>.table-wrap{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:0 1px 2px rgba(15,23,42,.04);margin-bottom:1rem}
.container>.sd-table-wrap table.sd tr:last-child td{border-bottom:0}

/* Status: farbiger Punkt vor dem Wort */
.rt-ok,.rt-late,.rt-part,.status-ok,.status-off,.status-wait,.st-dot{display:inline-flex;align-items:center;gap:.4rem;font-weight:600;white-space:nowrap}
.rt-ok::before,.rt-late::before,.rt-part::before,.status-ok::before,.status-off::before,.status-wait::before,.st-dot::before{content:"";width:.5rem;height:.5rem;border-radius:50%;background:currentColor;flex:none}
.rt-ok,.status-ok{color:var(--st-ok)}
.rt-late,.status-off{color:var(--st-late)}
html:not([data-theme=dark]) .rt-late,html:not([data-theme=dark]) .status-off{color:#c03030}
.rt-part,.status-wait{color:var(--brass)}
.sd-badge{border-radius:6px;padding:.1rem .5rem;font-size:.78rem;border:1px solid var(--line)}
.sd-badge.rt-ok,.sd-badge.rt-late{background:transparent}
strong.rt-ok::before,strong.rt-late::before,strong.rt-part::before{display:none}

/* Summen als ein Streifen: Bezeichnung oben, Zahl darunter, Trennlinien dazwischen */
.rt-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(10rem,1fr));gap:0;background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);padding:.95rem 0 .9rem;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.rt-stat{background:none;border:0;border-left:1px solid var(--line);border-radius:0;padding:.1rem 1.2rem;display:flex;flex-direction:column-reverse;justify-content:flex-end;gap:.2rem}
.rt-stat:first-child{border-left:0}
.rt-stat span{text-transform:uppercase;letter-spacing:.06em;font-size:11px;font-weight:700;color:var(--muted)}
.rt-stat strong{font-size:1.5rem;font-weight:700;font-variant-numeric:tabular-nums}
.rt-stat strong.rt-ok,.rt-stat strong.rt-late,.rt-stat strong.rt-part{display:block}
.rt-stat strong.rt-ok{color:var(--st-ok)}
.rt-stat strong.rt-late{color:var(--st-late)}
.rt-stat strong.rt-part{color:var(--brass)}
html:not([data-theme=dark]) .rt-stat strong.rt-late{color:#c03030}
.rt-bar{grid-column:1/-1;margin:.85rem 1.2rem 0;height:8px;border-radius:99px;overflow:hidden;display:flex;background:var(--surface-2)}
.rt-bar i{display:block;height:100%}
.rt-bar .ok{background:var(--st-ok)}
.rt-bar .late{background:var(--st-late)}

/* Mieteingang: dunkle Zeile je Eigentümer, Farblinie links je Stand */
table.sd tr.rt-owner td{background:var(--hv-dark)!important;color:#fff;font-weight:500;font-size:.88rem;letter-spacing:.02em;padding-top:.45rem;padding-bottom:.45rem;border-bottom:0}
table.sd tr[class*="rt-row-"] td:first-child{border-left:4px solid transparent}
table.sd tr.rt-row-ok td:first-child{border-left-color:var(--st-ok)}
table.sd tr.rt-row-late td:first-child{border-left-color:var(--st-late)}
table.sd tr.rt-row-part td:first-child{border-left-color:var(--st-part)}
table.sd tr.rt-row-soon td:first-child{border-left-color:var(--st-soon)}
.rt-sum td{background:var(--surface-2)}

/* E-Mails in den Farben der Hausverwaltung statt Outlook-Blau (Wunsch Inhaber 03.12.2026); Schrift wie im übrigen CRM */
.ml{--ol-blue:var(--brand);--ol-blue-h:color-mix(in srgb,var(--brand) 82%,#000);--ol-sel:color-mix(in srgb,var(--brand) 9%,#fff);--ol-sel-b:color-mix(in srgb,var(--brand) 28%,#fff);font-family:"Roboto",system-ui,-apple-system,"Segoe UI","Helvetica Neue",Arial,sans-serif}
html[data-theme=dark] .ml{--ol-blue:color-mix(in srgb,var(--brand) 70%,#fff);--ol-blue-h:color-mix(in srgb,var(--brand) 55%,#fff);--ol-sel:color-mix(in srgb,var(--brand) 18%,#1f1f1f);--ol-sel-b:color-mix(in srgb,var(--brand) 40%,#1f1f1f)}
.ml .pf-avatar,.pf-vs .pf-avatar{background:var(--av,var(--brand))}
.ml-file:hover{border-color:var(--brand)}
.ml-fic{background:var(--hv-dark)}

@@media (max-width:700px){
  .rt-stats{grid-template-columns:minmax(0,1fr);padding:.5rem 0 .8rem}
  .rt-stat{border-left:0;border-top:1px solid var(--line);padding:.55rem 1rem}
  .rt-stat:first-child{border-top:0}
  .rt-bar{margin:.6rem 1rem 0}
  table.rt-stack tr.rt-owner{padding:0}
  table.rt-stack tr.rt-owner td{padding:.45rem .8rem}
  table.rt-stack tr[class*="rt-row-"]{border-left:4px solid transparent;padding-left:.4rem}
  table.rt-stack tr[class*="rt-row-"] td:first-child{border-left:0}
  table.rt-stack tr.rt-row-ok{border-left-color:var(--st-ok)}
  table.rt-stack tr.rt-row-late{border-left-color:var(--st-late)}
  table.rt-stack tr.rt-row-part{border-left-color:var(--st-part)}
  table.rt-stack tr.rt-row-soon{border-left-color:var(--st-soon)}
}

/* Handyansicht (08.12.2026) */
/* Seite mindestens bildschirmhoch: aufklappende Auswahlfenster (z. B. Zeitraum) werden auf kurzen Seiten sonst unten abgeschnitten */
.mainwrap>main{min-height:calc(100vh - 60px)}
@@media (max-width:960px){
  /* Schatten des eingeklappten Menüs nicht als grauer Streifen links zeigen */
  .sb{box-shadow:none}
  body.nav-open .sb{box-shadow:0 10px 40px rgba(0,0,0,.35)}
  /* Eingabefelder mit 16 px Schrift: sonst vergrößert das iPhone beim Antippen die ganze Seite */
  html body input:not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]),html body .mainwrap select,html body .mainwrap textarea{font-size:16px!important}
}
@@media (max-width:700px){
  .container{padding-top:1.1rem}
  h1{font-size:1.4rem}
  /* Kleine Tabellen (bis 4 Spalten) passen aufs Handy; größere bleiben breit und lassen sich seitlich schieben */
  table:not(:has(tr>:nth-child(5))){min-width:0}
  table td.rt-num,table th.rt-num,table td.num,table th.num{white-space:nowrap}
}
</style>
