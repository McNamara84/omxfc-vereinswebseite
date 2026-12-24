# Parii aus der Taratzen-Welt Ende 2556

## Parii erkunden

Mit freigeschaltetem Fraace auf der [Weltkarte bei Parii](/maddraxiversum?lat=48.856667&lng=2.351667&zoom=12) den Ruinenmarker öffnen und **Parii erkunden** wählen. Die Kamera zeigt den Eiffelturm und den Louvre gemeinsam. Beim manuellen Hineinzoomen über Z12 bleibt der gewählte Ausschnitt erhalten. **Zur Weltkarte** bringt dich zum Ausgangspunkt zurück.

| Ziel | Was hier zu finden ist |
| --- | --- |
| Wall | Die eingepasste Übersicht des gesamten versetzten Gebiets. Die Nummer 47 führt zu vier Breschen mit unterschiedlichen Texten. |
| [Stadt](/maddraxiversum?lat=48.8556&lng=2.3249&zoom=13) | Innerer Ring, letzte Barrikade und die Viertel von Parii |
| [Seine](/maddraxiversum?lat=48.86046&lng=2.315766&zoom=15) | Zwischen Turm und Königspalast |
| [Turm](/maddraxiversum?lat=48.860516&lng=2.29448&zoom=16) | Eiffelturm, Wrack am Kai, Kanaleinstieg und Portalplatz |
| [Palast](/maddraxiversum?lat=48.8606&lng=2.337653&zoom=16) | Glaspyramide, Hof und leerer Anleger |
| [Insel](/maddraxiversum?lat=48.853005&lng=2.349884&zoom=16) | Notre-Dame und Steinbrücken |
| [La Sante](/maddraxiversum?lat=48.835777&lng=2.341987&zoom=16) | Gefängnis mit roter Kuppel und Stadtpark |
| [Gassen](/maddraxiversum?lat=48.847075&lng=2.316195&zoom=16) | Nesthäuser, Dampfkessel-Laster und Brandviertel |
| [Eccon](/maddraxiversum?lat=49.06603&lng=2.25929&zoom=15) | Festung und Landeplatz am nördlichen Wall |

**Alle 34 Orte** enthält 01–14, 23–41 und 47. Die vier Breschen sind als Unterziele von 47 erreichbar. Auf schmalen Bildschirmen führen das Verzeichnis und die Ortsblätter auch zur Insel, nach La Sante und in die Gassen. **Ortsnamen** schaltet die Beschriftung der Nummern um. Bei knappem Platz haben die ausgewählte Nummer und die Wahrzeichen Vorrang.

**Turmschnitt** beginnt an der zweiten Plattform und erschließt 31–34. **Palastschnitt** öffnet den Thronsaal unter der Pyramide und zeigt 23–27. Eine Nummer im Verzeichnis öffnet direkt die jeweilige Station. „Zurück zur Karte“ und Escape erhalten den Kartenausschnitt. In der Wallübersicht führt die Auswahl einer Nummer dagegen zum jeweiligen Ort auf der Karte. **Kanalisation** zeigt den rekonstruierten Verlauf vom Einstieg 30 zum Gewölbe 31. Für eine Rückmeldung zu einem Schnitt bitte die Stationsnummer im Text angeben und das zugehörige Gebäude auf der Karte markieren.

## Quellen und Bildsprache

Grundlage sind das Grafikerbriefing vom 24. Dezember 2026 und die [elf Illustrationen des Figma-Entwurfs](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=778-3792). Die KI-gestützten Bilder zeigen einen möglichen Zustand Ende 2556 nach dem Blackout. Die Handlung aus MX 518, Hintergrundinformationen aus MX 528 und die Schilderung des verdorrten Walls und des Portalplatzes in MX 546 sind in den Ortsblättern vermerkt. Bewuchs, Erhaltungszustand, die schematischen Schnitte und einzelne Standorte sind ergänzt. Die Karte ist nach heutigem Norden ausgerichtet. Der rote Pfeil zeigt zum neuen Nordpol im Nordwesten.

Acht Bauwerke und Landschaftsmerkmale dienen in der Stadtzeichnung zur Orientierung. Dazu gehören Triumphbogen, Sacré-Cœur, Oper, Père Lachaise, Bois de Boulogne, Invalidendom, Montparnasse-Turm und Panthéon. Sie haben keine eigenen Ortsblätter. Die Stadtansicht endet am Dornenwall, auch bei abgeschaltetem Kartennebel. Die Richtung nach Beelinn erscheint nur im Text zu 36.

## Geografie und Kartenbau

Der vorhandene Weltmarker bei 48,856667° N und 2,351667° O und der Reiseanker von MX 14 bleiben erhalten. Die [Mitte des Walls](plans/maddraxiversum-fraace-2556.md#parii-und-der-pflanzenwall) liegt rund 4,19 km weiter westlich am Fuß des Eiffelturms bei 48,85837° N und 2,29448° O. Die Geometrie in [bounds.json](../resources/maps/maddraxiversum/parii/bounds.json) legt für den Kartenbau, Leaflet und Laravel einen Radius von 25.000 m fest. Die rechteckigen Kacheln enthalten am Rand eine neutrale Farbfläche. Für Rückmeldungen und die Kameramitte gilt die Kreisgrenze.

Die [Ortsdaten](../tools/maps/parii.json) verwenden Abstände in Z15-Pixeln vom Turmfuß. Im erzeugten Katalog steht in `points` die Länge vor der Breite. Die Bildpositionen der Schnitte und der Wallübersicht sind Prozentwerte. Die Perspektive verdichtet die Entfernungen zwischen Gebäuden. Z13–15 decken das Gebiet bis zum Wall ab. Fünf Nahansichten reichen bis Z18. Die feinen Stufen verwenden vergrößerte, nachgeschärfte Ausschnitte der [Bildvorlagen](../resources/maps/maddraxiversum/parii/art).

Zum erneuten Erzeugen werden Python, NumPy und Pillow mit WebP-Unterstützung benötigt. Beide Befehle laufen vom Projektverzeichnis aus.

```sh
python tools/maps/build_parii_wall.py
python tools/maps/build_parii.py
```

Der erste Schritt bezieht die ursprünglichen Kacheln über Git aus dem lokalen Stand `035fd59172302785f6675e6d6c565e0d3aa3bb38`. Die alte Linie ist in das Relief eingebrannt. Das Skript rekonstruiert den schmalen Streifen aus benachbarten Pixeln und verschiebt die Tönung der Siedlungsfläche in den beiden Randsegmenten. Für Z4–12 wird der Abstand jedes Rasterpunkts zum Turm auf der Kugel berechnet. Das erneute Speichern der betroffenen WebP-Blöcke kann geringfügige Farbabweichungen erzeugen.

Der zweite Schritt funktioniert auch mit dem ausgelieferten Stand von Fraace. Er prüft die Deckung der 399 Z12-Kacheln, richtet die Zeichnungen aus und bündelt jeweils 4 × 4 Kacheln. Das Manifest enthält die Abdeckung und die Prüfsumme der Fraace-Maske. Die geschützten Atlasrouten liefern die Bilder und den Katalog aus. Beide Skripte akzeptieren `--output` für Vergleichsläufe. Das Ziel ist beim ersten das Kartenverzeichnis und beim zweiten das Unterverzeichnis für Parii.
