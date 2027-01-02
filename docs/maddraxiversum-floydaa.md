# Floydaa im Jahr 2557

Der [abgenommene Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=855-9823) ergänzt die [Länderkarte](maddraxiversum-laender.md) um den heutigen US-Bundesstaat Florida. Wer den Grundzugang besitzt, kann Floydaa auf der Karte oder unter `/belohnungen` für **30 Baxx** kaufen. Die Alanta-See, die Gomex-See und die mit dem Meer verbundenen Lagunen bleiben frei. Der Ok’cho’bee-See ist ein Binnengewässer. Tor’is wird zusammen mit Floydaa freigeschaltet und lässt sich über „Hydritenorte“ ausblenden.

## Schauplätze auf der Karte

[MX 548 beschreibt die Verwüstung Floydaas](https://de.maddraxikon.com/index.php?title=Floydaa&oldid=124988). Die Ortsblätter der vier älteren Stadtorte nennen den letzten belegten Stand. Ob diese Städte 2557 bewohnt sind, bleibt offen.

| Ab Zoom | Ortszeichen | Einordnung |
| --- | --- | --- |
| 7 | [Jacs](https://de.maddraxikon.com/index.php?title=Jacs&oldid=124727) | Küstenstadt von 2545 mit Zugang zur Zypressenlandschaft |
| 7 | [Titusville](https://de.maddraxikon.com/index.php?title=Titusville_(LSD-Welt)&oldid=124948) | 2550 ausgetauschtes Gebiet aus der LSD-Welt von 1972 |
| 8 | [Taampa](https://de.maddraxikon.com/index.php?title=Taampa&oldid=124730) | Stadtort an der Bucht, Stand 2548 |
| 10 | [Peersburg](https://de.maddraxikon.com/index.php?title=Peersburg&oldid=124729) und [Laago](https://de.maddraxikon.com/index.php?title=Laago&oldid=124728) | Stadtorte von 2548. Laago ist bei Largo angenähert. |
| 10 | [Bunker Canaral](https://de.maddraxikon.com/index.php?title=Cape_Canaveral&oldid=124940) | Vorhandener Marker außerhalb des Tauschgebiets, mit Zugang zum Rückblick |
| 10 | [Tor’is](https://de.maddraxikon.com/index.php?title=Tor%27is&oldid=124688) | Hydritenstadt unter dem Seegrund mit einem interaktiven Schnitt |
| 11 | [Kennedy Space Center](https://de.maddraxikon.com/index.php?title=Cape_Canaveral&oldid=124940) | Raumfahrtzentrum von 1972 innerhalb des Tauschgebiets |

Die [Reiserouten](maddraxiversum-reiserouten.md) verwenden den Bunker bei MX 36, 43 und 50 erst mit Floydaa und dem passenden Zyklus. Die Freischaltung von Waashton bleibt unabhängig. Der gemeinsame Schalter „Beschriftungen“ steuert auch die Namen in den Plänen.

Bei Jacs und Titusville zeigt **Hintergrund und Quellen** die Texte zu den Zypressen und dem Dornenwall im Ortsblatt. **Auf der Karte vergrößern** führt zum jeweiligen Ort auf Z12. Historische Pläne und der Schnitt durch Tor’is bleiben über ihre Ortsmarker erreichbar.

## Zeitebenen und Annäherungen

Der Kreis um Titusville hat einen Radius von 25 km. Der Bunker liegt rund 25,6 km vom Mittelpunkt entfernt. Der Dornenwall endet am Meer. Der Raumhafen von 2517 mit den acht Einzelzielen, das Challenger-Denkmal und die rund sechs Kilometer lange Tunnelverbindung sind historische Ansichten. Die Positionen auf dem Gelände und der gerade Verlauf zwischen den Tunnelenden sind Annäherungen.

Auch Gainesville, Orlando, Fort Lauderdale, Miami und Perrine sind nur im Rückblick auf Z12 zu sehen. Ihre Kartenausschnitte zeigen die Lage vor dem Einschlag. Die heutigen Ortslagen dienen als Bezugspunkte.

Für den schmalen Fluss vom [Ok’cho’bee-See](https://de.maddraxikon.com/index.php?title=Ok%27cho%27bee-See&oldid=124947) zur Alanta-See dient das Gewässersystem des St. Lucie als Vorlage. Die Ausdehnung des Kelpwalds, der Mangroven, Zypressen und Sturmschäden ist eine zeichnerische Annäherung. Der Seeschnitt zeigt die Reihenfolge von Ufer, Freiwasser, Zugängen und Höhlenstadt aus MX 295. Wassertiefe, Zahl und genaue Positionen der Zugänge sind unbekannt.

## Daten und Prüfung

Die [Abdeckung](../resources/maps/maddraxiversum/floydaa/coverage.json) umfasst 3.782 Kacheln in 320 privaten WebP-Blöcken. Die Küste folgt dem Höhenmodell mit acht Metern Meeresspiegelanstieg und lokalen Anpassungen für belegte Uferorte. Grundlage sind Mapzen Terrain, [TIGERweb](https://tigerweb.geo.census.gov/tigerweb/) für Florida (FIPS 12) und [OpenStreetMap](https://www.openstreetmap.org/copyright) über OpenFreeMap.

| Zoom | Kacheln | Blöcke |
| --- | ---: | ---: |
| 7 | 11 | 1 |
| 8 | 28 | 3 |
| 9 | 69 | 11 |
| 10 | 208 | 28 |
| 11 | 733 | 69 |
| 12 | 2.733 | 208 |

Der Küstengenerator ersetzt die [Ufer](../tools/maps/floydaa-ufer.json) innerhalb der [Landesmaske](../resources/maps/maddraxiversum/fog/floydaa.json). Für eine Neuberechnung gilt die [Anleitung zum Kartennebel](maddraxiversum-laender.md). Die fertigen Blöcke, die Küstendateien und die zwölf Bilder der [Ortspläne](../resources/maps/maddraxiversum/floydaa.json) gehören zusammen ins Deployment. Die geschützte Bilderroute berücksichtigt den nativen Zoom des Plans. Der Seeschnitt benötigt keine Bildroute.

Die [Freischaltungstests](../tests/Feature/MaddraxiversumFloydaaTest.php) prüfen Kauf, Nebel, Zyklusrechte und die 20 anwählbaren Ziele. Die [Kacheltests](../tests/Feature/MaddraxiversumTilesTest.php) vergleichen die Bildpunkte aller sechs Detailstufen mit den privaten Blöcken. [Vitest](../tests/Vitest/maddraxiversum-places.test.js) und [Playwright](../tests/e2e/maddraxiversum-states.spec.js) prüfen die Bedienung der Ortsblätter und den Wechsel zwischen Seeschnitt und Rückblick.
