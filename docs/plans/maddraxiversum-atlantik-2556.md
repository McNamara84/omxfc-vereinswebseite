# Die Alanta-See im Jahr 2556

Die [Detailkarte für Z7 bis Z12](maddraxiversum-alanta-see-2556.md) ergänzt die folgenden Grundkacheln um das Meeresbodenrelief, feinere Inselansichten und die Freigabe am Schelf von Kolay. Die [Ortsübersicht](../maddraxiversum-orte.md#alanta-see-und-randmeere) führt die Hydritenorte und die Orte an der Oberfläche getrennt auf.

## Grundkacheln und Kartennebel

Die [Übersicht in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-2) zeigt die [Alanta-See](https://de.maddraxikon.com/index.php?title=Alanta-See&oldid=124377) mit Karibik und [Golf von Mexiko](https://de.maddraxikon.com/index.php?title=Gomex-See&oldid=118091). Die Karte unter `/maddraxiversum` verwendet die 561 freigegebenen Grundkacheln unter `resources/maps/maddraxiversum/{z}/{x}/{y}.png`. Namen, Hinweislinien, Ortsmarker, Bauwerke und Routen gehören nicht zum Kachelbild.

| Zoom | Kacheln | Einzelbilder in Figma |
| --- | ---: | --- |
| 4 | 36 | [Blatt 06](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=170-12) |
| 5 | 114 | [Blatt 07](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=170-135) |
| 6 | 411 | [Blatt 08](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=170-398) |

Die Raster folgen den XYZ-Adressen der Seite `/maddraxiversum`. Jedes Bild ist als PNG mit 256 × 256 Pixeln exportierbar. Helle Freiflächen liegen außerhalb der Auswahl. Die [Nebelvorschau](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-452) zeigt die Freigabe vor und nach der Anpassung. Auf den vier Küstenausschnitten kann die schwarze Ebene einzeln ausgeblendet werden.

`resources/maps/maddraxiversum/atlantik.json` enthält den Umriss in Längen- und Breitengraden. Die Freigabe gilt auf den Zoomstufen 0 bis 6 für die serverseitige Bildmaske und den Ortsfilter. Nur Admins mit Kartenzugang können den Nebel ausschalten. Der neue Ausschnitt in Leaflet reicht von 60,25° S bis 69,25° N und von 98,25° W bis 30,5° O. Die Grenzen orientieren sich an der Abgrenzung von [Nordatlantik](https://www.ncei.noaa.gov/archive/archive-management-system/OAS/bin/prd/jquery/seaname/details/91) und [Südatlantik](https://www.ncei.noaa.gov/archive/archive-management-system/OAS/bin/prd/jquery/seaname/details/105). Die neue Freigabe umfasst weder das Mittelmeer noch die Polarmeere. Die vorherigen Freigaben bleiben erhalten.

## Was 2556 sichtbar ist

- **Frühere Vulkaninsel.** Die [namenlose Insel](https://de.maddraxikon.com/index.php?title=Vulkaninsel_%28Alanta-See%29&oldid=120656) versank im Dezember 2516. Bei 46° N, 28° W bleibt Wasser. Die Koordinaten sind ein Vorschlag für die Lesehilfe in Figma. Auch die Ereignisse aus [Die Insel des Atlas](https://de.maddraxikon.com/index.php?title=Die_Insel_des_Atlas&oldid=114646) belegen dort keine neue Landfläche.
- **Vier Küsten.** Auf [Eirii](https://de.maddraxikon.com/index.php?title=Eirii&oldid=107074) ist der grüne Küstenstreifen mit den Cliffs of Moher sichtbar, auf [Groland](https://de.maddraxikon.com/index.php?title=Groland&oldid=124403) der bewaldete Süden bei [Frederikshåb](https://de.maddraxikon.com/index.php?title=Frederiksh%C3%A5b&oldid=119598). Auf [Thul’Izela](https://de.maddraxikon.com/index.php?title=Thul%27Izela&oldid=124320) liegen Schnee und Eis. Die Zuordnung von [Faunland](https://de.maddraxikon.com/index.php?title=Faunland&oldid=124398) zu Neufundland ist eine Annäherung. Die [Detailkarte von Thul’Izela](maddraxiversum-thul-izela-2556.md) öffnet bei Freischaltung auch das Inselinnere. Das Innere der anderen drei Inseln, [Dabblin](https://de.maddraxikon.com/index.php?title=Dabblin&oldid=107384) und das Festland von [Skoothenland](https://de.maddraxikon.com/index.php?title=Skoothenland&oldid=123506) bleiben verdeckt.
- **[Karibik](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-141).** Der frühe Bericht über verschwundene Inseln in MX 326 widerspricht späteren Schilderungen. [Kuba](https://de.maddraxikon.com/index.php?title=Kuba&oldid=124378), [Hispaniola](https://de.maddraxikon.com/index.php?title=Hispaniola&oldid=124388) und [Puerto Rico](https://de.maddraxikon.com/index.php?title=Puerto_Rico&oldid=124394) bleiben sichtbar. Auf [Jamaika](https://de.maddraxikon.com/index.php?title=Jamaika&oldid=124391) sind die [Blue Mountains](https://de.maddraxikon.com/index.php?title=Blue_Mountains&oldid=120761) im Relief erkennbar. Auf [Yutaan](https://de.maddraxikon.com/index.php?title=Yutaan&oldid=103364) ist die Verzerrung bei Campeche auf etwa 50 km begrenzt. Die Küste bei Mérida bleibt erhalten.
- **[Azoren, Kanaren und Südatlantik](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-342).** Die [Azoren](https://de.maddraxikon.com/index.php?title=Azoren&oldid=124397) zeigen unter anderem Faial, São Miguel und Picoo mit seiner südlichen Landzunge, dem grauen Kegel und grünen Flanken. Für [Prinzesalis](https://de.maddraxikon.com/index.php?title=Prinzesalis&oldid=107370) ist keine konkrete Insel belegt. Die [Kanaren](https://de.maddraxikon.com/index.php?title=Kanarische_Inseln&oldid=116204) behalten die beschriebenen kargen Hänge. Die Lage und Form weiterer Inseln wie Madeira, der Kapverden, Tristan da Cunha, der Falklandinseln und Südgeorgiens folgen dem Höhenmodell. Ein eigener Beleg für 2556 ist damit nicht verbunden.

## Abweichungen vom Höhenmodell

Die [Meerenge von Paan’ma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-141) wäre bei einem Meeresspiegelanstieg von acht Metern weiterhin geschlossen. Das Maddraxikon nennt für [Guatemala](https://de.maddraxikon.com/index.php?title=Guatemala&oldid=115842), [Honduras](https://de.maddraxikon.com/index.php?title=Honduras&oldid=115841), [Nicaragua](https://de.maddraxikon.com/index.php?title=Nicaragua&oldid=115840), [Costa Rica](https://de.maddraxikon.com/index.php?title=Costa_Rica&oldid=116464) und [Panama](https://de.maddraxikon.com/index.php?title=Panama&oldid=114140) jeweils kleine Inselreste. Die Rekonstruktion öffnet die Passage und orientiert die verbliebenen 28 kleinen Landflächen an realen Gipfeln. Anzahl, Höhen, Ufer, Wassertiefen und die Einbeziehung von El Salvador sind Annäherungen. Die Farbgebung der Meerenge zeigt ein modelliertes Flachmeer.

Die [Inseln vor Meeraka und Amraka](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=169-242) haben keine durchweg gesicherten Koordinaten. Die folgenden Mittelpunkte dienen der Darstellung und sind keine Ortsdaten für das Maddraxikon.

| Insel | Modellposition | Grundlage |
| --- | --- | --- |
| [Keloid Island](https://de.maddraxikon.com/index.php?title=Keloid_Island&oldid=111947) | 38,88° N, 74,14° W | Rund 30 Seemeilen von der modellierten Küste bei [Avalon](https://de.maddraxikon.com/index.php?title=Avalon&oldid=111962). Der karge Vulkankegel ist etwa 600 m hoch. |
| [Insel der Höllenhunde](https://de.maddraxikon.com/index.php?title=Insel_der_H%C3%B6llenhunde&oldid=111000) | 39,26° N, 76,30° W | In der [Chesapeake Bay](https://de.maddraxikon.com/index.php?title=Chesapeake_Bay&oldid=120348). Die genaue Stelle in der Bucht und der Umriss sind offen. |
| [Porterazz](https://de.maddraxikon.com/index.php?title=Porterazz&oldid=124059) | 0,032° S, 47,77° W | Rund 60 km vor Brasiil, östlich der Amazonasmündung. Etwa 1,5 km² ergeben auf Zoom 6 weniger als einen ganzen Pixel. [Barbedazz](https://de.maddraxikon.com/index.php?title=Barbedazz&oldid=124400) ist Barbados und eine andere Insel. |

Für [Marsh Island](https://de.maddraxikon.com/index.php?title=Marsh_Island&oldid=122937), [Canaral](https://de.maddraxikon.com/index.php?title=Cape_Canaveral&oldid=124402), [Roanoke Island](https://de.maddraxikon.com/index.php?title=Roanoke_Island&oldid=124401) und die [Ilha de Maracá](https://de.maddraxikon.com/index.php?title=Ilha_de_Marac%C3%A1&oldid=124404) bleiben kleine, örtlich angepasste Landflächen erhalten. Bei Marsh Island erreicht das feinere Raster keine acht Meter. Die mögliche Zugehörigkeit von Canaral zum ausgetauschten Gebiet um [Titusville](https://de.maddraxikon.com/index.php?title=Titusville_%28LSD-Welt%29&oldid=124165) reicht für eine zusätzliche sichtbare Grenze nicht aus. Bei [Harbour View](https://de.maddraxikon.com/index.php?title=Harbour_View&oldid=124393) reicht das Ufer an die Mündung heran. Die beschriebenen überfluteten Ruinen von [Recife](https://de.maddraxikon.com/index.php?title=Recife&oldid=107170) bleiben im Wasser.

## Daten und Prüfung

Die Grundlage bilden [NOAA ETOPO 2022](https://www.ncei.noaa.gov/products/etopo-global-relief-model) mit 15 Bogensekunden Rasterweite, [Natural Earth](https://www.naturalearthdata.com/) und für ausgewählte Inseln das [Copernicus-Höhenmodell GLO-30](https://registry.opendata.aws/copernicus-dem/). GLO-30 bildet die Oberfläche samt möglicher Vegetation und Bebauung ab. Das Modell behandelt nur mit dem Meer verbundene tiefe Flächen als überflutet. Es enthält keine Vorhersage von Erosion, Strömungen oder tektonischen Veränderungen. [Rockall](https://www.data.gov.uk/dataset/1c76fd64-9b94-4ad1-9650-a6c81fd7afe5/elevation-rockall-and-helens-reef-high-resolution-multibeam-echosounder-bathymetry) und [São Pedro e São Paulo](https://www.gov.br/icmbio/pt-br/centrais-de-conteudo/estudos-cria-c3-a7-c3-a3o-saopedro-saopaulo-pdf#page=6) sind als sehr kleine Felsreste berücksichtigt. Unterhalb der Rasterauflösung können einzelne Schären und Sandbänke fehlen oder in Mischpixeln aufgehen.

Alle Kacheln leiten sich aus einem durchgehenden Relief in Web Mercator ab. Beim Einbau stimmten die SHA-256-Prüfsummen aller 561 PNGs mit den freigegebenen Dateien überein. Die Bildpunkte entsprechen den Ausschnitten in Figma. Zwölf Kacheln teilen sich die Alanta-See und die bereits freigegebenen Gebiete in [Fraace](maddraxiversum-fraace-2556.md), [Britana](maddraxiversum-britana-2556.md), im [Ärmelkanal](maddraxiversum-aermelkanal-2556.md) und in der [Nordsee](maddraxiversum-nordsee-2556.md). Alle 260.480 dort zuvor ganz oder teilweise sichtbaren Pixel und die Außenkanten zu unveränderten Nachbarkacheln blieben erhalten. Die Grundkacheln der Stufen 0 bis 3 bleiben unverändert.

Contains OS data © Crown Copyright and database rights 2026.

produced using Copernicus WorldDEM-30 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.

<details>
<summary>Verzeichnis aller Kacheln nach XYZ, jeweils einschließlich beider Grenzen</summary>

| Z | Zeilen Y | Spalten X je Zeile |
| ---: | ---: | ---: |
| 4 | 3 | 6 |
| 4 | 4 | 5–7 |
| 4 | 5 | 4–7 |
| 4 | 6 | 3–7 |
| 4 | 7 | 3–8 |
| 4 | 8–9 | 5–8 |
| 4 | 10 | 4–8 |
| 4 | 11 | 5–8 |
| 5 | 7 | 12–13 |
| 5 | 8 | 11–15 |
| 5 | 9–10 | 10–15 |
| 5 | 11 | 9–15 |
| 5 | 12 | 8–15 |
| 5 | 13 | 7–15 |
| 5 | 14 | 7–14 |
| 5 | 15 | 8–16 |
| 5 | 16 | 11–17 |
| 5 | 17 | 12–17 |
| 5 | 18 | 11–17 |
| 5 | 19 | 10–17 |
| 5 | 20–21 | 9–17 |
| 5 | 22 | 10–17 |
| 6 | 15 | 25–27 |
| 6 | 16 | 24–29 |
| 6 | 17 | 23–31 |
| 6 | 18–19 | 20–31 |
| 6 | 20–21 | 21–31 |
| 6 | 22 | 20–31 |
| 6 | 23 | 18–31 |
| 6 | 24 | 18–30 |
| 6 | 25 | 17–30 |
| 6 | 26 | 14–30 |
| 6 | 27–28 | 14–29 |
| 6 | 29 | 15–29 |
| 6 | 30 | 16–32 |
| 6 | 31 | 21–33 |
| 6 | 32 | 22–34 |
| 6 | 33–34 | 25–34 |
| 6 | 35 | 24–34 |
| 6 | 36 | 23–34 |
| 6 | 37 | 22–35 |
| 6 | 38 | 21–35 |
| 6 | 39–40 | 20–35 |
| 6 | 41–43 | 19–35 |
| 6 | 44–45 | 20–35 |

</details>
