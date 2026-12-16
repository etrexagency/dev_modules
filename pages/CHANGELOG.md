# Changelog

## Versionen

### 1.2.1
- Frontend Editor: Leiste pro Block mit Modulname links, „Block hinzufügen“ (oberhalb) in der Mitte und Aktionen rechts; am Seitenende ein eigener Button „Block hinzufügen“ im Seitenfluss
- Frontend Editor: Leiste erscheint nur beim Block, über dem die Maus wirklich steht (auch bei Modulen mit nicht geschlossenem HTML, die Blöcke verschachteln)
- Frontend Editor: Online-Blöcke werden im Frontend-Kontext gerendert (wie die normale Ausgabe)
- Frontend Editor: Seiten-Buttons erscheinen nur noch einmal (nicht mehr zusätzlich in Modulen, die `</body>` enthalten oder HTML nachladen)

### 1.2.0
- Einstellungsseite "Frontend Optionen" neu aufgebaut (analog etx_builder > Frontend Editor): eine Zeile pro Option mit Erklärung
- Neue Option "DEV-Modus umschalten" (Default: an)
- Sicherheit: Verschieben/Status (`rex_api_dev_modules_go`) verlangt jetzt ein CSRF-Token, fehlender Token-Endpunkt `rex_api_dev_modules_csrf` ergänzt
- Sicherheit: LIVE/DEV-Aktionen nur noch per POST mit CSRF-Token, DEV-ID wird gegen die Zuordnung geprüft
- Sicherheit: DEV- und Optionsmodus nur für gültige Backend-Benutzer (DEV nur Admins), Buttons nach Benutzerrechten (Kategorie, Sprache, Module, publishSlice, moveSlice, bloecks)
- Sicherheit: URLs der Modus-Buttons ohne Host-Header und escaped (XSS)
- Sicherheit: Blöcke im DEV- und Optionsmodus werden über den REDAXO-Renderer ausgegeben (REX_VARs wie im Core escaped) - der eigene REX_VAR-Parser mit `eval` ist entfernt (PHP-Code-Injection und XSS über Block-Inhalte)
- Sicherheit: Ohne gültiges Token zeigt Verschieben/Status eine Bestätigungsseite (nicht in fremde Seiten einbettbar) statt still auf die Startseite umzuleiten
- Verschieben/Status: Token wird beim Laden an die Links gehängt (funktioniert auch mit Mittelklick / neuem Tab)
- Eigene SVG-Icons statt Font Awesome (funktioniert auch auf Websites ohne Font Awesome)
- CSS/JS im Frontend mit Cache-Busting (`?v=`)
- Session im Frontend nur noch bei vorhandenem Session-Cookie (Besucher erhalten kein Cookie)
- DEV-Modus gibt nur Online-Blöcke aus, Status-Button schaltet korrekt um, Cache wird nach "LIVE überschreiben" geleert
- Frontend Editor: Modulname links in der Leiste des Blocks, Buttons rechts
- Abhängigkeiten: `developer` entfernt (nicht verwendet), `bloecks` optional (Kopieren/Ausschneiden nur mit bloecks >= 5.2.0 und aktiviertem „Kopieren & Einfügen“, sonst ausgeblendet mit Hinweis in den Einstellungen), `structure/content` ergänzt
- LIVE / DEV Module: Statusmeldungen als Toast oben rechts (verschiebt die Tabelle nicht mehr)
- PHP >= 8.1

### 1.1.3 - 1.1.4
- Tab beim erneuten Öffnen nur dann neuladen, wenn Options Mode gesetzt ist
- Schreibfehler behoben
- Style Anpassungen
- Fehlende Übersetzungen ergänzt

### 1.1.1 - 1.1.2
- Beim Klick auf OPTIONS und DEV Mode aktuellen URL nehmen und nicht auf Startseite weiterleiten.

### 1.1.0
- Proxy für CSRF Token erstellt, damit er vom Backend geholt wird und nicht im Frontend erzeugt wird.
- Copy und Cut Funktion aufgrund der neuen bloecks Version angepasst.
- Package Dependency Bug beim Update behoben (@artofproduction)

### 1.0.1 & 1.0.2
Kleine Setup Anpassungen

### 1.0.2

-  Realisiert, dass das Developer AddOn gar nicht benötigt wird.
-  Package.yml angepasst
-  DESCRIPTION und README Markdown Dateien mit Bildern ergänzt.

### 1.0.1

Workflow Bugfix

### 1.0.0

#### Erstveröffentlichung von ETX: DEV Modules.

Bietet eine vollständige Entwicklungs-/Live-Trennung für REDAXO-Module sowie Frontend-Bedienung für eingeloggte Nutzer.

**Enthaltene Features**:

- DEV-Kopie pro LIVE-Modul erstellen, LIVE mit DEV überschreiben oder DEV-Kopie löschen.
- Frontend-Optionen (nur mit Backend-Login):
- Seite bearbeiten (Direktlink in den Editiermodus).
- Options Mode: Öffnen, Bearbeiten, Löschen, Status (online/offline), Kopieren, Ausschneiden (blÖcks), Nach oben/unten verschieben, sowie Block hinzufügen zwischen Modulen.
- DEV Mode: Rendert DEV-Kopien im Frontend anstelle der LIVE-Module zum gefahrlosen Testen.
- Rechteverwaltung via dev_modules[] (optional nur Admins).
- Saubere Ausgabe der Frontend-Assets nur für eingeloggte Nutzer.

**Integration**:
Um das AddOn nutzen zu können, muss es installiert und im Template `<?php echo getArticleContent(); ?>` hinterlegt werden, welches basierend auf dem aktiven Modus prüft, wie die Artikel-Slices der Module verarbeitet werden.

---

### Semantische Versionisierung (MAJOR.MINOR.PATCH)

- MAJOR wird erhöht, wenn grundlegende API-Änderungen vorgenommen werden.
- MINOR wird erhöht, wenn eine neue Funktionen hinzugefügt wird, ohne die bestehende API (exportierte Funktionen) oder Funktionen zu beeinträchtigen, d. h. wenn es sich um eine nicht bahnbrechende Änderung handelt.
- PATCH wird erhöht, wenn eine rückwärtskompatible Fehlerbehebungen vorgenommen wird. Eine Patch-Änderung sollte keine Änderungen an der API beinhalten.
