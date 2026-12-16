# Die Nordsee im Jahr 2556

## Stand der Karte

Die Karte unter `/maddraxiversum` verwendet die [21 in Figma freigegebenen Grundkacheln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-2) der Nordsee. Unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png` liegen vier aktualisierte Kacheln für Zoom 4, fünf für Zoom 5 und zwölf für Zoom 6. Die Grundkacheln für Zoom 0 bis 3 bleiben unverändert. Der [Kartennebel](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-501) gibt die Nordsee auf allen sieben Stufen frei.

## Belege und Annäherungen

Der Artikel zur [Nordsee](https://de.maddraxikon.com/index.php?title=Nordsee&oldid=124379) nennt die Orkney-Inseln vor Skoothenland, den Skagerrak im Nordosten und die Verbindung zum Ärmelkanal. Das Gelände zeigt die Mündungsbereiche von Rhein, Themse und Weesa bei [Breemen](https://de.maddraxikon.com/index.php?title=Breemen&oldid=124384). Bei [Cuxhaven](https://de.maddraxikon.com/index.php?title=Cuxhaven&oldid=124386) deutet ein heller Küstensaum den Strand mit weißer Düne an. Ortsnamen und Erläuterungen in Figma lassen sich ausblenden. Städte, Gebäude, Stationen unter Wasser und Reiserouten gehören auf separate Ebenen.

Für [drei Inseln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-119) fehlen genaue Positionen. Die folgenden Punkte sind Arbeitskoordinaten der Karte. Sie ergänzen keine Ortsdaten im Maddraxikon.

| Insel | Annahme für den Entwurf | Grundlage |
| --- | --- | --- |
| [Doggarland](https://de.maddraxikon.com/index.php?title=Doggarland&oldid=124382) | 60,84° N, 2,65° O am Nordrand der Nordsee | MX 686 verortet die Insel weit westlich der Inseln vor [Aalsuund](https://de.maddraxikon.com/index.php?title=Aalsuund&oldid=119716). Vor dem Strand liegen Riffe und flaches Wasser. Im Inneren grenzt eine Ebene an eine steile Felswand. Die Gehzeit von etwa zwei Stunden gibt nur einen Anhaltspunkt für die Größe. Die Doggerbank weiter südlich bleibt unter Wasser. |
| [Blutnadel](https://de.maddraxikon.com/index.php?title=Blutnadel&oldid=124381) | 54,182° N, 7,884° O bei Helgoland | HC 9 beschreibt einen weithin sichtbaren roten Felsen. Die Zuordnung zu Helgoland ist eine Vermutung des Wikis. Der Umriss folgt den höher gelegenen Teilen der Insel. |
| Insel bei [En’jak](https://de.maddraxikon.com/index.php?title=En%27jak&oldid=108269) | 51,466° N, 1,47° O vor der englischen Ostküste | MX 332 nennt eine kleine unbewohnte Insel. Die Wiki-Koordinaten bezeichnen die Hydritenstation. Die Insel liegt im Entwurf etwas nordöstlich davon. |

## Neland und die Inseln aus dem Höhenmodell

Die [Ausschnitte von Neland und den friesischen Inseln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-194) zeigen die überfluteten Flächen, verbliebene Inseln und einzelne Dünenzüge. Für [Neland](https://de.maddraxikon.com/index.php?title=Neland&oldid=107117) gilt die bereits in [Doyzland](maddraxiversum-doyzland-2556.md) modellierte Ausdehnung der Nordsee bis etwa 50 km nördlich von [Tysburk](https://de.maddraxikon.com/index.php?title=Tysburk&oldid=121042). Die Koordinaten von [Amerdaam](https://de.maddraxikon.com/index.php?title=Amerdaam&oldid=124383) liegen auf Wasser. Die schwimmende Stadt bleibt ein eigener Ortsmarker.

Die Darstellung von [Sylt](https://de.maddraxikon.com/index.php?title=Sylt&oldid=124380) in MX 266 betrifft eine zeitlich unbestimmte Zukunft mit ausgetrockneter Nordsee. Für 2556 folgt die Insel dem Höhenmodell. Dasselbe gilt für weitere Inseln ohne eindeutigen Beleg, darunter Shetland mit Foula und Fair Isle sowie die Inseln vor Noorweje. Bei den Orkney-Inseln ist die Inselgruppe belegt, die Küstenlinie ergibt sich aus dem Gelände.

Das Relief beruht auf [NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model) mit 15 Bogensekunden Rasterweite. [Natural Earth](https://www.naturalearthdata.com/) liefert die Umrisse des angrenzenden Festlands. Für die Überflutung werden Flächen bis acht Meter über dem heutigen Meeresspiegel berücksichtigt, die mit der See verbunden sind. Für den Niederrhein gilt der oben beschriebene Sonderfall.

Für 18 Inselgebiete ergänzt [Copernicus GLO-30](https://dataspace.copernicus.eu/explore-data/data-collections/copernicus-contributing-missions/collections-description/COP-DEM) die groben Rasterdaten. Die [Daten](https://registry.opendata.aws/copernicus-dem/) beschreiben die Oberfläche einschließlich Bewuchs und Bebauung. Um einzelne Ausreißer zu dämpfen, müssen mindestens fünf der neun Höhenwerte einer 3 × 3-Nachbarschaft über der Wasserlinie liegen. Kleine Landreste erscheinen je nach Maßstab nur als Farbanteil eines Pixels.

- Westfriesische Inseln mit Texel, Vlieland, Terschelling, Ameland und Schiermonnikoog
- Ostfriesische Inseln mit Borkum, Juist, Norderney, Baltrum, Langeoog, Spiekeroog und Wangerooge
- Nordfriesische Inseln mit Amrum, Föhr, Sylt, Rømø und Fanø
- Helgoland als angenommener Standort der Blutnadel

## [Einzelkacheln in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-349)

Die 21 PNGs mit je 256 × 256 Pixeln stimmten beim Einbau bytegenau mit den Bilddateien der Figma-Vorschau überein. Sieben davon enthalten inzwischen auch Details für den [Atlantik](maddraxiversum-atlantik-2556.md). Zoom 5 und 4 übernehmen die gemittelten Farbänderungen aus der jeweils höheren Auflösung. Die Außenkanten zu unveränderten Kacheln bleiben erhalten. Auf den zuvor sichtbaren Flächen ändern sich nur die gezielt verfeinerten Inselgebiete und der Dünensaum bei Cuxhaven.

| Zoom | Y | Kacheln in der Reihenfolge Zoom / X / Y |
| --- | --- | --- |
| 4 | 4 | [4/7/4](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-364) · [4/8/4](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-369) |
| 4 | 5 | [4/7/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-374) · [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-379) |
| 5 | 9 | [5/15/9](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-390) · [5/16/9](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-395) · [5/17/9](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-400) |
| 5 | 10 | [5/15/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-405) · [5/16/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-410) |
| 6 | 18 | [6/31/18](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-421) · [6/32/18](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-426) · [6/33/18](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-431) |
| 6 | 19 | [6/31/19](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-436) · [6/32/19](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-441) · [6/33/19](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-447) · [6/34/19](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-452) |
| 6 | 20 | [6/31/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-457) · [6/32/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-462) · [6/33/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-467) |
| 6 | 21 | [6/32/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-473) · [6/33/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=163-478) |

## Kartennebel und Ortsfilter

`resources/maps/maddraxiversum/nordsee.json` enthält den Umriss in Längen- und Breitengraden. Die Öffnung orientiert sich an der [Abgrenzung der Nordsee](https://www.ncei.noaa.gov/archive/archive-management-system/OAS/bin/prd/jquery/seaname/details/94) und schließt die westlichen Inselgruppen ein. Im Norden reicht sie bis etwa 61° N. Sie verbindet den [Ärmelkanal](maddraxiversum-aermelkanal-2556.md) mit dem bereits freigegebenen [Kattegat](maddraxiversum-ostsee-2556.md).

Dieselbe Kontur steuert die serverseitige Bildmaske und den Ortsfilter. Die Öffnung in Neland folgt den überfluteten Gebieten und schließt die Inseln ein. Angrenzendes Festland bleibt abseits des Küstensaums und der zuvor freigegebenen Regionen verdeckt. Das betrifft unter anderem Eindhoven, Maastricht, Edinburgh, Bergen und Osloo. Nur Admins mit Kartenzugang können den Nebel abschalten.

## Datennachweise

Die gemeinsamen Kacheln mit [Britana](maddraxiversum-britana-2556.md) enthalten Daten aus [OS Open Rivers](https://www.ordnancesurvey.co.uk/products/os-open-rivers). Contains OS data © Crown Copyright and database rights 2026.

Für die bearbeiteten [Copernicus-Daten](https://dataspace.copernicus.eu/explore-data/data-collections/copernicus-contributing-missions/collections-description/COP-DEM) zeigen beide Kartenebenen in Leaflet denselben Quellenhinweis.

> produced using Copernicus WorldDEM-30 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.
