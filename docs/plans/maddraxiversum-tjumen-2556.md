# Oblast Tjumen im Maddraxiversum

**20 Baxx** schalten zusammen den Süden der Oblast, den Autonomen Kreis der Chanten und Mansen (Jugra) und den Autonomen Kreis der Jamal-Nenzen frei. Voraussetzung ist der [Grundzugang](../maddraxiversum-laender.md). Er enthält bereits die Wasserflächen der Ob-Bucht und des Nordmeers. Die Binnengrenzen dienen der Orientierung. Als Kaufgrenze für `tjumen` gilt die [gemeinsame Außenkontur](../../resources/maps/maddraxiversum/fog/tjumen.json) der historischen Gebiete RU-TYU, RU-KHM und RU-YAN nach Natural Earth 1:10 Mio. Das Maddraxikon ordnet die Region [Ruland](https://de.maddraxikon.com/index.php?title=Ruland) zu.

Die Weltkarte folgt der [Gebietskarte](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1379-9823) auf Z4. Die Hauptreihe führt bis Z12 nach Nydda. Tjumen, Jugra und Yaamal sind ebenfalls bis Z12 sichtbar. Die Quellen stehen am jeweiligen Marker. Nydda und die Myschkin-Ruine bieten dort zusätzlich ihre historischen Pläne an. Die [Ortssuche](../maddraxiversum-orte.md#ortssuche) und die [Reiserouten](../maddraxiversum-reiserouten.md) bleiben eigenständige Angebote. Für den Rundgang durch Nydda genügt der Gebietskauf.

## Die acht Ortsblätter

| Ab | Ziel | Herleitung der Position |
| --- | --- | --- |
| Z7 | [Nydda](https://de.maddraxikon.com/index.php?title=Nydda) | 66,383° N, 72,561° O laut Maddraxikon. Der bisherige Stadtpunkt bleibt erhalten. Der Plan zeigt den Stand im Mai 2519. |
| Z7 | Tjumen und Chanty-Mansijsk | Frühere Stadtlagen an Tura und Irtysch als geografische Orientierung. Für 2556 ist keine Besiedlung belegt. |
| Z8 | [Yaamal](https://de.maddraxikon.com/index.php?title=Yaamal) | MX 90 nennt den nördlichen Endpunkt der Bahn aus Kiiw und den Handel mit Erdgas und Öl. Der geschätzte Punkt bei 67,9° N und 74,9° O orientiert sich am [Bahnanschluss von Jamburg](https://lgt.ru/en/projects/public-railway-lines/railway-line-yagelnaya-yamburg). Die Zuordnung zu diesem Ort bleibt offen. |
| Z8 | Bahnquerung in der Taiga | 63,5° N, 76,5° O mit rund 200 km Spielraum nach dem [Reiseplan zu MX 85](reiserouten/4-Kratersee.md). |
| Z9 | Myschkin-Ruine | [MX 85](https://de.maddraxikon.com/index.php?title=Getrennte_Wege) beschreibt die Fahrt nach Norden. Die Entfernung von rund 15 km ist eine Schätzung. |
| Z10 | Hafen von Nydda | Möglicher Anleger am Ufer der [Ob-Bucht](https://de.maddraxikon.com/index.php?title=Ob-Bucht), gut 6 km westlich des Stadtpunkts. Dort beginnt die Reise auf der [GENOSSE TROOZKI](https://de.maddraxikon.com/index.php?title=GENOSSE_TROOZKI). |
| Z11 | Fünf Gräber vor Nydda | Geschätzter Fundort auf dem Anfahrtsweg, knapp 8 km südlich der Stadt. |

In der Figma-Vorlage kennzeichnen gestrichelte Ringe geschätzte Standorte. Ihre Größe dient der Lesbarkeit. Die Texte nennen die bekannten Anhaltspunkte. Die Quellenlinks öffnen die öffentlich lesbaren Artikel. Der [Katalog](../../resources/maps/maddraxiversum/tjumen.json) speichert die verwendete Fassung separat als `oldid`, da Direktaufrufe der Revisionsseiten eine Anmeldung verlangen können.

## Nydda und die Expedition

Der [Stadtplan](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1379-9853) verbindet Tor, Markt, Gassen, Hafenviertel, Kneipe, Hafen, Dampfer, Bahnhof und Stadtfestung. Die Detailansicht des Sitzes der Metropolitin zeigt Ecktürme, Hof, Haupthaus und Kerker. Die [ältere Festung der Familie Myschkin](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1379-9868) mit dem Labyrinth liegt außerhalb der Stadt. Die Pläne rekonstruieren die räumlichen Beziehungen aus MX 85. Grundrisse, Abstände und der Verlauf der Gänge sind illustrative Annahmen.

Die Karte trennt die Fahrt von Matt und Aruula im ARET von Blacks Abstecher mit Grigorij zur Ruine. Der Weg von der Bahnquerung über die Gräber nach Nydda und die Weiterfahrt südlich der Bucht durch Jugra zum [Tura-Pass](https://de.maddraxikon.com/index.php?title=Die_Bunkerliga) sind geschätzt. Den Zug nach Kiiw nehmen Jed und Majela. Die Angaben zum Fahrplan weichen in MX 85 und [MX 90](https://de.maddraxikon.com/index.php?title=Der_Flug_der_Todesrochen) voneinander ab. Das Prüfblatt zeigt beide Angaben.

## Gelände und Prüfung

Der Katalog enthält 60 Abschnitte mit 37 Ansichten. 34 unbeschriftete Kartenausschnitte, zwei Illustrationen und 13 SVG-Zeichnungen liegen außerhalb des öffentlichen Verzeichnisses. Die Stadtfestung verwendet einen vergrößerten Ausschnitt des Stadtplans. Die Zugangsprüfung gilt auch für direkte Bildaufrufe.

Die [Geländeblöcke](../../resources/maps/maddraxiversum/tjumen/coverage.json) lassen sich mit Mapzen-Terrarium-Kacheln im Format `{z}-{x}-{y}.png`, den Flüssen von Natural Earth und den hinterlegten Ansichten neu berechnen.

```sh
python3 tools/maps/build_kratersee.py /pfad/terrarium /pfad/ne_10m_rivers_lake_centerlines.zip --region tjumen
```

Z9 deckt das Gebiet durchgängig ab. Bis Z12 ergänzen feinere Blöcke die Schauplätze. Dazwischen vergrößert die Karte die jeweils verfügbare Elternkachel. Die [Feature-Tests](../../tests/Feature/MaddraxiversumTjumenTest.php) prüfen Preis, Berechtigungen, Bildgrößen, Verknüpfungen und Reiseroute.
