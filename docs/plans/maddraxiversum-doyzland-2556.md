# Doyzland im Jahr 2556

[Landschaft in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-2) · [Elf Einzelkacheln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-59) · [Kartennebel für Doyzland, Suizza und Ittalya](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-148) · [Pflanzenwälle im Vergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=98-2) · [Vulkaneifel im Detail](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=103-26)

Die Grundkarte zeigt Gelände, Vegetation und Gewässer. Städte, Gebäude, Namen, Reiserouten und der schwarze Kartennebel bleiben eigene Ebenen. Die Wiki-Koordinaten dienen der Kontrolle von Küsten und Sichtbarkeit. Auch Einträge zu historischen Orten und verschiedenen Versionen einer Stadt können dieselben Koordinaten haben.

## Detailkarte von Z7 bis Z12

Der [Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=363-205) zeigt Doyzland in der Übersicht. Der [Landschaftsvergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=380-7069) und die [neun Kacheln am Laacher See](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=363-246) dienen zum Abgleich der Details. Die Karte nutzt dieselbe [Freigabe für Doyzland](../../resources/maps/maddraxiversum/doyzland.json) wie bisher.

| Zoom | XYZ-Kacheln mit Bildinhalt | WebP-Dateien | Laacher See im XYZ-Raster |
| --- | ---: | ---: | --- |
| 7 | 21 | 4 | 7/66/43 |
| 8 | 59 | 6 | 8/133/86 |
| 9 | 206 | 18 | 9/266/172 |
| 10 | 727 | 57 | 10/532/345 |
| 11 | 2.726 | 199 | 11/1065/690 |
| 12 | 10.463 | 710 | 12/2130/1381 |
| Gesamt | 14.202 | 994 | |

### Die Landschaften auf der Detailkarte

| Gebiet | Erkennungsmerkmale |
| --- | --- |
| [Nordküste bei Stralsund](https://de.maddraxikon.com/index.php?title=Stralsund&oldid=124365) und [Lybekk](https://de.maddraxikon.com/index.php?title=Lybekk&oldid=124369) | Torfwiesen und Brackwasser säumen das Tiefland. Für 2556 liegt Lybekk unter Wasser. Die Stadt und der frühere Bunker haben eigene Zeichen. |
| [Ruupod](https://de.maddraxikon.com/index.php?title=Ruupod&oldid=124578) | Zwischen Tysburk und Poruzzia durchbrechen helle Trümmer den dunklen Wald. Die Flecken zeigen das Ausmaß des Ruinengebiets. Einzelne Gebäude lassen sich daraus nicht ableiten. |
| [Eifel](https://de.maddraxikon.com/index.php?title=Eifel&oldid=124579) | Ockerfarbenes Ödland umschließt das grüne Austauschgebiet. Am Laacher See hebt sich graue Asche vom Umland ab. |
| [Kassel](https://de.maddraxikon.com/index.php?title=Kassel&oldid=124170) | Rodungen und Wakudaweiden öffnen den Wald zwischen den Höhenzügen. |
| [Laabsisch](https://de.maddraxikon.com/index.php?title=Laabsisch&oldid=124634) | Auf Z12 zeichnet sich vor dem Wall ein schmaler goldgelber Streifen für Tofanen und Waitz ab. |
| [Eisgebirge](https://de.maddraxikon.com/index.php?title=Eisgebirge&oldid=124464) | Der dunkle Waldsaum vor den Felsgraten greift die Dschungelbeschreibung von 2516 auf. Sein Fortbestand und seine Ausdehnung 2556 sind Annahmen. |

Die Hecke um Berlin ist verdorrt. Der Wall um Coellen verging nach MX 545 bereits 2550. Seinen Verlauf von 2549 zeigt die [Chronik von Coellen](../maddraxiversum-coellen.md). Für die Vulkaneifel nehmen wir weiterhin an, dass der Wall 2556 steht. Der Mittelpunkt des Eifelrings liegt auf halber Strecke zwischen Daun und dem Laacher See.

### Geodaten und Auslieferung

Das Gelände folgt den [Mapzen Terrain Tiles](https://registry.opendata.aws/terrain-tiles/) und ihren [Höhenquellen](https://github.com/tilezen/joerd/blob/master/docs/attribution.md). Gewässer und die räumliche Verteilung der früheren Bebauung orientieren sich an [OpenFreeMap](https://openfreemap.org/), [OpenMapTiles](https://openmaptiles.org/) und [© OpenStreetMap-Mitwirkenden](https://www.openstreetmap.org/copyright). Die acht Meter Meeresspiegelanstieg gelten für mit dem Meer verbundene Flächen. An der Mündung des Großen Flusses, bei Ambuur und an weiteren im Wiki beschriebenen Küstenorten sind die Ufer lokal angepasst. Die genauen Umrisse von Mooren, Wäldern, Weiden und Trümmerfeldern sind kartografische Näherungen.

Der [Belegungsplan](../../resources/maps/maddraxiversum/doyzland/coverage.json) gibt pro Zoomstufe und Zeile die belegten Spalten als inklusive Intervalle an. Eine WebP-Datei enthält bis zu 4 × 4 Kacheln. Der Server schneidet die angeforderte Kachel mit 256 × 256 Pixeln aus. Treffen mehrere Regionen zusammen, zeichnet er die verfügbaren Ausschnitte in der Reihenfolge [Beljeq](maddraxiversum-beljeq-2556.md), Doyzland, Suizza und Ittalya. Durch die transparenten Ränder bleibt der Übergang zur Weltkarte sichtbar. Der Server wendet den Kartennebel auf das zusammengesetzte Bild an.

[Ortszeichen und Ortsblätter](../maddraxiversum-orte.md#doyzland), [geografische Namen](maddraxiversum-beschriftungen-2556.md) und Reiserouten bleiben getrennt vom Gelände. Der Schalter **Beschriftungen** gilt auch für Doyzland.

## Grundkarte von Z4 bis Z6

Die Karte unter `/maddraxiversum` lädt die elf Kacheln aus `resources/maps/maddraxiversum/{z}/{x}/{y}.png`. Die PNGs enthalten das Gelände, den verdorrten Wall um Berlin und den Eifelring. Den Kartennebel legt der Server beim Abruf darüber. In Figma bleiben die Wälle einzeln ausblendbar.

Alle Kacheln sind 256 × 256 Pixel groß und in Figma einzeln als PNG exportierbar. Die Kennung gibt Zoomstufe, Spalte und Zeile im XYZ-Schema an. Die Zählung beginnt im Nordwesten.

| Zoom | Anzahl | Einzelkacheln in Figma |
| --- | ---: | --- |
| 4 | 1 | [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-10) |
| 5 | 4 | [5/16/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-16) · [5/17/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-20) · [5/16/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-97) · [5/17/11](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-100) |
| 6 | 6 | [6/33/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-112) · [6/34/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-24) · [6/33/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-28) · [6/34/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=99-32) · [6/33/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-126) · [6/34/22](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=92-129) |

## Was belegt das Maddraxikon?

Für den Stand [2556](https://de.maddraxikon.com/index.php?title=2556&oldid=124177) gilt jeweils die letzte belegte Veränderung. Der Artikel zu [Doyzland](https://de.maddraxikon.com/index.php?title=Doyzland&oldid=124159) fasst Beobachtungen aus mehreren Jahrzehnten zusammen. Der genaue Küstenverlauf sowie Wald- und Vegetationsgrenzen sind kartografische Näherungen.

| Gebiet | Befund und Umsetzung |
| --- | --- |
| [Nordsee](https://de.maddraxikon.com/index.php?title=Nordsee&oldid=119763), [Tysburk](https://de.maddraxikon.com/index.php?title=Tysburk&oldid=121042) und [Großer Fluss](https://de.maddraxikon.com/index.php?title=Gro%C3%9Fer_Fluss&oldid=121047) | Die Nordsee reicht bis rund 50 km nördlich des früheren Duisburgs. Das Acht-Meter-Modell allein ergibt diese Küste nicht. Die Karte erweitert den Mündungsbereich in die niedrigen Auen des Niederrheins. Das Ufer liegt im Entwurf bei etwa 51,88° N und 6,50° E, etwas westlich von Tysburk. Die bewaldeten Flussufer bleiben sichtbar. |
| [Ambuur](https://de.maddraxikon.com/index.php?title=Ambuur&oldid=115788) und [Elb](https://de.maddraxikon.com/index.php?title=Elb&oldid=103291) | Die Bucht reicht ins Landesinnere. Teile der alten Stadt sind überflutet. Der Fluss ist dort rund dreimal so breit wie vor der Katastrophe. Die größere Strichbreite macht das auch in der Übersicht kenntlich. Einzelne Straßenzüge liegen unterhalb der Auflösung. |
| [Breemen](https://de.maddraxikon.com/index.php?title=Breemen&oldid=120199), [Weesa](https://de.maddraxikon.com/index.php?title=Weesa&oldid=120200) und [Cuxhaven](https://de.maddraxikon.com/index.php?title=Cuxhaven&oldid=107324) | Breemen liegt in Meeresnähe an der Weesa. Die Karte lässt bei Breemen eine kleine Landfläche zwischen den Wasserläufen frei und erhält den Küstenpunkt von Cuxhaven. |
| [Ostsee](https://de.maddraxikon.com/index.php?title=Ostsee&oldid=120202), [Lybekk](https://de.maddraxikon.com/index.php?title=Lybekk&oldid=124190), [Wissmar](https://de.maddraxikon.com/index.php?title=Wissmar&oldid=115336) und [Stralsund](https://de.maddraxikon.com/index.php?title=Stralsund&oldid=114860) | Die Küste folgt dem überfluteten Relief. Landflächen an Hafenorten sind örtlich leicht angehoben, damit die Ortskoordinaten auf Land fallen. Die Insel Rügen bleibt erkennbar. Die beiden je 500 m breiten Wasserläufe um Lybekk sind selbst auf Zoom 6 schmaler als ein Pixel. |
| [Ruupod](https://de.maddraxikon.com/index.php?title=Ruupod&oldid=121039), [Kassel](https://de.maddraxikon.com/index.php?title=Kassel&oldid=124170) und [Karlsruhe](https://de.maddraxikon.com/index.php?title=Karlsruhe&oldid=124171) | Dunkle Grüntöne betonen die überwachsenen Ruinenwälder und die Wälder südlich der Elb. Das Tiefland erhält sumpfige Uferzonen, die Weiden bei Kassel einen helleren Ton. Auen und Sumpfgebiete am linken Rheinufer bei Karlsruhe gehen weich ins Umland über. |
| [Eifel](https://de.maddraxikon.com/index.php?title=Eifel&oldid=124252#Beschreibung), [Äther-Welt](https://de.maddraxikon.com/index.php?title=%C3%84ther-Welt&oldid=124104) und [Im Maar der Dämonen](https://de.maddraxikon.com/index.php?title=Im_Maar_der_D%C3%A4monen&oldid=122757) | 2549 wurde ein Gebiet von etwa 50 km Durchmesser in der Vulkaneifel ausgetauscht. Innerhalb des Pflanzenwalls liegen Wiesen, Wälder, Fels und wassergefüllte Maare. Um den Laacher See hebt die Karte vulkanisches Gestein und Asche hervor. Das Umland der Eifel ist karger. Die Quellen erlauben keine genaue Verortung einzelner aktiver Schlote oder Lavaströme. |
| [Beelinn](https://de.maddraxikon.com/index.php?title=Beelinn&oldid=122148), [Berlin (Hexenjäger-Welt)](https://de.maddraxikon.com/index.php?title=Berlin_%28Hexenj%C3%A4ger-Welt%29&oldid=123642), [Coellen-Welt](https://de.maddraxikon.com/index.php?title=Coellen-Welt&oldid=123767) und [Siegburg](https://de.maddraxikon.com/index.php?title=Siegburg&oldid=123793) | Für 2549 sind Gebietsaustausche und Pflanzenwälle belegt. Die separate Ebene „Pflanzenwälle“ zeigt die beiden Gebiete mit je rund 50 km Durchmesser. Der Wall um Coellen ist laut MX 545 seit 2550 verschwunden. Der See bei [Aarachne](https://de.maddraxikon.com/index.php?title=Aarachne&oldid=120410) ist bereits für 2554 unsicher. |

## Pflanzenwälle um Coellen und Beelinn

Die [Skizze zu Coellen](https://de.maddraxikon.com/images/b/b7/50_km_um_K%C3%B6ln_mit_Siegburg.png) zeigt den Wall bei Siegburg. Die Ortskoordinaten von [Coellen](https://de.maddraxikon.com/index.php?title=Coellen_%28Coellen-Welt%29) und Siegburg liegen rund 23,1 km auseinander. Deshalb rückt der südöstliche Bogen bei Siegburg gegenüber einem Kreis von 25 km Radius um etwa 1,9 km nach innen. Die Ortskoordinate von Siegburg dient als Näherung für die Lage der Feste. Die [Skizze zu Beelinn](https://de.maddraxikon.com/images/4/4e/Berlin_im_50-Kilometer-Kreis.png) legt den Mittelpunkt in Berlin-Mitte fest. Beide Skizzen geben den Maßstab und die ungefähre Lage vor. Die Breite und die Schattierung der Vegetation sind für die Lesbarkeit gewählt.

Im historischen Entwurf teilen sich die Wälle auf Zoom 4 die Kachel 4/8/5. Auf Zoom 5 liegt Coellen in 5/16/10 und auf Zoom 6 in 6/33/21. Die drei Grundkacheln und die entsprechenden Blöcke auf Z7–12 zeigen seit der Korrektur für Ende 2556 das Gelände ohne die Coellener Hecke. Der Beelinner Wall bleibt in 5/17/10, 6/34/20 und 6/34/21 erhalten. Der Kartennebel bleibt unabhängig davon.

## Vulkaneifel

Die [Skizze](https://de.maddraxikon.com/images/9/95/50_km_um_Vulkaneifel.png) setzt Daun als Mittelpunkt an. Die Entfernung von [Daun](https://img.kulturdb.de/objekt/6843-daun-stadtrechte) zum [Laacher See](https://de.wikipedia.org/wiki/Laacher_See) beträgt jedoch rund 39,1 km. Bei 25 km Radius lägen damit der See und [Maria Laach](https://www.klosterlexikon-rlp.de/eifel-ahr/glees-maria-laach-benediktinerabtei.html) außerhalb. Beide sind Schauplätze des Austauschs in Heft 515. Im [Werkstattbericht](https://de.maddraxikon.com/index.php?title=Werkstattbericht_von_Simon_Borner&oldid=75017) erwähnt Simon Borner Daun als Beispiel für die Entstehung von Maaren.

Die Karte legt die Mitte deshalb auf halbe Strecke zwischen Daun und dem Laacher See bei 50,304° N und 7,050° O. Der Abstand zu beiden Punkten beträgt je 19,6 km. Der Ring hat rund 50 km Durchmesser. Die beiden kleinen Wasserflächen im Südwesten orientieren sich an der heutigen Geografie des [Weinfelder Maars](https://www.geopark-vulkaneifel.de/eifel/landschaft/maare-und-kraterseen/weinfelder-maar.html) und des [Pulvermaars](https://www.geopark-vulkaneifel.de/eifel/landschaft/maare-und-kraterseen/pulvermaar.html). Welche Maare im Roman vorkommen, bleibt offen. Der etwa 20 m hohe Pflanzenwall ist für 2549 belegt. Der Entwurf nimmt an, dass er 2556 noch steht.

In Figma lassen sich „Vulkaneifel · Landschaft“ und „Pflanzenwall · Vulkaneifel“ auf den Kacheln 4/8/5, 5/16/10 und 6/33/21 unabhängig ausblenden. Die zwölfmal vergrößerte Detailansicht zeigt die Geländedaten in höherer Auflösung. Die drei Kachelausschnitte darunter zeigen den tatsächlichen Detailgrad auf der Karte.

## Geodaten und Anschluss

[NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model) liefert das Relief mit 15 Bogensekunden Rasterweite. [Natural Earth](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-0-countries/) liefert den heutigen Landesumriss sowie die geometrische Grundlage für [Flüsse](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) und [Seen](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-lakes/). Das Modell berücksichtigt die mit Nord- und Ostsee verbundenen Flächen bis acht Meter über dem heutigen Meeresspiegel und die oben genannten lokalen Ausnahmen. Linienbreiten, Farbtöne und Reliefschattierung sind für den Maßstab gewählt.

Die sechs Kacheln auf Zoom 6 entstehen in einer durchgehenden Web-Mercator-Projektion. Auf Zoom 5 und 4 übernimmt die Grundkarte jeweils den Mittelwert von vier Bildpunkten der nächsthöheren Stufe. Die Prüfung vergleicht Randpixel mit dem bisherigen Kartensatz und kontrolliert die Bildpunkte innerhalb der bestehenden Umrisse von Suizza und Ittalya.

Der Kartennebel folgt dem vereinfachten Landesumriss mit einem schmalen Saum für die Küsten und Inseln. An der Grenze zu Suizza teilen sich die Masken dieselbe Linie. [Constanz](https://de.maddraxikon.com/index.php?title=Constanz&oldid=107323) und [Baasel](https://de.maddraxikon.com/index.php?title=Baasel&oldid=107347) sind beide sichtbar. Der Server verwendet die gleichen Umrisse für Kacheln und Ortsmarker. Nur Admins mit Kartenzugang können den Nebel abschalten.
