# Ittalya im Jahr 2556

[Z4 bis Z6 in Figma vergleichen](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=70-3) · [Einzelkacheln und Vorschau mit Kartennebel](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-2) · [Detailkarte von Z7 bis Z12](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=304-206)

Die in Figma geprüften Kacheln zeigen die physische Grundkarte. Namen, Städte, Bauwerke, Reiserouten und der schwarze Kartennebel gehören auf eigene Ebenen. Die bestehenden Zoomstufen 0 bis 3 bleiben erhalten.

## Detailkarte von Z7 bis Z12

Der [freigegebene Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=304-206) zeigt eine Übersicht, die [Zoomfolge am Vesuv](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=305-224) und ausgewählte Landschaften. Im Projekt decken alle sechs Stufen die gesamte [Ittalya-Maske](../../resources/maps/maddraxiversum/ittalya.json) ab, einschließlich Saadina, Zilija, Pantelleria und der Pelagischen Inseln.

| Zoom | XYZ-Kacheln mit Bildinhalt | WebP-Dateien | Vesuv im XYZ-Raster |
| --- | ---: | ---: | --- |
| 7 | 27 | 4 | 7/69/48 |
| 8 | 75 | 9 | 8/138/96 |
| 9 | 215 | 26 | 9/276/192 |
| 10 | 712 | 70 | 10/553/384 |
| 11 | 2.559 | 205 | 11/1106/769 |
| 12 | 9.648 | 694 | 12/2212/1538 |
| Gesamt | 13.236 | 1.008 | |

### Was das Gelände zeigt

- Die [Höhenkacheln von Mapzen](https://registry.opendata.aws/terrain-tiles/) liefern die Geländestruktur. Für die Küste zählen mit dem Meer verbundene Flächen bis acht Meter über dem heutigen Meeresspiegel. Die vereinbarten Landpunkte bleiben erhalten. Seen und Flussläufe beruhen auf [OpenFreeMap](https://openfreemap.org/), [© OpenMapTiles](https://openmaptiles.org/), [© OpenStreetMap-Mitwirkenden](https://www.openstreetmap.org/copyright) und [Natural Earth](https://www.naturalearthdata.com/downloads/10m-physical-vectors/). Die Grundkarte enthält keine heutigen Straßen oder Gebäude.
- Im [Eisgebirge](https://de.maddraxikon.com/index.php?title=Eisgebirge&oldid=124464) betont die Schattierung die steilen Flanken. Auch im Sommer tragen die Gipfel Schnee. Der [Gaadasee](https://de.maddraxikon.com/index.php?title=Gaadasee&oldid=124518) folgt dem Gardasee. Dunklere Uferstreifen am [Großen Strom](https://de.maddraxikon.com/index.php?title=Gro%C3%9Fer_Strom&oldid=124519) stehen für Flusswälder. Ihre genauen Grenzen sind unbekannt.
- Bei [Rooma](https://de.maddraxikon.com/index.php?title=Rooma&oldid=124414) reicht das [Tauschgebiet von 50 km Durchmesser](https://de.maddraxikon.com/index.php?title=Rom_%28Cesaren-Welt%29&oldid=123641) bis ins Meer. Ocker markiert die kahle Fläche an Land. Die Risse auf Z12 sind eine Textur. Der letzte Befund nennt keinen Dornenwall.
- Die Kuppe des [Vesuvs](https://de.maddraxikon.com/index.php?title=Vesuv&oldid=124502) explodierte 2544. Die Karte nähert die Vertiefung am Gipfel an. Ein genauer Lavaverlauf ist nicht überliefert.
- Die hellere Landschaft [Saadinas](https://de.maddraxikon.com/index.php?title=Saadina&oldid=124520) erinnert an die Rodungen zur Erzverarbeitung. Auf [Zilija](https://de.maddraxikon.com/index.php?title=Zilija&oldid=124521) wechseln sich karge Hänge und olivgrüne Flächen ab. Der Verlauf der Aufforstungen und die Standorte einzelner Olivenhaine bleiben offen.

### Auslieferung und Ebenen

Die bestehende Weltkarte bleibt bis Z6 unverändert und bildet beim weiteren Zoomen den Hintergrund. Der [Belegungsplan](../../resources/maps/maddraxiversum/ittalya/coverage.json) enthält für jede Zoomstufe und Zeile die belegten Spalten als Paare aus erster und letzter Spalte, jeweils einschließlich. Mehrere Paare lassen beispielsweise das Meer zwischen Saadina und dem Festland frei. Der Browser fordert für diese Lücken keine Detailkacheln an. Ein schmaler transparenter Rand verbindet die Detailkarte mit dem Hintergrund.

Je 4 × 4 Kacheln liegen in einer 1.024 × 1.024 Pixel großen WebP-Datei unter `resources/maps/maddraxiversum/ittalya/{z}/{floor(x/4)}/{floor(y/4)}.webp`. Der Server prüft den Kartenzugriff, schneidet bei `(x % 4, y % 4) × 256` die angeforderten 256 × 256 Pixel aus und liefert ein PNG. Auf der Ebene `ittalya` wendet er den Nebel in der angeforderten Zoomstufe an. Die Ebene `welt` bleibt Admins mit Kartenzugriff vorbehalten. Die Dateien gehören deshalb außerhalb des öffentlichen Webverzeichnisses. Die PHP-Laufzeit benötigt GD mit WebP-Unterstützung.

Wo sich die [Detailkarte von Suizza](maddraxiversum-suizza-2556.md) und Ittalya überlappen, liegt der transparente Rand Ittalyas über Suizza. Der Server wendet den Nebel auf das zusammengesetzte Bild an.

Der Schalter **Beschriftungen** gilt auch für die Detailkarte. Der [Katalog](../../resources/maps/maddraxiversum/labels.json) zeigt Midmeer und Aadrya bis Z8, Saadina, Zilija und Toscaana bis Z9 sowie das Eisgebirge bis Z10. Der Name Ittalya wechselt auf Z9 und Z10 an den Übergang zu Suizza. Vesuv, Gaadasee und Großer Strom bleiben bis Z12 beschriftbar. Die Nebel- und Kollisionsregeln gelten weiterhin. Die Maßstabsleiste zeigt ab Z7 Entfernungen in Kartenmitte. Städte und Reiserouten behalten ihre eigenen Schalter.

Zur Sichtprüfung dient die [Kachelprobe am Vesuv](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=305-264) mit den Spalten 2211 bis 2213 und Zeilen 1537 bis 1539 auf Z12. Die WebP-Kompression kann einzelne Farbwerte geringfügig verändern. Nach Änderungen an der Abdeckung müssen Bilddateien und Belegungsplan gemeinsam aktualisiert und die Frontend-Assets neu gebaut werden.

## Welche Kacheln gehören auf Z4 bis Z6 zu Ittalya?

Die Auswahl folgt der bereits verwendeten Ittalya-Maske. Die Koordinaten nennen in dieser Reihenfolge Zoomstufe, Spalte und Zeile. Der Ursprung liegt im Nordwesten.

| Zoom | Weltweit | In der Maske | Kacheln mit einem sichtbaren Teil Ittalyas |
| --- | ---: | ---: | --- |
| 4 | 256 | 2 | [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-14) · [4/8/6](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-16) |
| 5 | 1.024 | 4 | [5/16/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-20) · [5/16/12](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-22) · [5/17/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-24) · [5/17/12](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-26) |
| 6 | 4.096 | 9 | [6/33/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-30) · [6/33/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-32) · [6/33/24](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-34) · [6/34/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-39) · [6/34/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-41) · [6/34/24](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-43) · [6/34/25](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-45) · [6/35/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-50) · [6/35/24](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=72-52) |

Auf Zoom 6 ergänzen 6/33/25, 6/35/22 und 6/35/25 den rechteckigen Vergleichsausschnitt. Auf dem Blatt mit den Einzelkacheln erscheinen sie blass. Im weltweiten Kachelsatz haben sie die normalen Kartenfarben.

## Quellenstand der Grundkarte auf Z4 bis Z6

Die Links führen zu den geprüften Artikelversionen. Für den Stand [2556](https://de.maddraxikon.com/index.php?title=2556&oldid=124177) gilt jeweils die letzte belegte Veränderung. Eine lückenlose Vermessung dieses Jahres gibt es im ausgewerteten Material nicht.

| Gebiet | Befund | Kartografische Umsetzung |
| --- | --- | --- |
| [Eisgebirge](https://de.maddraxikon.com/index.php?title=Eisgebirge&oldid=120756) | Die Alpen sind nach dem Einschlag höher und steiler. | Kräftigere Schattierung der Hochlagen. Die Darstellung legt keine zusätzliche Gipfelhöhe oder neue Gletschergrenze fest. |
| [Po-Ebene](https://de.maddraxikon.com/index.php?title=Po-Ebene&oldid=117986), [Großer Strom](https://de.maddraxikon.com/index.php?title=Gro%C3%9Fer_Strom&oldid=117985), [Gaadasee](https://de.maddraxikon.com/index.php?title=Gaadasee&oldid=103257) | Der frühere Po durchzieht den Norden. Für 2516 sind dort ausgedehnte Wälder belegt. | Die Ebene erhält einen grünen Grundton. Der Fluss folgt dem geografischen Lauf bis zur modellierten Küste der [Aadrya](https://de.maddraxikon.com/index.php?title=Aadrya&oldid=79120). Die Gewässer sind für die Lesbarkeit vereinfacht. Exakte Waldgrenzen für 2556 bleiben offen. |
| [Toscaana](https://de.maddraxikon.com/index.php?title=Toscaana&oldid=113641) und Latiuum | [Ittalya](https://de.maddraxikon.com/index.php?title=Ittalya&oldid=124131) beschreibt die Umgebung Roomas als hügelig mit grünen und braunen Tönen. | Die Farbgebung folgt dem Gelände. Politische Grenzen zwischen den Herrschaftsgebieten sind nicht überliefert. |
| [Rooma](https://de.maddraxikon.com/index.php?title=Rooma&oldid=115027) | 2549 wurde die Region ausgetauscht. [Rom (Cesaren-Welt)](https://de.maddraxikon.com/index.php?title=Rom_%28Cesaren-Welt%29&oldid=123641) nennt 50 km Durchmesser und einen Anteil im Meer. In [Der Giftplanet](https://de.maddraxikon.com/index.php?title=Der_Giftplanet&oldid=118208) finden die Pofskis dort später kahlen, ebenen Boden. | Die helle Fläche an Land orientiert sich am Durchmesser des Tauschgebiets. Rund 28 Pixel auf Zoom 6 entsprechen bei Rooma 50 km. Mittelpunkt und Rand sind angenähert. Der temporäre Pflanzenwall und die Strudel sind für 2556 nicht nachgewiesen. |
| Vesuv und [Cassaréa](https://de.maddraxikon.com/index.php?title=Cassar%C3%A9a&oldid=118614) | Der Ausbruch von 2544 zerstörte das Dorf. | Der Vulkankegel ist hervorgehoben. Der genaue Weg der Lava ist nicht kartiert. Die Erwähnung eines Aschenlands um 2490 in [Ittalya](https://de.maddraxikon.com/index.php?title=Ittalya&oldid=124131) erlaubt keine verlässliche Grenze für 2556. |
| [Saadina](https://de.maddraxikon.com/index.php?title=Saadina&oldid=113638) und [Zilija](https://de.maddraxikon.com/index.php?title=Zilija&oldid=73965) | Auf Saadina wurde für die Erzverarbeitung gerodet. Später begannen Bemühungen zur Aufforstung. Über die Landschaft Zilijas ist wenig überliefert. | Saadina ist heller und weniger grün dargestellt. Zilija behält das geografische Relief. Standorte von Aufforstungen, Minen oder Siedlungen sind nicht eingezeichnet. |
| Küsten | [Piisa](https://de.maddraxikon.com/index.php?title=Piisa&oldid=124144) ist beim Überflug vor Mai 2550 erkennbar. [Livorno](https://de.maddraxikon.com/index.php?title=Livorno&oldid=116841), [Triest](https://de.maddraxikon.com/index.php?title=Triest&oldid=119201), [Caglaari](https://de.maddraxikon.com/index.php?title=Caglaari&oldid=113643) und [Paleemo](https://de.maddraxikon.com/index.php?title=Paleemo&oldid=107403) sind als Hafenorte belegt. [Rymaris](https://de.maddraxikon.com/index.php?title=Rymaris&oldid=123994) liegt unter Wasser. | Die zuvor abgestimmten Küstenkorrekturen bleiben im Modell berücksichtigt. Der erhaltene Lagunenpunkt bei [Venedig (Stadt)](https://de.maddraxikon.com/index.php?title=Venedig_%28Stadt%29&oldid=119428) ist eine frühere Kartenentscheidung. Die historischen Angaben belegen keine bewohnte Stadt im Jahr 2556. |

## Geografische Grundlage und Grenzen

* Der Kachelsatz verwendet Web Mercator (EPSG:3857) und 256 × 256 Pixel je PNG. Zoom 6 bildet die Grundlage für Zoom 5 und 4. Je vier Pixel der nächsthöheren Stufe ergeben einen Pixel der Übersicht.
* Das [NOAA-Höhenmodell ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model) liefert die Höhen und Meerestiefen. Weltweit verfeinert das Raster mit 60 Bogensekunden die Schattierung der bisherigen Weltkarte. Ihre Verteilung von Land, Eis und Wasser sowie die fiktionalen Regionen bleiben maßgeblich. Eine gleich tiefe Recherche wie für Ittalya steht für die übrigen Regionen aus.
* Für Ittalya und das angrenzende Meer dient das 15-Bogensekunden-Raster als Grundlage. Als Meer gelten Flächen bis einschließlich acht Meter, die mit dem Mittelmeer verbunden sind. Schmale Küstenabschnitte sind für die zuvor vereinbarten Landpunkte lokal angepasst. Die Küste von 2556 ist eine Modellrechnung.
* Die Gewässerformen beruhen auf [Natural Earth, Seen](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-lakes/) und [Natural Earth, Flüsse](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) sowie dem Höhenmodell. Schattierung und Farben dienen der Lesbarkeit. Sie treffen keine zusätzlichen Aussagen über die Handlung.

## Prüfung der Küstenpunkte

Für 26 Referenzkoordinaten wurde der Landanteil im zugehörigen Bildpunkt geprüft. Grundlage ist das dreifach feiner gerasterte Gelände vor der Farbgebung. Die Prozentangaben beschreiben die Mischung aus Land und Wasser im Kartenbild. Sie sagen nichts über die überflutete Fläche einer Stadt aus.

| Referenzpunkt | Zoom 4 | Zoom 5 | Zoom 6 |
| --- | ---: | ---: | ---: |
| Caglaari | 31 % | 100 % | 100 % |
| Ferrara | 29 % | 97 % | 100 % |
| Livorno | 71 % | 53 % | 100 % |
| Paleemo | 58 % | 44 % | 100 % |
| Piisa | 72 % | 100 % | 100 % |
| Triest | 63 % | 100 % | 100 % |
| Venedig | 18 % | 53 % | 100 % |
| Rymaris | 0 % | 0 % | 0 % |

Auf Zoom 6 liegen alle 25 geprüften Landpunkte vollständig an Land. Dazu zählen auch die historischen Koordinaten von Rooma und Cassaréa. Ob ein Ort 2556 bewohnt ist, muss für die spätere Auswahl der Stadtmarker separat beurteilt werden.

Die Karte unter `/maddraxiversum` verwendet für die Zoomstufen 0 bis 6 insgesamt 5.461 Kacheln. `/maddraxikon` leitet dorthin weiter. Die 5.376 Kacheln für die Stufen 4 bis 6 liegen wie die bisherigen unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png`. Der Kartennebel lässt auf allen Stufen Ittalya, [Suizza](maddraxiversum-suizza-2556.md), [Doyzland](maddraxiversum-doyzland-2556.md), [Fraace mit Korsika](maddraxiversum-fraace-2556.md), [Beljeq](maddraxiversum-beljeq-2556.md), [Britana mit Waals und Guunsay](maddraxiversum-britana-2556.md), den [Ärmelkanal](maddraxiversum-aermelkanal-2556.md), [Ostsee, Danmaak und Sveedi](maddraxiversum-ostsee-2556.md), die [Nordsee](maddraxiversum-nordsee-2556.md) sowie den [Atlantik mit Karibik und Golf von Mexiko](maddraxiversum-atlantik-2556.md) frei. Nur Admins mit Kartenzugriff können den Kartennebel ausschalten.
