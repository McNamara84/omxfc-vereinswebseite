# Millan und Umgebung, Ende 2556

## Auf der Karte

Mit dem Grundzugang zum Maddraxiversum kann man auf Z12 über Millan weiter hineinzoomen. Die Ortsblätter **Millan** und **Montsaa** öffnen die Detailansicht auch von niedrigeren Zoomstufen aus. Für den Stadtplan fallen keine zusätzlichen Baxx an.

| Einstieg | Ansicht |
| --- | --- |
| [Umland](/maddraxiversum?lat=45.48&lng=9.17&zoom=13) | Dörfer, Olanya, Montsaa, Lichtung und Flugfeld |
| [Stadtkern](/maddraxiversum?lat=45.464&lng=9.176&zoom=15) | Palisade, Tor, Kloster, Domo und Festung |
| [Sansiiro](/maddraxiversum?lat=45.477&lng=9.13&zoom=16) | Stadion und Dorf mit Kranhaus |

Die Links sind Pfade innerhalb der angemeldeten Website. Die 24 Nummern und zwölf Untereinträge lassen sich über **Alle 36 Schauplätze** öffnen. Mehrere Marker können dasselbe Blatt öffnen, etwa die 15 namenlosen Siedlungen des Dorfrings. Escape schließt das Blatt oder das Verzeichnis. **Zur Weltkarte** stellt den vorherigen Ausschnitt wieder her. Beim Herauszoomen bleibt die geografische Position erhalten.

Die beiden Zusatzebenen **Historische Spuren** und **Kanalisation** beginnen beim Einstieg ausgeschaltet. Die Wegverläufe und das Kanalnetz sind angenähert. Die drei Figma-Illustrationen sind KI-gestützte Rekonstruktionen. Die letzte im Briefing beschriebene lokale Handlung spielt 2520. Die Darstellung für Ende 2556 schreibt Verfall und Vegetation fort.

## Kartenmaterial und Redaktion

Grundlage sind die beiden internen Skizzen, MX 5, MX 112, HC 18 und der [Figma-Prototyp](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=693-205). Die Dateien mit den drei unbeschrifteten Motiven liegen unter [art](../resources/maps/maddraxiversum/millan/art). Die Bildkoordinaten in [millan.json](../tools/maps/millan.json) beziehen sich auf das jeweilige Motiv mit einem Referenzraster von 900 × 600. Die tatsächliche Bildgröße beträgt 1536 × 1024. Alle Texte, Nummern und Linien liegen separat.

`anchors` enthält die gezeichneten Anker. `reference` enthält bei realen Vorbildern die geografische Referenz in der Reihenfolge Länge und Breite. Die Perspektive und die überhöhten Gebäude führen zu Abweichungen zwischen den Ankern und den Vorbildern, besonders am Kloster und am Teatro. Die Bilder sind für die Orientierung in der Romanwelt konzipiert. Gebäudeflächen und Straßenbreiten sind schematisch. Der Kartenmaßstab gilt für die Projektion.

| Vorbild und Koordinatenquelle | Länge | Breite |
| --- | ---: | ---: |
| [Mailänder Dom](https://en.wikipedia.org/wiki/Milan_Cathedral) | 9,19139 | 45,46417 |
| [Scala](https://en.wikipedia.org/wiki/La_Scala) | 9,18917 | 45,46750 |
| [Santa Maria delle Grazie](https://en.wikipedia.org/wiki/Santa_Maria_delle_Grazie,_Milan) | 9,17111 | 45,46583 |
| [Sant’Ambrogio](https://commons.wikimedia.org/wiki/Category:Canonica_di_Sant%27Ambrogio_a_Milano) | 9,175833 | 45,46250 |
| [San Lorenzo](https://en.wikipedia.org/wiki/Basilica_of_San_Lorenzo,_Milan) | 9,18194 | 45,45833 |
| [Stadion San Siro](https://en.wikipedia.org/wiki/San_Siro) | 9,12389 | 45,47806 |

## Export und Auslieferung

Der Export verwendet Python mit Pillow 13 und NumPy 2.5. Er benötigt die vorhandenen Ittalya-Blöcke und die drei WebP-Originale. Aus dem Projektstamm ausführen.

```sh
python tools/maps/build_millan.py
```

Der [Exporter](../tools/maps/build_millan.py) prüft 63 Ittalya-Kacheln auf Deckung, projiziert die drei Motive, überblendet die Waldränder und erzeugt die Übersicht, den Katalog, das Manifest und 1024 × 1024 Pixel große WebP-Blöcke. Nach Änderungen des Zuschnitts auch auf entfallene Blöcke prüfen. Der Server liefert einzelne 256 × 256 Pixel große Kacheln aus. Die nativen Stufen sind Z13 für das Umland und Z15 und Z16 für die Achse Sansiiro–Millan. Die weiteren Vergrößerungen nutzen Ausschnitte dieser Stufen. Z17 und Z18 erleichtern die Auswahl dichter Marker und vergrößern die vorhandenen Bilddetails.

Die [Grenzen](../resources/maps/maddraxiversum/millan/bounds.json) bestehen aus der Referenzstufe und den XYZ-Koordinaten der Nordwest- und Südostecke. Die Südostkante ist exklusiv. Das Frontend berechnet die erlaubte Mitte aus der Schnittmenge der jeweiligen Region und der um die halbe Ansichtsgröße samt Rand verkleinerten Übersicht. Wenn auf besonders breiten Fenstern Z13 nicht passt, folgt Z14. Leaflet begrenzt das Ziehen direkt. Die Trägheit bleibt innerhalb der Detailkarte abgeschaltet.

Die Karte wartet auf die dekodierte Übersicht, bevor sie die Weltansicht verlässt. Dieses Bild und ein Z15-Panorama der beiden Siedlungen überbrücken das Laden der Detailkacheln. Bei fehlendem Panorama lädt die Karte stattdessen die einzelnen Z15-Kacheln. Die normalen Kartenrouten enden bei Z12. Die privaten Abrufe unter `/maddraxiversum/karte/{layer}/millan/` übernehmen Rollen, Nebel und Prüfzugriff der Weltkarte. Bei abweichendem Hash der Ittalya-Maske oder fehlender Freigabe des gesamten Ausschnitts bleibt der Einstieg gesperrt. Nach Änderungen der Maske den Export und die Zugriffsprüfungen wiederholen.

## Prüfung

```sh
npm run test:vitest -- maddraxiversum
npm run docker:dev:test:php -- --filter MaddraxiversumControllerTest
npm run build
npm run test:e2e:docker -- tests/e2e/feature-lifecycle.spec.js --project=chromium --project=firefox -g "Millan opens"
```

Katalog, Manifest, Bilder, PHP und Frontend zusammen veröffentlichen und bei Bedarf gemeinsam zurücksetzen. Es gibt keine Datenbankmigration und keine Änderung an Belohnungen.
