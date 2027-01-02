# Coellen aus der Coellen-Welt, 2557

## Die Stadt erkunden

Mit dem Grundzugang zur Karte der Erde und der Freischaltung von **Doyzland** lässt sich bei Coellen über Z12 hinauszoomen. Der Atlas ist im Preis von Doyzland enthalten. Im Ortsblatt führt „Coellen erkunden“ direkt zur Stadt. „Zur Weltkarte“ stellt den ursprünglichen Ausschnitt wieder her.

| Direkteinstieg auf der angemeldeten Website | Was es zu entdecken gibt |
| --- | --- |
| [Umland](/karten/erde?lat=50.938056&lng=6.956944&zoom=13) | Coloneum, Etkütts Hütte, Fantaland und die versetzte Hälfte der Siegburger Feste |
| [Stadt](/karten/erde?lat=50.9395434&lng=6.9629521&zoom=15) | Domruine, Stadtmauer, Hozollerbrück und Hafen |
| [Domviertel](/karten/erde?lat=50.9401113&lng=6.9575877&zoom=16) | Domplatz, Markt, Museum und der Trichter des Anschlags |
| [Westtor](/karten/erde?lat=50.9402194&lng=6.9340272&zoom=16) | Aarachnestraße und Melatenfriedhof |
| [Schälsick](/karten/erde?lat=50.9385969&lng=6.9784017&zoom=16) | Coellen-Burg und Krater der Hochschule |

Über **Alle 30 Orte** ist jeder Schauplatz erreichbar, auch wenn am aktuellen Zoom einige Namen oder Nummern ausgeblendet sind. Die Chronik zeigt Ereignisse an der Stadt von 2557. **2549** öffnet die Gesamtansicht der Hecke. Von dort führen vier Nummern zu den Orten im Umland. **2550** führt zur Flut am Rathaus und **2551** zum Anschlag an der Domplatte. **2556** kehrt zum Blackout zurück, **2557** zum Stand der Karte.

Von der **Coellen-Burg** (17) führt „Zum Hochschulkrater“ an den Rand des Kessels (18). „Zum Kesselgrund“ zeigt die eingestürzten Bauten auf Z18. „Zum Kraterrand“ führt zur Übersicht des Kraters zurück.

Die Ebene **Kanalisation** zeigt angenäherte Verläufe und Zugänge. Im Kronleuchtersaal lassen sich Leuchter, Gewölbe und Kanalmündungen auswählen. Beim Schließen bleiben Ausschnitt, Ebenen und Ortsblatt erhalten.

## Quellen und Ortsauswahl

Die Angaben stammen aus dem Grafikerbriefing vom 23. Dezember 2026 mit Verweisen auf MX 513, 514, 515, 524, 525, 545, 594 und 699. Die Ortsnummern entsprechen den beiden Skizzen. Orte, die allein für das frühere Coellen der Hauptwelt beschrieben sind (07, 08, 13, 14, 29, 37), sowie Schauplätze außerhalb des versetzten Gebiets (36, 38) entfallen. Der frühere Halt in den Reiserouten bleibt erhalten. Fantaland ist nur indirekt belegt, die Lage bei Brühl ist angenähert. Der Zeitpunkt der Zerstörung des Doms ist unbekannt. Die ruhende Passage in die Parallelwelt bleibt unsichtbar.

Die Hecke 35 entstand beim Tausch und verging 2550 (MX 545). Deshalb erscheint sie ausschließlich in der Chronik. Die Weltkarte verwendet seit dieser Korrektur das Gelände ohne lebenden Coellener Wall. Beelinn und die Vulkaneifel bleiben unverändert. Die historische Kontur folgt dem [bisherigen Verlauf](plans/maddraxiversum-doyzland-2556.md#pflanzenwälle-um-coellen-und-beelinn) mit 25 km Radius um den Weltanker und einer Einbuchtung an der 23,08 km entfernten Feste. Die aktuelle Illustration und rekonstruierte Verläufe sind keine Vermessung der historischen Stadt.

## Kartenbau und Auslieferung

Die sechs Illustrationen aus dem [Figma-Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=734-205) liegen unter `resources/maps/maddraxiversum/coellen/art/`. Das Ortsverzeichnis, die Zeitpunkte und die Schnitttexte werden in `tools/maps/coellen.json` gepflegt. `anchors` sind Pixelversätze auf Z15 zum Coellener Weltanker. `points` enthält geografische Koordinaten in der Reihenfolge Länge und Breite. Die übrigen Daten erzeugt der Kartenbau.

```sh
python tools/maps/build_coellen.py
```

Dafür werden NumPy, Pillow, die Doyzland-Maske und die Doyzland-Kacheln Z12 benötigt. Der Export baut die deckende Übersicht aus 225 Kacheln, das Panorama, die historische Gesamtansicht, den Katalog und die Detailblätter. Kontrollpunkte verbinden die Illustrationen mit dem gemeinsamen XYZ-Raster. Z13–15 decken das Umland ab, Z16–18 die Stadt. In Lücken bleiben gröbere Blätter sichtbar. Der Puffer um das Kameragebiet hält den Kartenrand beim Ziehen außerhalb des Bildschirms. Nach einer Änderung der Landesmaske muss der Atlas neu gebaut werden.

Die persönlichen Abrufe unter `/karten/erde/karte/ittalya/coellen/` prüfen die Freigabe von Doyzland. Die Ebene `welt` und die Prüfansicht für Kartenfeedback verwenden die vorhandenen Berechtigungsprüfungen. Auch die separat geladenen Bilder `saal` und `ring` sind geschützt. Ohne gültiges Manifest und vollständige Übersicht bleibt der Einstieg gesperrt.

## Prüfung und Veröffentlichung

```sh
npm run test:vitest -- maddraxiversum
npm run docker:dev:test:php -- --filter=Maddraxiversum
composer test:rector
npm run build
npm run test:e2e:docker -- tests/e2e/feature-lifecycle.spec.js --project=chromium -g "Coellen opens|Züri opens|Millan opens"
```

Kartenbilder, Manifest, Katalog, Backend und Frontend gemeinsam veröffentlichen oder zurücksetzen. Der Atlas benötigt keine Migration und keine eigene Belohnung.
