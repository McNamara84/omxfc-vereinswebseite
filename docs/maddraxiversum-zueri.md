# Züri und der Zürisee, Ende 2556

## Die Karte erkunden

Mit dem Grundzugang zum Maddraxiversum und der Freischaltung von **Suizza** kann man auf der Weltkarte über Z12 hinauszoomen. Der Stadtplan ist in dieser Freischaltung enthalten. Die Ortsblätter **Züri** und **Bunker de Broglies** führen direkt zur Stadt und zum Tempel. Der bisherige Bunkerfilter bleibt erhalten.

| Einstieg auf der angemeldeten Website | Was sich dort erkunden lässt |
| --- | --- |
| [Zürisee](/maddraxiversum?lat=47.274&lng=8.758&zoom=13) | Der rund 40 km lange See von der Limmat bis zur Linth |
| [Züri](/maddraxiversum?lat=47.3677&lng=8.5397&zoom=15) | Bankenviertel, Trümmerhügel und Eingang zur Goldenen Gruft |
| [Tempel](/maddraxiversum?lat=47.3325&lng=8.533&zoom=16) | Ruine der Villa, Krater, Moor und Felswand am Westufer |
| [Fischerdorf](/maddraxiversum?lat=47.3435&lng=8.573&zoom=16) | Gasthof Fadehäx und Landungssteg |
| [Steppe](/maddraxiversum?lat=47.17&lng=8.985&zoom=15) | Felsen des Schlachtfelds und Bleimine |

**Zürisee** öffnet eine Gesamtansicht mit sechs Sprungzielen. Über **Alle 26 Schauplätze** lassen sich auch dicht beieinanderliegende Orte per Tastatur auswählen. Wiederholte Nummern wie 04 für die Trümmerhügel öffnen dasselbe Ortsblatt. Tiere und Pflanzen sind Teil der Illustration.

In Züri und im Ortsblatt 01 öffnet **Schnitt durch die Gruft** die Zeichnung mit Tresortor, Schleuse, Marmorgängen und Goldsaal. Beim Schließen mit Escape bleiben Position und Zoom erhalten. **Zur Weltkarte** stellt den vorherigen Ausschnitt wieder her. Beim Herauszoomen bleibt die geografische Position erhalten.

## Zeit und Quellen

Die baulichen Spuren und die Vegetation sind Rekonstruktionen für Ende 2556. Ob dort noch Menschen leben, bleibt offen. Der Gruftschnitt, die historischen Texte und die drei unter **Historische Wege** zuschaltbaren Verläufe beziehen sich auf MX 8 im Mai 2516. Karawanenstraße, [Überfahrt und Fußweg](maddraxiversum-reiserouten.md#mx-8-am-zürisee) sind angenähert. Jede Linie lässt sich auf der Karte und über die Legende auswählen.

Die fünf unbeschrifteten [Illustrationen](../resources/maps/maddraxiversum/zueri/art) stammen aus dem [Figma-Prototyp](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=713-221). Das [Redaktionsmaterial](../tools/maps/zueri.json) enthält die Texte und Bildanker auf einem Raster von 835 × 557. Die tatsächliche Bildgröße beträgt 1536 × 1024 Pixel. Perspektive, Gebäude und Abstände sind schematisch. Der Maßstab gilt für die Projektion. Ortsanker im Katalog verwenden Länge und Breite, die Weltreiserouten Breite und Länge.

## Export und Auslieferung

Der [Exporter](../tools/maps/build_zueri.py) nutzt mit [Millan](maddraxiversum-millan.md) dieselben Projektionsfunktionen, Pillow 13 und NumPy 2.5. Im Projektstamm ausführen.

```sh
python -B tools/maps/build_zueri.py
```

Der Export prüft die Deckung von 140 Suizza-Kacheln auf Z12. Er erzeugt aus ihnen und den Illustrationen eine Übersicht mit 3584 × 2560 Pixeln, ein Panorama, die Gruftvorschau, Katalog, Manifest und WebP-Blöcke für jeweils 4 × 4 Kacheln. Bei geänderten [Grenzen](../resources/maps/maddraxiversum/zueri/bounds.json) auf entfallene Blöcke prüfen.

Z13 deckt das Seengebiet ab. Z15 hat zwei getrennte Flächen für den Norden und die Steppe. Z16 verbindet die Stadt mit beiden Ufern. Z17 enthält Ausschnitte um Gruft, Krater und Gasthof. Zwischen den Ausschnitten bleibt die nächstgröbere Zeichnung sichtbar. Bis Z18 lassen sich die vorhandenen Motive im Norden weiter vergrößern. An der Mine endet der Zoom bei Z15.

Der Wechsel in die Detailkarte wartet auf den Katalog und die dekodierte Übersicht. Ein Rand um den verschiebbaren Ausschnitt verhindert, dass man beim Ziehen im Nebel landet. Der große Gruftschnitt lädt erst beim Öffnen.

Die privaten Abrufe unter `/maddraxiversum/karte/{layer}/zueri/` prüfen die Ebene und die Länderfreigabe. Für die persönliche Ebene `ittalya` zählt Suizza, für die Adminansicht `welt` die Berechtigung zur Vollansicht. Bei Feedbacklinks zählen die gespeicherten Freigaben und die zugelassene Prüfebene. Der Server prüft die gesamte Übersicht gegen Suizza allein. Nach einer Änderung der Landesmaske muss die Karte neu exportiert werden. Bei abweichender Prüfsumme bleibt der Einstieg gesperrt.

## Prüfung und Veröffentlichung

```sh
npm run test:vitest -- maddraxiversum
npm run docker:dev:test:php -- --filter Maddraxiversum
npm run build
npm run test:e2e:docker -- tests/e2e/feature-lifecycle.spec.js --project=chromium --project=firefox -g "Züri opens|Suizza loads|Millan opens"
```

Kartenbilder, Manifest, Katalog, Backend und Frontend gemeinsam veröffentlichen und bei Bedarf gemeinsam zurücksetzen. Es gibt keine Migration und keine neue Belohnung.
