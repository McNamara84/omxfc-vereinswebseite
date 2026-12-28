# Oklahoma im Jahr 2556

Nach dem Grundzugang lässt sich [Oklahoma](https://de.maddraxikon.com/index.php?title=Oklahoma&oldid=126100) für **30 Baxx** auf der Karte oder unter `/belohnungen` freischalten. Die Freigabe umfasst sieben Ortszeichen und 39 Ansichten im [Atlas](../resources/maps/maddraxiversum/oklahoma.json). Wer auch den Zyklus Meeraka besitzt, sieht sieben weitere Ansichten zum Ritt in MX 42. Die Nachbarstaaten bleiben einzeln freischaltbar.

Der [Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1058-9839) und die [Prüfblätter](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1058-10117) zeigen die Ortsbezüge und die geschätzten Positionen. Die Links in den Ortsblättern führen zu den verwendeten Fassungen des Maddraxikons.

## Ortszeichen und Zeitstände

| Ab | Neue Ortszeichen |
| --- | --- |
| Z7 | Oklahoma City, Tal der Nebel |
| Z10 | Tinker Air Force Base als früherer Ort |
| Z11 | Verschüttete Kluft, Quellsee, Erdspalten |
| Z12 | Bahnhof |

Die Namen folgen dem gemeinsamen Schalter „Beschriftungen“. Der Landesname erscheint auf Z7 und Z8. Die Ozark Mountains und der Arkansas River haben eigene Anker und Sprungziele auf der Seite von Oklahoma. Die Suche findet das Tal auch über „Canton Lake“ und den Bahnhof über „Santa Fe Depot“.

### Stadt und Bahn

[Oklahoma City](https://de.maddraxikon.com/index.php?title=Oklahoma_City&oldid=126101) und die [Tinker Air Force Base](https://de.maddraxikon.com/index.php?title=Tinker_Air_Force_Base&oldid=126103) liegen an den Wiki-Koordinaten. Das frühere Flugfeld liegt rund 13 km ostsüdöstlich der Stadt. Die Rollbahnen fehlen bereits in MX 665. Für die Endstation der [Trans-Meeraka-Linie](https://de.maddraxikon.com/index.php?title=Trans-Meeraka-Linie&oldid=126078) dient das historische Santa Fe Depot als Annäherung. Es liegt 509 m vom Stadtpunkt entfernt. Auf Z12 verbindet eine Linie das versetzte Zeichen mit seiner Lage.

Der Stadtplan ordnet Hotels, Saloons, den Schwarzmarkt, Greevs Domizil und die Fabriken anhand der Beschreibungen an. Der Rückblick auf [MX 345](https://de.maddraxikon.com/index.php?title=Ein_zweites_Leben&oldid=122620) trennt Bobs Werkstatt und das Unternehmen am Ende der Orginali Street vom heutigen Stadtbild. Die Bahnzufahrt ist geschätzt. Die geplante Verlängerung nach Westen bleibt offen.

### Tal der Nebel

Das [Tal der Nebel](https://de.maddraxikon.com/index.php?title=Tal_der_Nebel&oldid=126102) liegt bei 36,1102° N und 98,6038° W im [früheren Becken des Canton Lake](https://oklahoma.gov/content/dam/ok/en/owrb/documents/maps-and-data/printable-maps/lakes-of-oklahoma-maps/Canton.pdf). Diese Zuordnung ergibt 121 km Luftlinie zum Stadtpunkt gegenüber rund 100 km in MX 665. Das neue Gebirge, der südöstliche Zugang und der gegenüberliegende Quellsee sind rekonstruiert. Die nördlichen Erdspalten sind vom Zugang getrennt.

Die Höhlenansicht verankert die Überlieferung am Hang des Nordwestufers. Wohnhöhlen, kleinere Höhle und Howahkans Bericht sind über drei Kapitel erreichbar. Die Rückblicke zeigen das ehemalige Seebecken, die Eisenkarawane 2030, Hütten und Gärten 2199 sowie 2555 das Lager von Devopeake vor der Sprengung und die Reise der Ohiyesa. Für den Treck gibt es keinen festen Standort.

## Ritt aus MX 42

[MX 44](https://de.maddraxikon.com/index.php?title=Nach_eigenen_Regeln&oldid=122676) bestätigt den Ritt durch Oklahoma. Der [Vergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1058-10068) zeigt die frühere Gerade und die geschätzte Strecke durch die Prärie südlich der Interstate 40. Zwischen 34,407° N, 94,462° W und Fort Woodsboro in Texx liegen 151 Wegpunkte einschließlich beider Anschlüsse. Die rund 574 km lange Strecke weicht Seen und starken Steigungen aus. Flussquerungen sind angenähert. Der erwähnte Lagerplatz erhält keinen erfundenen Kartenpunkt.

Die Weltkarte verwendet die korrigierte Linie aus [journeys.json](../resources/maps/maddraxiversum/journeys.json). Die Vergleichsansichten des Atlas sind eigene Reisebilder. Die Freigabe des Zyklus wird für den Katalog und den Bildaufruf geprüft. Wie bei allen Plänen verdeckt der persönliche Nebel nicht erworbene Nachbargebiete.

## Gelände und Prüfung

Die [Abdeckung](../resources/maps/maddraxiversum/oklahoma/coverage.json) umfasst 4.109 Kacheln in 330 WebP-Blöcken. Die Höhen stammen aus Mapzen Terrain, Gewässer und Landbedeckung aus OpenFreeMap und OpenStreetMap. Die Staatsgrenze folgt TIGERweb. Von der trockenen westlichen Prärie bis zu den östlichen Waldhängen sind Vegetation und Farbgebung an die Beschreibungen in MX 665 angelehnt.

| Zoom | Z7 | Z8 | Z9 | Z10 | Z11 | Z12 |
| --- | --- | --- | --- | --- | --- | --- |
| Kacheln | 11 | 23 | 65 | 223 | 771 | 3.016 |

Der [Feature-Test](../tests/Feature/MaddraxiversumOklahomaTest.php) prüft Kauf, Ortszeichen, Ansichten, Zeitstände, regionale Sprungziele und den Zuschnitt von MX 42. Die [Kacheltests](../tests/Feature/MaddraxiversumTilesTest.php) vergleichen Ausschnitte auf allen sechs Stufen mit den privaten Blöcken.
