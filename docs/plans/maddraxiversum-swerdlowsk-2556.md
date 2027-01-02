# Oblast Swerdlowsk auf der Karte der Erde

Der [Grundzugang zur Karte der Erde](../maddraxiversum-laender.md) und einmalig **10 Baxx** öffnen die Oblast mit vier Schauplätzen bis Z12. Die [Kaufansicht](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-10045) und die [Übersicht auf Z6](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-10646) gehören zur selben Karte. Beim Kauf bleiben Mittelpunkt und Zoom erhalten. Perm und Tjumen sind unabhängig davon erhältlich.

## Schauplätze und Belege

| Ab Zoom | Ortsblatt in Figma | Kartenpunkt | Grundlage im Maddraxikon |
| --- | --- | --- | --- |
| Z6 | [Ural](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-13553) | 60° N · 59,5° O | Koordinate des [Gebirgszugs](https://de.maddraxikon.com/index.php?title=Ural&oldid=124483), den Matt und Dave Uraal nennen |
| Z6 | [Tura-Pass](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-11939) | ≈ 58,8° N · 59,3° O | Überquerung im ARET in [MX 86](https://de.maddraxikon.com/index.php?title=Die_Bunkerliga&oldid=122792), Lage im Quellgebiet der Tura geschätzt |
| Z7 | [Osthang](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-14360) | ≈ 58,1° N · 59,65° O | Landschaft auf der Höhe von Perm. [MX 148](https://de.maddraxikon.com/index.php?title=Ural&oldid=124483) verortet Chorr’nizz am Osthang, der genaue Marschweg ist offen. |
| Z8 | [Außenposten](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-12746) | Bezugspunkt des Passes | Im [Dezember 2519](https://de.maddraxikon.com/index.php?title=2519&oldid=125797) zerstören 42 Daa’muren den Posten der Russischen Liga und verschleppen [Nikati Rostow](https://de.maddraxikon.com/index.php?title=Nikati_Rostow&oldid=126690). |

Unter den 1.005 untersuchten Einträgen mit Koordinaten liegt nur der Gebirgspunkt des Urals innerhalb der [Gebietsgrenze](../../resources/maps/maddraxiversum/fog/swerdlowsk.json) von Natural Earth (RU-SVE). Für das heutige Jekaterinburg fehlt ein eigener Beleg als Schauplatz. Radeks Aufstieg zum Osijanka-Pass liegt nördlich des Hauptheers. Ob dieser Pass zur Oblast gehört, bleibt offen. Der [Eintrag im Ural-Ortsblatt](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1454-13351) erklärt den Bezug. Der Westhang bleibt Teil der [Region Perm](maddraxiversum-perm-2556.md).

## Reiseroute

Die [Etappe aus MX 86](reiserouten/4-Kratersee.md) führt von Nydda im ARET über den Tura-Pass zu Perm I und Perm II. Der [Routenverlauf](../../resources/maps/maddraxiversum/journeys.json) enthält bereits den geschätzten Passpunkt. Der Kreis auf Z6 bis Z8 zeigt den angenommenen Spielraum von ±80 km. Die Sanduhr des früheren Postens ist zur besseren Bedienung versetzt. Der spätere Überfall fügt der Reise keinen Halt hinzu.

Mit Zyklus 4 ist das Teilstück innerhalb der gekauften Gebiete sichtbar. Erst mit Perm erscheint der Roman in der Liste. Für die Zerstörungen nach der Explosion am Kratersee 2521 beschreibt [Ruland](https://de.maddraxikon.com/index.php?title=Ruland&oldid=125887) die Ausdehnung bis zum Ural. Der genaue Zustand des Osthangs im Kartenjahr 2557 bleibt offen.

## Gelände und Prüfung

Die [21 Abschnitte](../../resources/maps/maddraxiversum/swerdlowsk.json) verwenden 17 unbeschriftete Reliefbilder mit je 1152 × 812 Pixeln aus der [Figma-Vorlage](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1456-13109). Der Pass und der Posten nutzen auf Z9 bis Z12 dieselben Ausschnitte. Die [63 Geländeblöcke](../../resources/maps/maddraxiversum/swerdlowsk/coverage.json) decken die Oblast auf Z7 bis Z9 und die Schauplätze bis Z12 ab. Am Ural blendet das Relief über 96 Pixel in das Gelände von Perm über. Der Kartennebel folgt weiterhin der exakten Gebietsgrenze. Grundlage sind Mapzen Terrain, Natural Earth und Gewässerdaten aus OpenFreeMap und OpenStreetMap.

Zur Neuberechnung benötigt das Werkzeug die Reliefbilder, Terrarium-Kacheln im Format `{z}-{x}-{y}.png` und das Flussnetz von Natural Earth.

```sh
python3 tools/maps/build_kratersee.py /pfad/terrarium /pfad/ne_10m_rivers_lake_centerlines.zip --region swerdlowsk
```

Die [Feature-Tests](../../tests/Feature/MaddraxiversumSwerdlowskTest.php) prüfen Kauf, Grenzen, Ortsblätter und Route. Der [Browsertest](../../tests/e2e/feature-lifecycle.spec.js) führt den Kauf über die Karte aus und prüft Tastaturbedienung und mobile Beschriftung.
