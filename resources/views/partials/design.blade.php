{{-- Design A „Hell und ruhig“ (08.12.2026, Wahl Inhaber; vorher B „Portal-Stil“ vom 03.12.2026).
     Weißes Seitenmenü, viel Luft, Orange als einziger Akzent, Stand als farbiges Etikett, Summen als einzelne Kacheln.
     Nur Aussehen: wird im Layout nach allen anderen Stilen geladen und überschreibt sie. Funktionen, Menü und Abläufe bleiben. --}}
<style>
:root{--paper:#fafafb;--line:#eceef1;--line-strong:#dfe2e6;--muted:#6b7280;--surface-2:#f4f5f7;--radius:14px;
  --primary:var(--brand);--primary-hover:color-mix(in srgb,var(--brand) 85%,#000);--on-primary:#fff;
  --st-ok:#067647;--st-late:#b42318;--st-part:#8a5300}
html[data-theme=dark]{--paper:#0f141a;--line:#2a3440;--line-strong:#3a4654;--surface-2:#1f2832;
  --primary:var(--brand);--primary-hover:color-mix(in srgb,var(--brand) 80%,#fff);--on-primary:#fff;
  --st-ok:#4ade80;--st-late:#f87171;--st-part:#f5c26b}
body{background:var(--paper);font-family:"Roboto",system-ui,-apple-system,"Segoe UI","Helvetica Neue",Arial,sans-serif}

/* Seitenmenü weiß mit feiner Linie, aktiver Punkt zart orange hinterlegt */
.sb{background:var(--surface);color:var(--ink);border-right:1px solid var(--line);scrollbar-color:var(--line-strong) transparent}
.sb-brand,.sb-brand:hover{color:var(--ink);border-bottom-color:var(--line)}
.sb-brand img{background:transparent;padding:0}
.sb-title{color:var(--muted)}
.sb-fold{border-top-color:var(--line)}
.sb-fold>summary.sb-title{color:var(--muted);font-size:11.5px;letter-spacing:.08em;padding-left:.7rem}
.sb-fold>summary.sb-title::before{display:none}
.sb-fold>summary.sb-title::after{color:var(--muted)}
.sb-fold>summary:hover,.sb-fold>summary.sb-title:hover{background:var(--surface-2);color:var(--ink)}
.sb-fold[open]>summary,.sb-fold[open]>summary.sb-title,.sb-fold[data-on]>summary{color:var(--ink)}
.sb-fold>.sb-link{margin-left:0;padding-left:.7rem}
.sb-link{color:color-mix(in srgb,var(--ink) 82%,var(--surface))}
.sb-link:hover{background:var(--surface-2);color:var(--ink)}
.sb-ic{color:var(--muted)}
.sb-link.on{background:var(--brand-soft);color:color-mix(in srgb,var(--brand) 85%,#000);font-weight:600;box-shadow:none}
html[data-theme=dark] .sb-link.on{color:color-mix(in srgb,var(--brand) 55%,#fff)}
.sb-link.on .sb-ic{color:var(--brand)}
.sb-link.on .sb-badge{background:var(--brand);color:#fff}
.sb-foot{border-top-color:var(--line);color:var(--muted)}
.sb-foot a{color:var(--muted)}
.sb-foot a:hover{color:var(--ink)}
.sb .menu-btn{border-color:var(--line-strong);background:var(--surface);color:var(--ink)}

/* Kopfleiste weiß */
.topbar{background:var(--surface);color:var(--ink);border-bottom:1px solid var(--line)}
.topsearch input{background:var(--surface-2);border:1px solid transparent;color:var(--ink)}
.topsearch input::placeholder{color:var(--muted)}
.topsearch input:focus{background:var(--surface);border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 15%,transparent)}
.usermenu .who{color:var(--ink)}
.usermenu .av{background:var(--brand)}
.pm>summary:hover,.pm[open]>summary{background:var(--surface-2)}
.pm-caret{color:var(--muted)}
.pm-dot{border-color:var(--surface)}
.topbar .menu-btn:not(.sb-close){border-color:var(--line-strong);background:var(--surface);color:var(--ink)}

/* Seitenkopf */
.container{padding-top:1.6rem}
h1{font-size:1.6rem;letter-spacing:-.02em}
.sd-head{margin-bottom:1.1rem}

/* Knöpfe: Hauptknopf orange, sonst weiß mit feinem Rahmen */
.btn,.sd-btn{border-radius:9px;font-weight:600;transition:background .12s,border-color .12s,box-shadow .12s}
.btn.primary,.sd-btn:not(.sec):not(.danger){background:var(--primary);border-color:var(--primary);color:var(--on-primary)}
.btn.primary:hover,.sd-btn:not(.sec):not(.danger):hover{background:var(--primary-hover);border-color:var(--primary-hover);color:var(--on-primary)}
.btn:not(.primary):not(.danger),.sd-btn.sec{background:var(--surface);border-color:var(--line-strong);color:var(--ink)}
.btn:not(.primary):not(.danger):hover,.sd-btn.sec:hover{border-color:var(--muted);box-shadow:0 1px 3px rgba(15,23,42,.06)}

/* Eingabefelder */
input[type=text],input[type=email],input[type=password],input[type=tel],input[type=number],input[type=date],input[type=month],input[type=search],select,textarea{border-color:var(--line-strong);border-radius:9px}

/* Karten: weiß, feiner Rahmen, ohne Schatten */
.panel,.sd-card,.card,.table-wrap{border:1px solid var(--line);border-radius:var(--radius)!important;box-shadow:none!important}
.tile{border-radius:var(--radius)}
a.tile:hover{border-color:var(--brand)}

/* Tabellen: ruhiger Kopf in Grau, feine Linien */
th,table.sd th{background:transparent;color:#8a919c;font-size:12.5px;font-weight:600;text-transform:none;letter-spacing:0;padding-top:.65rem;padding-bottom:.65rem}
html[data-theme=dark] th,html[data-theme=dark] table.sd th{color:var(--muted)}
th,table.sd th{border-bottom-color:var(--line)}
table.sd td,td{border-bottom-color:color-mix(in srgb,var(--line) 70%,var(--surface))}
table.sd td{vertical-align:middle}
table.sd tbody tr:hover td,.table-wrap tbody tr:hover td{background:color-mix(in srgb,var(--surface-2) 60%,var(--surface))}
.sd-card>.sd-table-wrap:first-child,.sd-card>.sd-table-wrap:last-child{margin-left:-1.2rem;margin-right:-1.2rem}
.sd-card>.sd-table-wrap table.sd th:first-child,.sd-card>.sd-table-wrap table.sd td:first-child{padding-left:1.2rem}
.sd-card>.sd-table-wrap table.sd th:last-child,.sd-card>.sd-table-wrap table.sd td:last-child{padding-right:1.2rem}
.sd-card>.sd-table-wrap:last-child{margin-bottom:-1.1rem}

/* Tabellen ohne Karte direkt auf der Seite bekommen selbst eine weiße Karte */
.container>.sd-table-wrap,.container>.table-wrap{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);margin-bottom:1rem}
.container>.sd-table-wrap table.sd tr:last-child td{border-bottom:0}

/* Stand als farbiges Etikett (bezahlt grün, überfällig rot, offen gelb); als Zahl oder Satz nur farbige Schrift */
.rt-ok,.status-ok{color:var(--st-ok)}
.rt-late,.status-off{color:var(--st-late)}
.rt-part,.status-wait{color:var(--st-part)}
span.rt-ok,span.rt-late,span.rt-part,span.status-ok,span.status-off,span.status-wait,span.st-dot,.sd-badge{display:inline-block;padding:.12rem .6rem;border-radius:99px;font-size:.8rem;font-weight:600;line-height:1.45;border:0}
span.rt-ok,span.status-ok{background:var(--ok-bg)}
span.rt-late,span.status-off{background:var(--danger-bg)}
span.rt-part,span.status-wait{background:var(--brass-bg)}
span.st-dot{background:var(--surface-2)}
.sd-badge:not(.rt-ok):not(.rt-late):not(.rt-part){background:var(--surface-2);color:color-mix(in srgb,var(--ink) 75%,var(--surface))}
strong.rt-ok,strong.rt-late,strong.rt-part,td.rt-ok,td.rt-late,td.rt-part,p.rt-ok,p.rt-late,p.rt-part{background:none;padding:0}

/* Summen als einzelne weiße Kacheln: Zahl groß oben, Bezeichnung darunter */
.rt-stats{display:flex;flex-wrap:wrap;gap:.8rem;background:none;border:0;padding:0;box-shadow:none}
.rt-stat{flex:1 1 10rem;background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);padding:1rem 1.15rem;display:flex;flex-direction:column;gap:.15rem}
.rt-stat span{text-transform:none;letter-spacing:0;font-size:.86rem;font-weight:400;color:var(--muted)}
.rt-stat strong{display:block;font-size:1.5rem;font-weight:700;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.rt-bar{flex:1 1 100%;margin:0;height:6px;border-radius:99px;overflow:hidden;display:flex;background:var(--surface-2)}
.rt-bar i{display:block;height:100%}
.rt-bar .ok{background:var(--st-ok)}
.rt-bar .late{background:transparent}

/* Mieteingang: Eigentümer als ruhige Zwischenzeile */
table.sd tr.rt-owner td{background:var(--surface-2)!important;color:var(--ink);font-weight:700;font-size:.88rem;padding-top:.55rem;padding-bottom:.55rem;border-bottom:0}
.rt-sum td{background:var(--surface-2)}

/* E-Mails in den Farben der Hausverwaltung statt Outlook-Blau (Wunsch Inhaber 03.12.2026); Schrift wie im übrigen CRM */
.ml{--ol-blue:var(--brand);--ol-blue-h:color-mix(in srgb,var(--brand) 82%,#000);--ol-sel:color-mix(in srgb,var(--brand) 9%,#fff);--ol-sel-b:color-mix(in srgb,var(--brand) 28%,#fff);font-family:"Roboto",system-ui,-apple-system,"Segoe UI","Helvetica Neue",Arial,sans-serif}
html[data-theme=dark] .ml{--ol-blue:color-mix(in srgb,var(--brand) 70%,#fff);--ol-blue-h:color-mix(in srgb,var(--brand) 55%,#fff);--ol-sel:color-mix(in srgb,var(--brand) 18%,#1f1f1f);--ol-sel-b:color-mix(in srgb,var(--brand) 40%,#1f1f1f)}
.ml .pf-avatar,.pf-vs .pf-avatar{background:var(--av,var(--brand))}
.ml-file:hover{border-color:var(--brand)}
.ml-fic{background:var(--brand)}

@@media (max-width:700px){
  .rt-stats{gap:.6rem}
  .rt-stat{flex-basis:40%;padding:.75rem .9rem}
  .rt-stat strong{font-size:1.25rem}
  table.rt-stack tr.rt-owner{padding:0}
  table.rt-stack tr.rt-owner td{padding:.45rem .8rem}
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
