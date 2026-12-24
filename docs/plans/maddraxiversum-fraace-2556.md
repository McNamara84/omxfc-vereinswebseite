# Fraace im Jahr 2556

[Landschaft in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-15) · [15 Einzelkacheln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-84) · [Kartennebel im Vergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-209) · [Der Pflanzenwall um Parii](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=119-60)

Die Karte unter `/maddraxiversum` zeigt das ehemalige Frankreich in [Euree](https://de.maddraxikon.com/index.php?title=Euree&oldid=124163) mit den küstennahen Inseln und Korsika. Die Grundkarte enthält Relief, Vegetation und Gewässer. Städte, Gebäude, Namen, Reiserouten und Kartennebel bleiben eigene Ebenen.

## Detailkarte auf Zoom 7 bis 12

[Zoomfolge in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-206) · [Landschaftsvergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-443) · [Kachelprobe Parii](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-446)

Die Detailkarte folgt der [Freigabe für Fraace](../../resources/maps/maddraxiversum/fraace.json) einschließlich [Kosikaa](https://de.maddraxikon.com/index.php?title=Kosikaa&oldid=124406). Der [Belegungsplan](../../resources/maps/maddraxiversum/fraace/coverage.json) führt pro Zoomstufe und Zeile die belegten Spalten als inklusive Intervalle auf.

| Zoom | XYZ-Kacheln mit Bildinhalt | WebP-Dateien | Parii im XYZ-Raster |
| --- | ---: | ---: | --- |
| 7 | 29 | 4 | 7/64/44 |
| 8 | 83 | 9 | 8/129/88 |
| 9 | 267 | 26 | 9/259/176 |
| 10 | 940 | 79 | 10/518/352 |
| 11 | 3.513 | 253 | 11/1037/704 |
| 12 | 13.558 | 924 | 12/2074/1409 |
| Gesamt | 18.390 | 1.295 | |

Je 4 × 4 Kacheln teilen sich eine private WebP-Datei. Der Server schneidet daraus die angeforderten 256 × 256 Pixel aus. An den Grenzen überlagern die bisherigen Detailkarten von Beljeq, Doyzland, Suizza und Ittalya den auslaufenden Rand von Fraace. Vor der Bretagne enthalten 100 Randkacheln auf Z10 bis Z12 nur den Farbübergang zur Alanta-See. Erst nach dem Zusammensetzen wird der Kartennebel angewendet. [17 Ortszeichen und Ortsblätter](../maddraxiversum-orte.md#fraace), [Beschriftungen](maddraxiversum-beschriftungen-2556.md) und Reiserouten bleiben eigene Ebenen.

Die Grundlage bilden [Mapzen Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) mit ihren [Höhenquellen](https://github.com/tilezen/joerd/blob/master/docs/attribution.md). Gewässer, Bodenbedeckung und frühere Siedlungsflächen folgen [OpenFreeMap](https://openfreemap.org/), [OpenMapTiles](https://openmaptiles.org/) und [© OpenStreetMap-Mitwirkenden](https://www.openstreetmap.org/copyright). Die Berechnung der Überflutung um acht Meter berücksichtigt die Verbindung zum Meer über Kachelgrenzen hinweg. Kleine Landzungen bei Caalaj und Dunkerque halten die Hafenlagen an Land.

### Landschaft im Jahr 2556

Die [Austauschgebiete in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-440) zeigen, wie die Karte zeitlich unterschiedliche Belege auf 2556 überträgt. Die folgenden Flächengrenzen sind kartografische Näherungen.

- Um [Parii aus der Taratzen-Welt](https://de.maddraxikon.com/index.php?title=Parii_%28Taratzen-Welt%29&oldid=124641) verläuft der verdorrte Pflanzenwall mit 25 km Radius. Auf Z12 zeigt die Kachelprobe den Fluss und die überwucherte Ruinenfläche im Zentrum. Der Ring ist auf Z10 im Zusammenhang sichtbar.
- Bei [Niec](https://de.maddraxikon.com/index.php?title=Niec&oldid=124420) ist der Boden um [Monacco](https://de.maddraxikon.com/index.php?title=Monacco&oldid=124418) aufgehellt. Die Darstellung orientiert sich am [Austausch mit der Gift-Welt](https://de.maddraxikon.com/index.php?title=Monaco_%28Gift-Welt%29&oldid=124419) von 2550. Wie weit sich die Vegetation bis 2556 erholt hat, ist offen.
- Die Buchten der Bretagne, das bewaldete Tal der [Rhone](https://de.maddraxikon.com/index.php?title=Rhone&oldid=124536), der Kamm der [Vogesen](https://de.maddraxikon.com/index.php?title=Vogesen&oldid=124494) und die [Pyrenäen](https://de.maddraxikon.com/index.php?title=Pyren%C3%A4en&oldid=124466) unterscheiden sich durch Relief und Bewuchs. Vor [Marseii](https://de.maddraxikon.com/index.php?title=Marseii&oldid=124640) bleibt die Felsinsel Île d’If erhalten.

## Einzelkacheln auf Zoom 4 bis 6

Die Links öffnen die exportierbare Bildfläche in Figma. Jede PNG-Datei ist 256 × 256 Pixel groß. Die Beschriftung unter dem Bild gehört nicht zum Export.

| Zoom | Anzahl | XYZ in Figma |
| --- | ---: | --- |
| 4 | 2 | [4/7/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-102) · [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-107) |
| 5 | 4 | [5/15/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-117) · [5/16/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-122) · [5/15/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-128) · [5/16/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-133) |
| 6 | 9 | [6/31/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-143) · [6/32/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-148) · [6/33/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-153) · [6/31/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-159) · [6/32/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-164) · [6/33/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-169) · [6/31/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-175) · [6/32/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-180) · [6/33/23](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=111-185) |

## Landschaft und Quellen

| Gebiet | Befund und Umsetzung |
| --- | --- |
| Rhônetal | [Fraace](https://de.maddraxikon.com/index.php?title=Fraace&oldid=124251) beschreibt ein breites, dicht bewaldetes Tal zwischen Zentralmassiv und nördlichen Alpen. Dunkles Grün folgt dort dem niedrigen Gelände. Die Hangschattierung betont das steile [Eisgebirge](https://de.maddraxikon.com/index.php?title=Eisgebirge&oldid=120756). |
| Vogesen | Das Gelände westlich des [Großen Flusses](https://de.maddraxikon.com/index.php?title=Gro%C3%9Fer_Fluss&oldid=121047) galt 2463 als schwer passierbar. Der Entwurf betont die Bergrücken. Die Ruinen von [Straßburg](https://de.maddraxikon.com/index.php?title=Stra%C3%9Fburg&oldid=124253) und [Mühlhausen](https://de.maddraxikon.com/index.php?title=M%C3%BChlhausen&oldid=124254) bleiben außerhalb der Grundkarte. |
| Nord- und Westküste | Zwischen [Ärmelkanal](https://de.maddraxikon.com/index.php?title=%C3%84rmelkanal&oldid=119422) und [Alanta-See](https://de.maddraxikon.com/index.php?title=Alanta-See&oldid=124057) zeigt die Karte das Cap Haag und die gegliederte Küste. Die Grünabstufungen stehen für das in [Fraace](https://de.maddraxikon.com/index.php?title=Fraace&oldid=124251) beschriebene Nebeneinander von Wald, Wiesen und Feldern. Verlauf und Größe einzelner Felder sind unbekannt. |
| Süden | Die [Pyrenäen](https://de.maddraxikon.com/index.php?title=Pyren%C3%A4en&oldid=120760) bilden die Grenze zu Espaana. Im Gebirge liegt Andraa. Bei [Toulon](https://de.maddraxikon.com/index.php?title=Toulon&oldid=107440) treten bewaldete Hänge an das [Midmeer](https://de.maddraxikon.com/index.php?title=Midmeer&oldid=123649) heran. Korsika folgt dem heutigen Relief mit der Wasserstandsanpassung. Für die Insel liegt keine eigene Landschaftsbeschreibung für 2556 vor. |
| Grenze zu Suizza | Das [Kleine Meer](https://de.maddraxikon.com/index.php?title=Kleines_Meer&oldid=119227) und das Eisgebirge schließen an die Karte von [Suizza](https://de.maddraxikon.com/index.php?title=Suizza&oldid=124152) an. Für die Umgebung des [CERN](https://de.maddraxikon.com/index.php?title=CERN&oldid=119394) ist keine belastbare Grenze einer Todeszone im Jahr 2556 belegt. |

### Parii und der Pflanzenwall

Das ursprüngliche [Parii](https://de.maddraxikon.com/index.php?title=Parii_%28Stadt%29&oldid=123898) war teilweise überschwemmt. Im Jahr 2549 wechselte [Parii aus der Taratzen-Welt](https://de.maddraxikon.com/index.php?title=Parii_%28Taratzen-Welt%29&oldid=123881) in die Hauptwelt. Der Artikel beschreibt für diese Stadt Brücken über die Seine. Die [Skizze zur Umgebung](https://de.maddraxikon.com/images/5/5d/50_km_um_Parii.png) veranschaulicht, welche Fläche vom Austausch betroffen gewesen sein könnte.

Die [ursprüngliche Figma-Ansicht](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=119-60) orientierte sich am Weltmarker bei 48,856667° N und 2,351667° O. Mit der [Stadtkarte von Parii](../maddraxiversum-parii.md) liegt die Kreismitte am Eiffelturm bei 48,85837° N und 2,29448° O. Der Durchmesser bleibt 50 km. [Versailles](https://de.maddraxikon.com/index.php?title=Versailles&oldid=124259) liegt im Kreis. Die Darstellung von Wersaai als überwuchertes Schloss ist eine zeichnerische Annahme. Der Weltmarker und MX 14 behalten ihre Positionen.

In [„Taratzen!“ (MX 518)](https://de.maddraxikon.com/index.php?title=Taratzen%21&oldid=114621) beginnen die Ranken nach dem Angriff zu verdorren. Der Entwurf für [2556](https://de.maddraxikon.com/index.php?title=2556&oldid=124177) nimmt an, dass trockene Reste des Walls sieben Jahre später noch erkennbar sind. Braune und ockerfarbene Ranken kennzeichnen diese Annahme. Der Quellenstand belegt weder ihre genaue Erhaltung noch eine neue Überschwemmungsfläche.

Die Ebene „Parii · Verdorrter Pflanzenwall“ lässt sich in der Figma-Gesamtkarte, im Detail und in den Nebelansichten einzeln ausblenden. Das Projekt verwendet die korrigierte Lage in fünf PNGs auf Z4–6 und 21 Fraace-Blöcken auf Z7–12. Sein Durchmesser beträgt auf Zoom 4 rund 7,8 Pixel, auf Zoom 5 rund 15,6 Pixel und auf Zoom 6 rund 31,1 Pixel. Die Strichstärke ist für die Erkennbarkeit gewählt. Die Darstellung auf Zoom 5 und 6 reicht jeweils über zwei Kacheln. An beiden Übergängen wurden beide Seiten des Rings geprüft. Die zehn übrigen Kacheln entsprechen dem ersten Fraace-Entwurf.

### Küstenorte

Die 23 Einträge der [Ortsliste für Fraace](https://de.maddraxikon.com/index.php?title=Vorlage%3ANavigationsleiste_St%C3%A4dte_in_Fraace&oldid=124250) dienen als geografische Prüfpunkte. Das Höhenmodell berücksichtigt Flächen bis acht Meter über dem heutigen Meeresspiegel, die mit dem Atlantik oder dem Mittelmeer verbunden sind. Wie bei den bisherigen Küstenkorrekturen behalten Ortskoordinaten an der Küste kleine Landflächen, damit sie an Land liegen. Das ist eine kartografische Entscheidung. Das Maddraxikon gibt für diese Stellen keine neuen Höhen an.

- [Caalaj](https://de.maddraxikon.com/index.php?title=Caalaj&oldid=118581) wird 2545 als Hafenstadt beschrieben. Aus [Dunkerque](https://de.maddraxikon.com/index.php?title=Dunkerque&oldid=118579) stammte ein Buggy, der 2546 in Caalaj verkauft wurde. An beiden Punkten bleibt Land erhalten. Für den Krater am früheren Bahnhof von Caalaj fehlen belastbare Maße.
- Weitere Kontrollpunkte sind [Boulogne-sur-Mer](https://de.maddraxikon.com/index.php?title=Boulogne-sur-Mer&oldid=124257), [Wimereux](https://de.maddraxikon.com/index.php?title=Wimereux_%28Euree%29&oldid=124261), [Le Havre](https://de.maddraxikon.com/index.php?title=Le_Havre&oldid=124249), [Noont](https://de.maddraxikon.com/index.php?title=Noont&oldid=107408), [Bordoo](https://de.maddraxikon.com/index.php?title=Bordoo&oldid=107416), [Marseii](https://de.maddraxikon.com/index.php?title=Marseii&oldid=118229), [Toulon](https://de.maddraxikon.com/index.php?title=Toulon&oldid=107440) und [Niec](https://de.maddraxikon.com/index.php?title=Niec&oldid=119625). Bei Le Havre ist die Zuordnung der Ruinen unsicher. Aus den Koordinaten folgt keine Aussage über den Besiedlungsstand 2556.

## Prüfung und Kartennebel

Die Höhen stammen aus [NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model). [Natural Earth](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-0-countries/) liefert die Umrisse sowie die Geometrie der [Flüsse](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) und [Seen](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-lakes/). Farben, Linienbreiten und Reliefschattierung sind maßstabsabhängig. Das Höhenraster ist eine geografische Grundlage für die Darstellung der Romanwelt.

Zoom 6 entsteht als zusammenhängende Fläche in Web Mercator. Zoom 5 und 4 übernehmen die gemittelte Farbänderung aus jeweils vier Pixeln der nächsthöheren Stufe. Die Wallgrafik wird je Zoomstufe vor dem Kachelschnitt aus derselben geografischen Kreislinie berechnet. An den Außenkanten des Kachelsatzes und in den bisher ganz oder teilweise sichtbaren Bereichen von Ittalya, Suizza und Doyzland bleiben die Pixel unverändert.

Die Website verwendet **Variante B** aus dem Figma-Vergleich. Der Kartennebel lässt auf Zoom 0 bis 6 neben [Ittalya](maddraxiversum-ittalya-2556.md), [Suizza](maddraxiversum-suizza-2556.md) und [Doyzland](maddraxiversum-doyzland-2556.md) auch Fraace, Korsika, [Beljeq](maddraxiversum-beljeq-2556.md), [Britana mit Waals und Guunsay](maddraxiversum-britana-2556.md) und den [Ärmelkanal](maddraxiversum-aermelkanal-2556.md) frei. Die Konturen in `resources/maps/maddraxiversum/fraace.json` gelten für die Kacheln und die Ortsmarker. Der westliche Kartenrand liegt bei 6,5° West und umfasst die Inseln vor der Bretagne und vor Cornwall. Nur Admins mit Kartenzugang können den Nebel abschalten.

Alle 23 geprüften Ortskoordinaten liegen im sichtbaren Gebiet. [Ferney](https://de.maddraxikon.com/index.php?title=Ferney&oldid=124255) liegt bereits innerhalb der Suizza-Maske. [Monacco](https://de.maddraxikon.com/index.php?title=Monacco&oldid=115318) und Andorra bleiben außerhalb. Die Kanalinseln liegen in der eigenen Kontur des Ärmelkanals.

Die 15 exportierbaren Bildflächen in Figma zeigen den Stand zur Freigabe von Fraace. Die PNGs im Projekt unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png` enthalten auf gemeinsamen Kacheln auch die späteren Ergänzungen für den [Ärmelkanal](maddraxiversum-aermelkanal-2556.md) und den [Atlantik](maddraxiversum-atlantik-2556.md). Die Grundkarte der Zoomstufen 0 bis 3 bleibt unverändert.
