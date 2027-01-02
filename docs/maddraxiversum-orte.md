# Orte auf der Maddraxiversum-Karte

Der [Ortskatalog](../resources/maps/maddraxiversum/places.json) enthält 606 Orte für das Kartenjahr 2557. Zu den 21 Orten in Ittalya, fünf in Suizza, 55 in Doyzland, vier in Beljeq, 17 in Fraace und 46 in Britana kommen 36 Orte in der [Alanta-See und ihren Randmeeren](plans/maddraxiversum-alanta-see-2556.md), 13 in [Sveedi und auf den Dreizehn Inseln](maddraxiversum-inseln.md), drei auf [Thul’Izela](plans/maddraxiversum-thul-izela-2556.md), sieben in [New York](plans/maddraxiversum-new-york-2556.md), drei in [New Jersey](plans/maddraxiversum-new-jersey-2556.md), zwölf in [Sylvaania](plans/maddraxiversum-sylvaania-2556.md), sieben im [District of Columbia](maddraxiversum-waashton.md), acht in [Maryland](maddraxiversum-maryland.md), acht in [Floydaa](maddraxiversum-floydaa.md), 19 in [Virginia](maddraxiversum-virginia.md), fünf in [Tennessee](maddraxiversum-tennessee.md), sechs in [North Carolina](maddraxiversum-north-carolina.md), zwei in [South Carolina](maddraxiversum-south-carolina.md), vier in [Georgia](maddraxiversum-georgia.md), zehn in [Texx](maddraxiversum-texx.md), zwei in [Arkansas](maddraxiversum-arkansas.md), 22 in [New Mexico](maddraxiversum-new-mexico.md), sieben in [Oklahoma](maddraxiversum-oklahoma.md), 13 in [Arizona](maddraxiversum-arizona.md), sieben in [Nevada](maddraxiversum-nevada.md), 45 in [Calfoonien](maddraxiversum-calfoonien.md), einem in [Oregon](maddraxiversum-oregon.md), drei in [Washington](maddraxiversum-washington.md), drei in [Britisch-Kolumbien](maddraxiversum-britisch-kolumbien.md), 16 im [Yukon-Territorium](maddraxiversum-yukon.md), sieben in [Alaska](maddraxiversum-alaska.md), zwei in [Tschukotka](maddraxiversum-tschukotka.md), acht in den [Nordwest-Territorien](maddraxiversum-nordwest-territorien.md), neun in der [Oblast Magadan](plans/maddraxiversum-magadan-2556.md), acht in der [Oblast Tjumen](plans/maddraxiversum-tjumen-2556.md), sechs in der [Republik Komi](plans/maddraxiversum-komi-2556.md), sieben in der [Region Perm](plans/maddraxiversum-perm-2556.md), vier in der [Oblast Swerdlowsk](plans/maddraxiversum-swerdlowsk-2556.md), 31 in [Poolen](plans/maddraxiversum-poolen-2556.md), 75 am [Kratersee](plans/maddraxiversum-kratersee-2556.md) und in seinen Anrainergebieten, drei im [Nordmeer](plans/maddraxiversum-nordmeer-2556.md), sieben in der [Pazifa-See](plans/maddraxiversum-pazifa-2556.md), zwölf an der [Midaa-See und am Südpolarmeer](plans/maddraxiversum-midaa-2556.md) und 19 an den [übrigen Meeren](plans/maddraxiversum-randmeere-2556.md). Die Zeichen folgen dem [freigegebenen Entwurf für Ittalya](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=330-205). Jedes Ortsblatt nennt die Romanstellen oder den Kartenbeleg. Der Katalog hält die verwendete Maddraxikon-Fassung im Link oder im Feld `oldid` fest.

Ab Z13 ergänzt die [illustrierte Karte von Millan und Umgebung](maddraxiversum-millan.md) die Weltkarte um 36 lokale Ortsblätter. Millan und Montsaa bleiben im bisherigen Weltkatalog enthalten.

## Verbindlich für neue Kartenbereiche

Geografische Inhalte erscheinen beim Verschieben und Zoomen auf der gemeinsamen Weltkarte. Eine neue Region ergänzt Gelände, Beschriftungen, Ortsmarker und die Freigabe über den Kartennebel. Die Kartensteuerung bleibt für gemeinsame Funktionen wie Ebenen und Reiserouten reserviert. Auch nach einem Gebietskauf bleiben Mittelpunkt und Zoom erhalten.

- Die Zoomfolgen in Figma beschreiben den Detailgrad der Weltkarte. Prüfe jede Stufe am selben Ort und den Übergang in die Nachbarregion.
- Ortsnamen und Marker öffnen das Ortsblatt. **Auf der Karte vergrößern** zentriert den Ort auf Z12. Die Nutzung setzt weder Ortssuche noch Reisezyklus voraus.
- Texte und Quellen gehören ins Ortsblatt. Für mehrere Themen verweist `mapTopic` auf den passenden Eintrag eines geschützten Katalogs mit `worldMap: true` und `planAtlas` auf dessen Kennung. **Hintergrund und Quellen** lädt die Texte bei Bedarf. Der Themenwechsel lässt die Karte stehen.
- Ein separater Plan erfordert einen Inhalt, den die Weltkarte nicht zeigt, etwa einen historischen Grundriss, einen Bunker oder einen Querschnitt. Dafür verknüpft `cityPlan` den Ortsmarker mit der Zeichnung. Der Plan öffnet sich erst nach ausdrücklicher Auswahl. Beim Schließen kehrt der Fokus ins Ortsblatt zurück.
- Prüfe den Kauf auf der Karte, die gesperrte Nachbarregion, freie Navigation bis Z12, Filter und Tastaturbedienung auf Desktop und Mobilgeräten. Die [Browsertests](../tests/e2e/feature-lifecycle.spec.js) zeigen den Ablauf.

Die älteren Stadtpläne mit eigenen Ortsmarken, historischen Ansichten oder Schnitten bleiben am jeweiligen Ort erreichbar. Bei acht früheren Landschaftsausschnitten in [Floydaa](maddraxiversum-floydaa.md) und [Virginia](maddraxiversum-virginia.md) enthält das Ortsblatt den Begleittext. Bei Millan, Züri, Landán, Parii, Coellen, Bryssels und den Dreizehn Inseln führt das Zoomen über Z12 direkt in die Detailstufen derselben Karte.

## Persönlicher Kartennebel

Jeder Ort gehört über `region` zu einem Land, zum Meer (`sea`) oder zur vollständigen Weltansicht (`world`). Der [Grundzugang](maddraxiversum-laender.md) zeigt 71 Ortsblätter. Davon gehören 21 zu Ittalya und 50 zu den freien Meeren und Inseln. Unter den Meeresorten sind 14 Hydritenstädte, drei verlassene Städte und sieben Stationen. Mit Sveedi allein sind 84 Orte zugänglich, mit allen 50 Ländern 569. Weitere 37 Orte, darunter Amerdaam und die Landorte in Danmaak, bleiben der Weltansicht ohne Nebel vorbehalten.

Für die Freigabe müssen die Zuordnung und der Anker passen. Der Server filtert auch `nearby` und verwendet bei Bedarf eine Kurzfassung aus `fogText`, solange die dort unter `requires` genannte Region fehlt. Wiki-Städte werden über Namen, Aliasse und Koordinaten geprüft. Eine unbekannte Stadt auf einer Wasserfläche erhält dadurch keine Freigabe. Admins können nach dem Grundkauf alle 606 Ortsblätter ohne Nebel sehen.

## Kartenebenen

- **Städte** schaltet Stadt, Ruinenstadt, Wasserstadt und früheren Standort gemeinsam. Unter **Ortsarten** kann man die vier Typen einzeln filtern. Eine Hafenstadt zählt als Stadt. Einzelne Schauplätze (`site`) folgen direkt dem Hauptschalter **Städte**.
- **Hydritenorte** schaltet die Unterwasserorte unabhängig von den Städten an der Oberfläche. Die aufklappbare Gruppe bietet eigene Schalter für **Städte** (`hydrit`), **Verlassene Städte** (`abandoned`) und **Stationen** (`station`). Der Hauptschalter behält die Auswahl der Untergruppen bei. Die Gruppe bleibt im passenden Ausschnitt auch bei ausgeschaltetem Hauptschalter verfügbar.
- **Wiki-Städte** steht ausschließlich Admins des Mitglieder-Teams zur Verfügung. Beim Einschalten lädt die Karte die alten braunen Stadtmarker aus dem Maddraxikon. Sie sind bei jedem Aufruf zunächst ausgeblendet. Die Berechtigung gilt auch für den direkten Datenabruf und für Feedback-Links. In der Prüfansicht gelten die gemeldeten Freischaltungen und Missionslinks bleiben ausgeblendet. Die reguläre Ebene **Städte** steht allen mit Kartenzugang zur Verfügung.
- **Bunker** und **Techno-Gemeinschaften** sind unabhängig von den Städten. Die Grotta Gigante und St. Genis Laval erscheinen jeweils einmal, solange mindestens einer dieser beiden Schalter aktiv ist. Die zwei Schutzorte in Suizza gehören allein zum Filter **Bunker**.
- **Beschriftungen** schaltet die Ortsnamen zusammen mit den [geografischen Namen](plans/maddraxiversum-beschriftungen-2556.md). Ein ausgeblendetes Zeichen verliert auch seinen Namen. Ein Zeichen ohne Namen bleibt anklickbar.
- Die rechte Leiste zeigt die zusätzlichen Filter, sobald ein katalogisierter Ort im Kartenausschnitt seine Zoomstufe erreicht. Die Auswahl bleibt auf dem Gerät gespeichert. Auf kleinen Bildschirmen sind die Ortsarten zunächst eingeklappt.
- Ein Klick auf Zeichen oder Namen öffnet das Ortsblatt. Die Zeichen lassen sich auch mit Tab erreichen und mit Enter oder der Leertaste öffnen. Escape schließt das Blatt.

## Ortssuche

Die Lupe unter den Zoomknöpfen öffnet die Suche nach Orten und Landschaften. Sie kostet einmalig **50 Baxx** und ist unter `/belohnungen` sowie direkt in der Karte erhältlich ([Kauf und Verwaltung](maddraxiversum-laender.md#kaufen-und-verwalten)). Bis zum Kauf trägt die Lupe ein Schloss.

- **Umfang:** alle Orte mit Ortsblatt und alle frei stehenden Kartennamen wie Meere, Inseln, Gebirge und Länder. Beschriftungen, die zu einem geöffneten Ortsblatt gehören, zählen nicht dazu. Gefunden werden auch abweichende Schreibweisen aus dem Maddraxikon und heutige Namen: „Köln“ und „koeln“ führen nach Coellen, „Alpen“ zum Eisgebirge.
- **Reihenfolge:** zuerst der vollständige Name, dann Namen mit passendem Anfang, danach passende Wortanfänge und zuletzt Treffer innerhalb eines Worts. Bei gleichem Rang steht der Kartenname vor einem anderen Namen. Gesucht wird ab zwei Buchstaben, die Liste zeigt höchstens acht Treffer.
- **Sprung zum Ort:** Die Karte zoomt nur so weit wie nötig und öffnet das Ortsblatt. Ist die Ortsart ausgeblendet, wird sie wieder eingeschaltet. Bei einem noch gesperrten Zeichen im freigelegten Meer springt die Karte dorthin, ohne den Kauf zu öffnen.
- **Sprung zur Landschaft:** Die Karte wählt eine Zoomstufe, auf der der Name steht, und markiert die Stelle bis zum nächsten Zoomen mit einem Ring.
- **Gesperrte Gebiete:** Die Suche kennt nur, was der Server für diese Karte ausliefert. Zu gesperrten Orten nennt sie keine Namen, sondern weist allgemein auf die Freischaltung hin. Die heutigen Namen liefert der Server erst nach dem Kauf der Suche.

Der [Suchindex](../resources/js/maddraxiversum-search-index.js) entsteht im Browser beim ersten Öffnen. Die [Oberfläche](../resources/js/maddraxiversum-search.js) greift nur über `searchable()` und `show()` auf die Orte und über `catalog()` auf die Beschriftungen zu.

## Ittalya

| Ab Zoom | Hinzukommende Orte |
| --- | --- |
| 7 | Caglaari, Latinaa, Paleemo, Pompeei, Rooma |
| 8 | Bolluna, Ferrara, Florenz, Genuu, Mantua, Millan, Modena, Parma, Triest, Virruna |
| 10 | Livorno, Luucca, Piisa |
| 11 | Montsaa |
| 12 | Grotta Gigante, Montrejala |

### Redaktionelle Entscheidungen

**Rooma** hat einen Anker am Standort des [Rom der Cesaren-Welt](https://de.maddraxikon.com/index.php?title=Rom_(Cesaren-Welt)&oldid=123641). 2557 kennzeichnet die Sanduhr die leere Fläche. Die Jahresauswahl zeigt im Ortsblatt Rooma 2516, das ausgetauschte Rom 2549 und den früheren Standort 2557. Die Grundkarte und das Ortszeichen bleiben dabei auf 2557.

**Triest** bezeichnet allein die Hafenstadt. Die Position des Refugiums folgt der [Grotta Gigante bei Borgo](https://catastogrotte.regione.fvg.it/scheda/2-Grotta_Gigante). Der Sprung im Ortsblatt von Triest führt zur Grotte. [Rymaris](https://de.maddraxikon.com/index.php?title=Rymaris&oldid=124697) liegt in der südlichen Aadrya und gehört ab Z7 zu den Hydritenorten. Auf Z12 zeigt das Ortsblatt den Schnitt durch die Stadt.

**Paleemo** trägt das Ruinenzeichen. Die Hafen- und Handelsgeschichte steht im Ortsblatt. Der Bautyp gibt keine Auskunft darüber, ob Menschen in einer Ruine leben.

## Suizza

| Ab Zoom | Ort | Einordnung und Beleg |
| --- | --- | --- |
| 7 | [Züri](https://de.maddraxikon.com/index.php?title=Z%C3%BCri&oldid=124614) | Ruinenstadt. MX 8 beschreibt Bewohner im Jahr 2516. Die Besiedlung 2557 bleibt offen. „Züri erkunden“ öffnet die [Karte am Eingang zur Gruft](maddraxiversum-zueri.md). |
| 8 | [Baasel](https://de.maddraxikon.com/index.php?title=Baasel&oldid=107347) | Ruinenstadt an der Grenze zu Doyzland. MX 24 belegt Laborräume unter dem Stadtrand. |
| 8 | [Geneeva](https://de.maddraxikon.com/index.php?title=Geneeva&oldid=124156) | Stadt am Kleinen Meer. Die Evakuierung im Februar 2546 betrifft das Dorf [Poorta](https://de.maddraxikon.com/index.php?title=Poorta&oldid=119235) auf dem ehemaligen Flughafengelände. |
| 12 | [Bunker de Broglies](https://de.maddraxikon.com/index.php?title=Broglianer-Tempel&oldid=124530) | Unter der 2516 zerstörten Villa. Der Marker folgt der Tempelruine 15 bei 47,3338° N, 8,5298° O. Die [frühere Schätzung](plans/reiserouten/1-Euree.md) lag bei 47,31° N und 8,55° O mit etwa 6 km Spielraum. |
| 12 | [Schutzraum Russin](https://de.maddraxikon.com/index.php?title=Barrage_de_Verbois&oldid=124529) | MX 368 verortet ihn beim Rathaus. Als Näherung dienen die Koordinaten von [Russin](https://de.maddraxikon.com/index.php?title=Russin&oldid=118198). Die Position des Kraftwerks liegt weiter östlich. |

Die drei Stadtpositionen stammen aus den jeweiligen Ortsartikeln. Für die beiden Schutzorte gibt es keinen Beleg für eine 2557 ansässige Techno-Gemeinschaft. Die [Goldene Gruft](https://de.maddraxikon.com/index.php?title=Goldene_Gruft&oldid=124531) gehört zum Ortsblatt von Züri. Im Mai 2516 bewohnte die Nüssli-Sippe den früheren Tresor der Nationalbank.

### Rund um das Kleine Meer

- **[Versoix](https://de.maddraxikon.com/index.php?title=Versoix&oldid=124613)** war 2546 ein Fischerdorf und Sitz der Wächter des Sees. 2547 lebten rund 200 Menschen hinter einer Palisade auf höherem Gelände. Für den neuen Standort fehlen genaue Koordinaten. Das Ortsblatt von Geneeva unterscheidet den Umzug wegen des steigenden Seespiegels von der Evakuierung Poortas.
- **[CERN](https://de.maddraxikon.com/index.php?title=CERN&oldid=124612)** war eine Forschungsanlage bei Meyrin. Die Bruderschaft, die den unterirdischen Teil wartete, wurde 2545 getötet. Für 2557 ist dort keine Techno-Gemeinschaft belegt. Das Ortsblatt des Schutzraums in Russin erklärt die Verbindung zum Kraftwerk. Die Strahlung des Wurmlochs erreichte 2546 Poorta. Da das Wurmloch später abtransportiert wurde, entfällt ein fester Gefahrenkreis auf der [Grundkarte](plans/maddraxiversum-suizza-2556.md).
- **[SANDOR II](https://de.maddraxikon.com/index.php?title=SANDOR_II&oldid=124615)** lag rund 20 Meter unter der Seeoberfläche. Lemarr zerstörte das Labor im Mai 2516. Der Romanbericht zu MX 7 beschreibt das Ereignis. Der Marker bleibt bei Raroks Fischerdorf, dessen Lage im [Reiseplan](plans/reiserouten/1-Euree.md) geschätzt ist. Für das Labor selbst fehlen Koordinaten.

### Weitere Wiki-Treffer

Neben Versoix sind [Aire-la-Ville](https://de.maddraxikon.com/index.php?title=Aire-la-Ville&oldid=118202), [Meyrin](https://de.maddraxikon.com/index.php?title=Meyrin&oldid=118204), Poorta und Russin als Dörfer beschrieben. Bei Russin geben der eigene Ortsartikel und [MX 368](https://de.maddraxikon.com/index.php?title=Die_Gott-Maschine&oldid=122767) den Ausschlag gegenüber der einzelnen Bezeichnung „Städtchen“ im Artikel zu Aire-la-Ville. [Flühli](https://de.maddraxikon.com/index.php?title=Fl%C3%BChli&oldid=118197) und [Sankt Moritz](https://de.maddraxikon.com/index.php?title=Sankt_Moritz&oldid=124157) sind nur als Herkunfts- bzw. Urlaubsort belegt. Diese sieben Treffer erhalten kein Stadtzeichen. Der Abgleich mit den [Autorenfehlern](https://de.maddraxikon.com/index.php?title=Autorenfehler&oldid=124230) ergab dazu keine Korrektur.

## Doyzland

Die [Detailkarte von Doyzland](plans/maddraxiversum-doyzland-2556.md) zeigt 29 Städte, 17 Ruinenstädte, die versunkene Hafenstadt Lybekk, den früheren Standort Schwangau und sieben Bunkeranlagen. Für keine der Anlagen ist 2557 eine aktive Techno-Gemeinschaft gesichert. Deshalb erscheinen sie ausschließlich unter **Bunker**.

| Ab Zoom | Hinzukommende Orte |
| --- | --- |
| 7 | Ambuur, Berlin, Coellen, Ethera, Laabsisch, Lybekk |
| 8 | Aarachne, Barreut, Breemen, Dysdoor, Flenbuur, Fraantu, Karlsruhe, Münsta, Nunbeeg, Pottsdam, Stralsund, Stugaart, Treveer, Tysburk, Vreybürg, Wissmar |
| 9 | Braandburg, Confluenta, Constanz, Cuxhaven, Dreesen, Kiel, Luukwald, Poruzzia, Ratzeburg, Reinsbeeg, Schwangau, Trittau, Waldsasse, Wewelsburg, Xanten |
| 10 | Baarmen, Bochum, Elfenfeld, Essen, Luutwiksfeld, Neuwied, Reinkenhaag, Remaajen, Remseyd, Siegburg, Swelm |
| 11 | Neue Speicherstadt |
| 12 | Bunker bei Laabsisch, Bunker Lybekk, Bunker Tysburk, Hardt-Bunker, Marienthal, Orguudoos Höllentor |

### Zeitstand und Lage

- [Berlin aus der Hexenjäger-Welt](https://de.maddraxikon.com/index.php?title=Berlin_%28Hexenj%C3%A4ger-Welt%29&oldid=124627) liegt am früheren Standort Beelinns. Die Berichte zu MX 11, 34 und 93 behalten den damaligen Namen. Ab Z7 übernimmt das Ortszeichen die Beschriftung mit „Berlin“. Auch [Coellen](https://de.maddraxikon.com/index.php?title=Coellen_%28Coellen-Welt%29&oldid=124618) erhält nach dem Austausch nur ein Zeichen.
- Bei [Lybekk](https://de.maddraxikon.com/index.php?title=Lybekk&oldid=124369) zählt der spätere Untergang der Hafenstadt. Die Sanduhr bei [Schwangau](https://de.maddraxikon.com/index.php?title=Schwangau&oldid=114995) bezeichnet die überwachsene Stadtfläche.
- Im Tal der [Wuppoh](https://de.maddraxikon.com/index.php?title=Wuppoh&oldid=124576) teilen sich drei Wiki-Einträge eine Koordinate. Die Karte nähert ihre Lage anhand der Ortsbeschreibungen an. Baarmen liegt beim Alten Markt, Elfenfeld weiter westlich und der [Hardt-Bunker](https://de.maddraxikon.com/index.php?title=Hardt-Bunker&oldid=124567) dazwischen.
- In [Tysburk](https://de.maddraxikon.com/index.php?title=Tysburk&oldid=124633) teilen Stadt und Bunker den geografischen Anker. Eine kurze Linie verbindet das versetzte Bunkerzeichen mit dem Anker. Beide Ortsblätter lassen sich einzeln öffnen.

## Beljeq

Die [Detailkarte](plans/maddraxiversum-beljeq-2556.md) und das [Prüfblatt in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=390-314) unterscheiden vier Orte.

| Ab Zoom | Ort | Darstellung für 2557 |
| --- | --- | --- |
| 7 | [Bryssels](https://de.maddraxikon.com/index.php?title=Bryssels&oldid=124637) | Der einzige Ortsmarker liegt bei den Himmelskugeln aus MX 15. Das bewohnte Dorf ist eine Annahme für 2557. MX 15 bleibt separat anklickbar. Das überwachsene Zentrum von Brüssel erscheint als 25 ausschließlich im [Detailatlas](maddraxiversum-bryssels.md). |
| 8 | [Antwerpen](https://de.maddraxikon.com/index.php?title=Antwerpen&oldid=124264) | Ruinenstadt. Der unbeantwortete Funkruf von Terry Nash im November 2514 lässt die Besiedlung offen. |
| 10 | [Moong](https://de.maddraxikon.com/index.php?title=Moong&oldid=124638) | Das Dorf mit 30 bis 40 Hütten gehört zum Filter **Stadt**. Das kleinere Zeichen behält die normale Klickfläche. Das Ortsblatt führt bei aktivem Bunkerfilter zu Milans Bunker. |
| 12 | [Milans Bunker](https://de.maddraxikon.com/index.php?title=Moong&oldid=124638) | Eigener Bunkermarker bei 50,464464° N und 4,0544° O. Die Position liegt rund 1,08 km östlich des [Schatoo Dafree](https://de.maddraxikon.com/index.php?title=Schatoo_Dafree&oldid=114870). Das Ortsblatt kennzeichnet die Lage als Annäherung. |

[Ostende](https://de.maddraxikon.com/index.php?title=Ostende&oldid=119219) ist nur für 2009 belegt. Der historische Punkt erscheint ausschließlich auf dem Prüfblatt. Auch bei eingeschalteten Wiki-Städten bleibt er ausgeblendet. Das Schatoo, Milans Villa und die namenlosen Ruinen im Wald erhalten keine eigenen Ortszeichen.

## Fraace

Im [Ortsvergleich in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-434) sind 15 der 23 Einträge der [Städteliste](https://de.maddraxikon.com/index.php?title=Vorlage%3ANavigationsleiste_St%C3%A4dte_in_Fraace&oldid=124250) für die [Detailkarte](plans/maddraxiversum-fraace-2556.md) ausgewählt. Zwei weitere Zeichen stehen für [Bunkeranlagen](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=408-437).

| Ab Zoom | Stadt oder Hafenstadt | Ruinenstadt | Weitere Zeichen |
| --- | --- | --- | --- |
| 7 | Caalaj, Liion, Marseii, Bordoo | Parii | |
| 8 | Noont, Toluu, Toulon | Straßburg, Le Havre | |
| 9 | Dunkerque, Grenoble, Dijon | Mühlhausen | |
| 10 | | | Niec als früherer Standort |
| 12 | | | Bunker Le Havre und St. Genis Laval |

- In [Parii](https://de.maddraxikon.com/index.php?title=Parii_%28Taratzen-Welt%29&oldid=124641) steht seit 2549 die Ruine aus der Taratzen-Welt. Die frühere Stadt und ihr Bunker erhalten kein zweites Zeichen. Ab Z7 übernimmt der Ort den Namen von MX 14. Die Romannummer bleibt anwählbar. „Parii erkunden“ öffnet die [Stadtkarte an der Seine](maddraxiversum-parii.md) mit 34 Ortsblättern, der Wallübersicht und zwei Gebäudeschnitten. Der Zugang gehört zur Freischaltung von Fraace.
- [Niec](https://de.maddraxikon.com/index.php?title=Niec&oldid=124420) liegt im 2550 ausgetauschten Gebiet um Monacco. Die Sanduhr kennzeichnet die frühere Siedlung.
- Das Ortsblatt von [Le Havre](https://de.maddraxikon.com/index.php?title=Le_Havre&oldid=124249) führt zum [verlassenen Bunker](https://de.maddraxikon.com/index.php?title=Community_Le_Havre&oldid=108105). Stadt und Anlage haben eigene Koordinaten. Der Schalter **Bunker** steuert die Anlage.
- Von [Liion](https://de.maddraxikon.com/index.php?title=Liion&oldid=107419) führt der Sprung zu [St. Genis Laval](https://de.maddraxikon.com/index.php?title=St._Genis_Laval&oldid=108125). Der bewohnte Bunker unter dem Observatorium trägt das violette Zeichen der Gemeinschaft. Für Caalaj und Dunkerque fehlt ein eigener belegter Anlagenstandort.
- Amboise, Boulogne-sur-Mer, Ferney, Metz, Reims, Verdun, Versailles und Wimereux sind nur für frühere Ereignisse belegt. Auch bei eingeschalteten Wiki-Städten erscheinen sie 2557 ohne Ortszeichen.

## Britana

Die [Detailkarte von Britana](plans/maddraxiversum-britana-2556.md) umfasst die 39 Orte der [Städteliste](https://de.maddraxikon.com/index.php?title=Vorlage%3ANavigationsleiste_St%C3%A4dte_in_Britana&oldid=124304) und sieben Bunker. Die Prüfblätter in Figma zeigen [die erste Ortsgruppe](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=424-488), [die weiteren Orte](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=424-491), [die Bunker](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=424-494) und [die Lage der Zeichen](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=424-497).

| Ab Zoom | Städte und Siedlungen | Ruinenstädte | Weitere Zeichen |
| --- | --- | --- | --- |
| 7 | Plymeth, Caadiff | Landán, Birmingham, Leeds, Newcastle | |
| 8 | Levapul, Hivernal City, Dover, Holyhead, Swansea, Sainpeert | Salbuur, Saamton, Bwistol, Scheffeld | |
| 9 | Chatham, Portsmouth, Oxford, Lowestowt | Folkestone, Canterbury, Brighton, Luton, Newark, Cheltenham, Swindon | Falmouth und Bedford als frühere Standorte |
| 10 | Amees, Basingsloke, Bath, Sidemouth, Yeovil, Waatfoord, Southend, Dorf der Technos | Ramsgate, Farnham | |
| 12 | | | Bunker London, Salisbury, Leeds, Birmingham und Sureei sowie Subplymouth I und II |

- Der Punkt für [Landán](https://de.maddraxikon.com/index.php?title=Land%C3%A1n&oldid=124642) liegt etwa 330 m nordwestlich der Wiki-Koordinaten am Ufer der Tamms. Das Ortsblatt führt zum [Bunker London](https://de.maddraxikon.com/index.php?title=Community_London&oldid=124643) bei Westminster Hall. Der Romanmarker von MX 17 bleibt separat anwählbar. „Landán erkunden“ öffnet die [Stadtkarte](maddraxiversum-landan.md) am Kratersee. „Bunkertor erkunden“ springt vom zweiten Weltmarker direkt zum Ortsblatt 29. Beide nutzen die Freischaltung von Britana.
- [Britana](https://de.maddraxikon.com/index.php?title=Britana&oldid=124265) erwähnt die Ruinen von Birmingham. Für Stadt und [Bunker](https://de.maddraxikon.com/index.php?title=Community_Birmingham&oldid=120864) ist nur ein gemeinsamer Anker belegt. Auf Z12 verbindet eine Linie das versetzte Bunkerzeichen mit diesem Anker.
- Bei [Leeds](https://de.maddraxikon.com/index.php?title=Community_Leeds&oldid=124650) gibt die ausführliche Beschreibung in MX 279 am Bridgewater Place den Ausschlag gegenüber der Kathedrale in MX 98. Für den [Bunker Salisbury](https://de.maddraxikon.com/index.php?title=Community_Salisbury&oldid=124644) zählt der Zugang bei [Stonehenge](https://de.maddraxikon.com/index.php?title=Stonehenge&oldid=124646).
- Das Ortsblatt von [Plymeth](https://de.maddraxikon.com/index.php?title=Plymeth&oldid=124647) führt zu beiden Bunkern. Die Lage von [Subplymouth I](https://de.maddraxikon.com/index.php?title=Subplymouth_I&oldid=120637) beim Nordbahnhof und [Subplymouth II](https://de.maddraxikon.com/index.php?title=Subplymouth_II&oldid=120638) unter der Chemiefabrik ist nach [MX 22 im Reiseplan](plans/reiserouten/1-Euree.md) angenähert. Der Spielraum liegt bei etwa einem bzw. fünf Kilometern.
- Auf Guunsay ist das [Dorf der Technos](https://de.maddraxikon.com/index.php?title=Dorf_der_Technos&oldid=124648) für 2526 wieder als bewohnt belegt. Es erhält wie andere Dörfer und kleine Siedlungen ein kleineres Zeichen mit voller Klickfläche. Für die sieben Bunker ist 2557 keine aktive Gemeinschaft belegt. Sie gehören zum Filter **Bunker**.

## Alanta-See und Randmeere

| Ab Zoom | Unter Wasser | An der Oberfläche und in Bunkern |
| --- | --- | --- |
| Z7 | Vernon, Hykton, Borna, Kolay, Esh’gathra, Neu-Drytor, Drytor | Amerdaam, Kingston, Kobenhachen |
| Z8 | Neu-Martok’shimre, Ylltha, Dykan | Port-au-Prince, Ponce, San Juan, Timbafolls, Frederikshåb, Corkaich, Leeinch, Smörebröd, Fischerdorf |
| Z9 | En’jak | Helsingor, Rønne |
| Z10 | | Harbour View, Früheres Inseldorf, Porterazz, Gezzalupe, Mourascol, Gudhjem |
| Z12 | | Bunker der Keloids, Bunker Kopenhagen, Bunker Marsh Island, Bunker Canaral, Hütten der Rastaffs |

Drytor und Dykan tragen das Zeichen der verlassenen Städte. En’jak ist eine Forschungsstation. Amerdaam schwimmt an der Oberfläche und gehört zu den Wasserstädten. In Kobenhachen zeigt eine Linie vom Bunkerzeichen zum gemeinsamen Standort mit der Stadt. Das Ortsblatt der Stadt führt zum Bunker, sofern der Bunkerfilter aktiv ist.

Mit Nebel bleibt der schmale Flusslauf bei Neu-Martok’shimre auf Z8 frei von Text. Das Zeichen öffnet bereits das Ortsblatt. Ab Z9 findet auch der Name Platz. Bei Hykton (MX 32), Drytor (MX 33), Amerdaam (MX 96) und Vernon (MX 98) bleiben Ort und Roman getrennt anwählbar. Der Name gehört ab Z7 zum Ort.

## Sveedi und die Dreizehn Inseln

| Ab Zoom | Festland | Inseln |
| --- | --- | --- |
| Z7 | Kalskroona | |
| Z8 | Göteborg, Malmee, Stockholm | |
| Z9 | Upsalaa | |
| Z10 | Lankroona | Hauptsiedlung, Königsfestung |
| Z11 | | Dorf an der Landzunge |
| Z12 | Erdhütte des Feuerrohrpriesters, Gustaavs-Bunker | Raalfs Dorf, Befestigte Hauptsiedlung |

Die Ortsblätter von Kalskroona und Upsalaa führen zu den beiden Schutzräumen. Beide nutzen den Filter **Bunker**. „Bunker Kalskroona“ bleibt als Alias der Erdhütte erhalten. Das Dorf an der Landzunge führt zur Hauptsiedlung im Inselinneren. Beide Orte sind auf Z12 einzeln anwählbar. Von Kalskroona aus öffnet sich die [Übersicht der Dreizehn Inseln](maddraxiversum-inseln.md). „Dorf am Palast“ bleibt als Suchname der Hauptsiedlung am Weststrand erhalten. Die Königsfestung hat einen eigenen Marker.

## Thul’Izela

| Ab Zoom | Ort | Darstellung |
| --- | --- | --- |
| Z8 | Thul’reygavee | Ruinenstadt am Hauptschauplatz von MX 28. Der Name erscheint auch bei aktiver Reiseroute nur einmal. |
| Z9 | Lager der Izekos | Kleines Siedlungszeichen im Talkessel. Das Ortsblatt beschreibt auch den Kampf am Delta und den Weg zum Vulkan. |
| Z11 | Eiskuppel | Eigenes Zeichen am Ostrand von Thul’reygavee. Vom Ortsblatt der Stadt führt ein Sprung auf Z12 zur Kuppel. |

Die Ortsblätter und die [Reise aus MX 28](maddraxiversum-reiserouten.md#meeraka-auf-thulizela) beschreiben [Thul’Izela im Jahr 2517](https://de.maddraxikon.com/index.php?title=Thul%27Izela&oldid=124818). Für 2555 ist an der Ostküste [Meerakas](https://de.maddraxikon.com/index.php?title=Meeraka&oldid=124432) ein deutlicher Eisrückgang belegt. Die Eisgrenze auf Thul’Izela im Kartenjahr 2557 ist eine Annäherung. Das Delta bei den Izekos liegt jetzt offen. Die frühere Gletscherzunge ist im Ortsblatt des Lagers beschrieben. Wasserfall und Eiskuppel bleiben im Gelände sichtbar.

Z7 bis Z12 folgen demselben [Höhenmodell](plans/maddraxiversum-thul-izela-2556.md#kartendaten). Die Schneegrenze orientiert sich an rund 560 m im Inselinneren und sinkt nach Nordwesten. Gletscher und hohe Kämme bleiben weiß, in den Tälern und an der Küste liegen Vulkangestein und Tundra frei. Bei Änderungen am Relief die Insel in den Übersichten Z0 bis Z6 aus der zusammengesetzten Z7-Karte flächentreu verkleinern, damit die Eisgrenze beim Zoomen erhalten bleibt.

Die Eiskuppel nutzt den Filter **Ruinenstadt** (`type` = `ruin`) und ein eigenes Zeichen (`symbol` = `dome`). In `offsets` verschiebt `[0, -34]` auf Z11 und `[0, -50]` auf Z12 den Marker über die Kuppel. So bleibt ihre Öffnung sichtbar. Der Kartenpunkt der Route bleibt am Scheitel. Alle drei Namen folgen dem Schalter **Beschriftungen**.

## New York

Die [Detailkarte von New York](plans/maddraxiversum-new-york-2556.md) zeigt Nuu’ork ab Z7. Auf Z11 kommen die Bunker New City Hall, Grancentation und Calypso sowie La’berty hinzu. Gran’tral steht als Alias und im Ortsblatt der Grancentation. Ab Z12 sind das World Trade Center und der Central Park Zoo einzeln auswählbar. La’berty, die Türme und der Zoo verwenden das Wahrzeichen-Symbol `landmark` im Filter **Ruinenstadt**. Der Schalter **Beschriftungen** gilt für alle sieben Namen.

Mit `compact` verwendet Manhattan kleinere Zeichen und Schriftgrößen. Für die Textpositionen in `labelAnchors` stehen je Zoomstufe die Abstände des Zeichens vom linken und oberen Rand des Textfelds in Pixeln. Diese Varianten haben Vorrang vor den Standardpositionen. Die Nebelprüfung berücksichtigt den Zeichenversatz. Bei sichtbaren Routen weichen die Namen nach Möglichkeit auf freie Positionen aus.

## New Jersey

Die [Küste von New Jersey](plans/maddraxiversum-new-jersey-2556.md) erhält drei einzelne Ortszeichen. Atlantic City ist eine Fischersiedlung ab Z7 im Filter **Stadt**. Avalon erscheint ab Z8 unter **Ruinenstadt**. Das Ortsblatt fasst die Bauten und Schutzhöhlen des zerstörten Dorfes zusammen. Perth Amboy erscheint ab Z10 als **Früherer Ort**. Die beiden südlichen Ortsblätter verweisen aufeinander. Die Namen folgen dem gemeinsamen Schalter **Beschriftungen**. Der Bunker der Keloids liegt auf Keloid Island und ist ab Z12 mit dem Grundzugang sichtbar.

## Floydaa

[Floydaa](maddraxiversum-floydaa.md) ergänzt sieben Ortszeichen und übernimmt den bestehenden Bunker Canaral aus der Weltansicht. Die Hydritenstadt Tor’is liegt in einem Binnensee und gehört zur Freischaltung von Floydaa. Zwölf Karten und ein interaktiver Seeschnitt ergänzen die Ortsblätter. Die historischen Ansichten bleiben von der Karte für 2557 getrennt.

## Maryland

[Maryland](maddraxiversum-maryland.md) ergänzt acht Ortsblätter und sieben Ortspläne mit 29 Einzelzielen. Das Zeichen der Insel der Höllenhunde ist ab Z9 auch ohne Maryland sichtbar. Solange das Land noch angeboten wird, öffnet das Zeichen den Kaufdialog. Erst der Kauf schaltet das Ortsblatt und den Inselplan frei. Der Schalter „Beschriftungen“ gilt auch in den Ortsplänen.

## District of Columbia

[Waashton und das Westufer des Potomac](maddraxiversum-waashton.md) haben einen eigenen Stadtplan. Waashton erscheint ab Z7 und der Pentagon-Bunker ab Z11. Auf Z12 kommen Mayfair, Eerokaar, Takeo Industries, die Maarina am Tidal Basin und die Hydritenstation hinzu. Letztere folgt dem Filter **Hydritenorte → Stationen**. Über jedes der sieben Ortsblätter lässt sich der passende Ausschnitt öffnen. Die Namen folgen dem gemeinsamen Schalter **Beschriftungen**.

## Sylvaania

Die [Detailkarte von Sylvaania](plans/maddraxiversum-sylvaania-2556.md) umfasst zwölf Ortszeichen. Die Ruinenstadt Phillia teilt ihren Anker mit MX 27. Die Aliasse Philadelphia und Altoona verweisen auf Phillia und Aoona.

| Ab Zoom | Hinzukommende Orte |
| --- | --- |
| 7 | Pittsburgh |
| 8 | Phillia, Aoona |
| 9 | Oorvisto |
| 10 | Aarville, Fort Potsdam, Solomon’s Flames |
| 11 | Morrow-See, Hotel Carnivora |
| 12 | Haasrobb Inn, Hütte der Borowiin, Versteck der Pistenpiraten |

Oorvisto, Morrow-See und Haasrobb Inn haben je ein eigenes Ortsblatt. Die weiteren Schauplätze im Tal sind dort beschrieben. Fort Potsdam, das Diner und die Hütte sind mit einem goldenen Punkt gekennzeichnet. Für den Morrow-See verwendet die Karte das türkisfarbene Zeichen `reservoir` und einen kursiven Namen. Das zerstörte Hotel und das ehemalige Versteck gehören zu **Früherer Ort**.

Auf Z12 öffnet **Zum vergrößerten Ortsplan** im Ortsblatt von Oorvisto einen Ausschnitt der Kachel `12/1153/1550`. Die drei runden Zeichen führen zu den jeweiligen Ortsblättern. Zehn weitere Hinweise helfen bei der Orientierung. Auf schmalen Bildschirmen stehen sie in einer nummerierten Legende. Escape führt zum Ortsblatt zurück.

Im [Ortskatalog](../resources/maps/maddraxiversum/places.json) beschreibt `plan.description` für Screenreader die Lage der drei anwählbaren Orte zueinander. Jeder Eintrag in `plan.landmarks` enthält den Namen, die Pixelkoordinaten des Ziels, die Pixelkoordinaten des Textankers und eine kurze Lageangabe für die vorgelesene Legende. Die Lageangabe bezieht sich auf den Zielpunkt. Der Ursprung der Koordinaten ist die linke obere Ecke der Z12-Kachel. Der [Ortsplan](../resources/views/maddraxiversum/place-plan.blade.php) zeigt die obersten 172 Pixel. Die drei anwählbaren Zeichen übernehmen ihre Positionen aus den geografischen Koordinaten der Orte.

## Nordmeer

Die [Nordmeerkarte](plans/maddraxiversum-nordmeer-2556.md) gehört zum Grundzugang. Alle vier Anker verwenden `region: "sea"`. Die drei Inselorte lassen sich unter **Städte** schalten, Torkur unter **Hydritenorte → Städte**.

| Ab Zoom | Ort | Zugehörige Schauplätze |
| --- | --- | --- |
| 6 | Torkur | Zentralkuppel und Hydrosseum in der Beringsee |
| 9 | Byornia | Kaimauer und Fort Nyflheim auf Byorn |
| 10 | Skölnirziti | Palast und Palisade auf Tromsoy |
| 10 | Dorf der Hoggads | Pier und Eisblock auf Eilov Duum |

Auf Z12 zeigt das geöffnete Ortsblatt pro Inselort zwei weitere Namen auf der Karte. Diese Namen folgen **Beschriftungen**. Bei Torkur enthält `depthProfiles` pro Stufe ab Z10 eine Strecke in Kilometern und Tiefen in Metern von West nach Ost. Der mittlere Messpunkt bezeichnet den Meeresboden am Ortsanker. Die Tiefe ist aus dem Gelände abgeleitet.

## Pazifa-See

Alle sieben Ortsblätter der [Pazifa-See](plans/maddraxiversum-pazifa-2556.md) gehören über `region: sea` zum Grundzugang. Die Lagebeziehungen und die Annäherungen sind auf der Detailseite dokumentiert.

| Ab Zoom | Städte | Hydritenorte |
| --- | --- | --- |
| 6 | | Gilam’esh’gad als verlassene Stadt |
| 7 | Honuulu | Sub’Sisco und Igin’dir als Städte, Ahipara als ehemalige Station |
| 11 | Sisco South | |
| 12 | | Forschungsstation am Fuß des Massivs von Gilam’esh’gad |

Die Stadt und die Forschungsstation lassen sich unabhängig schalten. Dasselbe gilt für Sub’Sisco und Sisco South. Die Namen folgen **Beschriftungen**. Bei aktiviertem Nebel ist die Fläche von Sisco South zu klein für den Schriftzug. Das Ortszeichen bleibt bedienbar.

In diesen Ortsblättern kennzeichnet `depthProfiles[zoom].caption` einen auf den jeweiligen Kartenausschnitt bezogenen Schnitt durch den Meeresboden. Die farbige Säule zeigt die Tiefe in der Mitte des Schnitts. Bei Torkur liegt die Mitte immer am Ortsanker.

## Midaa-See und Südpolarmeer

Die [neuen Ortsblätter](plans/maddraxiversum-midaa-2556.md) nutzen die bestehenden Schalter. Ab Z7 stehen Orbargol und Arkta bei den Hydritenstädten und die Basis vor Mombassa bei den Stationen. Samarco hat als künstliche Insel ein Wasserstadtzeichen. Ab Z12 schaltet **Bunker** den Bunker von Singapur, den Bunker der Alten auf Karimun und den Schutzraum auf den Ashmore-Inseln. Die Landorte Ansiraana, Kisaayo, Lanschie, Malindi und Perth gehören zur Weltansicht.

`diagram` wählt eine der drei Skizzen für Z12 aus. Die Schaltfläche im Ortsblatt führt zur Detailstufe. Die Skizze verschwindet beim Herauszoomen. Ihr Alternativtext beschreibt die räumliche Anordnung. In den Tiefenprofilen gibt `centerDepth` den einzelnen Messwert in der Schnittmitte an. Die benachbarten Balken zeigen Mittelwerte über Abschnitte des Profils.

## Pflege des Katalogs

Unter `aliases` stehen abweichende Namen desselben Orts aus Wiki und Reiserouten. `offset` verschiebt ein Zeichen auf einer einzelnen Zoomstufe um die angegebenen CSS-Pixel nach rechts und unten. Standardmäßig ist das die erste Stufe des Zeichens. Mit `offsetZoom` lässt sich dafür eine andere Stufe wählen. So weicht Sainpeert nur auf Z11 dem Inselnamen Cornock aus. Negative Werte verschieben es nach links und oben. Die Koordinaten bleiben erhalten. Bei der Nebelprüfung und der Platzierung des Namens zählt der Versatz mit.

Die Datei `resources/maps/maddraxiversum/places.json` enthält pro Ort eine Position in geografischen Grad, den Typ, die erste Zoomstufe, die bevorzugte Textseite, die Namensbreite bei 20 px Schriftgröße und die Inhalte des Ortsblatts. Historische Fassungen stehen unter `history`. Bei einem neuen Namen auch die Zuordnung zu bisherigen Wiki-Treffern in `maddraxiversum-places.js` prüfen. Die übrigen Wiki-Marker und Missionen laufen weiter über den bisherigen Dienst.

Für lange Namen legt `wrapAfter` die Anzahl der Wörter in der ersten Zeile fest. Bei „Erdhütte des Feuerrohrpriesters“ liegt der Umbruch nach dem zweiten Wort. `width` gibt dann die Breite der längeren Zeile bei 20 px an. Die Nebelprüfung und die Kollisionsprüfung berücksichtigen die Höhe beider Zeilen. Der Name im Ortsblatt bleibt unverändert.

`MaddraxiversumPlaces` prüft die Anker und die vollständigen Textrechtecke mit derselben Maske wie die übrigen Beschriftungen. Das Ergebnis wird für eine Woche zwischengespeichert. Änderungen am Katalog, an den Nebelpolygonen, den Größen oder dem Sicherheitsabstand ändern den Cache-Schlüssel. Bei einer Änderung des Platzierungsalgorithmus die Schlüsselversion erhöhen.

Über `nearby` kann ein Ortsblatt auf weitere Katalogeinträge in der Umgebung verweisen. Die Schaltfläche für Zoom 12 berücksichtigt Nebel und Ortsfilter. Bei einem Ziel nennt sie dessen Namen. Bei mehreren Zielen zeigt sie die Umgebung des Ausgangsorts. Auf kleinen Bildschirmen bleibt das gewählte Ziel erreichbar.

Auf der Karte haben Ortszeichen Vorrang vor Romannummern. Nach den ortsspezifischen Positionen prüft der Beschriftungslayer beide Seiten des Zeichens sowie den Platz darüber und darunter. Falls der Nebel alle Plätze ausschließt, prüft der Server auch die vier diagonalen Positionen. Damit bleibt zum Beispiel Holyhead auf Z8 lesbar. Die Namen weichen Bedienelementen, Zeichen und anderen Beschriftungen aus. Bei Platzmangel wird der Name ausgelassen. Die Zeichen und Texte sind von den Geländekacheln getrennt.

Heutige Namen für die Ortssuche stehen getrennt davon: bei Orten im Feld `searchNames`, bei frei stehenden Kartennamen in der [Liste für Beschriftungen](../resources/maps/maddraxiversum/label-search-names.json). In `aliases` gehören sie nicht, denn dieses Feld entscheidet auch über die Freigabe und den Austausch der Wiki-Städte. Tragen zwei Landschaften denselben Kartennamen, trennt `searchName` in der [Beschriftungsliste](../resources/maps/maddraxiversum/labels.json) ihre Einträge in der Suche. So heißen die Inseln vor Zilija dort „Nebelinseln (Midmeer)“.

## Gemeinsame Namen mit den Reiserouten

- Unterhalb der ersten Zoomstufe eines Orts darf der Roman dessen Namen ab `labelZoom` zeigen. Sobald das Ortszeichen erscheint, gehört der Name ausschließlich zum Ort. Bei Rooma und Züri wechselt die Beschriftung auf Zoom 7, bei Bolluna und Millan auf Zoom 8. Die Romannummer bleibt separat anklickbar.
- Wer **Beschriftungen**, **Städte** oder die zugehörige Ortsart ausschaltet, blendet den Ortsnamen auch bei der Route aus. Das gilt ebenfalls für den ausgewählten Roman.
- Für denselben Schauplatz in mehreren Zyklen gilt ein gemeinsamer Kartenname. Bei abweichendem `place` erhält der Roman in `journeys.json` ein einheitliches `label`. So teilen sich MX 36, 43 und 50 den Namen „Canaral“. Die Detailkarte von MX 43 behält „Cape Canaveral“. Die Zuordnung erfolgt über die Namen. Nahe beieinanderliegende Orte bleiben eigenständig.
- Bei gleichnamigen geografischen Beschriftungen wie „Kleines Meer“ genügt der sichtbare Name an der Route. Sobald er entfällt, kann der geografische Name wieder erscheinen.

## Virginia

[Virginia](maddraxiversum-virginia.md) ergänzt 19 Ortszeichen. Die Ortsblätter führen zu 41 Kartenansichten und zum interaktiven Schnitt durch Armystan. Die 29 Ziele im Atlas lassen sich dort einzeln anwählen. Portsmouth in Britana und Portsmouth in Virginia haben unterschiedliche Katalognamen. Das Feld `mapName` verkürzt die Beschriftung in Virginia auf den gemeinsamen Ortsnamen.

## Tennessee

[Tennessee](maddraxiversum-tennessee.md) ergänzt drei Stadtorte und zwei frühere Orte. Die fünf Ortsblätter führen zu 39 Kartenansichten und fünf schematischen Plänen. Der Katalogeintrag `Lynchburg (Tennessee)` trägt auf der Karte den Kurznamen `Lynchburg`. Das gleichnamige Ziel in Virginia bleibt eigenständig.

## North Carolina

[North Carolina](maddraxiversum-north-carolina.md) ergänzt Ashville und Raleigh ab Z7 sowie den Pass, das Militärdepot, den früheren Ort Roanoke und XL-339 ab Z10. Die sechs Ortsblätter führen zu 24 Kartenansichten und sieben schematischen Plänen. Die Rückblicke auf 1587, 1588, 1903 und 2517 sind im Kopf des Atlas datiert.

## South Carolina

[South Carolina](maddraxiversum-south-carolina.md) zeigt Coolamba und Chaalston ab Z7. Die beiden Ortsblätter führen zu 23 Kartenansichten bis Z12. In Chaalston teilen sich die Übergabe von Kaliils Lieferung und die Anwerbung zweier Begleiter einen Stadtmarker. Der Vergleich bei +8 m ist nur im Atlas zu sehen.

## Georgia

[Georgia](maddraxiversum-georgia.md) zeigt Alentaa ab Z7, den alten Flughafen und die Sutton-Farm als frühere Orte ab Z10 und die Ruinensiedlung bei der Farm ab Z12. Die 41 Ansichten trennen das Gelände von 2557 von Atlanta 2012, dem Rollfeld 2117 und der Farm 2555. Die drei Schauplätze innerhalb Alentaas sind über das gemeinsame Ortsblatt erreichbar.

## Texx

[Texx](maddraxiversum-texx.md) zeigt vier Stadtorte an der Küste und im Landesinneren ab Z6. Ab Z7 kommen Amarillo und Elpaaso hinzu, ab Z8 Fort Woodsboro und der Feuersteinbruch Alibates, ab Z9 die Biisonjäger und Paradise. Die Stadtpläne führen zu den Schauplätzen innerhalb der Orte. Gebäudeschnitte zeigen das Medical Science Center, die Ciistern und die Snäkkenfarm zu den jeweils belegten Zeitständen.

## Arkansas

[Arkansas](maddraxiversum-arkansas.md) zeigt den Steinviadukt ab Z8 und das frühere Westufer des Miispii ab Z12. Der Brückenplan verknüpft die beiden Hänge und die Ereignisse aus MX 695 mit dem Höhenprofil. Der Uferplan endet ohne Tennessee am Fluss. Tootooz’ Heimat ist im Landschaftsblatt der Ozarks zu finden.

## New Mexico

[New Mexico](maddraxiversum-new-mexico.md) zeigt 22 Orte ab Z7 bis Z12. In Los Ranchos verbindet der Hafenplan die Schauplätze am Rio Grande. Bei Sipapu öffnet sich der Felsplan. Bei Nagii führt der Zugang ab Z12 zum Tiefenplan des Zweiten Eden. Die Kammern lassen sich nur innerhalb des Plans auswählen und erhalten keine zusätzlichen Marker an der Oberfläche.

## Oklahoma

Die [sieben Ortszeichen](maddraxiversum-oklahoma.md) verbinden Oklahoma City, den Bahnhof und Tinker mit den Schauplätzen im Tal der Nebel. Die Höhlen am Quellsee haben einen gemeinsamen Zugang. Die Ortspläne trennen die Rückblicke vom Kartenjahr 2557. Sieben Karten zum Ritt in MX 42 erfordern zusätzlich den Zyklus Meeraka.

## Arizona

Die [13 Ortszeichen](maddraxiversum-arizona.md) verbinden die Schauplätze am Graancan und im Süden Arizonas mit der Sonoora-Wüste und dem Dam. Die Kinder aus Jourlain haben eine gemeinsame Zuflucht mit eigenem Lageplan. Mandaluz und der Bahnhof erhalten getrennte Zeichen. Der Innenplan des Dam zeigt den Stand von 2517. Die beiden Reisevergleiche zu MX 46 setzen zusätzlich den Zyklus Meeraka voraus.

## Nevada

Die [sieben Ortszeichen](maddraxiversum-nevada.md) öffnen den Atlas über Las Vegas, Reeno, die Burbs, Eden’s Hollow, das frühere Gefängnis und zwei Orte an der Glücksmeile. Die 48 Ansichten umfassen auch den Rückblick auf Glendale und Homey Airport im Jahr 2011. Acht weitere Ansichten zum Absturz, dem Wiedersehen in Freemont und dem Weg durch die Mojave setzen den Zyklus Meeraka voraus.

## Calfoonien

Der [Atlas von Calfoonien](maddraxiversum-calfoonien.md) ergänzt 45 Orte. Die beiden bestehenden Einträge Sub’Sisco und Sisco South bleiben bei der Pazifa-See. Nur der weiterführende Atlas hängt über `planRequires` am Land. Das verhindert doppelte Marker und erhält die bisherigen Zeichengrößen am Ufer. Beide Grundtexte und ihre Quellen bleiben frei erreichbar.

## Oregon

Pootland ist ab Z6 als Hafenstadt sichtbar. Die Ortssuche kennt auch „Portland“. Der [Atlas von Oregon](maddraxiversum-oregon.md) ordnet die Schauplätze am Hafen und unter der Stadt in zwei interaktiven Plänen dem Jahr 2518 zu.

## Washington

Ab Z6 führt Sjettle in den [Atlas von Washington](maddraxiversum-washington.md). Nih’wana erscheint ab Z10, die Spees’Nhidl ab Z11. Die Ortssuche berücksichtigt auch „Seattle“ und „Space Needle“. Der historische Ortsplan von Deer Meadow gehört zum Rückblick auf 1992. Auf der Karte von 2557 gibt es dafür kein Stadtzeichen.

## Britisch-Kolumbien

In [Britisch-Kolumbien](maddraxiversum-britisch-kolumbien.md) sind die Ruinenstadt Wenkuuwa und die Felseninsel ab Z6 anwählbar. Das Merril Building erhält ab Z12 ein eigenes Zeichen. Die Suche kennt auch die Namen „Vancouver“, „Stadthaus“ und „Reich der Tausend“. Die Station und die Bibloteek sind über den historischen Stadtplan erreichbar.

## Yukon-Territorium

Im [Yukon-Territorium](maddraxiversum-yukon.md) kommen 16 Ortszeichen hinzu. Mayo und der Central Tower führen zum gemeinsamen Ortsblatt der Citysphere 01. Die Pläne zeigen auch das Labor in Dawson, Camp Bismarck, Marcels Dorf mit der Fürstenburg und die Felswand am Wasserfall.

## Alaska

[Alaska](maddraxiversum-alaska.md) umfasst Fort Yukon, Berbow, Juneau, Skagway, die Missionsstation, GRÜNs Wald und Karyaanas Grab. Der bisherige Weltmarker für Berbow gehört jetzt zu Alaska. Der Hafen und die Schenke sind über sein Ortsblatt zugänglich. Dyea und Wales erscheinen ausschließlich im historischen Vergleich.

## Tschukotka

[Tschukotka](maddraxiversum-tschukotka.md) zeigt Tscherskij als Ruinenort ab Z7 und den Platz der metallenen Skelette als früheren Ort ab Z8. Die historischen Pläne zeigen Hafen und Lager mit jeweils neun anwählbaren Punkten. Torkur behält sein einziges Ortszeichen im freien Nordmeer.

## Oblast Magadan

Die Weltkarte zeigt die frühere Küstenstadt und die Schauplätze am Ko’yma. Zu den [neun Ortsblättern](plans/maddraxiversum-magadan-2556.md) gehören der Fünffingerfelsen, der Ankerplatz der WANJA und die Namenlose Stadt. Ihr Festungsplan zeigt zehn anwählbare Stationen im Juli 2521.

## Oblast Tjumen

Mit Tjumen werden auch Jugra und Jamal-Nenzen auf der Weltkarte sichtbar. Die [acht Ortsblätter](plans/maddraxiversum-tjumen-2556.md) umfassen auch den bisherigen Marker von Nydda. Sein Stadtplan zeigt neun Stationen im Mai 2519. Die Stadtfestung und die ältere Myschkin-Ruine mit ihrem Labyrinth haben getrennte Ansichten.

## Republik Komi

Die [Weltkarte](plans/maddraxiversum-komi-2556.md) zeigt den Manaraga im Ural, die vier früheren Städte Syktywkar, Uchta, Petschora und Workuta sowie das Plateau Manpupuner. Die Ortsblätter unterscheiden die geografischen Angaben von den Romanbezügen unter **Uraal**. Alle sechs Ziele sind bis Z12 erreichbar.

## Region Perm

Die [sieben Schauplätze](plans/maddraxiversum-perm-2556.md) sind auf der Weltkarte bis Z12 erreichbar. Unter der Ruinenstadt Perm liegt Perm I, der Große Peter. Unter dem Militärlager liegt Perm II. Verbindungslinien trennen die Zeichen an den beiden gemeinsamen Standorten. Das Zeichen ≈ und ein gestrichelter Kreis kennzeichnen die geschätzte Lage von Perm II. Weitere Ortsblätter zeigen die Kama, den Kams’koe-See und den Westhang des Urals.

## Oblast Swerdlowsk

Ab Z6 erscheinen der Ural und der Tura-Pass, ab Z7 der Osthang und ab Z8 der frühere Außenposten. Der Pass und der Posten teilen sich eine geschätzte Position. Eine Linie verbindet die beiden einzeln bedienbaren Zeichen. Der gestrichelte Kreis zeigt auf Z6 bis Z8 einen Radius von 80 km. Alle [vier Ortsblätter](plans/maddraxiversum-swerdlowsk-2556.md) reichen bis Z12.

## Poolen

Ab Z5 erscheinen Waarza, Kraka, Gdaans und Stcezetcin. Bis Z11 kommen die übrigen 27 der [31 Schauplätze von Poolen](plans/maddraxiversum-poolen-2556.md) hinzu. Auf Z12 lassen sich die Jonkathedral und das Königsschloss ebenso getrennt auswählen wie die Taverne und die Festung am Stadtpunkt von Gdaans. Die Suchnamen umfassen unter anderem Polskaa, Pollska, Warschau, Danzig, Stettin und Königsberg.

## Kratersee und Anrainer

Am Kratersee führen 75 Marker zu den Ortsblättern. Zwölf gehören zum freien Gewässer, etwa der Standort des Wandlers, die Sprenggerüste und der Bruch der Dammkrone. Die übrigen 63 verteilen sich auf die [zwölf Landgebiete](maddraxiversum-laender.md). Unter **Hintergrund und Quellen** stehen die Texte zum See oder zum jeweiligen Landgebiet. Der [Kartenplan](plans/maddraxiversum-kratersee-2556.md) erläutert die Lage von Astaana und Ma’an’tschech.

## Nordwest-Territorien

Die [acht Ortsmarker](maddraxiversum-nordwest-territorien.md) führen zum Großen Bärensee, zu den beiden Forts, ins Inuitdorf und in die Richardson Mountains. Fort McPherson und die NWTPC teilen einen Ruinenmarker. Der Schnitt durch die Zweigstelle, der Dorfplan und der Plan des Uferlagers sind ohne Freischaltung von Zyklus 3 zugänglich.
