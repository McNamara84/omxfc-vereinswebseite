# Britana im Jahr 2556

[Landschaft in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-2) · [Zwölf Einzelkacheln](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-79) · [Kartennebel im Vergleich](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-197)

Die Karte unter `/maddraxiversum` verwendet die zwölf freigegebenen Kacheln für Britana auf den Zoomstufen 4 bis 6. Die PNG-Dateien liegen unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png` und stimmen mit den Bildflächen in Figma überein. Der Kartennebel gibt Britana mit Waals und Guunsay auf allen Zoomstufen von 0 bis 6 frei.

## Umfang und Kacheln

Das [Maddraxikon](https://de.maddraxikon.com/index.php?title=Britana&oldid=124265) beschreibt Britana im engeren Sinn als England und nennt Wales „Waals“. In MX 339 wird auch [Skoothenland](https://de.maddraxikon.com/index.php?title=Skoothenland&oldid=123506) zum Norden Britanas gezählt. Für die Karte behandeln wir Skoothenland wie [Eirii](https://de.maddraxikon.com/index.php?title=Eirii&oldid=107074) separat. Die Kontur folgt im Norden der heutigen englisch-schottischen Grenze. Im Ärmelkanal gehört [Guunsay](https://de.maddraxikon.com/index.php?title=Guunsay&oldid=119377) mit [Sainpeert](https://de.maddraxikon.com/index.php?title=Sainpeert&oldid=107308) und dem [Dorf der Technos](https://de.maddraxikon.com/index.php?title=Dorf_der_Technos&oldid=107393) zum freigelegten Gebiet.

| Zoom | XYZ in Figma | Ausschnitt |
| --- | --- | --- |
| 4 | [4/7/4](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-94) · [4/7/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-99) · [4/8/5](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-104) | Nordspitze, Hauptinsel und Ostküste |
| 5 | [5/15/9](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-115) · [5/15/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-120) · [5/16/10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-125) | Nordspitze, Waals und der Osten |
| 6 | [6/31/19](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-136) · [6/31/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-141) · [6/32/20](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-146) | Nordgrenze, Nordengland und die Nordsee |
| 6 | [6/30/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-157) · [6/31/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-162) · [6/32/21](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=135-167) | Cornwall, der Süden mit Guunsay und der Südosten |

Die Nordspitze reicht auf allen drei Stufen knapp über die Kachelgrenze bei 55,78° Nord. Der Kartenausschnitt in Leaflet reicht deshalb bis 56° Nord und im Westen bis 6,5° West. Jede Kachel ist als eigene PNG-Bildfläche mit 256 × 256 Pixeln angelegt. Städte, Gebäude, Bunker und Reiserouten bleiben separaten Ebenen vorbehalten.

## Landschaft und Quellen

Wo eine neuere Beschreibung fehlt, orientiert sich die Karte am letzten belegten Zustand. Farbwechsel deuten unterschiedliche Vegetation an. Exakte Waldgrenzen sind nicht überliefert.

- **Waals und Mittelengland.** Auf die Ebenen von Wiltshire und die sanften Hügel von Südwaals folgt das kargere Bergland von Snowdonia. Das Relief der Midlands orientiert sich am Höhenmodell. Die im [Landesartikel](https://de.maddraxikon.com/index.php?title=Britana&oldid=124265) beschriebene Gebirgswildnis erhält keine erfundenen Gipfel oder Gebirgszüge.
- **Süden und Südosten.** [Folkestone](https://de.maddraxikon.com/index.php?title=Folkestone&oldid=124267) liegt im feuchten Waldgebiet. Sureei ist karger, bei Basingsloke wachsen Buchen. [Amees](https://de.maddraxikon.com/index.php?title=Amees&oldid=107391) ist bewaldet. Die Verwüstung im Umkreis von etwa drei Kilometern um die Kathedrale von [Salbuur](https://de.maddraxikon.com/index.php?title=Salbuur&oldid=120613) ist als kleine Aufhellung erkennbar. Die weißen Klippen von [Dover](https://de.maddraxikon.com/index.php?title=Dover&oldid=124291) sind noch 2549 belegt.
- **Bedford und Luton.** Bei [Bedford](https://de.maddraxikon.com/index.php?title=Bedford&oldid=124272) liegt Fichtenwald im ehemaligen Tal der Great Ouse. Der Fluss ist dort versiegt. Der in [Luton](https://de.maddraxikon.com/index.php?title=Luton&oldid=124273) beschriebene Bewuchs erscheint nur als kleiner dunkler Fleck.
- **Flüsse und Landán.** Die [Themse oder Tamms](https://de.maddraxikon.com/index.php?title=Themse&oldid=119863) hat ihr Bett weitgehend behalten. Der Mündungsbereich verändert sich bei Sturmfluten. Die Karte zeigt außerdem [Severn](https://de.maddraxikon.com/index.php?title=Severn&oldid=119743), [Test](https://de.maddraxikon.com/index.php?title=Test&oldid=103296), die Aaire bei [Leeds](https://de.maddraxikon.com/index.php?title=Leeds&oldid=118242) und den historischen Trent bei [Newark](https://de.maddraxikon.com/index.php?title=Newark&oldid=124271). Der Kratersee in [Landán](https://de.maddraxikon.com/index.php?title=Land%C3%A1n&oldid=120219) misst gut zwei Kilometer. Bei Zoom 6 entspricht das knapp anderthalb Pixeln. Als Lagebezug dient die [Bank of England](https://historicengland.org.uk/listing/the-list/list-entry/1079134). Die Insel in seiner Mitte ist in dieser Auflösung nicht einzeln erkennbar. Aus dem Tsunami von 2548 leiten wir keine dauerhafte Überschwemmung des Stadtgebiets ab.

## Küsten und Kartennebel

Für das Meer zählen Gebiete bis acht Meter über dem heutigen Meeresspiegel mit durchgehender Verbindung zur See. Die [Ortsliste](https://de.maddraxikon.com/index.php?title=Vorlage%3ANavigationsleiste_St%C3%A4dte_in_Britana&oldid=124304) liefert 39 Prüfpunkte. 38 stammen aus der Städteabfrage, der Eintrag Birmingham verweist auf die [Community Birmingham](https://de.maddraxikon.com/index.php?title=Community_Birmingham&oldid=120864). Die Prüfung der Koordinaten sagt nichts darüber aus, ob die Orte 2556 besiedelt sind.

[Hivernal City](https://de.maddraxikon.com/index.php?title=Hivernal_City&oldid=123691), [Portsmouth](https://de.maddraxikon.com/index.php?title=Portsmouth&oldid=114602), [Sidemouth](https://de.maddraxikon.com/index.php?title=Sidemouth&oldid=114592) und [Swansea](https://de.maddraxikon.com/index.php?title=Swansea&oldid=124296) fallen im Modell ins Wasser. Bei Hivernal City verbindet eine schmale Landzunge den angegebenen Ort mit der Küste. Form und Ausdehnung sind eine kartografische Entscheidung. An den übrigen Orten korrigiert die Karte den unmittelbaren Küstensaum einschließlich gemischter Land- und Wasserpixel.

Die Datei `resources/maps/maddraxiversum/britana.json` steuert Gelände und Ortsmarker gemeinsam. Herm, Sark, Alderney und Jersey bleiben im Nebel. Bei Zoom 4 fallen Sainpeert und Jethou auf denselben Bildpunkt. Ab Zoom 5 sind sie getrennt. Der Markerfilter prüft unabhängig von der Auflösung die geografischen Koordinaten. Nur Admins mit Kartenzugang können den Kartennebel ausschalten.

## Geodaten und Prüfung

Die Grundlage bilden [NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model), die [Teilgebiete von Natural Earth](https://www.naturalearthdata.com/downloads/10m-cultural-vectors/10m-admin-0-details/) und [OS Open Rivers](https://www.ordnancesurvey.co.uk/products/os-open-rivers). Die Figma-Blätter und beide Kartenansichten in Leaflet enthalten den Quellenhinweis „Contains OS data © Crown Copyright and database rights 2026.“

Die sechs Kacheln für Zoom 6 entstehen gemeinsam in Web Mercator. Zoom 5 und 4 übernehmen die gemittelten Farbänderungen. Die Prüfung umfasst Außenkanten, bereits ganz oder teilweise sichtbare Bildpunkte in [Fraace](maddraxiversum-fraace-2556.md) und [Beljeq](maddraxiversum-beljeq-2556.md) sowie den Vergleich der maskierten Einzelkacheln mit der zusammengesetzten Karte.
