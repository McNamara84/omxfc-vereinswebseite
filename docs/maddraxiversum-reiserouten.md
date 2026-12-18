# Reiserouten im Maddraxiversum

Unter `/maddraxiversum` startet die Karte mit dem Zyklus Euree und beiden Figuren. In Plymeth trennen sich die Wege in MX 21. Wer die Überfahrten vergleichen möchte, kann Meeraka zusätzlich auswählen. Die Karte wechselt dann zur Atlantikübersicht. Die Romanliste führt direkt zum jeweiligen Hauptschauplatz.

Die Auswahl für Reiserouten, Figuren, Zyklen, Transportmittel und Städte bleibt im Browser unter `omxfc.maddraxiversum.journeys` gespeichert. Der Kartennebel ist bei jedem Aufruf aktiv. Nur Admins mit Kartenzugang können ihn ausschalten.

## Leseschlüssel

| Farbe | Bedeutung |
| --- | --- |
| Gold | Gemeinsamer Abschnitt |
| Türkis | Matt allein |
| Rosa | Aruula allein |
| Heller Rand | Roman mit einer Nebenhandlung ohne Reise der beiden |

Die Einzelansichten enthalten auch alle gemeinsamen Wege. Die Nummern entsprechen den Romanen. Eine dünne Linie verbindet versetzte Nummern mit dem eigentlichen Ort. Beim Anklicken einer Strecke erscheint die zugehörige Etappe, beim Anklicken einer Nummer der Roman.

Treffen mehrere Etappen auf derselben Stelle zusammen, öffnet sich die Auswahl „Etappe auswählen“. So lassen sich etwa Hin- und Rückweg in Bolluna (MX 2) getrennt aufrufen. Unter „Etappen“ neben der Romanliste stehen alle vollständig freigegebenen Berichte der gewählten Figuren und Zyklen, auch bei ausgeblendeten Transportmitteln und auf kleinen Zoomstufen. Mit Tab gelangt man zu den Einträgen, mit Eingabe oder Leertaste zum Bericht und mit Escape zurück zur Karte.

| Transportmittel | Muster | Datenwert |
| --- | --- | --- |
| Zu Fuß | Punkte | `foot` |
| Reittier | Kurze Striche | `ride` |
| Landfahrzeug | Durchgezogene Linie | `land` |
| Schienenfahrzeug | Querstreben | `rail` |
| Wasserfahrzeug | Wellenlinie | `sea` |
| Unter Wasser | Strich und zwei Punkte | `sub` |
| Flug | Lange Striche | `air` |

Bei unbekannten oder wechselnden Transportmitteln ohne belegbaren Wechselpunkt bleibt die Linie dezent und durchgehend (`mixed`). Für unterschiedliche Fortbewegung auf demselben Weg kann `modes` die Einzeldarstellung festlegen. So geht Matt auf dem Weg nach Bryssels zu Fuß, während Aruula auf einem Frekkeuscher liegt.

## Daten ergänzen

Der private Katalog in `resources/maps/maddraxiversum/journeys.json` enthält die Routenpläne zu Euree (MX 1–24) und Meeraka (MX 25–49) in Kartenform. Zwischen den Wegpunkten verbindet die Karte die belegten oder geschätzten Positionen. Die Wege sind historische Rekonstruktionen auf der Grundkarte von 2556. Beispielsweise markiert MX 23 die ehemalige Vulkaninsel auf heute offenem Wasser.

- `cycles` folgt der Reihenfolge der Zyklen. Die Nummerierung beginnt bei 1. Erst bei vorhandenen Reisedaten erhält ein Zyklus `available: true`.
- `books` enthält je Roman einen Hauptschauplatz mit `point` als [Breitengrad, Längengrad] in WGS84. Schätzungen werden in `sub` erläutert. `who` ist `both`, `matt`, `aruula` oder `other`. Für Nebenhandlungen entstehen keine fiktiven Wege. Bei MX 30 bleibt der Marker am physischen Aufenthaltsort im Pentagon-Bunker.
- `fogDescriptions` enthält pro Romannummer Ersatztexte für `sub` und/oder `body`, falls ein sichtbarer Schauplatz auf verdeckte Orte verweist. Bei neuen Romanen und geänderten Nebelgrenzen die Ortsnamen in beiden Feldern prüfen. Der Server ersetzt nur die angegebenen Felder und liefert das Verzeichnis der Ersatztexte nie mit aus.
- `legs` ordnet einer Etappe Roman, Zyklus, Reisende, Transportmittel und eine geordnete Folge von mindestens zwei Punkten in `path` zu. Bei einem bekannten Wechsel werden die Etappen am Wechselpunkt getrennt.
- Bis Zoom 3 erscheinen ausgewählte Orientierungspunkte mit `atlas`. Ab Zoom 4 kommen die übrigen Nummern hinzu, ab Zoom 5 die Fahrzeugsymbole, soweit Platz ist. `atlas` und `offset` sind bevorzugte Verschiebungen der Nummern in Bildschirmpixeln nach rechts und unten für Zoom 3 bzw. 5–6. `labelZoom` setzt die früheste Zoomstufe für den Ortsnamen. Die Romanliste bleibt unabhängig vom Zoom.

Die Route `maddraxiversum.journeys` prüft den Kartenzugang vor jedem Abruf. Bei aktivem Nebel liefert sie nur sichtbare Schauplätze und schneidet die Wege an den Grenzen der freigegebenen Flächen. Angeschnittene Abschnitte enthalten keine Etappentexte. Gemeinsame Grenzen benachbarter Nebelpolygone brauchen identische Stützpunkte, damit keine künstlichen Lücken entstehen. Der serverseitige Cache berücksichtigt den Inhalt des Katalogs und sämtlicher Nebelpolygone. Bei Änderungen der Filterlogik die Schlüsselversion in `MaddraxiversumController::journeys` erhöhen.

Die Transportpiktogramme stammen von Tabler Icons, die Bedienelemente verwenden Heroicons. Der MIT-Lizenztext liegt bei den [Kartensymbolen](../public/images/maddraxiversum/LICENSE.txt).
