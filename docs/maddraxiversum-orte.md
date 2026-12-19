# Orte auf der Maddraxiversum-Karte

Der erste Ortskatalog gilt für Ittalya im Jahr 2556. Grundlage sind der [freigegebene Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=330-205) und die im [Katalog](../resources/maps/maddraxiversum/places.json) verlinkten Artikelversionen des Maddraxikons. Jedes Ortsblatt nennt auch die Romanstellen.

## Kartenebenen

- **Städte** schaltet Stadt, Ruinenstadt, Wasserstadt und früheren Standort gemeinsam. Unter **Ortsarten** kann man die vier Typen einzeln filtern. Eine Hafenstadt zählt als Stadt.
- **Bunker** und **Techno-Gemeinschaften** sind unabhängig von den Städten. Die bewohnte Grotta Gigante erscheint einmal, solange mindestens einer dieser beiden Schalter aktiv ist.
- **Beschriftungen** schaltet die Ortsnamen zusammen mit den [geografischen Namen](plans/maddraxiversum-beschriftungen-2556.md). Ein ausgeblendetes Zeichen verliert auch seinen Namen. Ein Zeichen ohne Namen bleibt anklickbar.
- Die rechte Leiste zeigt die zusätzlichen Filter, sobald ein katalogisierter Ort im Kartenausschnitt seine Zoomstufe erreicht. Die Auswahl bleibt auf dem Gerät gespeichert. Auf kleinen Bildschirmen sind die Ortsarten zunächst eingeklappt.
- Ein Klick auf Zeichen oder Namen öffnet das Ortsblatt. Die Zeichen lassen sich auch mit Tab erreichen und mit Enter oder der Leertaste öffnen. Escape schließt das Blatt.

## Erste Anzeige der 22 Orte

| Ab Zoom | Hinzukommende Orte |
| --- | --- |
| 7 | Caglaari, Latinaa, Paleemo, Pompeei, Rooma |
| 8 | Bolluna, Ferrara, Florenz, Genuu, Mantua, Millan, Modena, Parma, Triest, Virruna |
| 10 | Livorno, Luucca, Piisa |
| 11 | Montsaa |
| 12 | Grotta Gigante, Montrejala, Rymaris |

### Redaktionelle Entscheidungen

**Rooma** hat einen Anker am Standort des [Rom der Cesaren-Welt](https://de.maddraxikon.com/index.php?title=Rom_(Cesaren-Welt)&oldid=123641). 2556 kennzeichnet die Sanduhr die leere Fläche. Die Jahresauswahl zeigt im Ortsblatt Rooma 2516, das ausgetauschte Rom 2549 und den früheren Standort 2556. Die Grundkarte und das Ortszeichen bleiben dabei auf 2556.

**Triest** bezeichnet allein die Hafenstadt. Die Position des Refugiums folgt der [Grotta Gigante bei Borgo](https://catastogrotte.regione.fvg.it/scheda/2-Grotta_Gigante). Für **Rymaris** hat die Reise von der Grotte in die Unterwasserstadt in MX 304 Vorrang vor der weiter südlich gesetzten Wiki-Koordinate. Die Karte verwendet die Lage im Golf von Triest aus der [früheren Artikelfassung](https://de.maddraxikon.com/index.php?title=Rymaris&oldid=75077).

**Paleemo** trägt das Ruinenzeichen. Die Hafen- und Handelsgeschichte steht im Ortsblatt. Der Bautyp gibt keine Auskunft darüber, ob Menschen in einer Ruine leben.

## Pflege des Katalogs

Die Datei `resources/maps/maddraxiversum/places.json` enthält pro Ort eine Position in geografischen Grad, den Typ, die erste Zoomstufe, die bevorzugte Textseite, die Namensbreite bei 20 px Schriftgröße und die Inhalte des Ortsblatts. Historische Fassungen stehen unter `history`. Bei einem neuen Namen auch die Zuordnung zu bisherigen Wiki-Treffern in `maddraxiversum-places.js` prüfen. Die übrigen Wiki-Marker und Missionen laufen weiter über den bisherigen Dienst.

`MaddraxiversumPlaces` prüft die Anker und die vollständigen Textrechtecke mit derselben Maske wie die übrigen Beschriftungen. Das Ergebnis wird für eine Woche zwischengespeichert. Änderungen am Katalog, an den Nebelpolygonen, den Größen oder dem Sicherheitsabstand ändern den Cache-Schlüssel. Bei einer Änderung des Platzierungsalgorithmus die Schlüsselversion erhöhen.

Auf der Karte haben Ortszeichen Vorrang vor Romannummern. Der Beschriftungslayer probiert die erlaubten Positionen in Reihenfolge aus. Die Namen weichen Bedienelementen, Zeichen und anderen Beschriftungen aus. Bei Platzmangel wird der Name ausgelassen. Die Zeichen und Texte sind von den Geländekacheln getrennt.

## Gemeinsame Namen mit den Reiserouten

- Bis zur ersten Zoomstufe eines Orts darf der Roman dessen Namen ab `labelZoom` zeigen. Sobald das Ortszeichen erscheint, gehört der Name ausschließlich zum Ort. Bei Rooma wechselt die Beschriftung auf Zoom 7, bei Bolluna und Millan auf Zoom 8. Die Romannummer bleibt separat anklickbar.
- Wer **Beschriftungen**, **Städte** oder die zugehörige Ortsart ausschaltet, blendet den Ortsnamen auch bei der Route aus. Das gilt ebenfalls für den ausgewählten Roman.
- Für denselben Schauplatz in mehreren Zyklen gilt ein gemeinsamer Kartenname. Bei abweichendem `place` erhält der Roman in `journeys.json` ein einheitliches `label`. So teilen sich MX 36, 43 und 50 den Namen „Canaral“. Die Detailkarte von MX 43 behält „Cape Canaveral“. Die Zuordnung erfolgt über die Namen. Nahe beieinanderliegende Orte bleiben eigenständig.
- Bei gleichnamigen geografischen Beschriftungen wie „Kleines Meer“ genügt der sichtbare Name an der Route. Sobald er entfällt, kann der geografische Name wieder erscheinen.
