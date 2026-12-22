# Waashton im District of Columbia

Die Karte zeigt den Zustand Ende 2556. Grundlage sind die Ortsartikel zu [District of Columbia](https://de.maddraxikon.com/index.php?title=District_of_Columbia&oldid=124845), [Waashton](https://de.maddraxikon.com/index.php?title=Waashton&oldid=124178) und [Potomac](https://de.maddraxikon.com/index.php?title=Potomac&oldid=123279) sowie der [abgenommene Entwurf](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=674-205). Die einzelnen Ortsblätter verlinken feste Fassungen des Maddraxikons. Die Auswahl der Brand- und Trümmerflächen veranschaulicht das Ausmaß der Verwüstung nach dem Blackout. Der Zustand einzelner Gebäude lässt sich daraus nicht ableiten.

## Umfang der Freischaltung

Für 50 Baxx öffnet sich der Distrikt mit dem Abschnitt des Westufers um den Ehrenfriedhof, das Pentagon und das Flugfeld von [Takeo Industries](https://de.maddraxikon.com/index.php?title=Takeo_Industries&oldid=124780). Der [Umriss](../resources/maps/maddraxiversum/fog/district-of-columbia.json) folgt der [Grenze des Bundesdistrikts](https://tigerweb.geo.census.gov/arcgis/rest/services/TIGERweb/State_County/MapServer/0/query?where=STATE%3D%2711%27&outFields=NAME&outSR=4326&geometryPrecision=6&returnGeometry=true&f=geojson) mit einer kartografischen Erweiterung für diese Schauplätze in Virginia. Der übrige Teil Virginias und Maryland bleiben verdeckt. Das Stadtgebiet am Potomac ist in der [Küstenmaske](maddraxiversum-laender.md) von der freien Alanta-See ausgenommen.

Die [Geländedaten](../resources/maps/maddraxiversum/district-of-columbia/) umfassen 25 Kacheln in elf WebP-Blöcken für Z7 bis Z12. Am Südrand geht das hochaufgelöste Gelände in den freien Potomac über. Die [lokale Uferlinie](../tools/maps/waashton-ufer.json) ersetzt dort und am Anacostia die groben Rasterkanten des Atlantiks. Für die Maskierung zeichnet der Generator anschließend den Umriss des Distrikts über den Fluss. Nur für freigeschaltete Karten wird er wieder geöffnet.

Die [sieben Ortszeichen](maddraxiversum-orte.md#district-of-columbia) lassen die dicht beieinanderliegenden Schauplätze im Zentrum für den vergrößerten Plan frei. Auf Z7 bis Z9 reicht der sichtbare Distrikt für das Stadtzeichen. Der Name Waashton steht ab Z10 über dem Zeichen. Ab Z11 ist neben den beiden Markern Platz für beide Namen. Die [Reiserouten](maddraxiversum-reiserouten.md#meeraka-in-nuuork) behalten ihre eigenen Schalter.

## Stadtplan und Ortsblätter

Bereits das Ortsblatt von Waashton öffnet den Stadtplan. Die sechs weiteren Marker führen direkt zum jeweiligen Ort. Die Navigation führt durch elf Ausschnitte mit 63 einzeln anwählbaren Schauplätzen. Wiederkehrende Punkte verweisen auf dasselbe Ortsblatt.

| Bereich | Ausschnitte |
| --- | --- |
| Waashton | Stadtplan, Weißes Haus, Capitol, Nordviertel |
| Am Potomac | Roosevelt Island, Foggy Bottom, Tidal Basin, Anacostia |
| Zum Pentagon | Downtoon, Pentagon-Bunker, 14th Street Bridge |

Die drei Maarinas liegen bei [Maarina (Roosevelt Island)](https://de.maddraxikon.com/index.php?title=Maarina_%28Roosevelt_Island%29&oldid=124852), [Maarina (Tidal Basin)](https://de.maddraxikon.com/index.php?title=Maarina_%28Tidal_Basin%29&oldid=124853) und [Maarina (Pentagon Yacht Basin)](https://de.maddraxikon.com/index.php?title=Maarina_%28Pentagon_Yacht_Basin%29&oldid=124781). Das Werk von [Eerokaar](https://de.maddraxikon.com/index.php?title=Eerokaar&oldid=124886) ist im Navii Yaad angesetzt. Die alte Wohnanlage bei Waatageet gehört zur Vorgeschichte. Bei der [14th Street Bridge](https://de.maddraxikon.com/index.php?title=14th_Street_Bridge&oldid=124849) zeigt der Ausschnitt die Engstelle an der Auffahrt und den verbleibenden Fußweg. Die unterirdischen Räume des [Pentagon-Bunker](https://de.maddraxikon.com/index.php?title=Pentagon-Bunker&oldid=124987) und die Verbindung [SUBWAY 1](https://de.maddraxikon.com/index.php?title=SUBWAY_1&oldid=121996) werden im Text erläutert. Die genaue Tunneltrasse ist offen. Orte aus der Zeit vor dem Einschlag und aus Washington im Jahr 2022 sind als historische Hinweise von den Markern für 2556 getrennt.

### Daten und Zugriff

- Die [Pläne](../resources/maps/maddraxiversum/waashton.json) nutzen ein gemeinsames Koordinatensystem für Relief, Ortszeichen und Hinweislinien. `origin` ist die linke obere Ecke in Weltpixeln von Web Mercator bei Z12, multipliziert mit `scale` (4 oder 8). Die Ortspositionen beziehen sich auf das 1152 × 812 Pixel große Bild. Die Weltkarte bleibt bei maximal Z12.
- In [places.json](../resources/maps/maddraxiversum/places.json) wählt `cityPlan` den Ausschnitt und `cityPlanSite` optional das bereits geöffnete Ortsblatt. `next` verweist auf einen anderen Ausschnitt. Die weiteren Schauplätze und die Geschichte stehen unter `more`.
- Der Endpunkt `/maddraxiversum/karte/{layer}/waashton/{section}` prüft die Freigabe und den Schlüssel des Ausschnitts. Bei `ittalya` wendet der Server den persönlichen Kartennebel auch auf den vergrößerten Plan an. Für `welt` gilt dieselbe Berechtigung wie auf der Weltkarte. Bei Feedbacklinks gilt die gespeicherte Auswahl.
- Beschriftungen und Kartennebel sind mit der Kartensteuerung gekoppelt. Die Punkte sind auch bei ausgeblendeten Namen anwählbar. Tab führt durch die Bedienelemente, Eingabe oder Leertaste wählen einen Ort aus. Escape schließt zunächst den Stadtplan und danach das Ortsblatt.

## Redaktionelle Näherungen

Diese 34 Anker dienen der Platzierung im Gelände. Die Koordinaten sind redaktionelle Schätzungen aus dem [Prüfblatt](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/?node-id=674-279). Bei Flüssen, Vierteln und länglichen Anlagen bezeichnen sie einen Orientierungspunkt. Die Genauigkeit der Zahlen dient dem Abgleich mit den Kartendaten.

| Bereich | Schauplatz | Breite N | Länge W |
| --- | --- | ---: | ---: |
| Stadtkern und Ufer | Stadtmauer | 38,9078° | 77,0390° |
| Stadtkern und Ufer | Cinnatown | 38,9016° | 77,0246° |
| Stadtkern und Ufer | Viertel Foggy Bottom | 38,8996° | 77,0509° |
| Stadtkern und Ufer | Meldestelle | 38,8905° | 77,0319° |
| Stadtkern und Ufer | Pre-Comet History | 38,8969° | 77,0315° |
| Stadtkern und Ufer | Nordtor | 38,9023° | 77,0263° |
| Stadtkern und Ufer | Haupttor | 38,8922° | 77,0554° |
| Stadtkern und Ufer | Hydritenstation | 38,8999° | 77,0572° |
| Stadtkern und Ufer | Tor zum Potomac | 38,9029° | 77,0564° |
| Stadtkern und Ufer | Südtor | 38,8802° | 77,0384° |
| Stadtkern und Ufer | Adams Morgan | 38,9212° | 77,0426° |
| Stadtkern und Ufer | Rock Creek | 38,9302° | 77,0540° |
| Am Wasser | Fischereihafen | 38,9039° | 77,0605° |
| Am Wasser | Pesthügel | 38,9051° | 77,0689° |
| Am Wasser | Roosevelt Island | 38,8955° | 77,0629° |
| Am Wasser | Tidal Basin | 38,8837° | 77,0365° |
| Am Wasser | East Potomac Park | 38,8758° | 77,0320° |
| Am Wasser | Waashton Channel | 38,8792° | 77,0273° |
| Am Wasser | Hafen der Siebten Straße | 38,8786° | 77,0237° |
| Am Wasser | Navii Yaad | 38,8749° | 76,9982° |
| Am Wasser | Osthafen | 38,8750° | 76,9910° |
| Am Wasser | Alter Fähranleger | 38,8764° | 76,9850° |
| Am Wasser | Mayfair | 38,9023° | 76,9484° |
| Am Wasser | Anacostia | 38,8738° | 76,9819° |
| Ostufer und Virginia | Hollow Hills | 38,8879° | 76,9582° |
| Ostufer und Virginia | Waisenhaus | 38,8865° | 76,9625° |
| Ostufer und Virginia | Downtoon | 38,8818° | 77,0649° |
| Ostufer und Virginia | Deich bei Arlington | 38,8837° | 77,0629° |
| Ostufer und Virginia | Potomacs Wasser | 38,8712° | 77,0667° |
| Ostufer und Virginia | Militärbasis | 38,8685° | 77,0599° |
| Ostufer und Virginia | Alte Bar | 38,8757° | 77,0520° |
| Ostufer und Virginia | Potomac | 38,8748° | 77,0378° |
| Ostufer und Virginia | Einsturzstelle | 38,8740° | 77,0427° |
| Ostufer und Virginia | Brückenauffahrt | 38,8723° | 77,0447° |
