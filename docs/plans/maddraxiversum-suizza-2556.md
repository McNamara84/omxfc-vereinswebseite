# Suizza im Jahr 2556

[Grundkarte in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=82-2) · [Suizza und Ittalya mit Kartennebel](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=82-73)

## Detailkarte von Z7 bis Z12

Der [Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-206) zeigt [die sechs Zoomstufen am Zürichsee](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-217), [das Kleine Meer](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-227), [das Eisgebirge](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-237) und [die Gewässer im Norden](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-247). Im Projekt decken alle sechs Stufen die gesamte [Suizza-Maske](../../resources/maps/maddraxiversum/suizza.json) ab. Am Kleinen Meer, am Großen Fluss und am Bodensee reicht das Relief über die Grenze, damit der Übergang zur Weltkarte die Ufer nicht zerschneidet. Die Freigabe durch den Kartennebel bleibt unverändert.

| Zoom | XYZ-Kacheln mit Bildinhalt | WebP-Dateien | Zürichsee im XYZ-Raster |
| --- | ---: | ---: | --- |
| 7 | 5 | 1 | 7/67/44 |
| 8 | 12 | 1 | 8/134/89 |
| 9 | 34 | 4 | 9/268/179 |
| 10 | 96 | 11 | 10/536/358 |
| 11 | 323 | 28 | 11/1072/717 |
| 12 | 1.169 | 90 | 12/2145/1435 |
| Gesamt | 1.639 | 135 | |

Die Geländeformen stammen aus den [Mapzen Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) mit den dort ausgewiesenen [Höhenquellen](https://github.com/tilezen/joerd/blob/master/docs/attribution.md). Seen und Flüsse folgen [OpenFreeMap](https://openfreemap.org/), [© OpenMapTiles](https://openmaptiles.org/) und [© OpenStreetMap-Mitwirkenden](https://www.openstreetmap.org/copyright). Der Anstieg des Meeresspiegels um acht Meter gilt für die Ozeane. Für Suizzas Binnenseen gibt es keinen pauschalen Zuschlag.

### Auslieferung, Beschriftungen und Prüfung

Der Browser prüft den [Belegungsplan für Suizza](../../resources/maps/maddraxiversum/suizza/coverage.json) und den [Belegungsplan für Ittalya](../../resources/maps/maddraxiversum/ittalya/coverage.json). Pro Zoomstufe und Zeile stehen die Spalten als inklusive Intervalle im Plan. Bei Überschneidungen genügt eine Anfrage. Die Weltkarte bis Z6 bleibt unter den transparenten Rändern sichtbar.

Je 4 × 4 Kacheln liegen in einer privaten WebP-Datei unter `resources/maps/maddraxiversum/suizza/{z}/{floor(x/4)}/{floor(y/4)}.webp`. Der Server schneidet je Gebiet 256 × 256 Pixel bei `(x % 4, y % 4) × 256` aus. Am Alpenkamm liegt Ittalya mit seinem weichen Rand über Suizza. Erst danach wendet der Server auf der Ebene `ittalya` den Nebel an. Die ungefilterte Ebene `welt` bleibt Admins mit Kartenzugang vorbehalten.

Der Schalter **Beschriftungen** steuert die geografischen Namen im [Katalog](../../resources/maps/maddraxiversum/labels.json). Auf den Detailstufen erscheint Suizza bis Z10. Kleines Meer und Bodensee beginnen bei Z7, Zürichsee bei Z8 und Großer Fluss bei Z9. Diese vier Gewässer bleiben bis Z12 beschriftbar. Das Eisgebirge folgt auf Z9 und Z10 dem Kamm im Suizza-Entwurf. Platz, Nebel und Kollisionen bestimmen, welche Namen tatsächlich sichtbar sind. Städte, Reiserouten und Gebäude sind kein Bestandteil der Bilddateien.

Die [neun Referenzkacheln am Zürichsee](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=314-257) liegen auf Z12 in den Spalten 2144 bis 2146 und den Zeilen 1434 bis 1436. Die WebP-Kompression verändert einzelne Farbwerte leicht. Die Kachel `12/2138/1455` zeigt den Übergang nach Ittalya. Bei Änderungen an der Abdeckung die WebP-Dateien und den Belegungsplan zusammen aktualisieren und die Frontend-Assets neu bauen.

## Grundkarte von Z4 bis Z6

Suizza liegt auf jeder der drei Zoomstufen vollständig in einer Kachel, die auch einen Teil Ittalyas zeigt. Die Entwürfe haben jeweils 256 × 256 Pixel. Städte, Gebäude, Namen, Reiserouten und Kartennebel bleiben eigene Ebenen.

| Zoom | Einzelkachel in Figma (Zoom/Spalte/Zeile) | Darstellung |
| --- | --- | --- |
| 4 | [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=82-41) | Alpenbogen und Übergang ins grüne Vorland |
| 5 | [5/16/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=82-46) | Bergketten, Täler und größere Seen |
| 6 | [6/33/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=82-51) | Verschneite Grate, bewaldetes Mittelland, Seen und Flussläufe |

## Welche Angaben stammen aus dem Maddraxikon?

Für 2556 gilt der jeweils letzte belegte Landschaftszustand. Die Quellen beschreiben einzelne Orte und Ereignisse aus unterschiedlichen Jahren.

| Gebiet | Befund und Umsetzung |
| --- | --- |
| [Suizza](https://de.maddraxikon.com/index.php?title=Suizza) und [Eisgebirge](https://de.maddraxikon.com/index.php?title=Eisgebirge) | Die Alpen sind nach dem Einschlag höher und steiler. Helle Grate und stärkere Schatten betonen das schneebedeckte Gebirge. Für die landwirtschaftlich genutzten Tieflagen und den Dschungel nördlich der Alpen gehen hellere und dunklere Grüntöne ineinander über. Genaue Schnee- und Waldgrenzen sind offen. |
| [Zürichsee](https://de.maddraxikon.com/index.php?title=Z%C3%BCrichsee) und [Großer Fluss](https://de.maddraxikon.com/index.php?title=Gro%C3%9Fer_Fluss) | Die dicht bewaldeten Ufer des Zürichsees sind dunkelgrün. Die Limmat fließt vom See zur Aare. Der Große Fluss entspricht dem Rhein. Schmale Gewässer sind für die Lesbarkeit vereinfacht. |
| [Kleines Meer](https://de.maddraxikon.com/index.php?title=Kleines_Meer), [Versoix](https://de.maddraxikon.com/index.php?title=Versoix) und [Barrage de Verbois](https://de.maddraxikon.com/index.php?title=Barrage_de_Verbois) | Der Genfer See liegt in Suizza und Fraace. 2547 wurde Versoix wegen des steigenden Wassers höher verlegt. Für 2556 fehlt eine vermessene Uferlinie. Der Entwurf behält die bekannte Seeform und den Lauf der Rhône bei. |
| Moor bei Züri und [Poorta](https://de.maddraxikon.com/index.php?title=Poorta) | Die genaue Lage des Moores fehlt. Die bis Poorta reichende Todeszone am CERN ist für 2546 beschrieben. Ihre Ausdehnung 2556 ist unklar. Beide Flächen bleiben ohne Markierung. |

## Wie schließen Karte und Nebel an?

Das Relief folgt [NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model). [Seen](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-lakes/), [Flüsse](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) und der [heutige Schweizer Umriss](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-0-countries/) stammen von Natural Earth. Die Kacheln verwenden wie Ittalya Web Mercator und XYZ. Zoom 5 und 4 sind aus der jeweils feineren Stufe abgeleitet. Die Randpixel bleiben erhalten.

Der Schweizer Umriss dient als Näherung für den Kartennebel. Er schließt im Süden an Ittalya, im Norden an [Doyzland](maddraxiversum-doyzland-2556.md) und im Westen an [Fraace](maddraxiversum-fraace-2556.md) an. Seit der Freischaltung von Doyzland ist auch [Constanz](https://de.maddraxikon.com/index.php?title=Constanz) sichtbar. Die gleichen Umrisse filtern die Marker aus dem Maddraxikon. Nur Admins mit Kartenzugang können den Nebel abschalten.
