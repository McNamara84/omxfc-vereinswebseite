# Kartenbeschriftungen im Maddraxiversum · Erde 2556

Die Karte unter `/maddraxiversum` verwendet eine eigene Leaflet-Ebene für geografische Namen. [Der Katalog](../../resources/maps/maddraxiversum/labels.json) enthält 228 verschiedene Namen in 576 Einträgen für Z1 bis Z12. Die [Ortsnamen](../maddraxiversum-orte.md) verwenden denselben Schalter. [Die Figma-Übersicht](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=191-262) und [der Meeraka-Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=199-136) zeigen die abgenommenen Beispiele.

## Bedienung und Freigabe

- Wer Zugriff auf die Karte hat, kann oben rechts mit **Beschriftungen** alle Namensgruppen gemeinsam schalten. Beim ersten Aufruf sind sie eingeschaltet. `localStorage` speichert unter `omxfc.maddraxiversum.labels` den Wert `on` oder `off` im jeweiligen Browser. Bei gesperrtem Speicher gilt die Wahl bis zum Verlassen der Karte.
- Der **Kartennebel** ist bei jedem neuen Kartenaufruf aktiv. Nur Admins mit Kartenzugang können ihn ausschalten. Die besondere Startansicht ohne Nebel aus dem Meeraka-Entwurf dient der Begutachtung in Figma.
- Geografische Namen ohne hinterlegtes Ziel oder Schauplatz lassen Klicks und Tastaturfokus zur Karte durch. Namen mit `focus` oder `scene` führen per Klick, Eingabetaste oder Leertaste zum Kartenausschnitt oder öffnen die Schauplatzbeschreibung. Ortsnamen öffnen wie die zugehörigen Zeichen das Ortsblatt. Wer die Namen ausblendet, kann die Zeichen weiterhin bedienen. Ein neuer Name deckt kein Land auf.
- Beim Wechsel des Nebels werden die bisherigen Namen sofort entfernt. Eine verspätete Antwort für die Weltkarte darf keine Namen in der Nebelansicht einblenden.

## Auswahl nach Maßstab

| Zoom | Regel | Beispiele |
| --- | --- | --- |
| Z0 | Die Weltkachel bleibt frei. | Keine Namen |
| Z1–2 | Kontinente, Teilkontinente und Ozeane | Meeraka, Euree, Alanta-See |
| Z3 | Weitere Meere kommen hinzu. | Gomex-See, Karibik, Midmeer |
| Z4 | Die Kontinentnamen entfallen. Große Länder und weitere Meere erscheinen. | Doyzland, Fraace, Nordsee |
| Z5 | Weitere Länder und kleinere Meere | Ittalya, Britana, Danmaak, Kalter Sund |
| Z6 | Kleine Länder, Meerengen und die Regionen Meerakas | Beljeq, Suizza, Ärmelkanal, Calfoonien, Texx |
| Z7 bis Z9 | Regionale Übersicht mit Landschaften, Seen und großen Flüssen | Doyzland, Ruupod, Eifel, Elb, Großer Fluss |
| Z10 bis Z12 | Lokale Gewässer und Landschaften | Spree, Vulkaneifel, Laacher See, Wuppoh, Waanbach-Talsperre |

Die Tabelle beschreibt die früheste mögliche Anzeige. Pro Stufe entscheidet der Katalog, welche Namen und Anker infrage kommen. Bei aktivem Nebel passt auf Z1 und Z2 derzeit nur die Alanta-See in die freie Fläche. Die Namen der Regionen Meerakas sind erst nach Abschalten des Nebels sichtbar.

Auf der [Detailkarte von Beljeq](maddraxiversum-beljeq-2556.md) bleibt der Landesname nach Z6 noch auf Z7 und Z8 sichtbar. Die Nordsee erhält auf Z7 bis Z10 jeweils einen zusätzlichen Anker vor Beljeq und auf Z11 einen Anker vor der Inselkette. Auch wenn mehrere Positionen passen, erscheint der Name nur einmal. Die Namen der vier [Orte in Beljeq](../maddraxiversum-orte.md#beljeq) folgen den Filtern ihrer Zeichen.

Auf der [Detailkarte von Fraace](maddraxiversum-fraace-2556.md) steht der Landesname auf Z7 und Z8 in Großbuchstaben. Auf Z9 und Z10 bleibt der Anker bei Suizza erhalten. Das Zentralmassiv erscheint auf Z7 und Z8, die Vogesen auf Z7 und Z9, die Pyrenäen auf Z7 und Z10. Im Eisgebirge reicht die Beschriftung bis Z11. Weitere Anker an der Küste und im Rhonetal unterliegen denselben Platz- und Nebelprüfungen wie alle übrigen Namen.

Für Inseln wie [Kosikaa](https://de.maddraxikon.com/index.php?title=Kosikaa&oldid=124406) auf Z7 und Z9 sowie [Île d’If vor Marseii](https://de.maddraxikon.com/index.php?title=Marseii&oldid=124640) auf Z12 gilt der Typ `island`. Die aufrechte Schrift unterscheidet sie vom kursiven Namen des umgebenden Meeres. Auf Z7 passt Kosikaa bei aktivem Kartennebel noch nicht vollständig in die Freigabe. Auf Z9 erscheint der Name auch mit Nebel.

Auf der [Detailkarte von Britana](maddraxiversum-britana-2556.md) erscheint Britana auf Z7 und Waals auf Z7 und Z8. Snoodonja steht auf Z8 und Z10. Die Tamms ist von Z9 bis Z12 beschriftet, Guunsay ab Z10 und Cornock ab Z11. Auf Z10 kommen Severn und Lyme Bay dazu. Der Test erscheint auf Z10 und Z11, das Tal des Todes auf Z11 und die Aaire bei Leeds auf Z12. Für Nordsee und Ärmelkanal gibt es zusätzliche Anker vor den Küsten. Auch bei mehreren passenden Ankern erscheint jeder Name höchstens einmal im Kartenausschnitt.

Auf der [Detailkarte der Alanta-See](maddraxiversum-alanta-see-2556.md) haben Nordsee, Alanta-See und [Kalter Sund](https://de.maddraxikon.com/index.php?title=Kalter_Sund&oldid=124359) auf Z7 bis Z12 Anker. Kalter Sund ersetzt dabei die frühere Bezeichnung „Ostsee“. Die Namen der Hydritenorte folgen dem gemeinsamen Schalter **Beschriftungen** sowie den [Ortsfiltern](../maddraxiversum-orte.md#alanta-see-und-randmeere). Wer eine Ortsart ausschaltet, blendet deren Namen auch an den zugehörigen Romanen aus.

Auf der [Detailkarte von Sveedi](maddraxiversum-sveedi-2556.md) hat der Landesname auf Z7 mehrere mögliche Positionen vom Süden bis ins Hochland. Pro Ausschnitt erscheint er höchstens einmal. Die Dreizehn Inseln tragen auf Z7 bis Z10 einen gemeinsamen Namen. Ab Z10 sind Eluu-Insel und Eisiger Sund beschriftet. Auf Z11 und Z12 ersetzen Königinneninsel, Astrid-Insel und Eselinsel den Gruppennamen. Die Erdhütte des Feuerrohrpriesters erhält einen [zweizeiligen Ortsnamen](../maddraxiversum-orte.md#pflege-des-katalogs).

Auf [Thul’Izela](maddraxiversum-thul-izela-2556.md) erscheint der Landesname auf Z7 bis Z9. Auf Z8 und Z9 stehen mehrere Positionen zur Wahl. Auf Z9 bis Z12 bezeichnet **Hvuravellir** den im Relief sichtbaren Vulkankegel. Bei Gipfeln mit `terrain: true` entfällt der zusätzliche Punkt. Der Abstand `gap` in Pixeln wächst mit dem sichtbaren Krater. Auf Z12 kann der Name nach links ausweichen. Für das Nordmeer gelten die üblichen Nebelgrenzen.

In [New York](maddraxiversum-new-york-2556.md) erscheint der Name des früheren Bundesstaats auf Z7 bis Z9. Nigaara Falls wird ab Z10 beschriftet, die Ziegeninsel ab Z12. Im Stadtgebiet von Nuu’ork erhalten Hudson, East River und Upper Bay Ausweichpositionen. Mit `avoidRoutes: true` prüft die Karte auch diese Gewässernamen gegen die sichtbaren Reiserouten. Die [Ortszeichen](../maddraxiversum-orte.md#new-york) bleiben unabhängig von der Beschriftung bedienbar.

Für [New Jersey](maddraxiversum-new-jersey-2556.md) enthält der Detailkatalog auf Z7 bis Z9 einen regionalen Schriftzug. Mit Nebel passt er auf Z8 und Z9 vollständig in den Bundesstaat. Im Norden und Süden stehen auf Z9 zwei alternative Positionen zur Wahl. Delaware River und Arthur Kill haben ab Z10 Anker, Raritan River ab Z11. Gewässernamen an der Grenze erscheinen nur bei ausreichender Sicht auf beide Ufer. Keloid Island gehört ab Z10 zum Grundzugang. Die Ortsnamen haben bei Kollisionen Vorrang.

[Sylvaania](maddraxiversum-sylvaania-2556.md) erscheint nach Freischaltung auf Z7 und Z8. Der bestehende Schriftzug auf Z6 gehört zur Weltansicht ohne Nebel. Die Alleghenys sind auf Z8 bis Z10 beschriftet, die Appalachen auf Z9 und Z10. Für die Alleghenys gibt es auf Z10 einen zweiten Anker. Der Eriesee hat einen Anker auf Z12. Die Namen von Oorvisto ab Z9, Morrow-See ab Z11 und Haasrobb Inn ab Z12 gehören zur Ortsebene. In Phillia hat der Ortsname ab Z8 Vorrang vor der Beschriftung von MX 27.

Für das [Nordmeer](maddraxiversum-nordmeer-2556.md) gibt es ab Z3 Meeresnamen und ab Z5 Anker für die Nebelinseln. Ab Z10 bezeichnet **Jammerberg** den 536 m hohen Gipfel auf Byorn. Bei Z12 bindet das optionale Feld `place` einen Geländenamen an das geöffnete Ortsblatt. Sein Wert ist der exakte Katalogname des Orts. So stehen etwa **Fort Nyflheim** und **Kaimauer** nur bei ausgewähltem Byornia auf der Karte. Dieselben Regeln für Kartennebel, Beschriftungsschalter, Lesbarkeit und Kollisionen gelten auch dort. In der Beringsee werden Anker in der nächstgelegenen sichtbaren Weltkopie gezeichnet. Überquert ein Text die Datumsgrenze, prüft der Server beide Teile des Textrechtecks.

### Pazifa-See

Die [Pazifa-See](maddraxiversum-pazifa-2556.md) trägt ab Z1 ihren Namen. Ab Z3 erscheinen die großen Inselgruppen und der Marianengraben, ab Z4 die Vulkaninsel und ab Z5 Iisboa, das Tal der Schiffe und Kalan Nauri. Die Gookal-See erhält ab Z7 einen schrägen Anker. Gar’onn’ek ersetzt auf Z9 den Namen Galapagos-Inseln im Ausschnitt von Isabela. Hawaii zählt durchgängig als Inselgruppe.

- `focus` gibt mit `lat`, `lon` und `zoom` das Ziel eines anwählbaren Namens an. Der Server prüft den Zielpunkt zusätzlich zum Textfeld. Bei aktiviertem Nebel entfällt ein verdecktes Ziel. Die Karte springt zur nächstgelegenen erlaubten Weltkopie.
- `scene` öffnet eine kurze Beschreibung mit Romanbeleg und festem Wiki-Link. Ein optionales `profile` zeigt den West-Ost-Schnitt durch den Ausschnitt. Bei vorhandenem `focus` führt eine Schaltfläche weiter zum Detail. Die Namen lassen sich mit Eingabe- und Leertaste bedienen. Das Abschalten von **Beschriftungen** entfernt auch die Beschreibungen.
- Auf Z12 bindet `place` die beiden Wohnkuppeln und den früheren Übergang an Sub’Sisco, das Leuchtgitter an Gilam’esh’gad und den Schelf an Igin’dir. Andere Geländeangaben wie die SEAHORSE und der versunkene Atollrand folgen direkt dem Beschriftungsschalter.

### Midaa-See und Südpolarmeer

Die [Midaa-See](maddraxiversum-midaa-2556.md) ist ab Z3 beschriftet. Die Hydriten nennen sie Maaris. Der zweite Name steht im Ortsblatt von Orbargol. Ab Z5 folgen Südpolarmeer und Ross-Meer. Der Name Schelfland führt über die Inselgruppe zu den Gründer- und Familieninseln ab Z10. Die dritte Insel der Familie Rozhkoi bleibt namenlos.

Auf Karimun steht das Gipfelzeichen am Aypayat-Berg. Der Bunker der Alten hat ab Z12 einen eigenen Anker. „Anleger“ und „Zwei Kuppeln“ erscheinen nur bei geöffnetem Ortsblatt von Samarco bzw. der Basis vor Mombassa. Alle Namen nutzen **Beschriftungen**. Bei engen Meerengen zählt das gesamte gedrehte Textrechteck einschließlich Rand. Ein Sprungziel unter dem Nebel wird entfernt.

### Übrige Meere und Inseln

Der [Entwurf der Randmeere](maddraxiversum-randmeere-2556.md) unterscheidet Arbeitsnamen und belegte Kartennamen. Die Bezeichnungen Irische See, St.-Georgs-Kanal und Bristolkanal dienen der Orientierung im Prüfblatt. Das Wasser bleibt auch ohne Namen sichtbar. Für den Namen „Nordpolarmeer“ öffnet das Schauplatzblatt eine zusätzliche Polansicht.

Die Nebelinseln im Nordmeer erscheinen auf Z5 und Z6. Ab Z9 bezeichnet „Nebelinseln“ die Inselgruppe von Königin Alta im Midmeer. Die beiden Einträge haben unterschiedliche Anker und Quellen. „Kirkall-Kaverne“ ist ab Z10 als beschrifteter Unterwasserschauplatz mit Tiefenprofil anwählbar. Rymaris und die Stationen verwenden die Ortszeichen der Hydriten. Alle Namen folgen dem gemeinsamen Schalter **Beschriftungen** und den Platzregeln für den Kartennebel.

## Darstellung und Platzbedarf

| Katalogwert | Schrift | Farbe |
| --- | --- | --- |
| `continent` | Figtree Bold in gesperrten Großbuchstaben | Gold `#ffe1a0` |
| `sea` | Source Serif 4 Medium Italic | Hellblau `#c2f2fc` |
| `island` | Source Serif 4 SemiBold | Elfenbein `#fff6db` |
| `country`, `region`, `landscape` | Figtree SemiBold | Elfenbein `#fff6db` |

Die [Kartenstile](../../resources/css/maddraxiversum-labels.css) geben jedem Namen eine dunkle Kontur und einen dezenten Schatten. Die Schriften werden lokal geladen. Die Maße gelten in CSS-Pixeln bei der jeweiligen nativen Zoomstufe.

1. Der [Controller](../../app/Http/Controllers/MaddraxiversumController.php) schützt `GET /maddraxiversum/karte/{layer}/beschriftungen` mit denselben Zugriffsregeln wie die Kacheln. `ittalya` ist der bestehende Routenname für alle freigegebenen Gebiete, `welt` die vollständige Adminansicht. Die Antworten sind privat und werden nicht im HTTP-Cache gespeichert.
2. [MaddraxiversumFog](../../app/Support/MaddraxiversumFog.php) projiziert den Anker in Web Mercator auf eine Welt von `256 × 2^Zoom` Pixeln. Das Textfeld ist `width` Pixel breit und `ceil(size × 1,25)` Pixel hoch. Um alle vier Seiten kommen **fünf Pixel Reserve** für Kontur und Abstand. In der Nebelansicht muss jeder Pixel dieses Feldes vollständig frei sein. Dieselbe geglättete Maske wie bei den Kacheln erfasst auch schmale Lücken, Inseln und Kachelgrenzen.
3. [Die Leaflet-Ebene](../../resources/js/maddraxiversum-labels.js) prüft den Kartenausschnitt, die Schalter, die Leaflet-Bedienelemente einschließlich Quellenangabe und bereits platzierte Namen. Der erste passende Eintrag gewinnt. Bei Konflikten entfällt der nachrangige Schriftzug vollständig. Verschieben, Zoomen und Größenänderungen lösen die Prüfung erneut aus.
4. Die Karte zeigt jeden Namen höchstens einmal. Auf der umlaufenden Weltkarte zählt die Kopie in der Nähe der Kartenmitte. Alaska und Hawaii liegen an ihrer geografischen Position. Die beiden eingerückten Ausschnitte in Figma sind nur Lesehilfen.

### Mehrere Positionen für denselben Namen

Pro Zoomstufe gibt es je Name einen Eintrag. Für lange Flüsse oder ausgedehnte Landschaften wie die [Eifel](maddraxiversum-doyzland-2556.md) stehen weitere Positionen unter `alternatives`. Sie übernehmen die Eigenschaften des ersten Eintrags, sofern sie keine eigenen Werte angeben. Der Server prüft jede Position einschließlich Drehung und Rand einzeln. Er entfernt verdeckte Positionen und macht die erste freie Position zum Hauptanker. Ohne freien Anker entfällt der Eintrag.

Der Browser probiert die Anker der Reihe nach. Beim Verschieben kann die Beschriftung des Großen Flusses so von Suizza zum Niederrhein wechseln. Sobald ein Name vollständig in eine freie Fläche des Ausschnitts passt, entfallen seine übrigen Positionen. Mit `uppercase` lässt sich ein Schriftzug wie Doyzland auf Z7 in Großbuchstaben setzen, ohne den Namen für den Abgleich zu ändern.

## Serverseitiger Cache

Liegt das Rechteck aus Anker und Schrift samt Sicherheitsrand vollständig innerhalb einer aufgedeckten Region, kann der Server die Beschriftung direkt freigeben. Dafür prüft er, ob auch mit einem zusätzlichen Pixel für Rundungen keine Kante der Kontur in dieses Rechteck reichen kann. An möglichen Grenzübertritten entscheidet wie bei den Kartenkacheln die vierfach aufgelöste Nebelmaske.

Bei Beschriftungen mit `region` muss das zugehörige [Land](../maddraxiversum-laender.md) freigeschaltet sein, auch wenn der Anker auf dem Wasser oder in einem anderen Land liegt. Laravel speichert den gefilterten Katalog für höchstens sieben Tage je Gebietskombination. Der Server prüft den Kartenzugang bei jedem Abruf. Die vollständige Weltansicht für Admins verwendet diesen Cache nicht. Beide HTTP-Antworten bleiben privat und tragen `Cache-Control: private, no-store`.

Der Cache-Schlüssel berücksichtigt den Inhalt von `labels.json`, die freigeschalteten Länder, ihre Umrisse, die Meeresflächen, den Index mit den Prüfsummen der Küstenmaske und den Rand `LABEL_MARGIN`. Bei Änderungen berechnet der Server den Katalog beim nächsten Abruf neu. Dafür ist kein manuelles Leeren des Caches nötig. Bei Änderungen der Berechnungsregeln, etwa der Formel für die Texthöhe, die Versionsnummer in `maddraxiversum.labels.fog.v5` im Controller erhöhen.

## Einen Namen pflegen

1. Im Maddraxikon prüfen, ob die Bezeichnung zur Region und zur Zeit nach der Katastrophe passt. Bei Varianten eine Form wählen und die Quelle unten mit Versionsnummer verlinken. Namen von Städten, Flüssen und Seen nicht auf einen Bundesstaat übertragen. Ungeklärte Fälle bleiben offen.
2. In [labels.json](../../resources/maps/maddraxiversum/labels.json) für jede gewünschte Zoomstufe genau einen Eintrag einfügen. Die Reihenfolge bestimmt die Priorität bei Kollisionen. Als Ausgangspunkt dienen größere Schriftgrade vor kleineren. Der Doyzland-Eintrag für Z5 sieht so aus.

```json
{
    "name": "Doyzland",
    "kind": "country",
    "lat": 49.38237,
    "lon": 9.75586,
    "width": 107,
    "size": 23,
    "spacing": 1.35
}
```

3. `lat` und `lon` sind geografische Breite und Länge des Schriftmittelpunkts in Dezimalgrad. Westen und Süden haben negative Vorzeichen. Der Anker darf je nach Maßstab variieren. Er beansprucht keine politische Grenzgenauigkeit. `size` bezeichnet den Schriftgrad, `spacing` die Laufweite. `width` ist die gemessene Breite der vollständigen Zeile einschließlich Laufweite und ohne Reserve. Breitere Ersatzschriften werden horizontal eingepasst.
4. Den Eintrag bei ein- und ausgeschaltetem Nebel am Desktop und auf einem schmalen Bildschirm prüfen. Bei Platzmangel einen besser geeigneten Anker wählen oder die erste Zoomstufe erhöhen. Die Nebelmaske bleibt davon unabhängig.
5. Bei Änderungen an Namen, Freigaben oder Prioritäten die Tests in [Pest](../../tests/Feature/MaddraxiversumControllerTest.php), [Vitest](../../tests/Vitest/maddraxiversum-labels.test.js) und [Playwright](../../tests/e2e/feature-lifecycle.spec.js) prüfen und bei Bedarf anpassen.

## Belege im Maddraxikon

- **Kontinente und Teilkontinente** · [Afra](https://de.maddraxikon.com/index.php?title=Afra&oldid=119604), [Aiaa](https://de.maddraxikon.com/index.php?title=Aiaa&oldid=122848), [Amraka](https://de.maddraxikon.com/index.php?title=Amraka&oldid=107176), [Antakis](https://de.maddraxikon.com/index.php?title=Antakis&oldid=124311), [Ausala](https://de.maddraxikon.com/index.php?title=Ausala&oldid=124018), [Euree](https://de.maddraxikon.com/index.php?title=Euree&oldid=124163), [Meeraka](https://de.maddraxikon.com/index.php?title=Meeraka&oldid=124432).
- **Meere und Ozeane** · [Alanta-See](https://de.maddraxikon.com/index.php?title=Alanta-See&oldid=124377), [Ärmelkanal](https://de.maddraxikon.com/index.php?title=%C3%84rmelkanal&oldid=124312), [Gomex-See](https://de.maddraxikon.com/index.php?title=Gomex-See&oldid=118091), [Kalter Sund](https://de.maddraxikon.com/index.php?title=Kalter_Sund&oldid=124359), [Karibik](https://de.maddraxikon.com/index.php?title=Alanta-See&oldid=124377#Karibik), [Midaa-See](https://de.maddraxikon.com/index.php?title=Midaa-See&oldid=124900), [Midmeer](https://de.maddraxikon.com/index.php?title=Midmeer&oldid=124444), [Nordmeer](https://de.maddraxikon.com/index.php?title=Nordmeer&oldid=124816), [Nordsee](https://de.maddraxikon.com/index.php?title=Nordsee&oldid=124379), [Pazifa-See](https://de.maddraxikon.com/index.php?title=Pazifa-See&oldid=123273).
- **Länder in Euree** · [Beljeq](https://de.maddraxikon.com/index.php?title=Beljeq&oldid=124262), [Britana](https://de.maddraxikon.com/index.php?title=Britana&oldid=124265), [Danmaak](https://de.maddraxikon.com/index.php?title=Danmaak&oldid=124332), [Doyzland](https://de.maddraxikon.com/index.php?title=Doyzland&oldid=124159), [Eirii](https://de.maddraxikon.com/index.php?title=Eirii&oldid=107074), [Espaana](https://de.maddraxikon.com/index.php?title=Espaana&oldid=116360), [Fraace](https://de.maddraxikon.com/index.php?title=Fraace&oldid=124251), [Ittalya](https://de.maddraxikon.com/index.php?title=Ittalya&oldid=124131), [Noorweje](https://de.maddraxikon.com/index.php?title=Noorweje&oldid=119733), [Oystraich](https://de.maddraxikon.com/index.php?title=Oystraich&oldid=107123), [Poolen](https://de.maddraxikon.com/index.php?title=Poolen&oldid=119179), [Skoothenland](https://de.maddraxikon.com/index.php?title=Skoothenland&oldid=123506), [Suizza](https://de.maddraxikon.com/index.php?title=Suizza&oldid=124152), [Sveedi](https://de.maddraxikon.com/index.php?title=Sveedi&oldid=124345), [Thul’Izela](https://de.maddraxikon.com/index.php?title=Thul%27Izela&oldid=124320).

### Meeraka

Die [Länderübersicht im Maddraxikon](https://de.maddraxikon.com/index.php?title=Meeraka&oldid=124432#L%C3%A4nder_und_St%C3%A4dte) und das [Figma-Verzeichnis](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=200-141) bilden die Grundlage. Auf Z6 erhalten 38 der 50 früheren US-Bundesstaaten einen Regionalnamen. Hawaii erscheint zusätzlich als Inselgruppe. Einige Zuordnungen folgen Ortsartikeln oder älteren Handlungsjahren. Eine ausdrückliche Nennung im Jahr 2556 liegt nur für einen Teil der Namen vor. Die Schrift sagt nichts über heutige Staatsgrenzen oder politische Zugehörigkeiten aus.

| Frühere Bezeichnung | Gewählte Schreibweise |
| --- | --- |
| Florida | [Floydaa](https://de.maddraxikon.com/index.php?title=Floydaa&oldid=124137) |
| Kalifornien | [Calfoonien](https://de.maddraxikon.com/index.php?title=Calfoonien&oldid=121633) |
| Kentucky | [Kentky](https://de.maddraxikon.com/index.php?title=Kentky&oldid=121104) |
| Louisiana | [Looisa](https://de.maddraxikon.com/index.php?title=Looisa&oldid=116601) |
| Maine | [Maiin](https://de.maddraxikon.com/index.php?title=Maiin&oldid=107086) |
| Pennsylvania | [Sylvaania](https://de.maddraxikon.com/index.php?title=Pennsylvania&oldid=124803) |
| Texas | [Texx](https://de.maddraxikon.com/index.php?title=Texx&oldid=119972) |
| Utah | [Utaa](https://de.maddraxikon.com/index.php?title=Utah&oldid=124367) |
| Wyoming | [Wooming](https://de.maddraxikon.com/index.php?title=Wyoming&oldid=121033) |

Für Louisiana ist auch Loisaana überliefert. Bei Utaa, Wooming und Sylvaania führen die Artikel die historischen Namen als Titel. Für die übrigen 30 Fälle bleibt die Schreibweise erhalten.

- [Alabama](https://de.maddraxikon.com/index.php?title=Alabama&oldid=120338), [Alaska](https://de.maddraxikon.com/index.php?title=Alaska&oldid=123698), [Arizona](https://de.maddraxikon.com/index.php?title=Arizona&oldid=121072), [Colorado](https://de.maddraxikon.com/index.php?title=Colorado&oldid=118907), [Georgia](https://de.maddraxikon.com/index.php?title=Georgia&oldid=117795), [Hawaii](https://de.maddraxikon.com/index.php?title=Hawaii&oldid=121846), [Idaho](https://de.maddraxikon.com/index.php?title=Idaho&oldid=121074), [Illinois](https://de.maddraxikon.com/index.php?title=Illinois&oldid=120340), [Indiana](https://de.maddraxikon.com/index.php?title=Indiana&oldid=107213), [Kansas](https://de.maddraxikon.com/index.php?title=Kansas&oldid=121070), [Maryland](https://de.maddraxikon.com/index.php?title=Maryland&oldid=123503), [Massachusetts](https://de.maddraxikon.com/index.php?title=Massachusetts&oldid=118488), [Minnesota](https://de.maddraxikon.com/index.php?title=Minnesota&oldid=124424), [Mississippi](https://de.maddraxikon.com/index.php?title=Mississippi_%28Staat%29&oldid=120151), [Montana](https://de.maddraxikon.com/index.php?title=Louyos&oldid=122949).
- [Nebraska](https://de.maddraxikon.com/index.php?title=Nebraska&oldid=117499), [Nevada](https://de.maddraxikon.com/index.php?title=Nevada&oldid=116457), [New Jersey](https://de.maddraxikon.com/index.php?title=New_Jersey&oldid=124425), [New Mexico](https://de.maddraxikon.com/index.php?title=New_Mexico&oldid=123860), [North Carolina](https://de.maddraxikon.com/index.php?title=North_Carolina&oldid=120334), [North Dakota](https://de.maddraxikon.com/index.php?title=North_Dakota&oldid=118705), [Ohio](https://de.maddraxikon.com/index.php?title=Ohio&oldid=107215), [Oklahoma](https://de.maddraxikon.com/index.php?title=Oklahoma&oldid=117522), [Oregon](https://de.maddraxikon.com/index.php?title=Oregon&oldid=117794), [South Carolina](https://de.maddraxikon.com/index.php?title=South_Carolina&oldid=120333), [South Dakota](https://de.maddraxikon.com/index.php?title=South_Dakota&oldid=118080), [Tennessee](https://de.maddraxikon.com/index.php?title=Tennessee&oldid=121132), [Virginia](https://de.maddraxikon.com/index.php?title=Virginia&oldid=118692), [Washington](https://de.maddraxikon.com/index.php?title=Washington_%28Bundesstaat%29&oldid=118464), [West Virginia](https://de.maddraxikon.com/index.php?title=West_Virginia&oldid=118410).

Montana ist über die Herkunft von [Louyos](https://de.maddraxikon.com/index.php?title=Louyos&oldid=122949) belegt. Für Colorado wurde der unplausible Breitengrad von 339° durch eine Position im ehemaligen Bundesstaat ersetzt. Hawaii wird als Inselgruppe beschriftet.

### Elf offene Fälle

- [Missouri](https://de.maddraxikon.com/index.php?title=Missouri&oldid=115080) lässt den Fortbestand des Namens offen. Der Artikel zur [Trans-Meeraka-Linie](https://de.maddraxikon.com/index.php?title=Trans-Meeraka-Linie&oldid=123448) verwendet ihn für die 2556 eröffnete Bahnlinie.
- [Nuu’ork](https://de.maddraxikon.com/index.php?title=Nuu%27ork&oldid=124742) bezeichnet die Stadt. Der Artikel zum [Bundesstaat New York](https://de.maddraxikon.com/index.php?title=New_York_(Bundesstaat)&oldid=124738) liefert den geografischen Namen für die Detailkarte. Der Beleg bei [Millevillage](https://de.maddraxikon.com/index.php?title=Millevillage&oldid=120284) bezieht sich auf den Michigansee. Er liefert keinen Namen für den Staat Michigan.
- Für [Arkansas](https://de.maddraxikon.com/index.php?title=Arkansas&oldid=121083), [Connecticut](https://de.maddraxikon.com/index.php?title=Connecticut&oldid=121081), [Delaware](https://de.maddraxikon.com/index.php?title=Delaware&oldid=121082), [New Hampshire](https://de.maddraxikon.com/index.php?title=New_Hampshire&oldid=121084) fehlt ein eindeutiger Beleg für die Weiterverwendung als Regionalname nach der Katastrophe.
- Für Iowa, Rhode Island, Vermont und Wisconsin fehlt bislang ein belastbarer Regionalname.
