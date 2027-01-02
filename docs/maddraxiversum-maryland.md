# Maryland im Kartenjahr 2557

Der [Entwurf in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=830-9819) folgt dem [Maddraxikon zu Maryland](https://de.maddraxikon.com/index.php?title=Maryland&oldid=125010). Die [Ortsblätter](../resources/maps/maddraxiversum/places.json) und [Ortspläne](../resources/maps/maddraxiversum/maryland.json) verlinken jeweils die zugrunde gelegte Artikelfassung.

## Zugang

Maryland kostet zum Start 30 Baxx. Der Kauf über die Karte oder über `/belohnungen` gilt unabhängig vom District of Columbia, New Jersey und Sylvaania. Die Chesapeake Bay und die Insel der Höllenhunde gehören zum Grundzugang. Das Inselzeichen öffnet vor dem Kauf das Maryland-Angebot und danach das Ortsblatt. Die Vorschau enthält nur den Namen sowie Angaben zum Zeichnen und Bedienen des Markers. Das Ortsblatt, die Einzelziele und die Planbilder unterliegen der Länderfreigabe. Die Weltansicht der Admins und die Prüfansicht einer Kartenmeldung behalten ihre bestehenden Zugriffsregeln.

## Orte und Maßstab

| Ab | Ort | Inhalt des vergrößerten Plans |
| --- | --- | --- |
| Z7 | Baltimore | City Hall, Hopkins Plaza 31 und Hafen |
| Z8 | Germantown | Alte Hauptstraße, Kirchplatz und Blockhütten |
| Z9 | Insel der Höllenhunde | Bootsgrotte, Meeresteich, Felsbecken und runde Bucht |
| Z9 | WMC-Übungsplatz | Früherer Ort mit eigenem Blatt, ohne Detailplan |
| Z9 | Pfahldorf | Absetzpunkt, Dorf, Schwimmstege, Konvoi und Sumpfrand |
| Z10 | Calodine | Landehügel, Wirtshaus, Dorfplatz, Spähposten und Graben |
| Z10 | Morrowhill Manor | Park, Tor, Steintreppe am See und zerstörtes Herrenhaus |
| Z10 | Fort Haxter | Camp, Funkstation, Hangars, Kasernen und Flugfeld |

Die 29 Ziele sind über die Punkte und die Namen im jeweiligen Plan erreichbar. Die Richtungsangaben beziehen sich auf das Gelände. Die sieben Pläne vergrößern einen Ausschnitt von Z12 um den Faktor acht. Der Maßstab zeigt 200 m. Alle Namen verwenden den gemeinsamen Schalter „Beschriftungen“.

## Lageentscheidungen

- Der Punkt 70 km östlich von Waashton läge beim angenommenen Wasserstand von +8 m in der Bucht. [Calodine](https://de.maddraxikon.com/index.php?title=Calodine&oldid=125017) liegt deshalb im bewaldeten Hinterland am Ostufer. [Morrowhill Manor](https://de.maddraxikon.com/index.php?title=Morrowhill_Manor&oldid=125013) liegt rund 90 km östlich von Waashton am See. Das Blatt beschreibt den Zustand nach der Zerstörung.
- Die Lage von [Fort Haxter](https://de.maddraxikon.com/index.php?title=Fort_Haxter&oldid=125016) und des ersten WMC-Übungsplatzes ist aus den Entfernungen angenähert. Germantoon Two gehört zum Blatt von [Germantown](https://de.maddraxikon.com/index.php?title=Germantown&oldid=125015). Für die von Doktor Moody geleitete Strahlenmessstation ist nur Maryland belegt. Sie bleibt ohne Koordinaten.
- Das Pfahldorf liegt im vergrößerten [Battle Creek Cypress Swamp](https://de.maddraxikon.com/index.php?title=Battle_Creek_Cypress_Swamp&oldid=125014). Die Lage der Hütten und der übrigen Einzelziele in den Plänen folgt den beschriebenen räumlichen Beziehungen. Die Geometrien sind kartografische Annäherungen.

## Gelände und Kartennebel

Die [Abdeckung](../resources/maps/maddraxiversum/maryland/coverage.json) umfasst 937 Kacheln von Z7 bis Z12 in 96 WebP-Blöcken. Ein Block enthält bis zu 4 × 4 Kacheln. Die Alphamaske spart den Distrikt aus. Die [Landesgrenze](../resources/maps/maddraxiversum/fog/maryland.json) beruht auf TIGERweb, Staat 24. Die [Ufermaske](../tools/maps/maryland-ufer.json) folgt den mit der Bucht verbundenen Wasserflächen auf Z12. Die Insel bleibt bei der Erzeugung des [Kartennebels](maddraxiversum-laender.md) frei. Zusätzliche kreisförmige Aussparungen um die acht Punkte würden die Ufer verfälschen.

Die [Zugriffstests](../tests/Feature/MaddraxiversumMarylandTest.php) vergleichen unter anderem Pixel am Hafen und auf der Insel vor und nach dem Kauf. Sie prüfen auch die Lage der 29 Ziele anhand von Ursprung, Maßstab und Bildkoordinaten der Pläne.

## Gelände an den Grenzen

Zwischen Sylvaania und Maryland folgen die Bergrücken auf Z7 bis Z12 einem gemeinsamen Höhenmodell (Terrarium). Die Schummerung wird aus der Hangneigung beiderseits der Grenze berechnet. In den Randbereichen gehen die Farben der Vegetation allmählich ineinander über. Auf Z7 bis Z9 gilt das auch für die angrenzenden Karten entlang der Ostküste bis Floydaa. Auf See gehen die Farben am äußeren Rand der Küstenblöcke in die Tiefenkarte der Alanta-See über. Die WebP-Blöcke enthalten den Übergang bereits. Die Alphakanäle und die Freischaltflächen bleiben unverändert.

Der [Kacheltest](../tests/Feature/MaddraxiversumTilesTest.php) vergleicht auf jeder Detailstufe benachbarte Pixelzeilen entlang der Grenze bei 39,72° N und 78,18° W. Er prüft die zusammengesetzte Karte bei freigeschaltetem Sylvaania und Maryland.
