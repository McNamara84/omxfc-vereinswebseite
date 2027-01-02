# Calfoonien im Jahr 2557

Nach dem Grundkauf ist [Calfoonien](https://de.maddraxikon.com/index.php?title=Calfoonien&oldid=125106) für **50 Baxx** auf der Karte und unter `/belohnungen` erhältlich. Die [Migration](../database/migrations/2026_12_30_110000_add_maddraxiversum_calfoonien.php) legt den Startpreis fest. Preis und Verfügbarkeit bleiben in der Verwaltung änderbar.

## Zugang und Ortsblätter

Der [Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1130-9821) trennt die frei erreichbare Bucht von den Landorten. Die Ortsblätter von Sub’Sisco und Sisco South bleiben schon mit der Pazifa-See zugänglich. Der Landkauf ergänzt ihre Detailpläne und die 45 [Landorte](../resources/maps/maddraxiversum/places.json). Reeno und der östliche Teil der Mojave behalten ihre eigenen Freischaltungen.

| Ab Zoom | Zusätzliche Zeichen |
| --- | --- |
| Z7 | Heerlon, Sacramento, Sekoya, El’ay, Saan’dego |
| Z8 | Stockton, Fresno, Bakersfield, Lancaster, Muniport, San José |
| Z9 | Saanluis’opoo, Moontey, Kettelmenciti, Maalibu, Sanchosee, Hollister |
| Z10 | Adeela, Mayville, Pasadeena, Glendale, Borrego Springs, Disneyland, Long Beach, Santa Monica, Watsonville, Edwards Air Force Base |
| Z11 | Daly City, Sanbruun, Oase der Hundert, New Hope, Sunnyvale, Chorro, Bird Island, Santa Ana |
| Z12 | Adobe-Central, Winchester-Haus, Hollywood-Schriftzug, Observatorium, Watts Tower, Güterschuppen, Die Grube, Frühere Staumauer, Cheltenham-Park, Riverside |

Der Name Calfoonien erscheint auf Z6 bis Z8. Die Landschaftsnamen folgen ab Z7. Für die Mojave und das Heilige Land gibt es getrennte Anker mit lokalen Sprungzielen. Beschriftungen erscheinen erst, wenn sie in die sichtbare Fläche passen. Der gemeinsame Schalter steuert auch die Ortsnamen und die Namen auf den Ausschnitten.

Der [Atlas](../resources/maps/maddraxiversum/calfoonien.json) umfasst 95 allgemeine Ansichten. Die zwölf schematischen Pläne zeigen die Kuppeln von Sub’Sisco, Sisco South, die Oase, San José, das Winchester-Haus, El’ay, Riverside, New Hope, Sekoya, Long’Val Caldee, Sierra Depoo und Lancaster. Grün hinterlegte Einträge öffnen einen anderen Ausschnitt. Die übrigen Einträge führen zu einer festen Fassung des Wiki-Artikels.

## Zeitstände und Annäherungen

- Der [San’andra-See](https://de.maddraxikon.com/index.php?title=San%27andra-See&oldid=123498) folgt der Verwerfung in mehreren Becken über etwa 394 km. Die genannten 250 Meilen entsprechen ungefähr 402 km. Breite, Durchlass bei Hollister und nördliches Ende sind geschätzt. Die Oase bleibt auf der Landzunge. Sacramento, Stockton und das Flugfeld bleiben trotz des globalen Wasserstands von +8 m lokal trocken.
- [Bird Island](https://de.maddraxikon.com/index.php?title=Bird_Island&oldid=125141) liegt am Küstenhang gegenüber der versunkenen Stadt. [San José](https://de.maddraxikon.com/index.php?title=San_Jos%C3%A9&oldid=125152) und [Sanchosee](https://de.maddraxikon.com/index.php?title=Sanchosee&oldid=125153) sind zwei Orte. Die Luftlinie von San José zur Oase beträgt rund 53 km gegenüber den genannten 70 km. Das Zeichen für Adobe-Central ist auf Z12 versetzt. Der Ortspunkt bleibt am Siedlungskern.
- [Moontey](https://de.maddraxikon.com/index.php?title=Moontey&oldid=125127) und [Mont Reyy](https://de.maddraxikon.com/index.php?title=Mont_Reyy&oldid=125126) teilen den Wiki-Punkt. Der Rückblick auf 2486 trennt das frühere Fischerdorf vom späteren Ort. Bei New Hope führt der Atlas zurück zu Dead End. Die zerstörten Orte Mayville und Chorro sowie die überfluteten Stadtkerne im Süden sind als frühere Orte markiert.
- Für [Mayville](https://de.maddraxikon.com/index.php?title=Mayville&oldid=125159) liegt der Güterschuppen etwa 4,8 km östlich des geschätzten Ortskerns. Adeela liegt am Knick der Spalte. Die Zuordnung von Mesquite und Red Rock folgt dem Gelände. Park und Kanal in Lancaster, die Lage der Grube und die Raumfolgen der Pläne sind Annäherungen.
- [Muniport](https://de.maddraxikon.com/index.php?title=Riverside_%28Stadt%29&oldid=125108) liegt auf dem Flugplatz etwa 4,5 km westlich des früheren Stadtpunkts. Auf dem Mount Wilson bleibt der Vulkan sichtbar. Das Observatorium ist ein früherer Ort.

## Reise und Gelände

Der Zyklus Meeraka ergänzt acht Ansichten zu MX 47–49. Expedition ergänzt fünf zu MX 57–58. Der Server prüft das Land und den jeweiligen Zyklus auch beim direkten Bildabruf. Die [Wegpunkte](maddraxiversum-reiserouten.md#in-calfoonien) verbinden die belegten Stationen über angenäherte Wege. Im Vergleich liegen Rayys Dorf rund 18 km und die Schädellinie rund 5 km von den bisherigen Hilfspunkten entfernt.

Die [Abdeckung](../resources/maps/maddraxiversum/calfoonien/coverage.json) umfasst 9.966 XYZ-Kacheln in 731 privaten WebP-Blöcken mit bis zu 4 × 4 Kacheln. Z7 bis Z12 enthalten 16, 43, 145, 515, 1.910 und 7.337 Kacheln. Die 18 betroffenen Weltkacheln auf Z0 bis Z6 übernehmen die Wasserflächen der Detailkarte mit einem weichen Übergang am Landesrand. 67 weitere WebP-Bilder dienen den Ausschnitten im Atlas. Das Relief folgt Mapzen Terrain, Gewässer und Landbedeckung OpenFreeMap und OpenStreetMap. Der [Grenzumriss](../resources/maps/maddraxiversum/fog/calfoonien.json) beruht auf TIGERweb.

Die [Integrationstests](../tests/Feature/MaddraxiversumCalfoonienTest.php) prüfen Kauf, Bildzugriffe, Reisezyklen, Ortspläne und Wegpunkte. Die [Kacheltests](../tests/Feature/MaddraxiversumTilesTest.php) vergleichen die Bildpunkte aller sechs Detailstufen mit den privaten Blöcken.
