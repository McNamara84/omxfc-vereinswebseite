# Kratersee, Ruland und Aiaa im Jahr 2556

[Einstieg in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1327-9820) · [Prüfblatt](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1334-45484) · [Länder und Preise](../maddraxiversum-laender.md)

Unter `/maddraxiversum` öffnet **Kratersee erkunden** die Übersicht auf Z4. Die erste Leiste wechselt zwischen dem See und den zwölf Landgebieten. Die zweite führt über Z5 bis Z11 zu den [Ortsblättern](../maddraxiversum-orte.md#kratersee-und-anrainer) auf Z12. **Zur Weltkarte** stellt den vorherigen Ausschnitt wieder her.

Der See und seine zwölf Orte sind im Grundzugang enthalten, auch bei früheren Käufen. Für jedes Landgebiet beträgt der Startpreis 20 Baxx. Der Kaufdialog zeigt den aktuellen Preis und das Restguthaben. Nach der Bestätigung öffnet sich das Gebiet auf Z5. Die 63 Ortsblätter an Land benötigen nur das jeweilige Gebiet und den Grundzugang. Die [Reiserouten](../maddraxiversum-reiserouten.md#expedition-und-kratersee) der Zyklen 3 und 4 bleiben eigene Angebote.

## Ufer und Schauplätze

Die Karte übernimmt das im [Maddraxikon](https://de.maddraxikon.com/index.php?title=Kratersee&oldid=125858) für 2550/51 beschriebene blaue Wasser auch für 2556. Ortsblätter am früheren Standort des Wandlers, an der Kristallfestung und am Wall geben den jeweiligen historischen Stand an. Die Tiefenfarben sind eine Modellierung des Beckens.

Die [Uferlinie](../../resources/maps/maddraxiversum/kratersee.json) folgt der Weltkarte. Die historischen Grenzen aus [Natural Earth](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-1-states-provinces/) teilen die verbliebenen Landflächen auf. Die acht Gebiete in [Ruland](https://de.maddraxikon.com/index.php?title=Ruland&oldid=125887) dienen der Freischaltung. Sie beschreiben keine gesicherten politischen Grenzen im Jahr 2556.

- Jakutien, Krasnojarsk, Irkutsk, Tuwa, Chabarowsk, Amur, die Jüdische Autonome Oblast und Primorje bilden die russischen Gebiete. Beide Landreste von Irkutsk gehören zusammen. Burjatien und Transbaikalien liegen im Becken. Die bestehende Freigabe von Tschukotka bleibt erhalten.
- Kore, die Mongolei, Cinna und Kasachstan haben jeweils ein eigenes Angebot. Karachoto ist nach seiner Zuordnung im Entwurf über die Mongolei erreichbar. Kasachstan zeigt die westlichen Ortsbezüge und das [Ringgebirge](https://de.maddraxikon.com/index.php?title=Ringgebirge&oldid=125860).
- Die Ansichten zu [Astaana](https://de.maddraxikon.com/index.php?title=Astaana&oldid=125859) unterscheiden die Lage am Esil von der Überlieferung zum Kraterbecken. Auch für Ma’an’tschech sind die beiden Lageangaben getrennt verzeichnet. Bei fehlenden Koordinaten nennen die Ortsblätter die Schätzung oder die kartografische Annahme.

## Kacheln und Freigabe

Der Server gibt aus dem [Verzeichnis der Ansichten](../../resources/maps/maddraxiversum/kratersee-guide.json) nur die freigeschalteten Schritte und Ortsnamen aus. Für kaufbare Gebiete überträgt er den Reiternamen. Die Beckenmaske hat Vorrang vor der früheren Pazifikküste. Der Server legt den persönlichen Nebel erst nach dem Zusammensetzen in der angeforderten Auflösung über das Relief. Die Kacheln bleiben privat.

Die [Abdeckung](../../resources/maps/maddraxiversum/kratersee/coverage.json) führt pro Zoomstufe und XYZ-Zeile die belegten Spaltenintervalle auf. Jeder WebP-Block von 1024 × 1024 Pixeln enthält bis zu 16 Kacheln. Z7 bis Z9 decken die Fläche durchgehend ab. Z10 bis Z12 enthalten feineres Relief um alle 75 Orte. Dazwischen vergrößert die Karte den passenden Ausschnitt der übergeordneten Stufe.

| Zoom | WebP-Blöcke | Belegte XYZ-Kacheln |
| --- | ---: | ---: |
| Z7 | 80 | 897 |
| Z8 | 258 | 3.265 |
| Z9 | 895 | 12.352 |
| Z10 | 183 | 1.363 |
| Z11 | 218 | 1.576 |
| Z12 | 245 | 1.764 |
| **Gesamt** | **1.879** | **21.217** |

## Relief neu erzeugen

Der [Generator](../../tools/maps/build_kratersee.py) verwendet die [Gebietsliste und modellierten Flüsse](../../tools/maps/kratersee.json), die Kartenmasken und den Ortskatalog. Er benötigt Python mit NumPy, Pillow samt WebP, SciPy, Shapely 2 und pyshp. Als Eingabe dienen lokal gespeicherte [Mapzen-Terrarium-Kacheln](https://github.com/tilezen/joerd/blob/master/docs/attribution.md) der Stufen 7 bis 10 im Format `{z}-{x}-{y}.png` und die [Flüsse von Natural Earth](https://www.naturalearthdata.com/downloads/10m-physical-vectors/10m-rivers-lake-centerlines/) als ZIP. Der Generator schreibt die Blöcke und die Abdeckung unter `resources/maps/maddraxiversum/kratersee/`.

```sh
python3 tools/maps/build_kratersee.py .tmp/terrarium .tmp/ne_10m_rivers_lake_centerlines.zip
php artisan test tests/Feature/MaddraxiversumKraterseeTest.php tests/Feature/MaddraxiversumMasksTest.php
npm test -- tests/Vitest/maddraxiversum-kratersee.test.js
```
