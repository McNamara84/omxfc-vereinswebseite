# Die Dreizehn Inseln Ende 2556

Mit der [Freischaltung von Sveedi](maddraxiversum-laender.md) für 25 Baxx öffnet der Marker [Kalskroona](/maddraxiversum?lat=56.161111&lng=15.5875&zoom=12) die Inselübersicht. Auch der Schriftzug „Dreizehn Inseln“ führt dorthin. Beim Zoomen über Z12 bleibt der gewählte Kartenausschnitt erhalten. **Zur Weltkarte** bringt dich zum Ausgangspunkt zurück.

## Orientierung

| Bereich | Was sich erkunden lässt |
| --- | --- |
| Inseln | Die Übersicht zeigt alle dreizehn Inseln, die Küste Sveedis und den zusätzlichen Felsen Lou’fer-Rin’go im Südwesten. Eine Nummer öffnet den gewählten Ort in der Karte. |
| [Königinneninsel](/maddraxiversum?lat=55.9622503&lng=15.4368531&zoom=14) | Vom [Waateruu](/maddraxiversum?lat=55.9729678&lng=15.4049364&zoom=16) und dem Gletscher führt der Weg zum Westufer. |
| [Königsfestung](/maddraxiversum?lat=55.8764031&lng=15.5415399&zoom=16) | „Geheime Wege“ zeigt den Gang zur Nordbucht mit schematischen Ausgängen etwa alle zwei Kilometer. Der gepunktete Zweig zur südlichen Bucht ist eine Annahme. Der Schnitt zeigt drei mögliche Einstiege ins Labyrinth. |
| [Hauptsiedlung](/maddraxiversum?lat=55.8427278&lng=15.4777065&zoom=16) | Am Weststrand liegen Hafen, Dorfweiher und die Hütten hinter der Palisade. „Dorf am Palast“ bleibt als Suchname erhalten. |
| [Speerspitzen-Insel](/maddraxiversum?lat=55.8412941&lng=15.957734&zoom=16) | 21a–d führen zu den vier Siedlungen. |
| [Lou’fer-Rin’go](/maddraxiversum?lat=55.7508682&lng=15.1381126&zoom=16) | Die frühere Eluu-Insel gehört zur selben Freischaltung wie Sveedi. |
| Kalter Sund | Die Umlandtafel öffnet eine zweite Zeichnung der Männerinsel mit Gudhjem, Hammarshuus und Rønne. Beim Schließen bleibt der Kartenausschnitt erhalten. |

Das Verzeichnis umfasst bis zu 57 Nummern und 19 Untereinträge. Mit Sveedi sind 55 Nummern verfügbar. Doyzland ergänzt die doyze Küste (56). Kobenhachen (54) erscheint ausschließlich in der freigegebenen Weltansicht ohne Nebel. Der Server wählt die passende Illustration aus und liefert nur die erlaubten Einträge und Bildpositionen. Für Rückmeldungen gilt der geografische Kartenausschnitt.

## Quellen und Bildmaterial

Die Lage folgt den beiden Skizzen im Briefing vom 23. Dezember 2026. Als Bezugspunkt dient Kalskroona. Die Umrisse und Distanzen sind angenähert. Für Ende 2556 nehmen wir unter anderem Owaanas Herrschaft, den Erhalt der Festung und des Gletschers sowie eine erneuerte Hängebrücke an. Die Ortsblätter nennen die Romanstellen und kennzeichnen ergänzte Lagen. Die [KI-gestützten Bildvorlagen in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=788-206) und die [Bedienung im Prototyp](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=789-227) bilden die Grundlage der Illustrationen.

Für die näheren Zoomstufen ergänzen zwei Bildtafeln die Figma-Vorlagen. [siedlungen.webp](../resources/maps/maddraxiversum/inseln/art/siedlungen.webp) enthält die vier Orte 21a–d. [gebirge-kueste.webp](../resources/maps/maddraxiversum/inseln/art/gebirge-kueste.webp) zeigt Waateruu, Waarli, Kalskroona und das verlassene Nest. Die Zeichnungen interpretieren Gebäude und Landschaft. Die [Bildbeschreibungen](../tools/maps/inseln-bildvorlagen.md) dokumentieren die Erzeugung.

## Karte neu erzeugen

Die [Quelldaten](../tools/maps/inseln.json) enthalten die Umrisse, Bezugspunkte, Beschreibungen und Gänge. [inseln_grid.py](../tools/maps/inseln_grid.py) überträgt die Skizze in die Web-Mercator-Projektion. Die Bildvorlagen liegen unter `resources/maps/maddraxiversum/inseln/art`. Die Erzeugung benötigt Python ab 3.10, NumPy, Pillow mit WebP-Unterstützung und Git mit dem Ausgangsstand `9a910edd50d695d494d7c4ca8bcc4ee415f36b00`.

```sh
python tools/maps/build_inseln_coast.py
python tools/maps/build_inseln.py
```

Der erste Aufruf ersetzt die früheren Inseln in den Welt- und Sveedi-Kacheln und aktualisiert die beiden Nebelmasken. Er liest die betroffenen Dateien aus dem angegebenen Ausgangsstand. Bei späteren Änderungen in denselben Blöcken zuerst in ein separates Verzeichnis mit `--output` schreiben und die Ergebnisse abgleichen. Der zweite Aufruf erzeugt den Ortskatalog, Übersicht, Panorama, Grenzen, Prüfsummen und WebP-Blöcke für die Detailkarte. Bei unveränderten Küsten genügt der zweite Aufruf.

Z13 deckt das gesamte Gebiet ab. Z14 und Z15 verfeinern die Landschaft. Die sechs Nahbereiche erlauben Z16 bis Z18. Wo die feinere Zeichnung endet, bleibt die jeweils gröbere sichtbar. Das Meer im Bildpuffer außerhalb der Kameragrenzen ist kein auswählbares Ziel.
