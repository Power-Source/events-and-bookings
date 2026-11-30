# PS Events – Handbuch

Dieses Handbuch beschreibt die Bedienung und die wichtigsten Funktionen von
PS Events. Die genauen Menünamen können je nach WordPress-/ClassicPress-Version,
Sprache und aktivierten Erweiterungen variieren.

## Inhaltsverzeichnis

- [Überblick](#überblick)
- [Installation und Grundeinrichtung](#installation-und-grundeinrichtung)
- [Veranstaltungen erstellen](#veranstaltungen-erstellen)
- [RSVPs und Teilnehmende verwalten](#rsvps-und-teilnehmende-verwalten)
- [Darstellung auf der Website](#darstellung-auf-der-website)
- [Widgets](#widgets)
- [Zahlungen](#zahlungen)
- [Social-Login](#social-login)
- [Erweiterungen](#erweiterungen)
- [Multisite und Netzwerkfunktionen](#multisite-und-netzwerkfunktionen)
- [Fehlerbehebung](#fehlerbehebung)

## Überblick

PS Events fügt den eigenen Inhaltstyp **Veranstaltungen** hinzu. Jede
Veranstaltung kann eine Beschreibung, einen Veranstaltungsort, einen oder
mehrere Termine, einen Status und RSVP-Antworten haben. Das Plugin stellt
außerdem ein Veranstaltungsarchiv, Einzelansichten, Shortcodes, Widgets und
optionale Erweiterungen bereit.

Im Adminbereich befinden sich die wichtigsten Funktionen unter
**Veranstaltungen**:

- **Eventboard**: Einstieg und Links zu den ersten Schritten.
- **Alle Veranstaltungen**: Veranstaltungen suchen und bearbeiten; die Liste
  enthält Datum, Ort und RSVP-Zusammenfassung.
- **Neue Veranstaltung hinzufügen**: Editor und Veranstaltungsdetails öffnen.
- **Ereigniskategorien**: Veranstaltungen thematisch ordnen.
- **Einstellungen**: Archiv, Darstellung, Buchungen und optionale Funktionen
  konfigurieren.
- **Shortcodes**: Übersicht der verfügbaren Shortcodes und ihrer Argumente.

## Installation und Grundeinrichtung

1. PS Events installieren und aktivieren. In einer Multisite kann es auf
   einzelnen Websites oder – sofern gewünscht – netzwerkweit aktiviert werden.
2. **Einstellungen → Permalinks** öffnen und eine Permalink-Struktur auswählen,
   die nicht **Einfach** ist. Danach die Änderungen speichern. PS Events
   benötigt Rewrite-Regeln für das Veranstaltungsarchiv und die Einzelseiten.
3. **Veranstaltungen → Einstellungen** öffnen und den Root-Slug prüfen. Der
   Standard lautet `events`; unter diesem Pfad erscheint das Archiv.
4. Bei Bedarf Sortierrichtung, Archiv-Paginierung und Darstellungsvorlagen
   anpassen. Theme-Vorlagen können die Plugin-Standardvorlagen ersetzen.
5. Zahlungs- und Anmeldeoptionen nur aktivieren, wenn sie für die Website
   eingerichtet und getestet wurden.

Für eine normale, kostenlose RSVP-Veranstaltung ist kein Zahlungsanbieter
erforderlich. Die lokale MarketPress-Demo wurde ohne echte Zahlungsdaten
eingerichtet.

## Veranstaltungen erstellen

1. **Veranstaltungen → Neues Ereignis hinzufügen** öffnen.
2. Titel und Beschreibung wie bei einem normalen Beitrag eintragen.
3. Im Feld **Veranstaltungsort** eine Ortsangabe ergänzen. Für Karten ist eine
   kompatible Karten-Erweiterung erforderlich.
4. Unter **Veranstaltung Zeit und Datum** Start und Ende über die Datums- und
   Uhrzeitfelder des Browsers festlegen. Mit
   **Dies ist ein wiederkehrendes Ereignis** lassen sich Wiederholungen
   einrichten; die Dauer wird als Stunden und Minuten eingegeben (z. B. `01:30`).
   Über **Klicken um weiteres Datum hinzuzufügen** kannst du weitere einzelne
   Zeitabschnitte anlegen.
5. Den Ereignisstatus wählen. Für eine buchbare Veranstaltung muss sie offen
   sein; geschlossene oder abgelaufene Veranstaltungen nehmen keine normalen
   RSVPs entgegen.
6. Bei Bedarf eine Kategorie auswählen. Für kostenpflichtige Veranstaltungen
   zusätzlich den bezahlten Veranstaltungstyp und den Preis konfigurieren.
7. Mit **Veröffentlichen** speichern. Die Veranstaltung erscheint im Archiv
   und erhält eine eigene Detailseite.

Im Screenshot ist der Editor mit Veranstaltungsdetails zu sehen:

![Veranstaltungsdetails mit Ort, Datum und Uhrzeit](bilder/veranstaltung-editor.png)

### Wiederkehrende Termine

Die Wiederholung wird am Hauptereignis konfiguriert. PS Events erzeugt dazu
zugehörige Termine für den gewählten Zeitraum. Beim Veröffentlichen werden die
Instanzen angelegt; beim Löschen oder Verschieben des Hauptereignisses in den
Papierkorb werden sie mitverwaltet. Prüfe nach dem Speichern die im Archiv
angezeigten Termine.

![Wöchentliche Wiederholung mit Montag und Mittwoch und einer Dauer von 27:15 Stunden](bilder/wochenserie.png)

## RSVPs und Teilnehmende verwalten

Besucher können – abhängig von der Website-Konfiguration – ihre Teilnahme
bestätigen, absagen oder „vielleicht“ auswählen. Die Buchung wird in der
Veranstaltung gespeichert.

Im Bearbeitungsbildschirm der Veranstaltung zeigt **Ereignis RSVPs** die
Teilnehmenden nach Antwortstatus. In der Veranstaltungsübersicht gibt es eine
Zusammenfassung und einen Export der Teilnehmenden. Für eine RSVP-Abgabe ist
standardmäßig ein WordPress-/ClassicPress-Benutzerkonto erforderlich.
Optionale Social-Login- oder E-Mail-RSVP-Funktionen brauchen zusätzliche
Konfiguration und sind nicht automatisch aktiv.

## Darstellung auf der Website

PS Events erzeugt automatisch ein Archiv und Einzelseiten. Der Standard-Slug
ist `events`; bei einem anderen Slug ändert sich entsprechend die URL. Themes
bestimmen einen Teil der Darstellung. Vorlagen können in den Einstellungen
ausgewählt oder durch passende Theme-Dateien überschrieben werden.

Das öffentliche Archiv der Demo-Seite ist unter `/marketpress-demo/events/`
erreichbar. Es bleibt leer, solange keine Veranstaltung veröffentlicht wurde.

### Shortcodes

Shortcodes lassen sich in Seiten und Beiträgen einsetzen:

| Shortcode | Zweck |
| --- | --- |
| `[eab_calendar]` | Kalenderansicht der bevorstehenden Veranstaltungen |
| `[eab_archive]` | Liste bzw. Archivansicht mit Filter- und Datumsoptionen |
| `[eab_single id="123"]` | Eine Veranstaltung anhand ihrer ID anzeigen |
| `[eab_single slug="veranstaltung"]` | Eine Veranstaltung anhand ihres Slugs anzeigen |
| `[eab_expired]` | Vergangene Veranstaltungen anzeigen |
| `[eab_events_map]` | Veranstaltungskarten anzeigen; benötigt PS Google Maps |
| `[eab_my_events]` | Persönliche Veranstaltungen; benötigt die passende Community-Erweiterung |

Beispiele:

```text
[eab_calendar navigation="1"]
[eab_archive limit="10" category="workshop"]
[eab_single id="123"]
```

Die Seite **Veranstaltungen → Shortcodes** listet die verfügbaren Argumente
auf. Welche Argumente unterstützt werden, hängt vom jeweiligen Shortcode ab.
Ein kommaseparierter Kategorienfilter kann beispielsweise über `categories`
angegeben werden.

Ein Kalender-Widget für bevorstehende Veranstaltungen ist ebenfalls enthalten.
Ein Netzwerk-Widget wird nur angeboten, wenn die Multisite-Voraussetzungen aus
dem nächsten Abschnitt erfüllt sind.

## Widgets

Widgets fügst du – abhängig von Theme und ClassicPress-Version – unter
**Design → Widgets** oder im Customizer ein. In einem Block-Theme kann dafür
der Block **Legacy-Widget** nötig sein. Die Bezeichnungen können je nach
Sprache und aktivierten Erweiterungen abweichen.

| Widget | Verwendung und Optionen |
| --- | --- |
| **Kommende Veranstaltungen** | Zeigt Termine der aktuellen Website. Einstellbar sind Anzahl, Kategorie, Vorschauzeitraum, Datum, Beitragsbild und Auszug. |
| **Tägliche Veranstaltungen** | Zeigt Termine eines bestimmten Tages. Das Datum kann fest oder relativ angegeben werden; Kategorie, Anzahl, Beitragsbild und Auszug lassen sich ebenfalls einstellen. |
| **Beliebte Veranstaltungen** | Listet Veranstaltungen nach den vom Plugin ermittelten Popularitätsdaten. Anzahl, Beitragsbild und Auszug sind einstellbar. |
| **Kalender bevorstehend** | Zeigt einen navigierbaren Monatskalender. Kategorien lassen sich auswählen; auf Multisite-Installationen ist optional eine Netzwerkabfrage möglich. |
| **Netzwerk bevorstehend** | Listet kommende Veranstaltungen mehrerer Websites. Du kannst Datum, Beitragsbild, Auszug, Auszuglänge und den Namen der Ursprungswebsite einblenden. Die Anzahl ist auf zehn Einträge begrenzt. |
| **Monatsnavigation** | Bietet eine Auswahl von Jahr und Monat für das Veranstaltungsarchiv. |
| **Veranstaltungsteilnehmer** | Zeigt Zusagen und „Vielleicht“-Antworten auf der Einzelseite einer Veranstaltung. |

Ein Beitragsbild oder ein Auszug wird nur angezeigt, wenn die Veranstaltung
einen passenden Inhalt hat. Beim Netzwerk-Widget ist die Website-Angabe
besonders hilfreich, wenn mehrere Standorte Veranstaltungen mit ähnlichen
Titeln veröffentlichen.

Die Einstellungen sind nach Zeitraum, Anzeige und zusätzlichen Inhalten
gruppiert. Bei Listen-Widgets kannst du 1 bis 10 Veranstaltungen anzeigen.
Das Wortlimit wird erst eingeblendet, wenn **Auszug anzeigen** aktiviert ist;
`0` bedeutet, dass der Auszug nicht begrenzt wird. Beim Widget **Tägliche
Veranstaltungen** lässt sich das Datum als `JJJJ-MM-TT` oder – mit aktivierter
Option für relative Datumsangaben – als `strtotime`-Ausdruck wie `tomorrow`
oder `+1 week` eingeben. Ohne Datum wird der heutige Tag verwendet.

Die **Monatsnavigation** öffnet das gewählte Monatsarchiv. Jahr und Monat sind
beim Laden auf den aktuellen Zeitraum vorausgewählt; den verfügbaren
Jahresbereich und den Schaltflächentext kannst du in den Widget-Einstellungen
anpassen.

In Kalenderansichten werden Veranstaltungen eines Tages nach ihrer Startzeit
angeordnet. Die zusätzlichen Veranstaltungsdetails sind per Maus und
Tastaturfokus erreichbar. Auf schmalen Bildschirmen wird der Monatskalender
als vertikale Tagesliste dargestellt.

## Zahlungen

Zahlungen sind optional. Für den modernen PayPal-Checkout trägst du in
**Veranstaltungen → Einstellungen → Zahlungseinstellungen** die REST-Client-ID
und das REST-Client-Secret einer PayPal-App ein. Ist beides gesetzt, erstellt
PS Events Bestellungen über die PayPal Orders API und bestätigt die Zahlung
serverseitig nach der Freigabe durch den Käufer. Es wird dafür kein PayPal-
JavaScript-SDK eingebunden.

Aktiviere für Tests den Sandbox-Modus und verwende die passenden Sandbox-
Zugangsdaten. Erst nach erfolgreichen Sandbox-Tests solltest du auf Live-
Zugangsdaten umstellen. Die produktive REST-App und die Sandbox-App haben
getrennte Zugangsdaten.

Die bisherige PayPal-E-Mail-Adresse und der klassische Formular-/IPN-Weg
bleiben als Übergangs-Fallback erhalten: Solange nicht beide REST-Zugangsdaten
gesetzt sind, verwendet PS Events diesen alten Weg. Der Fallback sollte nur
vorübergehend verwendet werden. Die Felder für Client-Secrets bleiben nach
dem Speichern leer; ein leeres Feld bedeutet, dass das gespeicherte Secret
beibehalten wird.

Die optionale Erweiterung **Manuelle Zahlungen** erlaubt Hinweise zu
Überweisung oder Scheck. Je nach Konfiguration können Kontoinhaber, IBAN,
optionale Bankdaten und ein Referenzpräfix hinterlegt werden. Ein EPC-QR-Code
wird nur angezeigt, wenn die Voraussetzungen – unter anderem eine gültige
IBAN, EUR und ein positiver Preis – erfüllt sind. Solche Zahlungsdaten gehören
nicht in eine öffentliche Demo- oder Entwicklungsumgebung.

## Social-Login

Facebook- und Google-Logins können unter **Veranstaltungen → Einstellungen →
API-Einstellungen** konfiguriert werden. Aktiviere zuerst die Option, externe
Anmeldungen für RSVPs zuzulassen. Hinterlege anschließend die App-ID bzw.
Client-ID und das zugehörige Secret. Die jeweils benötigte Redirect-URI wird
direkt in den Einstellungen angezeigt und muss in der Entwicklerkonsole des
Anbieters exakt eingetragen sein.

Sind ID und Secret vorhanden, verwendet PS Events den serverseitigen OAuth-
Autorisierungscode-Ablauf. Google wird zusätzlich mit PKCE geschützt; beide
Anbieter verwenden einen geprüften, einmaligen OAuth-Statuswert. Die
Anmeldung benötigt dann weder das Facebook- noch das Google-JavaScript-SDK.
Nach erfolgreicher Anmeldung wird die zuvor gewählte RSVP-Antwort fortgesetzt.

Solange die neuen Zugangsdaten nicht vollständig eingetragen sind, bleibt die
bisherige Login-Implementierung als Übergangs-Fallback aktiv. Diese alten
Verfahren und SDKs sind nicht für eine neue Einrichtung gedacht. Die
Einstellungsfelder für Secrets werden nach dem Speichern nicht erneut
ausgegeben; ein leeres Feld behält den gespeicherten Wert bei. Verwende für
produktive Logins eine HTTPS-Seite und schalte nicht benötigte Login-Buttons
aus.

## Erweiterungen

Unter **Veranstaltungen → Einstellungen → Erweiterungen** können verfügbare
Add-ons einzeln aktiviert und deaktiviert werden. Nicht jede Erweiterung ist
für jede Installation geeignet; manche benötigen zusätzliche Plugins,
Zugangsdaten oder externe Dienste.

Beispiele nach Themen:

- **RSVP und Organisation**: Teilnehmerkapazität, zusätzliche
  Registrierungsfelder, RSVP-Schlusszeit, Erinnerungen, Absagen und
  Bestätigungs-E-Mails.
- **Termine und Darstellung**: wiederkehrende Kalender, Wochenkalender,
  Countdown zum nächsten Ereignis und Anzeige persönlicher Veranstaltungen.
- **Zahlung und Export**: manuelle Zahlungen, mehrere Preise,
  PSeCommerce-Integration, iCal- und Google-Kalender-Export.
- **Import und Integrationen**: Importe aus Google Kalender, Meetup oder
  Facebook sowie Community- und Kartenfunktionen. Verfügbarkeit und
  Zugangsdaten des jeweiligen Drittanbieters müssen separat geprüft werden.

## Multisite und Netzwerkfunktionen

PS Events kann in WordPress-Multisite verwendet werden. Veranstaltungen und
Buchungen werden pro Website gespeichert. Eine Netzwerkaktivierung bedeutet
daher nicht automatisch, dass eine gemeinsame netzwerkweite Veranstaltungsliste
angezeigt wird.

Für eine zentrale Aktivierung findest du PS Events unter **Meine Websites →
Netzwerkverwaltung → Plugins**. Soll PS Events nur auf einer einzelnen
Website laufen, aktiviere es stattdessen in deren eigener Plugin-Liste.

![Eintrag für PS Events in der Netzwerk-Pluginliste mit der Aktion „Netzwerkweit aktivieren“](bilder/netzwerk-plugins.png)

*In der lokalen Demo blieb PS Events nur auf MarketPress Demo aktiv. Die
netzwerkweite Ausgabe wurde nicht praktisch geprüft.*

Für die netzwerkweite Sammlung benötigt PS Events das Plugin **Multisite
Index** (Post Indexer), das Beiträge aus den Websites im
Netzwerk indexiert. Wenn Multisite und Indexer aktiv sind, kann die
Kalenderansicht mit dem Argument `network` netzwerkweit abgefragt werden:

```text
[eab_calendar network="1"]
```

### Veranstaltungen im Multisite Index erfassen

Damit der Indexer auch Veranstaltungen aufnimmt:

1. **Meine Websites → Netzwerkverwaltung → Plugins** öffnen und **Multisite
   Index** netzwerkweit aktivieren.
2. Zu **Meine Websites → Netzwerkverwaltung → PS-Multisite Index →
   Globale Einstellungen** wechseln.
3. Im Feld **Standardposttypen** `psource_event` als eigene Zeile ergänzen.
   Den technischen Beitragstyp genau so schreiben – nicht den sichtbaren
   Namen „Veranstaltungen“. Vorhandene Einträge wie `post`, `page` oder
   `product` stehen lassen.
4. **Einstellungen aktualisieren** speichern. Falls eine Website eigene
   Index-Einstellungen verwendet, dort ebenfalls prüfen, dass `psource_event`
   enthalten ist.
5. Unter **Index neu erstellen** den Netzwerk-Beitragsindex neu aufbauen.
   Dieser Vorgang kann länger dauern und den Server belasten; plane ihn bei
   großen Netzwerken möglichst außerhalb der Hauptnutzungszeit.

Anschließend unter **Content Index Zusammenfassung → Indizierte Beitragstypen**
prüfen, ob `psource_event` aufgeführt wird. PS Events muss außerdem auf den
Websites aktiv sein, auf denen Veranstaltungen erstellt und verwaltet werden.

Das Netzwerk-Widget für bevorstehende Veranstaltungen wird ebenfalls nur
registriert, wenn diese Voraussetzungen erfüllt sind. Ohne Post Indexer bleiben
Kalender und Widgets auf Veranstaltungen der aktuellen Website beschränkt.
Das Netzwerk-Widget kann Beitragsbild, Auszug, Datum und den Namen der
Ursprungswebsite anzeigen. Veranstaltungen, deren sämtliche Termine beendet
sind, erscheinen nicht mehr als bevorstehende Termine.
Prüfe bei einer Netzwerkinstallation außerdem die Aktivierung und
Berechtigungen auf jeder gewünschten Website.

## Fehlerbehebung

- **Archiv oder Einzelseiten zeigen einen 404-Fehler:** Unter
  **Einstellungen → Permalinks** eine nicht-einfache Struktur speichern.
- **Veranstaltungen erscheinen nicht im Netzwerk-Kalender:** Prüfen, ob die
  Installation Multisite verwendet und Multisite Index aktiv und
  aktuell ist. `network="1"` wird nur dort ausgewertet.
- **Karten oder Social Login fehlen:** Die jeweilige Erweiterung und das
  passende PSOURCE-Plugin bzw. die API-Konfiguration prüfen.

Vor einem produktiven Einsatz empfiehlt sich ein Test mit einer kostenlosen
Veranstaltung: veröffentlichen, Archiv und Detailseite prüfen, RSVP abgeben,
Teilnehmerliste kontrollieren und – falls aktiviert – den Export und den
Zahlungsablauf in einer Sandbox testen.
