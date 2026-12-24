# Landán und die Lagune der Tamms Ende 2556

## Die Stadt erkunden

Mit der Freischaltung von Britana lässt sich die [Weltkarte bei Landán](/maddraxiversum?lat=51.505&lng=-0.124&zoom=12) über Z12 hinaus vergrößern. Im Ortsblatt der Ruinenstadt öffnet **Landán erkunden** den Kratersee. Die Zoomstufe richtet sich nach dem Platz für Tempelinsel und Brückentürme. Im Ortsblatt **Bunker London** führt **Bunkertor erkunden** direkt zu 29 auf Z17. „Zur Weltkarte“ kehrt zur vorherigen Weltansicht zurück.

| Bereich | Was es zu entdecken gibt |
| --- | --- |
| [Stadt](/maddraxiversum?lat=51.5073&lng=-0.126&zoom=13) | Die Tamms zwischen den Wäldern im Westen und der Tower Bridge |
| [Kratersee](/maddraxiversum?lat=51.5094&lng=-0.0808&zoom=15) | Tempel des Orguudoo, südlicher Durchbruch und zwei Türme ohne Mittelstück |
| [Westminster](/maddraxiversum?lat=51.499749&lng=-0.12538&zoom=17) | Schiefer Uhrturm, Titanglas und Zugang zur Community London |
| [Westen](/maddraxiversum?lat=51.494&lng=-0.165&zoom=14) | Hyde Park, Royal Albert Hall und das unfertige Schiff in Tschelsi |
| [Museum](/maddraxiversum?lat=51.5194&lng=-0.127&zoom=16) | Haus des Todes und Halle des Rattenkönigs in Bloomsbury |
| [Themse](/maddraxiversum?lat=51.502&lng=-0.107&zoom=15) | Straßenkanäle, Brückenreste und der Eluu über dem Südufer |

**Alle 45 Orte** öffnet das Verzeichnis. „Mehrere Standorte“ führt zu 21 Einzelzielen unter den Nummern 02, 03, 12, 18, 21, 25 und 45. Eine andere Brücke wechselt den Text im Ortsblatt. Auf der Karte bleiben die Nummern auch bei abgeschalteten Ortsnamen sichtbar. Bei Platzmangel haben ausgewählte Ziele Vorrang. Über das Verzeichnis sind alle 59 Standorte erreichbar.

**Bunkerschnitt öffnen** beginnt am Tor 29 bei A oder an der Brücke 31 bei D. B zeigt die Vorhalle, C den Geheimgang. Die Kanalisation, die Bahnhöfe und der Towerbridge-Tunnel haben eigene Ortsblätter. **Umland** öffnet die Nummern 38–45 von Ealing und Northolt bis zur Themsemündung. Beide Darstellungen sind schematisch. Escape schließt das Bild und erhält Ort und Ausschnitt. Bei einer Rückmeldung hilft die Angabe der Nummer oder des Buchstabens zusätzlich zur Position auf der Karte.

## Quellen und Darstellung

Grundlage sind das Grafikerbriefing vom 23. Dezember 2026 und der [Figma-Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=762-1173). Die zwölf KI-gestützten Illustrationen zeigen eine mögliche Entwicklung nach dem Blackout. Die acht Vorlagen aus Figma sind um die Flusslandschaft am Kartenrand und Nahansichten von Tempel, Bunkertor und Tower Bridge ergänzt. Die Karte ist nach heutigem Norden ausgerichtet. Der rote Pfeil zeigt nach Nordwesten zum neuen Nordpol bei Edmonton (MX 31).

MX 17 beschreibt Krater und Tempel. Am Tower folgt die Zeichnung der Hauptserie, HC 8 beschreibt dort einen Krater. Die Säulenfront des British Museum verbindet die Schilderungen aus MX 17 und 450. MX 250, 251 und 283 beschreiben das Regierungsviertel und seine Zerstörung. Der Zustand 2556 ist teilweise ergänzt. Die Überflutung ist für 2547 belegt (MX 425). Die Wasserlinie bei einem angenommenen Meeresspiegelanstieg von acht Metern, die Öffnung am Kraterwall und die überhöhten Gebäude sind zeichnerische Annäherungen. Die frühere Nutzung durch Lords, Technos und Nosfera steht in den Ortsblättern.

## Kartenbau

Der [Katalog](../tools/maps/landan.json) enthält die 45 Nummern mit Teilstandorten und die vier Punkte im Schnitt. Die Stadt verwendet Abstände in Z15-Pixeln vom Standort der Bank of England (51,5142° N, 0,08843° W). Das erzeugte Feld `points` enthält Länge und Breite. Nur Umland und Schnitt verwenden Bildprozente. Ihre Positionen fließen weder in die Kartenkamera noch in Rückmeldelinks ein.

Für den Build werden Python, NumPy und Pillow mit WebP-Unterstützung benötigt. Die [Quellbilder](../resources/maps/maddraxiversum/landan/art) liegen getrennt von den XYZ-Blöcken. Die folgenden Befehle laufen vom Projektverzeichnis aus.

```sh
python tools/maps/build_landan_lagoon.py
python tools/maps/build_landan.py
```

Der erste Schritt wird nur für die erneute Erzeugung der Lagune gebraucht. Er lädt die sechs ursprünglichen Britana-Blöcke für Z7–12 mit Git aus dem lokalen Stand `b961d7b910192549a9332e014b41450173cc2f0d`. Eine gemeinsame Ufermaske und ein fester Startwert legen die Inseln fest. Der Alphakanal jedes Blocks wird geprüft. In einem flachen Checkout genügt für den zweiten Schritt der ausgelieferte Stand von Britana.

Der zweite Schritt setzt 192 deckende Kacheln zur Übersicht zusammen und erzeugt die Detailstufen bis Z18. Fehlt ein Nahblatt, bleibt der gröbere Untergrund sichtbar. Das Manifest enthält die Prüfsumme der Britana-Maske. Beide Skripte unterstützen `--output` für einen Vergleichslauf. Das erste erwartet ein Kartenverzeichnis, das zweite das Ausgabeverzeichnis für Landán. Die Detaildaten werden über die geschützten Atlasrouten ausgeliefert. Die [Ländergrenze](plans/maddraxiversum-britana-2556.md) und die [Reiseanker](maddraxiversum-reiserouten.md#mx-17-in-landán) bleiben erhalten.
