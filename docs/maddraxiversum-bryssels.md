# Bryssels und die Himmelskugeln Ende 2556

## Das Dorf erkunden

Wer Beljeq freigeschaltet hat, kann auf der Weltkarte bei Bryssels über Z12 hinauszoomen. Der Atlas ist im Landeszugang enthalten. Im Ortsblatt führt „Bryssels erkunden“ direkt ins Dorf auf Z16. „Zur Weltkarte“ kehrt zum ursprünglichen Ausschnitt zurück.

| Einstieg auf der angemeldeten Website | Was es zu entdecken gibt |
| --- | --- |
| [Umland](/maddraxiversum?lat=50.8821407&lng=4.3727574&zoom=13) | Grasland, Waldrand, Schloss Laeken und der verbreiterte Seekanal |
| [Dorf](/maddraxiversum?lat=50.8953519&lng=4.3430599&zoom=16) | Die ausgebrannten Himmelskugeln, der breite Weg und das Haus des Majistee |
| [Südtor](/maddraxiversum?lat=50.8937278&lng=4.3428024&zoom=17) | Die zwei Wachtürme, Frekkeuscher, Zelte und Altäre |
| [Dorfplatz](/maddraxiversum?lat=50.8965158&lng=4.3473086&zoom=18) | Markt, Kochstellen und Gerber |
| [Mini-Europa](/maddraxiversum?lat=50.8929157&lng=4.3363651&zoom=18) | Die überwachsene Stadt der Zwerge |
| [Alte Stadt](/maddraxiversum?lat=50.843333&lng=4.363056&zoom=14) | Das frühere Zentrum von Brüssel, der Bach im Wald und die drei überwachsenen Riesen |
| [Flugfeld](/maddraxiversum?lat=50.9&lng=4.485&zoom=15) | Zaventem und die Ruinen in Haren |

**Alle 37 Orte** führt zu den 31 Orten der Detailkarte und den sechs Fernzielen. Die Nummern 10, 23 und 28 fassen mehrere Standorte zusammen. Im Ortsblatt lässt sich zwischen ihnen wechseln. Bei Platzmangel verschwinden zuerst die Namen. Über das Verzeichnis bleiben auch verdeckte Orte erreichbar.

**Himmelskugeln** öffnet die Außenansicht. Die Buchstaben A–D stehen für die Fenster, den Draht an den Stützen, den Rest des Seils und das Tragwerk. „Vor dem Brand · 2516“ zeigt am selben Detail, wie die Heiler die Kugeln nutzten. Unter C ist jetzt der Korbaufzug zu sehen. Nach dem Schließen ist wieder Ende 2556. **Fernziele** öffnet die Übersicht von Beljeq. Beide Ansichten lassen sich mit Escape schließen, ohne die Karte darunter zu verschieben.

## Quellen und Darstellung

Grundlage ist das Grafikerbriefing vom 23. Dezember 2026. **MX 15 „Die Heiler“** beschreibt das Dorf im Jahr 2516 und die Flucht aus Brüssel 2012. Die Palisade umschließt das Dorf und das ausgebrannte Atomium. Der fortbestehende Handel ist eine Annahme für Ende 2556 nach dem Blackout (MX 700 und 701). Wer heute den Titel des Majistee trägt, bleibt offen. Die Heiler und ihre Nachfahren leben nicht mehr.

Der einzige Weltmarker liegt am [Reiseanker von MX 15](maddraxiversum-reiserouten.md#mx-15-an-den-himmelskugeln). Das alte Zentrum ist Ort 25 im Atlas. **HC 1 und MX 1** beschreiben den Krisenstab, **HC 8 und 9** die Expedition und die veränderte Küste, **MX 284** Moong und Schatoo Dafree. Der rote Pfeil zeigt zum verschobenen Nordpol (MX 31). Die Karte ist nach heutigem Norden ausgerichtet. Deshalb liegt das [Dünendorf im heutigen Nordosten](plans/maddraxiversum-beljeq-2556.md#landschaft-und-quellen). Der angenommene Anstieg des Meeresspiegels beträgt acht Meter.

Die neun KI-gestützten Illustrationen aus dem [Figma-Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=747-205) zeigen eine mögliche Entwicklung. Für Lesbarkeit und Bedienung sind Dorf, Bauwerke und Tiere gegenüber dem geografischen Maßstab vergrößert. Die Größe der Palisade und die Wege innerhalb des Dorfs lassen sich aus der Karte daher nur schematisch ablesen. Der Verlauf des Bachs ist angenähert.

## Kartenbau und Zugriff

Die Quelldaten liegen in [bryssels.json](../tools/maps/bryssels.json). `anchors` sind Pixelversätze auf Z15 vom Weltanker. Der Generator erzeugt daraus `points` in der Reihenfolge Länge und Breite. Die sechs Fernziele verwenden ausschließlich prozentuale Bildpositionen. Die Buchstaben der Außenansicht sind Details von 01. Für diese Darstellungen gilt die Geoposition der Karte darunter.

Mit NumPy und Pillow im Projektstamm ausführen.

```sh
python tools/maps/build_bryssels.py
```

Der [Generator](../tools/maps/build_bryssels.py) verwendet die neun WebP-Quellen in `resources/maps/maddraxiversum/bryssels/art/` und die vorhandenen Z12-Kacheln von Beljeq. Er erstellt Hintergrund, Panorama, 4 × 4 große Kachelblöcke, Katalog und Manifest. Z13–15 decken das Umland ab, Z16–18 sind am Dorf verfügbar. Die Karte behält die gröbere Stufe, während Details laden. Das Manifest enthält die SHA-256-Prüfsumme der Länderkontur.

Die persönliche Kartenroute nutzt wie die übrigen Atlanten das historische URL-Segment `ittalya`. Der Server prüft für Bryssels die Freigabe von Beljeq. Die Weltansicht und signierte Rückmeldungen behalten ihre eigenen Zugriffsregeln. Es gibt keinen zusätzlichen Kauf und keine Datenbankmigration.
