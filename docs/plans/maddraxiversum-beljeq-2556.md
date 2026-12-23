# Beljeq im Jahr 2556

[Landschaft in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-2) · [Vier Einzelkacheln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-66) · [Kartennebel im Vergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-134)

Die Karte unter `/maddraxiversum` verwendet für Beljeq vier Kacheln auf den Zoomstufen 4 bis 6. Die PNG-Dateien liegen unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png`. Die Kacheln `4/8/5`, `5/16/10` und `6/32/21` enthalten auch die späteren Ergänzungen für den [Ärmelkanal](maddraxiversum-aermelkanal-2556.md). Der Kartennebel gibt Beljeq auf allen Zoomstufen von 0 bis 6 frei.

| Zoom | XYZ in Figma | Ausschnitt |
| --- | --- | --- |
| 4 | [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-78) | Beljeq in der Übersicht von Euree |
| 5 | [5/16/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-84) | Nordseeküste und Übergänge zu den Nachbarregionen |
| 6 | [6/32/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-90) und [6/33/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=124-96) | Westlicher und östlicher Teil von Beljeq mit durchgehendem Relief |

Jede Bildfläche lässt sich als PNG mit 256 × 256 Pixeln exportieren. Die große Landschaftsansicht zeigt das Relief vor der Verkleinerung. Ortsnamen, Gebäude, Reiserouten und Kartennebel bleiben außerhalb der Grundkarte.

## Detailkarte von Z7 bis Z12

[Zoomfolge in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=390-206) · [Landschaftsvergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=390-317) · [Kachelprobe bei Moong](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=390-320)

Die [Freigabe für Beljeq](../../resources/maps/maddraxiversum/beljeq.json) gilt auch auf allen sechs Detailstufen. Der [Belegungsplan](../../resources/maps/maddraxiversum/beljeq/coverage.json) führt je Zoomstufe und Zeile die Spalten mit Bildinhalt als inklusive Intervalle auf.

| Zoom | XYZ-Kacheln mit Bildinhalt | WebP-Dateien | Bryssels im XYZ-Raster |
| --- | ---: | ---: | --- |
| 7 | 6 | 1 | 7/65/42 |
| 8 | 10 | 2 | 8/131/85 |
| 9 | 27 | 6 | 9/262/171 |
| 10 | 81 | 10 | 10/524/343 |
| 11 | 268 | 26 | 11/1048/686 |
| 12 | 940 | 77 | 12/2097/1373 |
| Gesamt | 1.332 | 122 | |

Der Server schneidet jede angeforderte Kachel mit 256 × 256 Pixeln aus einem WebP-Block von 4 × 4 Kacheln aus. Am Übergang zu Doyzland liegt dessen Relief über dem transparent auslaufenden Rand von Beljeq. Der Server wendet den Kartennebel auf das zusammengesetzte Bild an. Die [Ortsmarker und Ortsblätter](../maddraxiversum-orte.md#beljeq), [Beschriftungen](maddraxiversum-beschriftungen-2556.md) und Reiserouten bleiben getrennt vom Gelände.

Als Grundlage für die Detailkarte dienen die [Mapzen Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) mit ihren [Höhenquellen](https://github.com/tilezen/joerd/blob/master/docs/attribution.md). Gewässer, Bodenbedeckung und die Lage früherer Stadtflächen und Landebahnen orientieren sich an [OpenFreeMap](https://openfreemap.org/), [OpenMapTiles](https://openmaptiles.org/) und [© OpenStreetMap-Mitwirkenden](https://www.openstreetmap.org/copyright). Die Berechnung der Überflutung berücksichtigt die Verbindung zur Nordsee über Kachelgrenzen hinweg.

## Landschaft und Quellen

Die Darstellung für [2556](https://de.maddraxikon.com/index.php?title=2556&oldid=124177) folgt der jüngsten im Maddraxikon belegten Beschreibung der jeweiligen Landschaft. Die Reiseberichte geben Richtungen und einzelne Entfernungen an. Der genaue Verlauf der Küste und die Ausdehnung von Wald, Grasland und Dünen sind kartografische Näherungen.

- **Nordsee und Tiefland.** Laut [Beljeq](https://de.maddraxikon.com/index.php?title=Beljeq&oldid=124262) wurden Teile des früheren Belgiens überflutet. [Neland](https://de.maddraxikon.com/index.php?title=Neland&oldid=107117) ist im Norden großflächig versunken. Das Gelände um Bryssels und Moong bleibt an Land.
- **Südlich von Bryssels.** Die Reisenden durchqueren 2516 feuchten, dichten Wald. Zwischen diesem Wald und [Bryssels](https://de.maddraxikon.com/index.php?title=Bryssels&oldid=124637) liegt eine hügelige Ebene mit hohem Gras und wildem Weizen. Das offene Gelände hebt sich in gelblichem Grün vom dunkleren Wald ab. Siehe [Landschaft und Klima](https://de.maddraxikon.com/index.php?title=Beljeq&oldid=124262) und [„Die Heiler“ (MX 15)](https://de.maddraxikon.com/index.php?title=Die_Heiler&oldid=122778).
- **Wald bei Moong.** Die Umgebung von [Schatoo Dafree](https://de.maddraxikon.com/index.php?title=Schatoo_Dafree&oldid=114870) ist für 2526 als Wald belegt. Als Orientierung dienen die Koordinaten von [Moong](https://de.maddraxikon.com/index.php?title=Moong&oldid=124638) und die des Schlosses. Der Teich der Anlage ist auf diesen Maßstäben zu klein. Siehe [„Augen der Ewigkeit“ (MX 284)](https://de.maddraxikon.com/index.php?title=Augen_der_Ewigkeit&oldid=122471).
- **Flugfeld bei Bryssels.** Die Expedition überquerte 2516 das erhaltene Flugfeld. Ab Z10 zeigen schmale Spuren die heutige Anordnung der Landebahnen als Annäherung. Für ihren individuellen Zustand im Jahr 2556 gibt es keinen Beleg. Siehe [Beljeq, HC 8](https://de.maddraxikon.com/index.php?title=Beljeq&oldid=124262).
- **Dünen im heutigen Nordosten.** Der Bericht zu [„Die Expedition“ (HC 8)](https://de.maddraxikon.com/index.php?title=Die_Expedition&oldid=123935) im [Landesartikel](https://de.maddraxikon.com/index.php?title=Beljeq&oldid=124262) verortet das Nachtlager rund 70 km östlich der Brüsseler Ruinen. Wegen des verschobenen Nordpols entspricht das auf der genordeten Karte ungefähr Nordosten. Eine Peilung von 45° ab 50,843333° N und 4,363056° O ergibt den angenommenen Bezugspunkt bei 51,2863° N und 5,0748° O. Die Ockerschraffur und die angrenzende Grasebene auf Z7–12 folgen dieser Korrektur. Das Dorf ist als Fernziel 35 im [Atlas von Bryssels](../maddraxiversum-bryssels.md) erreichbar.
- **Dreiländereck.** Das Lager bei [Vaals](https://de.maddraxikon.com/index.php?title=Vaals&oldid=113310) wurde 2554 zerstört. Das Maddraxikon ordnet den Ort Doyzland zu. Das Relief dort bleibt unverändert. Siehe [„Metamorphosen“ (MX 654)](https://de.maddraxikon.com/index.php?title=Metamorphosen&oldid=122643).

## Küstenkontrolle und Kartennebel

Die [Ortsliste für Beljeq](https://de.maddraxikon.com/index.php?title=Vorlage%3ANavigationsleiste_St%C3%A4dte_in_Beljeq&oldid=124263) umfasst Antwerpen, Bryssels, Moong und Ostende. Für [Antwerpen](https://de.maddraxikon.com/index.php?title=Antwerpen&oldid=124264) sind 2514 Ruinen belegt. Der Eintrag zu [Ostende](https://de.maddraxikon.com/index.php?title=Ostende&oldid=119219) bezieht sich auf ein Ereignis im Jahr 2009. Die Landkorrekturen an beiden Koordinaten folgen der bisherigen Kartenkonvention. Sie erlauben keine Aussage zur Besiedlung im Jahr 2556.

[NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model) liefert die Höhen für das Modell mit acht Metern höherem Meeresspiegel. Als Meer gelten entsprechend tiefe Flächen mit Verbindung zur Nordsee. Der [Landesumriss](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-0-countries/) und die [Flussläufe](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) basieren auf Natural Earth. Die beiden Kacheln für Zoom 6 entstehen gemeinsam in Web Mercator. Zoom 5 und 4 übernehmen die gemittelten Farbänderungen. Die Prüfung umfasst die Außenkanten und alle zuvor ganz oder teilweise sichtbaren Bildpunkte. Die Pflanzenwälle um Parii und Coellen sowie in der Vulkaneifel bleiben erhalten.

Die Kontur in `resources/maps/maddraxiversum/beljeq.json` schließt an [Fraace](maddraxiversum-fraace-2556.md) und [Doyzland](maddraxiversum-doyzland-2556.md) an. Die Website verwendet dieselbe Kontur für Kacheln und Ortsmarker. Alle vier Koordinaten liegen im sichtbaren Gebiet. Die Kontrollpunkte bei Maastricht und Luxemburg bleiben verdeckt. Nur Admins mit Kartenzugang können den Kartennebel ausschalten.
