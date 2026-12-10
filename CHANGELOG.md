# Änderungsverlauf

Neueste Pakete zuerst. Die Beschreibung steht auch im CRM beim jeweiligen Paket.

## KI-Antwort und KI-Schlüssel im E-Mail-Bereich
1. Beim Antworten im Posteingang gibt es oben „✨ KI-Antwort“: Die KI schreibt einen Antwortentwurf auf die E-Mail. Was man vorher über „Mit freundlichen Grüßen“ ins Feld schreibt, gilt als Stichpunkte. Gruß, Signatur und Zitat bleiben stehen; ein zweiter Tipp macht es rückgängig. Gesendet wird nie automatisch.
2. Der KI-Schlüssel lässt sich jetzt unter „E-Mail einrichten“ → „KI-Assistent“ eintragen (verschlüsselt gespeichert) und mit „KI prüfen“ testen – ohne Server-Zugang. ANTHROPIC_API_KEY in der .env gilt weiter vorrangig.
3. Der Knopf „✨ KI“ an Textfeldern war ohne Schlüssel unsichtbar; jetzt ist er immer da und sagt, was fehlt. Klarere Fehler bei falschem Schlüssel oder fehlendem Guthaben. Keine Migration.

## Kaltmiete in der Soll-Übersicht
1. Oben je eine Kachel „Kaltmiete im Monat“ und „Kaltmiete im Jahr“ neben „Miete gesamt“.
2. In jeder Haus-Karte („Trägt sich das Haus?“) wird die Miete aufgeteilt: Kaltmiete, Stellplatz/Garage/Möblierung, NK-Vorauszahlung.
3. Die Monatstabelle zeigt in der Spalte „Kaltmiete“ jetzt nur die reine Kaltmiete; Stellplatz, Garage und Möblierung stehen, falls vorhanden, in einer eigenen Spalte. Keine Migration.

## Darlehen eintragen als Pop-up
1. „+ Darlehen eintragen“ (Soll-Übersicht, Finanzierung, Objekt-Seite) öffnet ein Fenster statt einer neuen Seite; am Handy als Vollbild. Nach dem Speichern bleibt man auf der Seite und sieht das Darlehen gleich.
2. Formular neu geordnet: oben nur Bezeichnung, Haus, Betrag, Zinssatz, Rate und erste Rate, mit Vorschau „Erste Rate: … Zinsen und … Tilgung“. Art, Bank, Zinsbindung usw. unter „Weitere Angaben“. Eigentümer wird aus dem Haus übernommen.
3. Die Seite „Darlehen anlegen/bearbeiten“ nutzt dasselbe Formular. Keine Migration.

## Design A „Hell und ruhig“ für alle Seiten
1. Seitenmenü und Kopfleiste weiß statt anthrazit, aktiver Menüpunkt zart orange hinterlegt.
2. Hauptknöpfe in Orange, Karten mit feinem Rahmen ohne Schatten, ruhigere Tabellenköpfe.
3. Stand (bezahlt, überfällig, offen) als farbiges Etikett; Summen als einzelne Kacheln mit grünem Fortschrittsbalken.
4. Nutzungsfarben im Wohnungsstatus, dunkler Modus und Handyansicht bleiben. Keine Migration.

## Soll-Übersicht: Trägt sich das Haus?
1. Je Haus eine Karte mit Ampel „Trägt sich / Trägt sich nicht“ und Betrag pro Monat: Miete laut Verträgen minus Darlehensraten (jedes Darlehen einzeln, mit Link) minus laufende Kosten.
2. Knöpfe „+ Darlehen eintragen“ (Objekt vorausgewählt) und „+ Laufende Kosten“ direkt an jedem Haus; alle Häuser erscheinen, auch ohne Daten.
3. Laufende Kosten = aktive Wiederkehrende Ausgaben je Objekt, auf den Monat umgerechnet. Keine Migration.

## Soll-Übersicht als eigene Seite
1. Monatsübersicht zeigt wieder nur die Zahlen laut Umsätzen.
2. Neuer Menüpunkt Buchhaltung → Soll-Übersicht (/buchhaltung/soll): Miete laut Verträgen gegen Raten laut Darlehen, je Monat, Jahr und Objekt, Umsätze nur als Vergleich.
Keine Migration.

## Inserat vorbereiten (Kleinanzeigen, Facebook, Webseite)
1. Wohnungsstatus: Knopf „Inserat vorbereiten“ an jeder leeren Wohnung. Gibt es schon ein Inserat, öffnet er die Vorbereitungs-Seite, sonst ein neues Inserat mit den Daten der Wohnung.
2. Vorbereitungs-Seite (bisher „Texte für Portale“) in vier Schritten: auf eigener Webseite zeigen/abnehmen, Fotos (am Handy mit einem Tipp ins Fotoalbum, sonst ZIP), Kleinanzeigen (Titel, Preis, Text, Knopf zum Einstellen), Facebook Marketplace (Preis, Text, Knopf zum Einstellen). ImmoScout24 aufklappbar.
3. Kein automatisches Posten (bieten Kleinanzeigen und Facebook nicht an); alles zum Kopieren und Einfügen. Keine Migration.

## Monatsübersicht: Soll laut Verträgen und Darlehen
1. Neuer Bereich oben: Miete laut Mietverträgen und Raten laut Darlehen, für den aktuellen Monat und das ganze Jahr, mit „Bleibt“ und Anteil an die Bank – unabhängig von Kontoumsätzen.
2. Tabelle je Objekt und aufklappbar alle Monate (Kaltmiete, NK-Vorauszahlung, Zinsen/Tilgung) mit Vergleich zum Konto.
3. Selbsttest `buchhaltung:selbsttest` prüft die Soll-Rechnung. Keine Migration.

## Wohnungsstatus farbig
Jede Nutzungsart hat eine eigene Farbe (Wohnen türkis, Gewerbe violett, Montage gelb-braun, Selbstnutzung grün, Alle orange): Kacheln, Summenstreifen, Streifen links an jeder Zeile und an der Auswahl „Nutzung“. Fehlende Miete in Rot. Nur Aussehen, keine Migration.

## Menü: „Leerstand“ heißt jetzt „Wohnungsstatus“
Menüpunkt und Seitentitel umbenannt (Wunsch Inhaber). Adresse /leerstand bleibt. Keine Migration.

## Monatsübersicht: Miete und Darlehen
1. Zweiter Summenstreifen: Mieteinnahmen, Darlehensraten, Miete nach Darlehen und wie viel Prozent der Miete an die Bank gehen.
2. Monatstabelle mit eigener Spalte „Darlehen“.
3. Knopf „Finanzierung“ (Restschuld, Zinsbindung, Rendite je Objekt).
Keine Migration.

## Leerstand: Kacheln je Nutzungsart
1. Oben auf der Leerstand-Seite Kacheln Alle, Wohnen, Gewerbe, Montage-Wohnung, Selbstnutzung mit Anzahl und fehlender Miete pro Monat.
2. Antippen filtert Liste und Summen; nach dem Speichern bleibt der Filter stehen.
Keine Migration.

## Leerstand: Nutzungsart direkt in der Liste, neu „Selbstnutzung“
1. Auf der Leerstand-Seite hat jede Wohnung eine Auswahl „Nutzung“ (Wohnen, Gewerbe, Montage-Wohnung, Selbstnutzung); gespeichert wird zusammen mit dem Preis pro m².
2. Neue Nutzungsart „Selbstnutzung“: zählt weder als Leerstand noch in der Vermietungsquote der Übersicht.
3. Montage- und selbst genutzte Wohnungen stehen unten unter „Nicht als Leerstand gezählt“, mit Link zum Zurückstellen.
Keine Migration.

## Leerstand: Preis pro m² je Wohnung
1. Jede Wohnung hat ein Feld „Kaltmiete pro m²“ (Einheit bearbeiten und direkt in der Leerstand-Liste, Knopf „Preise speichern“).
2. Mietverlust, Summen und Kachel „Vermietung“ rechnen mit dem Preis der Wohnung; ist er leer, gilt der allgemeine Satz (9 €).
Migration: `units.rent_per_sqm`. Änderungen werden protokolliert.

## Zahlungen automatisch Rechnungen zuordnen
1. Kommt eine Zahlung auf das Konto (Kontoauszug einlesen oder Kontoabruf), wird sie automatisch der offenen Rechnung zugeordnet, wenn die Rechnungsnummer im Verwendungszweck steht (z. B. „RE021“, „RE 21“, „Rechnung 21“) UND der Betrag genau dem offenen Betrag entspricht. Die Rechnung springt dann auf „Bezahlt“.
2. Mehrere Rechnungen in einer Überweisung: automatisch, wenn alle genannten Nummern zusammen genau den Betrag ergeben.
3. Nicht eindeutig (Teilzahlung, keine Nummer, anderer Betrag) bleibt wie bisher ein Vorschlag zum Bestätigen.
4. Sichtbar: auf der Rechnung „automatisch zugeordnet“, bei Umsätzen „(automatisch)“. Rückgängig über „Entfernen“ auf der Rechnung oder „Zurücksetzen“ am Umsatz; dieser Umsatz wird danach nicht noch einmal automatisch zugeordnet.
5. Der tägliche Lauf geht alle offenen Gutschriften durch (auch ältere). Auf „Umsätze“ zeigt ein Hinweis mit Knopf „Jetzt zuordnen“, wenn eindeutige Treffer warten.
Migration 2026_12_08_000002_add_invoice_auto_off_to_bank_transactions. Selbsttest: zahlung:selbsttest

## Fehlerprotokoll
1. Neue Seite Einstellungen → System → „Fehlerprotokoll“ (Adresse /fehlerprotokoll, nur Administratoren). Die Kachel zeigt die Zahl offener Fehler.
2. Jeder Programmfehler auf der Seite und im nächtlichen Lauf wird mitgeschrieben: wann (zuerst/zuletzt), wie oft, auf welcher Seite, bei welchem Benutzer, dazu eine verständliche Beschreibung.
3. Gleiche Fehler werden zu einem Eintrag zusammengefasst und gezählt. „Erledigt“ markieren (mit Notiz); tritt der Fehler wieder auf, ist er wieder offen.
4. „Zum Beheben weitergeben“: alle technischen Angaben als Text mit Knopf „Text kopieren“.
5. Statusseite: neue Prüfung „Fehler auf der Seite“. Erledigte Einträge löscht der tägliche Lauf nach 180 Tagen.
6. Nicht mitgeschrieben: Seite nicht gefunden, abgelaufene Anmeldung, falsche Formulareingaben. Geheime Angaben in Adressen (z. B. token) werden ausgeblendet.
Migration 2026_12_08_000001_create_error_logs_table. Selbsttest: fehlerprotokoll:selbsttest

## Handyansicht nachgebessert
1. iPhone vergrößert beim Antippen eines Eingabefelds nicht mehr die ganze Seite (Felder auf dem Handy mit 16 px Schrift, auch in der Rechnungsmaske).
2. Kein grauer Streifen mehr am linken Rand (Schatten des eingeklappten Menüs).
3. Kleine Tabellen (bis 4 Spalten) passen ganz aufs Handy, große lassen sich wie bisher seitlich schieben; Beträge brechen nicht um.
4. Umsätze: Auswahlfenster „Zeitraum“ ragt nicht mehr rechts aus dem Bild und wird unten nicht mehr abgeschnitten.
5. Öffentliche Webseite: Der Name im Kopf schob den Knopf „Menü“ aus dem Bild; jetzt passt der Kopf auf das Handy.

## Angebote, wiederkehrende Rechnungen, Artikelliste (wie bei LexOffice)
1. Angebote (Menü Buchhaltung → Angebote): schreiben wie eine Rechnung, „Fertigstellen“ vergibt AN001 …, gültig bis (Standard 30 Tage), PDF und Druckansicht mit „Ang.-Nr.“ und „Dieses Angebot gilt bis …“, per E-Mail senden.
2. Stand je Angebot: Offen, Versendet, Angenommen, Abgelehnt, In Rechnung gestellt; abgelaufene Angebote rot. „In Rechnung umwandeln“ legt einen Rechnungsentwurf mit denselben Positionen an („Gemäß unserem Angebot …“).
3. Artikelliste (Rechnungen → Artikel): Bezeichnung, Einheit, Preis netto, USt, Zusatzzeile. In Rechnung und Angebot beim Tippen der Bezeichnung wählbar, Einheit, Preis und Steuersatz werden übernommen.
4. Wiederkehrende Rechnungen (Rechnungen → Wiederkehrend, oder „Wiederkehrend einrichten“ in einer Rechnung): Vorlage, Rhythmus monatlich/vierteljährlich/halbjährlich/jährlich, nächster Termin, Ende, am Termin als Entwurf, festgeschrieben oder festgeschrieben und per E-Mail. Platzhalter [Monat], [Jahr], [Zeitraum]. Der tägliche Lauf legt fällige Rechnungen an (keine doppelten), Fehler kommen per E-Mail.
Migration 2026_12_07_000001_create_articles_and_recurring_invoices. Selbsttest: angebote:selbsttest

## Buchhaltung: Monatsübersicht
1. Neuer erster Menüpunkt unter Buchhaltung: „Monatsübersicht“ (Adresse /buchhaltung).
2. Oben Einnahmen, Ausgaben und Ergebnis des Jahres, dazu offene Rechnungen.
3. Balkendiagramm Einnahmen (grün) und Ausgaben (rot) je Monat.
4. Tabelle je Monat: Mieten, Rechnungen, Sonstiges, Einnahmen, Ausgaben, Saldo; ein Tipp auf den Monat öffnet dessen Umsätze.
5. Ausgaben aufgeteilt in mit Beleg, Darlehensraten und noch ohne Beleg, dazu Ausgaben nach Kostenart.
6. Auswahl Jahr und Bankkonto. Gezählt wird nach Buchungstag auf dem Konto.
Keine Migration. Selbsttest: buchhaltung:selbsttest

## Buchhaltung geprüft: Fehler behoben, Kopieren, Zahlungserinnerung, Summen
1. Fehler: Auf der Rechnung stand im Knopf „Senden mit PDF@if ($inv->xml) und XML@endif“. Jetzt „Senden mit PDF“ bzw. „… und XML“.
2. Fehler: Wird der Buchungstag eines Kontoumsatzes korrigiert, übernehmen jetzt auch die Rechnungszahlungen daraus den neuen Tag („bezahlt am“ stimmte sonst nicht).
3. Fehler: Eine Rechnung mit erfassten Zahlungen lässt sich nicht mehr stornieren, bevor die Zahlungen entfernt sind (sonst hing Geld an einer stornierten Rechnung und der Umsatz galt als erledigt). Wie bei LexOffice.
4. Rechnung: „Kopieren als neue Rechnung“ (auch beim Entwurf „Kopieren“) legt einen neuen Entwurf mit Empfänger und Positionen an, Datum heute.
5. Rechnung: Vorlage „Zahlungserinnerung“ für die E-Mail mit offenem Betrag und Fälligkeit; bei überfälligen Rechnungen schon vorbelegt.
6. Rechnung: Summen oben als Streifen (Rechnungsbetrag, bezahlt, offen, fällig/überfällig seit). Teilweise bezahlte Rechnungen nach Fälligkeit sind als überfällig markiert.
7. Rechnungsliste: Suche nach Nummer, Empfänger oder Betrag, ganze Zeile antippbar, überfällige Fälligkeit rot, Summen als Streifen mit „Bezahlt im laufenden Jahr“, Zahlstand ohne Fremdfarben.
8. Alle Umsätze: Summen der Auswahl (Eingänge, Ausgänge, Saldo, Anzahl) unter den Filtern.
Keine Migration. Selbsttest: zahlung:selbsttest

## Leerstand und Mietverlust
1. Neue Seite „Leerstand“ (Menü Vermietung): alle Einheiten ohne laufenden Mietvertrag mit Objekt, Fläche, leer seit und ob schon ein neuer Vertrag ansteht.
2. Entgangene Kaltmiete je Einheit = Fläche × Mietspiegel (Standard 9 € pro m² und Monat), dazu Summe pro Monat, pro Jahr und bisher entgangen (ab dem Tag nach dem letzten Auszug).
3. Mietspiegel ist auf der Seite für Administratoren änderbar (Einstellung `leerstand_satz_qm`, protokolliert).
4. Montage-Wohnungen zählen nicht mit; Einheiten ohne Fläche werden mit Link zum Nachtragen markiert.
5. Kachel „Vermietung“ auf der Übersicht zeigt den monatlichen Mietverlust mit Link zur Seite.
Neuer Selbsttest `leerstand:selbsttest`. Keine Migration.

## Neues Aussehen „Portal-Stil, aufgeräumt“
1. Kopfleiste hell, Seitenmenü bleibt anthrazit wie im Telemaster-Portal; aktiver Menüpunkt in der Farbe der Hausverwaltung.
2. Karten, Tabellen, Knöpfe und Felder einheitlich: weiße Karten mit feinem Rahmen, Tabellenkopf grau hinterlegt, Stand als farbiger Punkt (bezahlt grün, überfällig rot, teilweise gelb).
3. Summen (Soll, eingegangen, offen) als ein Streifen; beim Mieteingang mit Balken grün/rot und dunkler Zeile je Eigentümer, farbige Linie links je Miete.
4. E-Mails in den Farben der Hausverwaltung statt Outlook-Farben (Bilder der Absender, Kachel „E-Mails“ in „Mein Tag“).
Nur Aussehen, Funktionen und Menü unverändert. Keine Migration.

## Menü: Buchhaltung unter einem Dach
1. Die Menügruppe „Finanzen“ heißt jetzt „Buchhaltung“.
2. „Rechnungen schreiben“ heißt jetzt „Rechnungen“.
3. „Umsätze“ heißt jetzt „Umsätze und Belege“. „Belege“ und „E-Rechnung (Mieten)“ sind keine eigenen Menüpunkte mehr, sondern Reiter neben „Alle Umsätze“, „Eingänge zuordnen“ und „Ausgaben zuordnen“.
4. „Übersicht“ steht nicht mehr im Menü. Dieselbe Seite öffnet ein Tipp aufs Logo.
5. Seitenmenü am PC immer ausgeklappt: Knöpfe „« Menü einklappen“ und „☰“ entfernt. Ein früher eingeklapptes Menü erscheint wieder. Am Handy bleibt „☰ Menü“.
Keine Migration.

## Zwei-Faktor abgeschaltet
1. Anmeldung bei allen Benutzern nur noch mit E-Mail und Passwort. Keine Code-Abfrage und keine Einrichtung der Authenticator-App mehr, auch nicht bei Benutzern, die sie schon eingerichtet haben.
2. Neuer Schalter unter „Benutzer“: „Zwei-Faktor verlangen“ schaltet die Abfrage für alle wieder ein (und „Zwei-Faktor abschalten“ wieder aus). Eingerichtete Apps bleiben gespeichert und gelten nach dem Einschalten sofort wieder. Jede Umstellung steht im Protokoll.
3. Statusseite und Einrichtung zeigen „Zwei-Faktor abgeschaltet“ statt einer Warnung.
Keine Migration. Selbsttest: zweifaktor:selbsttest

## Umsätze: Ansicht wie in Buchhaltungsprogrammen
1. Neuer erster Reiter „Alle Umsätze“ (Menü „Umsätze“ führt dorthin): oben „Vorschläge prüfen“, „Umsätze zuordnen“ und „Alle Umsätze“ mit Zählern.
2. Filterzeile: Bankkonto, Zeitraum (Jahr mit Pfeilen, ganzes Jahr, Quartal Q1–Q4, Monat), Umsatztyp (positive, negative, zugeordnete, teilzugeordnete, ausgeblendete Umsätze), Suche nach Name, Zweck oder Betrag.
3. Tabelle mit Konto, Umsatz (Name, Datum, Verwendungszweck), Betrag (Ausgaben rot) und Spalte „Zuordnung“: „Manuell zuordnen“, Vorschlag (Rechnung, Mietvertrag, Beleg, Darlehen) oder das Zugeordnete.
4. Ein Tipp auf einen Umsatz öffnet rechts die Zuordnung (Eingänge: Rechnung, Mietvertrag, Aufteilen, keine Miete; Ausgaben: Beleg, Darlehen, kein Beleg nötig). Nach dem Zuordnen bleibt man in der Liste. Am Handy steht die Zuordnung oben.
5. Die bisherigen Reiter „Eingänge zuordnen“ und „Ausgaben zuordnen“ bleiben.
Selbsttest: zahlung:selbsttest

## E-Mail-Seite im Aufbau wie im Telemaster-Portal
1. Befehlsleiste oben: „E-Mails“ mit Abrufzeit, blauer Knopf „Neue E-Mail“, Suche in der Mitte, „Abrufen“.
2. Ordner links (Posteingang, Gekennzeichnet, Gesendet, Erledigt, Alle E-Mails, Gelöschte Elemente) und „Sortiert“, schlanke Liste mit Kennzeichen (Dringend, Mieter, 📎, beantwortet), Lesebereich mit Symbolleiste und der E-Mail als Karte, Anhänge als Kacheln über dem Text.
3. „Archiv“ heißt jetzt „Erledigt“; in der E-Mail grüner Knopf „✓ Erledigt“ (nochmal tippen = wieder offen). Neuer Ordner „Alle E-Mails“.
4. Tablet: Ordner als Leiste oben. Handy: Liste oder E-Mail, mit „‹ Zurück zur Liste“.

## E-Mail: Ordner und „Sortiert“ wie im Portal
1. Ordnerspalte mit Abschnitten „Ordner“ (Posteingang, Gekennzeichnet mit Zahl, Gesendet, Archiv, Gelöschte Elemente) und „Sortiert“: Dringend, Diese Woche, Warte auf Antwort, Später lesen, Prüfen und ablegen – mit farbigem Punkt und Anzahl.
2. Einordnung ohne KI nach Betreff, Text, Absender und Anhängen (z. B. Mahnung, Wasserschaden → Dringend; Rechnung mit Anhang → Prüfen und ablegen; Newsletter/noreply → Später lesen). Beantwortete E-Mails stehen unter „Warte auf Antwort“.
3. In der geöffneten E-Mail lässt sich die Gruppe von Hand ändern; sie bleibt dann so.
4. Der Posteingang zeigt wie im Portal keine gekennzeichneten E-Mails (die stehen unter „Gekennzeichnet“).
Migration 2026_12_03_000002_add_triage_to_received_emails (ordnet vorhandene E-Mails gleich ein).

## E-Mail wie Outlook (wie im Telemaster-Portal)
1. Empfänger-Vorschläge: Beim Tippen in „An“ und „Cc“ erscheinen passende Kontakte mit Bild, Name und Adresse (Mieter, Eigentümer, Lieferanten, Benutzer, bisherige Absender und Empfänger). Pfeiltasten wählen, Enter/Tab übernimmt, Esc schließt.
2. Löschen ohne Rückfrage: Papierkorb in der Liste (beim Darüberfahren) und im Lesebereich. Die E-Mail landet im neuen Ordner „Gelöschte Elemente“; dort „Wiederherstellen“ oder „Endgültig löschen“.
3. Kennzeichnen 🚩 direkt in der Liste, gekennzeichnete Zeilen gelb, neuer Ordner „Gekennzeichnet“.
4. „✨ KI“ an allen Textfeldern: Korrigieren, Umschreiben, Besser erklären, Kürzer, Rückgängig. Erscheint erst, wenn `ANTHROPIC_API_KEY` in der `.env` steht.
Migration 2026_12_03_000001_add_flag_and_trash_to_received_emails. Selbsttest: posteingang:selbsttest

## Täglicher Lauf ohne IONOS-Web-Cronjob
1. Der tägliche Lauf (Sicherung, OneDrive, Kontoabruf, Mieten, Erinnerungen) startet jetzt von selbst über den Server-Cronjob, der schon alle 5 Minuten `auto-deploy.sh` aufruft: neuer Befehl `taeglich:lauf --cron`, einmal am Tag ab 03:00. Nach einem Fehler oder Abbruch frühestens zwei Stunden später ein neuer Versuch.
2. Die Cron-Adresse bleibt als Reserve. Ist heute schon gelaufen, macht sie nichts mehr (kein doppelter Kontoabruf).
3. Statusseite: Ist der letzte Versuch fehlgeschlagen, steht dort die Fehlermeldung statt nur „nicht gelaufen“.

## Zahlungen zu Rechnungen (Ablauf wie bei LexOffice)
1. Umsätze → „Eingänge zuordnen“: Zu jeder Gutschrift schlägt das CRM passende offene Rechnungen vor (Rechnungsnummer im Verwendungszweck, Betrag = offener Betrag, Name des Kunden). Ein Tipp ordnet zu, sichere Vorschläge sind grün markiert.
2. „Rechnung(en) zuordnen …“: eine Gutschrift auf mehrere Rechnungen verteilen oder nur einen Teil zuordnen. Der Rest bleibt beim Umsatz offen (z. B. für Miete).
3. Rechnung: neuer Bereich „Zahlungen“ mit allen Zahlungen (Kontoumsatz oder von Hand), bezahlt und offen. Teilzahlungen möglich. „Passende Kontoumsätze“ mit Zuordnen-Knopf, „Zahlung von Hand erfassen“ (bar, Verrechnung). Zahlung entfernen macht den Betrag beim Umsatz wieder offen.
4. Rechnungsliste: Zahlstatus (Offen, Teilweise bezahlt, Überfällig, Bezahlt), offener Betrag, Fälligkeit, Reiter und Summen „Offene Posten“ und „überfällig“.
5. „Als bezahlt markieren“ erfasst den offenen Rest als Zahlung von Hand. Bisher von Hand bezahlte Rechnungen bekommen bei der Migration eine solche Zahlung.
6. „Zurücksetzen“ eines Umsatzes nimmt auch Rechnungszahlungen zurück. Ein Kontoauszug mit Rechnungszahlungen kann nicht gelöscht werden.
Migration 2026_11_27_000001_create_invoice_payments. Selbsttest: zahlung:selbsttest

## Rechnung erstellen: Nächte aus dem Zeitraum, Einleitungstext
1. Wird bei einer Position ein Zeitraum gewählt, steht die Zahl der Nächte (bis minus von) gleich als Anzahl da, Einheit „Tag“. Die Anzahl lässt sich danach von Hand ändern.
2. Neue Positionen haben als Einheit „Tag“.
3. Einleitungstext je Rechnung: vorbelegt mit dem Text aus den Rechnungsdaten („Unsere Lieferungen/Leistungen stellen wir Ihnen wie folgt in Rechnung.“), für eine Rechnung änderbar. Das bisherige Textfeld heißt jetzt „Weiterer Text“.
Migration 2026_11_26_000001_add_intro_to_invoices. Selbsttest: rechnung:selbsttest

## Kunden für Rechnungen
1. Neue Kundenliste unter Rechnungen → „Kunden“: Firmen oder Personen (z. B. Mieter einer Monteurwohnung) mit Name, Anschrift, Land, E-Mail, Telefon, USt-IdNr. und Kundennummer (K1001, K1002 …).
2. „Rechnung erstellen“: Kunde aus „Gespeicherter Kunde“ wählen. Bei „Neuer Kunde“ ist der Haken „als Kunde speichern“ gesetzt, der Kunde landet dann gleich in der Liste. Kundennummer steht in der Maske.
3. „Rechnung erstellen“: Felder „Lieferung oder Leistung“ oben entfallen. Der Leistungszeitraum kommt aus den Zeiträumen der Positionen, ohne Zeitraum gilt das Rechnungsdatum.
4. Geänderte Kundendaten gelten für neue Rechnungen, geschriebene Rechnungen behalten ihre Anschrift. Löschen eines Kunden lässt seine Rechnungen bestehen.
Migration 2026_11_25_000001_create_invoice_customers. Selbsttest: rechnung:selbsttest

## Rechnungen im Aussehen der Vorlage (RE013) mit PDF
1. Positionen wie in der Excel-Vorlage: Anzahl, Bezeichnung, Zeitraum (von/bis), Personen, a (Einzelpreis), Preis. Preis = Anzahl × Personen × a (Personen leer = 1). Je Position eine Zusatzzeile, z. B. die Anschrift der Unterkunft. Das Formular rechnet den Preis gleich mit.
2. PDF und Druckansicht sehen aus wie die Vorlage: Schriftzug „Baris / Immobilienverwaltung“ in Schwarz und Petrol, Absender rechts, hellblaue Fläche, Tabelle, Zwischensumme, Steuersatz, Zusätzliche Kosten, Gesamtbetrag, Bank und Steuernummer unten. PDF jetzt auch für Entwürfe („PDF (Entwurf)“).
3. Rechnungsdaten: neue Felder Schriftzug, Name der Bank, Einleitungs- und Schlusssatz. Zahlungsziel 0 Tage ergibt „Zahlbar sofort, rein netto.“
4. Empfänger im Ausland: Feld „Land“ (z. B. Litauen), ausländische USt-IdNr. werden angenommen, die E-Rechnung trägt den Ländercode.
5. Fehlt oben der Leistungszeitraum, wird er aus den Zeiträumen der Positionen übernommen.
6. Rechnungsnummern wie in der Vorlage: RE019, RE020 … (Gutschriften GS001 …), fortlaufend. Startnummer in den Rechnungsdaten („Nächste Rechnungsnummer“, vorbelegt mit 19).
7. Zusätzliche Kosten: Haken je Position, Steuersatz (19, 7, 0 %) je Position wählbar. Diese Positionen stehen unten unter „Zusätzliche Kosten“, ihre Steuer in der passenden Steuerzeile.
Migration 2026_11_24_000001_add_template_fields_to_invoice_lines. Selbsttest: rechnung:selbsttest

## Recht „Alle Objekte“ und Strom-/Gaszähler
1. Neues Recht „Alle Objekte“ je Mitarbeiter (Einstellungen → Benutzer → „🏢 Alle Objekte: an/aus“): sieht alle Eigentümer, Objekte, Mieter, Mieten, Belege, Bank, Nebenkosten, Zähler usw. wie der Administrator. Verwaltung (Benutzer, Einstellungen, DATEV, Sicherungen, Löschfristen) bleibt beim Administrator. Für Gillian eingeschaltet.
2. Zählerarten Stromzähler (kWh) und Gaszähler (m³); sie fließen nicht in die Wasser-/Heizkostenverteilung ein.
Migration 2026_11_23_000001_add_owners_all_to_users. Selbsttest: anpassen:selbsttest, nk:selbsttest

## Mein Tag: Erinnern und Vertragsdaten
1. Überfällige Miete in „Mein Tag“ mit einem Tipp anmahnen: „✉ Erinnern“ (bzw. Mahnung/Letzte Mahnung je nach Stand) erstellt über das Mahnwesen das Schreiben und öffnet es zum Drucken. Läuft schon eine Frist, steht „gemahnt · Frist …“ da.
2. „Heute zu tun“ zeigt 30 Tage vorher auslaufende Mietverträge und mögliche Indexmieterhöhungen, mit Link zum Vertrag bzw. zur Mieterhöhung.
Keine Migration. Selbsttest: tag:selbsttest

## Mitteilungen aufs Handy, Wochenüberblick, Mein Tag als Startseite
1. Mitteilungen aufs Handy (wie im Portal): Erinnerungen aus „Mein Tag“ kommen als Push-Mitteilung, auch wenn die Seite zu ist. Einschalten je Gerät über Einstellungen → Dieses Gerät → „Mitteilungen aufs Handy“ oder den Hinweis in „Mein Tag“. iPhone/iPad: nur in der installierten App.
2. Wochenüberblick montags um 07:30 Uhr per E-Mail und Mitteilung: letzte Woche (erledigte To-dos, Zahlungen, Aufträge), noch offen, diese Woche. Montags auch als Karte in „Mein Tag“, jederzeit unter /mein-tag/woche. E-Mail ein/aus in den Einstellungen.
3. Offene Mieten direkt in „Mein Tag“ abhaken („✓ bezahlt“ erfasst den offenen Betrag mit heutigem Datum als Überweisung).
4. Nach dem Anmelden (auch aus dem Portal) startet die Hausverwaltung mit „Mein Tag“. „Übersicht“ steht im Menü.
5. Dunkler Modus für „Mein Tag“ und den Wochenüberblick geprüft und angepasst.
Neues Paket minishlink/web-push (composer.lock), Migration push_subscriptions, tag_notifications, users.week_mail. Takt: `tag:takt` alle 5 Minuten in auto-deploy.sh. Selbsttest: tag:selbsttest

## Mein Tag: Verbesserungen
1. Abhaken ohne Neuladen: Haken wird sofort grün, Zahlen und Balken zählen mit, die Seite springt nicht mehr nach oben.
2. Aufträge mit Termin stehen in der Zeitleiste und in den nächsten 7 Tagen (statt als „Handwerker … Uhr“-Frist).
3. Mieteingang: „x von y Mieten bezahlt, noch offen …“ unter „Heute zu tun“, sobald Mieten fällig oder überfällig sind; Kachel „Mieten offen“.
4. Überfälliges mit „→ auf heute“ oder „morgen“ verschieben, ohne die Bearbeiten-Seite.
5. Kacheln mit Aussage (Überfällig, Mieten offen, Kontoumsätze, ungelesene E-Mails, Aufträge), nur wenn etwas offen ist. Kopf mit Fortschrittsbalken und „Alles erledigt 🎉“.
6. Vorlagen unter „Vorlage übernehmen …“ beim neuen Eintrag, erledigte To-dos zugeklappt, Kopf am Handy kompakter.
Keine Migration. Selbsttest: tag:selbsttest

## Mein Tag wie im Portal
1. Aufbau wie „Mein Tag“ im Telemaster-Portal, aber in der Farbe der Hausverwaltung: dunkler Kopf mit Gruß, Datum, KW, Blättern und „x von y erledigt“.
2. Drei Spalten: links Termine & To-dos als Zeitleiste mit JETZT-Linie und „To-dos ohne Uhrzeit“, Mitte „Heute zu tun“ (Überfällig, Fristen, Hinweise) und die nächsten 7 Tage, rechts Kacheln, offene Aufträge und Vorlagen. Am Handy untereinander, Kacheln oben.
3. Neues To-do mit einer Zeile, mehr (Termin, Tag, Uhrzeit, Erinnerung, Wiederholen) unter „Termin, Tag, Uhrzeit …“. Bearbeiten auf eigener, einfacher Seite.
Keine Migration. Selbsttest: tag:selbsttest

## Mein Tag: eine Seite statt drei Reiter
1. „Mein Tag“, „Kalender“ und „Aufträge“ sind jetzt eine Seite: oben Neuer Eintrag, darunter Heute (mit Überfälligem), die nächsten 7 Tage und die offenen Aufträge. Keine Umschaltung Tag/Woche mehr.
2. Einfacher: weniger Kacheln oben, nur Hinweise, die nicht schon in der Liste stehen; Erledigt-Kreis, Bearbeiten-Stift und „diesen Tag auslassen“ direkt in der Zeile.
3. Vorlagen und „Mein Tag per E-Mail“ unten zugeklappt. App-Verknüpfung „Woche“ ersetzt durch „Aufträge“.
Keine Migration. Selbsttest: tag:selbsttest

## Automatischer Kontoabruf (FinTS)
1. Umsätze → neuer Reiter „Kontoabruf“ (nur Administrator): Das CRM holt die Umsätze direkt bei der Bank (FinTS mit PIN/TAN, z. B. Sparkasse mit S-pushTAN) – jeden Morgen im täglichen Lauf und jederzeit über „Jetzt abrufen“.
2. Einrichtung: FinTS-Registrierungsnummer (kostenlos bei der Deutschen Kreditwirtschaft, fints.org), je Konto FinTS-Adresse, Bankleitzahl (aus der IBAN vorgeschlagen), Anmeldename und PIN; dann TAN-Verfahren wählen.
3. Verlangt die Bank eine Freigabe (pushTAN, etwa alle 90 Tage), wartet der Abruf; nach der Freigabe in der App „Freigegeben – weiter“. Der tägliche Lauf fragt nie selbst nach einer TAN, sondern schickt eine E-Mail mit Hinweis.
4. Die Umsätze laufen durch denselben Weg wie der CSV-Import (Zuordnung, Darlehen, Ausgaben). Schon vorhandene – auch aus früheren CSV-Dateien – werden über Buchungstag, Betrag und Gegenkonto erkannt und nicht doppelt angelegt. Erster Abruf: die letzten 90 Tage; danach ab dem letzten Abruf mit 5 Tagen Überlappung.
5. Anmeldename, PIN und Sitzungsstand werden verschlüsselt gespeichert; es werden nur Umsätze abgerufen, keine Überweisungen.
6. Bibliothek nemiah/php-fints 4.1.0 (MIT) liegt unter lib/php-fints und wird ohne composer geladen, weil auf dem Server kein composer verfügbar ist (das Einspielen mit geänderter composer.lock war deshalb abgebrochen). deploy.sh sucht composer künftig auch unter ~/bin und ~/composer.phar.
Migration: bank_connections. Selbsttest: kontoabruf:selbsttest

## Dunkler Modus: Übersicht und E-Mail lesbar
Die farbigen Kacheln der Übersicht liefen in festes Weiß aus, die Ordnerspalte der E-Mails war fest hell – im dunklen Modus stand dort helle Schrift auf hellem Grund. Jetzt dunkel getönt; Zahlen in Kachelfarbe werden im Dunkeln aufgehellt. Balken im Mieteingangs-Diagramm passen sich an.
Keine Migration.

## Kündigungsbestätigung und Terminankündigung
1. Schreiben an Mieter → „Kündigung des Mieters bestätigen“: Eingangsdatum, auf Wunsch das vom Mieter gewünschte Ende, Übergabetermin. Das Ende wird berechnet (Wohnraum 3 Monate, Gewerbe zum Quartal, Zugang bis 3. Werktag); ein zu früher Wunschtermin wird höflich korrigiert, ein späterer übernommen. Hinweise zu Rückgabe, Schlüsseln, Ummeldung und neuer Anschrift. Auf Wunsch wird das Vertragsende gleich im Mietvertrag eingetragen (Soll-Mieten enden dann).
2. „Termin ankündigen“: Reparatur, Wartung, Zählerablesung, Besichtigung oder Sonstiges mit Tag, Uhrzeit, wer kommt, Rückfragen und „melden bis“. Auf Wunsch je ein Brief an alle Mietparteien im Haus.
3. Beide mit Briefkopf und Fußzeile; jedes Schreiben steht im Protokoll.
Keine Migration. Selbsttest: bescheinigung:selbsttest

## Heller und dunkler Modus
1. Im Profilmenü (rundes Zeichen oben rechts) unter „Darstellung“: Hell, Dunkel oder Auto (folgt der Einstellung von Handy/iPad/PC). Die Wahl gilt je Gerät; ohne Wahl gilt Auto.
2. Alle Verwaltungsseiten nutzen dafür Farbvariablen statt fester Farben. Druckseiten und Briefe, Webseite und Mieterportal bleiben immer hell.
Keine Migration. Selbsttest: design:selbsttest

## Briefkopf mit Logo
1. Alle Schreiben (Mahnung, Nebenkosten- und Verbrauchsabrechnung, Mieterhöhung, Kaution, CO2, Bewerber, Rechnungen, E-Rechnung, Bescheinigungen, Abmahnung, Kündigung) haben einen einheitlichen Briefkopf: links immer das Logo „Haus mit B“ mit „Baris Hausverwaltung“, rechts Name, Anschrift, Telefon und E-Mail des jeweiligen Eigentümers.
2. Neue Fußzeile mit Anschrift, Kontakt, Bankverbindung (Hauptkonto des Eigentümers) und Steuernummer/USt-IdNr.
3. Bei Rechnungen kommen die Angaben vom Rechnungsteller. Fehlende Angaben (z. B. Telefon) bitte beim Eigentümer ergänzen.
Keine Migration. Selbsttest: design:selbsttest

## Abmahnung und Kündigung
1. Menüpunkt Vermietung → „Schreiben an Mieter“ (vorher „Bescheinigungen“): Mietvertrag wählen, dann Wohnungsgeberbestätigung, Mietschuldenfreiheit, Abmahnung oder Kündigung erstellen.
2. Abmahnung: Grund (Zahlung, Ruhestörung, Hausordnung, Untervermietung, Tierhaltung, vertragswidriger Gebrauch, Sonstiges), genaue Schilderung, Aufforderung (Standardtext je Grund), freiwillige Frist, Androhung der Kündigung.
3. Kündigung: ordentlich (Wohnraum mit Grund nach § 573 BGB: Eigenbedarf, Pflichtverletzung, Verwertung, Sonstiges), fristlos wegen Zahlungsverzug (offene Monate aus dem Mieterkonto) oder fristlos aus wichtigem Grund; fristlos auf Wunsch mit hilfsweiser ordentlicher Kündigung.
4. Das Ende wird berechnet: Wohnraum 3/6/9 Monate je nach Mietdauer (§ 573c BGB), Gewerbe zum Quartal (§ 580a BGB), jeweils mit Zugang bis zum 3. Werktag (Samstag zählt mit, bundesweite Feiertage nicht). Die Seite zeigt, bis wann das Schreiben beim Mieter sein muss.
5. Prüfung des Zahlungsverzugs nach § 543 Abs. 2 Nr. 3 BGB; Hinweis auf Widerspruchsrecht (§ 574 BGB) bei Wohnraum; Widerspruch gegen stillschweigende Verlängerung (§ 545 BGB); Warnhinweise zu Schriftform und Zugang.
6. Jedes erstellte Schreiben steht im Protokoll.
Keine Migration. Selbsttest: bescheinigung:selbsttest

## Bescheinigungen im Menü
Neuer Menüpunkt Vermietung → Bescheinigungen: Mietvertrag suchen und auswählen (laufende, künftige und im letzten Jahr beendete), dann Wohnungsgeberbestätigung oder Mietschuldenfreiheitsbescheinigung erstellen. Bevorstehende Ein- und Auszüge sind markiert.
Keine Migration. Selbsttest: bescheinigung:selbsttest

## Neues Logo „Haus mit B“
1. Seitenleiste im CRM, Anmeldeseite und Webseite zeigen das Logo (Dach in der Akzentfarbe, Haus mit „B“), solange unter Webseite gestalten kein eigenes Logo hochgeladen ist. Ein hochgeladenes Logo hat weiterhin Vorrang.
2. App-Symbol (Startbildschirm) und Browser-Symbol zeigen jetzt das Logo auf orangem Grund.
Keine Migration. Selbsttest: design:selbsttest, pwa:selbsttest

## Bescheinigungen: Wohnungsgeberbestätigung und Mietschuldenfreiheit
1. Im Mietvertrag gibt es den Knopf „Bescheinigungen“. Dort lassen sich zwei Schreiben zum Drucken oder als PDF erstellen.
2. Wohnungsgeberbestätigung nach § 19 Bundesmeldegesetz: Einzug oder Auszug mit Datum, Anschrift und Lage der Wohnung, alle ein- bzw. ausziehenden Personen (eine je Zeile, Vorschlag: der Mieter), Hinweis zur Meldepflicht und zum Bußgeld.
3. Mietschuldenfreiheitsbescheinigung zu einem Stichtag: Vermieter, Mieter, Mietobjekt, Mietbeginn, monatliche Miete; auf Wunsch „stets pünktlich gezahlt“ und ein Zweck. Das Mieterkonto wird geprüft: Ist bis zum Stichtag etwas offen, wird keine Bescheinigung erstellt.
4. Jede erstellte Bescheinigung steht im Protokoll.
Keine Migration. Selbsttest: bescheinigung:selbsttest

## Menü-Überschriften deutlicher, Lieferanten unter Stammdaten
1. Gruppen-Überschriften im Seitenmenü (Finanzen, Vermietung, Nebenkosten, Instandhaltung und Dienstleister) sind jetzt hell und fett, mit Trennlinie darüber und Farbstrich links; die Punkte darunter sind eingerückt.
2. „Lieferanten“ steht nicht mehr im Seitenmenü, sondern als Kachel unter Einstellungen → Stammdaten.
Keine Migration. Selbsttest: design:selbsttest

## DATEV-Export unter Einstellungen
Der DATEV-Export steht nicht mehr im Seitenmenü, sondern als Kachel unter Einstellungen → Finanzen und Steuer (nur Administrator).
Keine Migration. Selbsttest: design:selbsttest

## Mietverträge, Finanzierung, Anlage V, Jahresbericht unter Einstellungen
1. Diese vier Punkte stehen nicht mehr im Seitenmenü, sondern als Kacheln unter Profilmenü → Einstellungen: Mietverträge bei „Stammdaten“, Finanzierung, Anlage V und Jahresbericht in der neuen Gruppe „Finanzen und Steuer“.
2. Seitenmenü jetzt: Mein Tag, E-Mails, Finanzen (Rechnungen schreiben, Umsätze, Mieteingang, Mahnwesen, Belege, E-Rechnung, DATEV-Export), Vermietung (Interessenten, Mieterhöhungen, Kautionen), Nebenkosten, Instandhaltung und Dienstleister.
Keine Migration. Selbsttest: design:selbsttest

## E-Mails löschen, Menü-Reihenfolge
1. E-Mails lassen sich löschen: Knopf „Löschen“ neben „Archivieren“ (mit Rückfrage). Die E-Mail und ihre Anhänge verschwinden aus dem CRM, der Vorgang steht im Protokoll. Im Postfach bei IONOS bleibt sie liegen und wird nicht noch einmal abgerufen.
2. Seitenmenü: ganz oben Mein Tag, darunter E-Mails, dann Finanzen.
Keine Migration. Selbsttest: posteingang:selbsttest, design:selbsttest

## Kontoauszug einlesen: 500-Fehler behoben, „Offene Posten“ aus dem Menü
1. Behoben: Die Seite Umsätze → Kontoauszug einlesen brach mit „500 Server Error“ ab, sobald schon Dateien eingelesen waren. Ursache war eine Blade-Schreibweise („@php(…)“ vor einem „@php … @endphp“-Block), die Blade falsch übersetzt.
2. design:selbsttest übersetzt jetzt alle Vorlagen und schlägt bei diesem Fehler an.
3. „Offene Posten“ ist kein eigener Menüpunkt mehr; die Seite erreichst du über Mieteingang (Knopf „Offene Posten“).
Keine Migration. Selbsttest: design:selbsttest

## Finanzen ganz oben, Wiederkehrende Ausgaben unter Umsätze
1. Die Gruppe „Finanzen“ steht ganz oben im Seitenmenü. Reihenfolge: Rechnungen schreiben, Umsätze, Mieteingang, Offene Posten, Mahnwesen, Belege, E-Rechnung, Finanzierung, Anlage V, Jahresbericht, DATEV-Export.
2. „Wiederkehrende Ausgaben“ ist jetzt ein Reiter auf der Seite Umsätze (Eingänge, Ausgaben, Wiederkehrende Ausgaben, Kontoauszug einlesen) und kein eigener Menüpunkt mehr.
3. Kontoauszug einlesen: Die Dateiauswahl lässt jede Datei zu (auf Handy und iPad war die CSV-Datei teils ausgegraut). Nach dem Einlesen werden alle Monate gezeigt, damit die neuen Umsätze nicht von einer gespeicherten Monatsauswahl verdeckt werden.
Keine Migration. Selbsttest: design:selbsttest, mieten:selbsttest

## Kontoauszüge heißen jetzt „Umsätze“
Menüpunkt, Seitentitel und Hinweise sagen „Umsätze“ (Reiter Eingänge, Ausgaben, Einlesen). Die eingelesene Datei heißt weiter Kontoauszug.
Keine Migration.

## Finanzen im Seitenmenü gesammelt
1. Neue Gruppe „Finanzen“: Mieteingang, Offene Posten, Mahnwesen, Kontoauszüge, Belege, Wiederkehrende Ausgaben, Rechnungen schreiben, E-Rechnung, Finanzierung, Anlage V, Jahresbericht, DATEV-Export.
2. Übrige Gruppen: „Nebenkosten“ (Nebenkosten, Zähler und CO2) und „Instandhaltung und Dienstleister“ (Schäden und Aufträge, Wartungsplan, Laufende Verträge, Lieferanten). Die Gruppen „Mieteingang und Mahnung“, „Kosten“ und „Abrechnung und Steuer“ entfallen.
Keine Migration. Selbsttest: design:selbsttest

## Seitenmenü einklappbar
1. Am PC und Tablet blendet der Knopf „☰“ oben links in der Kopfleiste das Seitenmenü aus und wieder ein; im Menü steht außerdem „« Menü einklappen“. Die Seite nutzt dann die volle Breite. Der Zustand bleibt im Browser gespeichert.
2. Am Handy bleibt alles wie bisher („☰ Menü“ öffnet das Menü von links).
Keine Migration. Selbsttest: design:selbsttest

## Mieten erfasst ab 10.2026
1. Soll-Mieten entstehen erst ab dem Monat „Mieten erfasst ab“ (Standard Oktober 2026). Ältere Monate gelten als erledigt: kein Rückstand, keine Mahnung, kein Kündigungshinweis. Vorhandene ältere Soll-Posten werden bei der nächsten Berechnung entfernt.
2. Der Monat lässt sich unter Mieteingang → Offene Posten (unten, nur Administrator) ändern; danach werden alle Mietkonten sofort neu berechnet.
3. Behoben: Kontoauszüge → Eingänge brach mit „500 Server Error“ ab (Fenster „Aufteilen …“).
Keine Migration. Selbsttest: mieten:selbsttest

## Miete korrigieren
1. Im Mietvertrag unter „Mietstand und Verlauf“ hat jede Zeile „✎ Korrigieren“, auch die Miete zum Vertragsbeginn. Dort lassen sich falsch erfasste Beträge (Kaltmiete, Vorauszahlungen, Stellplatz usw.) und die Notiz ändern; der Monat bleibt. Alle betroffenen Monate werden neu berechnet, die Änderung steht im Protokoll.
2. Die Seite zeigt die Umsatzsteuer des Vertrags mit Link zu „Vertrag bearbeiten“, wo sie umgestellt wird (z. B. auf „keine“).
3. Schon geltende Beträge darf nur der Administrator korrigieren (wie beim Entfernen).
Keine Migration. Selbsttest: mieten:selbsttest

## Gutschrift aufteilen wie bei Objego
1. Unter Kontoauszüge → Eingänge zuordnen hat jede offene Gutschrift den Knopf „Aufteilen …“. Es öffnet sich ein Fenster mit beliebig vielen Zeilen: Einnahmeart, Mietvertrag, Monat, Betrag, Notiz. Darunter steht die Gesamtsumme; sie darf den offenen Betrag nicht übersteigen (ein Rest bleibt offen).
2. Einnahmearten: Miete (auf den gewählten Monat oder automatisch auf den ältesten offenen), Nebenkosten-Nachzahlung (geht auf offene Nachzahlungen), Mahngebühr / Zinsen (geht auf diese Posten), Kaution (wird bei der Kaution als Einzahlung gebucht), Sonstiges (keine Miete, mit Notiz).
3. Zuordnungen zeigen die Einnahmeart, z. B. „Miete Oktober 2026: 900,00 €“, auch im Mieterkonto. Unter „Bearbeiten“ lassen sich Kaution- und Sonstiges-Teile einzeln entfernen; „Zurücksetzen“ nimmt auch diese zurück (die Kautionsbuchung wird mit gelöscht, solange die Kaution nicht abgerechnet ist).
4. Der schnelle Knopf „Zuordnen“ bleibt wie bisher.
Migration: rent_payments.income_kind und for_period, neue Tabelle bank_transaction_items. Selbsttest: mieten:selbsttest

## Kontoauszüge: eine Seite mit Reitern und Monatsauswahl
1. Im Seitenmenü gibt es nur noch „Kontoauszüge“ (Zahl = offene Eingänge + Ausgaben). „Ausgaben abgleichen“ ist dort als eigener Punkt entfallen.
2. Die Seite hat oben drei Reiter: „Eingänge zuordnen“ (bisher Kontoumsätze/Umsätze zuordnen), „Ausgaben zuordnen“ (bisher Ausgaben abgleichen) und „Kontoauszug einlesen“.
3. Neu: Monat wählen (Auswahlliste mit Pfeilen ‹ ›), auch zusammen mit dem Konto. Der Monat bleibt beim Zuordnen und beim Wechsel zwischen Eingängen und Ausgaben erhalten. „Alle Monate“ zeigt wieder alles.
Keine Migration. Selbsttest: mieten:selbsttest, design:selbsttest

## Suche neben dem Profil
1. Das Suchfeld in der Kopfleiste steht jetzt rechts direkt neben dem Profilzeichen.
2. Der doppelte Punkt „Suche“ im Seitenmenü ist entfernt.
Keine Migration.

## Ein Menü statt „Alltag“ und „Verwaltung“
1. Der Umschalter „Alltag | Verwaltung“ oben im Seitenmenü ist weg. Das Menü zeigt immer alle Punkte (wie bisher „Verwaltung“).
2. Die Kachel „Menü-Ansicht“ unter Profilmenü → Einstellungen und die Seite /menue-ansicht sind entfernt. Ein altes Cookie `nav_mode` wird nicht mehr beachtet.
Keine Migration. Selbsttest: tag:selbsttest

## Stammdaten und Webseite unter Einstellungen, Excel-Import entfernt
1. Die Gruppen „Stammdaten“ (Eigentümer, Objekte und Einheiten, Mieter, Dokumente) und „Webseite“ (Inserate, Anfragen, Webseite gestalten, Webseite ansehen) stehen nicht mehr im Seitenmenü, sondern als Kacheln unter Profilmenü → Einstellungen. Zahlen für neue Anfragen und abgelaufene Dokumente stehen an den Kacheln und als Punkt am Profilzeichen.
2. „Import aus Excel“ (Paket 15) ist gelöscht: Seite, Vorlage, Selbsttest und Knopf auf der Übersicht. Schon übernommene Daten bleiben unverändert.
Keine Migration.

## Kontoumsätze bearbeiten
1. Jeder Umsatz unter Kontoauszüge → Umsätze (und unter Ausgaben abgleichen) hat jetzt „Bearbeiten“.
2. Angaben korrigieren: Buchungstag, Wertstellung, Betrag, Auftraggeber/Empfänger, Buchungstext, Verwendungszweck. Zugeordnete Zahlungen übernehmen einen neuen Buchungstag; ein Betrag unter dem schon Zugeordneten wird abgelehnt. Wechselt das Vorzeichen, wird aus der Gutschrift eine Abbuchung (und umgekehrt).
3. Zuordnungen einzeln ändern (anderer Mietvertrag, anderer Betrag) oder einzeln entfernen, ohne alles zurückzusetzen. Rest direkt dort zuordnen, „keine Miete“ mit Grund ändern oder wieder zur Miete machen.
4. Hinweis, wenn eine Zahlung schon an DATEV übergeben wurde. Jede Änderung steht im Protokoll (mit alten und neuen Werten).
Keine Migration. Selbsttest: mieten:selbsttest

## Aussehen wie im Telemaster-Portal
1. Kopfleiste und Seitenmenü in Anthrazit wie im Portal, Schrift Roboto (liegt auf dem eigenen Server, keine Verbindung zu Google).
2. Jeder Menüpunkt hat ein Symbol. Der aktive Punkt ist in der Farbe der Hausverwaltung hervorgehoben (Akzentfarbe aus „Webseite gestalten“, sonst Orange), nicht im Gold des Portals.
3. Karten mit runden Ecken und feinem Rahmen, Suchfeld und Profilmenü passend zur dunklen Kopfleiste.
Keine Migration. Schrift: Roboto (Apache-2.0), public/fonts.

## E-Mail in Outlook-Ansicht
1. „E-Mails“ ist jetzt aufgebaut wie Outlook (gleich wie bei Freytag): Ordner Posteingang, Gesendet, Archiv | Liste | Lesebereich. Am großen Bildschirm drei Spalten, am iPad zwei, am Handy nacheinander mit „Zurück“.
2. Liste nach Heute, Gestern, Diese Woche … gruppiert, farbige Namenskürzel, ungelesene fett mit Balken, Zeichen für Anhang und beantwortet, Marke „Mieter“/„Lieferant“.
3. HTML-E-Mails werden wie im Original angezeigt (abgeschotteter Rahmen ohne Skripte), eingebettete Bilder ja, Bilder aus dem Internet nur auf Wunsch („Bilder anzeigen“). Schon abgeholte E-Mails holen ihre HTML-Fassung beim ersten Öffnen nach.
4. Antworten, Allen antworten (mit Cc), Weiterleiten und Neue E-Mail direkt im Lesebereich, mit Cc-Feld, Anhängen und Schutz vor versehentlichem Verwerfen.
5. „Gesendet“ zeigt alle aus dem CRM verschickten E-Mails (auch Mahnungen, Abrechnungen usw.), Fehler rot markiert.
Neue Spalte received_emails.body_html (Migration). Selbsttest: posteingang:selbsttest

## Einstellungen als Kacheln im Profilmenü
1. Das runde Zeichen oben rechts öffnet jetzt ein Profilmenü (wie im Portal und bei Freytag): Einstellungen, Passwort ändern, App installieren, Abmelden.
2. Neue Seite „Einstellungen“ (/profil/einstellungen) mit Kacheln: Mein Konto (Passwort, Startseite anpassen, Kalender-Abo, „Mein Tag“ per E-Mail), Dieses Gerät (App installieren, Menü-Ansicht), Andere Systeme (Telemaster-Portal, Webseite), für Administratoren Verwaltung (Benutzer, Allgemeine Einstellungen, E-Mail einrichten, Webseite gestalten, Vertragsvorlagen, DATEV) und System (Einrichtung prüfen, Sicherungen, Löschfristen, Updates, Status, Protokoll).
3. Die Gruppe „Verwaltung“ im Seitenmenü entfällt dafür. Offene Einrichtungsschritte zeigt ein Punkt am Profilzeichen.
Keine Migration. Selbsttest: design:selbsttest

## E-Mail-Empfang (Posteingang)
1. Neuer Posteingang unter „E-Mails“: Das CRM holt alle 5 Minuten neue E-Mails aus dem Postfach (IMAP, IONOS: imap.ionos.de, Port 993), mit gleichem Benutzernamen und Passwort wie für den Versand. Zusätzlich „Jetzt abrufen“. Beim ersten Abruf die E-Mails der letzten 30 Tage.
2. Im Postfach bleibt alles unverändert (nur lesen, E-Mails bleiben dort ungelesen). Blindkopien, die das CRM selbst verschickt, erscheinen nicht im Posteingang.
3. Lesen mit Anhängen, Antworten (mit Bezug, landet beim Empfänger im selben Verlauf), Weiterleiten mit Anhängen, Archivieren, als ungelesen markieren, Suche. HTML-E-Mails werden nur als Text gezeigt.
4. Absender werden Mietern (auch Ansprechpartnern), Eigentümern, Lieferanten und Interessenten zugeordnet. Mitarbeiter sehen nur E-Mails ihrer Eigentümer. Beim Mieter: Link „Empfangene E-Mails“.
5. Neu: „Neue E-Mail“ – freie E-Mail an beliebige Adressen mit Anhängen.
6. E-Mail einrichten: neuer Abschnitt „Posteingang“ und „Verbindung prüfen“. Ungelesene E-Mails als Zahl im Menü.
Neue Tabelle received_emails (Migration), Anhänge unter storage/app/private/posteingang. Abruf: `mail:abrufen` (läuft in auto-deploy.sh). Selbsttest: posteingang:selbsttest

## Paket 47: Beleg-Scanner (Zuschneiden, PDF, Texterkennung)
Beim Erfassen eines Belegs (Belege → Neuer Beleg, Foto aufnehmen oder Datei auswählen):
1. Zuschneiden: Nach dem Foto öffnet sich ein Dialog. Die Kanten des Belegs werden automatisch gesucht, du ziehst die vier Ecken mit dem Finger nach. Das Bild wird entzerrt und begradigt. Dazu Drehen, „Ganzes Bild“ und die Darstellung Kontrast, Original oder Schwarzweiß.
2. PDF: Die Seiten werden beim Speichern zu einer PDF zusammengefasst (abschaltbar), oder sofort mit „Jetzt als PDF zusammenfassen“. Nach der Texterkennung ist die PDF durchsuchbar (unsichtbarer Text unter dem Bild).
3. Texterkennung (OCR) auf Deutsch: Sie läuft im Browser, es werden keine Bilder an Dritte gesendet. Sie trägt Lieferant, Datum, Betrag und Rechnungsnummer in leere Felder ein (grün markiert, bitte prüfen) und schlägt die Kostenart des Lieferanten vor.
4. Neues Feld „Rechnungsnummer“ im Beleg. Sie steht im DATEV-Export als Belegnummer.
Enthält Tesseract.js 5.1.1 und tesseract.js-core 5.1.0 (Apache-2.0), deutsche Sprachdaten tessdata_best_int (Apache-2.0). Keine Migration. Selbsttest: scan:selbsttest
Hinweis: Das Paket ist groß (mehrere Megabyte), weil die Texterkennung mitgeliefert wird. Voraussetzung: Paket 45.

## Paket 46: Planvorlagen in „Mein Tag“
Neue Karte „Vorlagen für deinen Plan“ ganz unten in „Mein Tag“. Mit einem Tipp übernimmst du fertige Listen in deinen eigenen Plan:
1. DATEV einrichten (mit Steuerberater): Anruf beim Steuerberater, Gegenkonto und Konten im CRM eintragen, Probe-Export prüfen lassen (5 Einträge).
2. Wochenroutine Hausverwaltung: Kontoauszüge, Schäden und Aufträge, Belege, Wochenabschluss jede Woche; Mahnlauf jeden Monat am zweiten Montag; Basiszinssatz alle 6 Monate (6 Einträge, mit Erinnerung).
3. Nebenkostenabrechnung 2025: Schritte bis zur Frist 31.12.2026 (4 Einträge).
Einträge in der Vergangenheit werden übersprungen. Was es mit gleichem Titel schon gibt, wird nicht doppelt angelegt. Keine Migration. Voraussetzung: Paket 44. Selbsttest: plan:selbsttest

## Paket 45: Rechnungen schreiben (Hausverwaltung als Aussteller)
1. Neue Seite „Rechnungen schreiben“ (nur Administratoren): freie Rechnungen an Mieter, Eigentümer (z. B. Verwaltungshonorar) und sonstige Kunden, auch an Montage-Gäste. Positionen mit Menge, Einheit, Einzelpreis und Steuersatz (19 %, 7 %, 0 % mit Grund der Steuerbefreiung), Leistungsdatum oder -zeitraum, Zahlungsziel, Referenz, Text.
2. Rechnungsdaten der Hausverwaltung (Name, Anschrift, Steuernummer oder USt-ID, IBAN mit Prüfsumme, Zahlungsziel, Regelbesteuerung oder Kleinunternehmer § 19 UStG), vorbelegt aus dem Impressum.
3. Pflichtangaben nach § 14 Abs. 4 UStG werden vor dem Festschreiben geprüft und in verständlichen Worten gemeldet. Festschreiben vergibt die fortlaufende Nummer (RE-Jahr-0001), friert Aussteller und Beträge ein; danach keine Änderung und kein Löschen.
4. Bei Rechnungen an Unternehmen entsteht zusätzlich die E-Rechnung (XRechnung 3.0, XML), gegen das Schema geprüft. Privatpersonen bekommen das PDF.
5. PDF und lesbare Ansicht, Versand per E-Mail mit PDF und XML, als bezahlt oder versendet markieren, Stornieren über Gutschrift (GS-Jahr-0001).
Die Mietrechnungen an Gewerbemieter bleiben unter „E-Rechnung (Mieten)“. Neue Tabellen invoices und invoice_lines (Migration). Voraussetzung: Paket 44. Selbsttest: rechnung:selbsttest
Hinweis: Die KoSIT-Geschäftsregeln (Schematron) prüft das CRM nicht. Vor dem ersten Einsatz bitte mit einem Prüfdienst testen. Keine Rechts- oder Steuerberatung.

## Paket 44: Wiederkehrende Einträge in „Mein Tag“
1. Eigene Termine und To-dos lassen sich wiederholen: jede Woche, alle 2 Wochen, jeden Monat (gleiches Datum), jeden Monat am gleichen Wochentag (z. B. zweiter Montag), alle 6 Monate am gleichen Wochentag, jedes Jahr. Optional mit Enddatum.
2. Serien erscheinen in Tages- und Wochenansicht mit Markierung „↻“. Bei Serien werden einzelne Tage erledigt oder ausgelassen („diesen Tag auslassen“), die Serie läuft weiter. Bearbeiten und Löschen gelten für die ganze Serie.
3. Erinnerungen und die Zahl „To-dos offen“ berücksichtigen Serien. Ein verpasster Tag einer Serie wird nicht als überfällig angehäuft.
4. Kalender-Abo: Serien erscheinen als ein Termin mit Wiederholung (RRULE), ausgelassene und erledigte Tage als Ausnahme.
Neue Spalten in personal_items und neue Tabelle personal_item_marks (Migration). Voraussetzung: Paket 43. Selbsttest: serie:selbsttest

## Paket 43: Mein Tag im neuen Look, App installieren
1. „Mein Tag“ für das Handy: Schnellwahl (Mein Tag, Kalender, Aufträge, Mehr), dunkler Kopfbereich mit Begrüßung, Datum, Kalenderwoche, Ansichtswahl Tag/Woche, Vor/Zurück und Fortschritt (erledigt, To-dos offen), darunter farbige Zähl-Kacheln (Termine heute, To-dos offen, Fristen diese Woche, Mahnungen vorgeschlagen, Neue Anfragen, Schäden gemeldet, Kontoumsätze offen). Jede Kachel führt zur passenden Seite. Runder Plus-Knopf für neue Einträge.
2. App installieren: Das CRM lässt sich als App auf den Startbildschirm legen (Manifest, Symbol, Offline-Seite). Der Knopf „App installieren“ steht im Kopfbereich von „Mein Tag“ und im Menü. Die App speichert keine Daten offline.
Keine Migration. Voraussetzung: Paket 42. Selbsttest: pwa:selbsttest

## Paket 42: Mein Tag, eigene Termine und To-dos, Menü-Ansichten
1. Neue Seite „Mein Tag“: Tages- und Wochenansicht mit eigenen Terminen und To-dos (Tag und Uhrzeit, bis-Uhrzeit, Notiz) und den automatischen Fristen aus dem CRM (Mahnungen, Wartung, Verträge, Mieterhöhungen usw.). Überfällige To-dos stehen oben, erledigen per Knopf.
2. Erinnerungen: wahlweise am Morgen des Tages, zur Uhrzeit, 15 Minuten, 1 Stunde oder 1 Tag vorher. Sie erscheinen als Hinweis in „Mein Tag“ und als Alarm im Kalender-Abo (Handy-Kalender). Optional schickt der tägliche Lauf morgens „Mein Tag“ per E-Mail (nur wenn etwas ansteht). Eine E-Mail zur Minute ist mit dem täglichen Lauf bei IONOS nicht möglich.
3. Kalender-Abo: Eigene Einträge erscheinen im Abo (neue Art „Meine Termine und To-dos“, mit Alarm und Endzeit).
4. Menü: Umschalter „Alltag“ / „Verwaltung“ ganz oben (wird pro Gerät gemerkt). „Alltag“ zeigt nur Tägliches, „Verwaltung“ alles. Neuer Menüpunkt „Mein Tag“ mit Zahl offener To-dos.
Neue Tabelle personal_items und Spalte users.day_mail (Migration). Selbsttest: tag:selbsttest

## Paket 41: Heizungsumlage und Wärmepumpe (Stand Gesetz vom 23.07.2026, in Kraft seit 29.07.2026)
1. Mieterhöhung nach Modernisierung: Auswahl der Heizungsart (Wärmepumpe, Fernwärme/erneuerbar, Gas oder Öl nach § 43 GModG).
2. § 559e Abs. 2 BGB: Bei geförderter erneuerbarer Heizung wird der Erhaltungsanteil automatisch mit 15 % gerechnet. Bei Gas oder Öl entfällt der Pauschalabzug, der Anteil der tatsächlich ersparten Kosten wird eingetragen.
3. § 559f BGB (neu): Bei Wärmepumpen zählen ohne Nachweis einer Jahresarbeitszahl von mindestens 2,5 (oder Ausnahme) nur die halben Kosten. Auswahl im Formular; Rechenweg im Schreiben zeigt die Halbierung.
Ältere Erfassungen ohne Heizungsart rechnen wie bisher. Keine Migration. Selbsttest: umlage:selbsttest. Keine Rechtsberatung; Mustertexte bitte prüfen lassen.

## Paket 40: Kleine Korrekturen
1. Kaution: „Abrechnung zurücknehmen“ entfernt nur noch die Buchungen, die die Abrechnung selbst erzeugt hat. Von Hand gebuchte Einbehalte oder Auszahlungen am selben Tag bleiben erhalten. (Ältere Abrechnungen ohne Kennzeichnung verhalten sich wie bisher.)
2. AfA: Auf der AfA-Seite des Objekts prüft das CRM die Instandsetzungs- und Modernisierungsbelege der ersten drei Jahre nach dem Kauf gegen die 15-%-Grenze für anschaffungsnahe Herstellungskosten (§ 6 Abs. 1 Nr. 1a EStG) und zeigt einen Hinweis. Rechnerische Prüfung ohne Gewähr, bitte mit dem Steuerberater abstimmen.
Neue Spalte deposit_entries.settlement (Migration). Selbsttest: korrektur:selbsttest

