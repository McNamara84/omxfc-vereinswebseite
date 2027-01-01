# Oblast Magadan im Maddraxiversum

Auf der [Weltkarte](../maddraxiversum-laender.md) und unter `/belohnungen` kostet die Oblast anfangs **20 Baxx**. Der Preis ist in der Verwaltung änderbar. Der Grundzugang genügt als Voraussetzung. Die neun Ortsblätter, die Festung und der Rückblick auf MX 141 sind enthalten. Die Ortssuche und die Reisezyklen bleiben eigene Käufe.

Die Weltkarte folgt der [Figma-Vorlage](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1362-9833) auf Z5. Die Küste lässt sich von Z4 bis Z12 verfolgen. Die Marker am Ko’yma führen bis Z12. **Hintergrund und Quellen** enthält unter anderem die Texte zu MX 141. Der Marker der Namenlosen Stadt öffnet das Ortsblatt mit dem Zugang zum Festungsplan. Die Prüfblätter erklären die Annahmen zu Entfernungen, Grenzen und Zeitständen.

## Orte und Schätzungen

Das Maddraxikon beschreibt [Ruland](https://de.maddraxikon.com/index.php?title=Ruland&oldid=125887) und die Region um die frühere Stadt. Als [Kaufgrenze](../../resources/maps/maddraxiversum/fog/magadan.json) dient die historische Oblast nach Natural Earth (RU-MAG). Eine politische Grenze für 2556 ist nicht überliefert. An der Südküste schließt die Maske die schmalen Landstreifen bis zur Küstenlinie der freien Meere ein. So bleibt nach dem Kauf auch in beiden Buchten bei Magadan kein schwarzer Rand.

| Weltkarte ab | Ortsblatt | Grundlage |
| --- | --- | --- |
| Z7 | Magadan | [Früherer Stadtpunkt](https://de.maddraxikon.com/index.php?title=Magadan&oldid=125271) bei 59,566667° N und 150,8° O. Die Stadt bestand schon im Juli 2521 nicht mehr. |
| Z8 | Fünffingerfelsen | Die [Felsformation](https://de.maddraxikon.com/index.php?title=F%C3%BCnffingerfelsen&oldid=125272) liegt am linken Ufer, etwa zwei Drittel des Weges von Tscherskij zur Quelle. Das entspricht im Modell rund 1.420 von 2.130 Flusskilometern. |
| Z12 | Ankerplatz der WANJA und Uferweg am Ko’yma | Schiff und Landweg sind relativ zum Felsen geschätzt. |
| Z11 und Z12 | Spitzer Felsen und Hohlweg zur Festung | Die Karte setzt für einen Tagesritt flussaufwärts rund 46 km an. Vom spitzen Felsen führt der Hohlweg nach Osten. |
| Z9 | Namenlose Stadt | Die [Festung im Wald](https://de.maddraxikon.com/index.php?title=Namenlose_Stadt&oldid=125273) liegt im Landesinneren. Ihr Standort und der Grundriss sind rekonstruiert. |
| Z9 und Z11 | Quelle des Ko’yma und Hügelkette am Ko’yma | Quellwiese und Höhenzug folgen in dieser Reihenfolge der Schilderung zum [Ko’yma](https://de.maddraxikon.com/index.php?title=Ko%27yma&oldid=125274). Beide Positionen sind geschätzt. |

Der [Festungsplan](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1362-9854) zeigt zehn Stationen vom Hohlweg bis zu Stapletons Labor im Juli 2521. Welche Gebäude 2556 noch stehen, ist offen. Der Rückblick auf [MX 141, Das trockene Meer](https://de.maddraxikon.com/index.php?title=Das_trockene_Meer&oldid=122279) folgt Urla und Mr. Black. Die [Minen der Narod’kratow](https://de.maddraxikon.com/index.php?title=Bergwerk_der_Narod%27kratow&oldid=125275) bleiben bei Chabarowsk. Der [Kratersee](maddraxiversum-kratersee-2556.md) ist im Grundzugang enthalten.

## Reiseroute

Für Matt und Aruula gilt die [Expedition](reiserouten/3-Expedition.md). Die geschätzte Linie aus MX 73 verläuft bereits durch den Norden Magadans. Mit Zyklus 3 und der Oblast wird der Abschnitt zwischen 65,77° N, 158,90° O und 65,49° N, 153,40° O sichtbar. Der Nebel schneidet ihn an den gemeinsamen Grenzen zu Tschukotka und Jakutien ab. Die Furt gehört im Kartenmodell zu Jakutien. Mit allen drei Gebieten ist der Ritt durchgehend sichtbar.

## Kartendaten und Prüfung

Der [Katalog](../../resources/maps/maddraxiversum/magadan.json) verknüpft 45 Ansichten mit 19 Bildvorlagen. Die Ausschnitte am Oberlauf, am Felsen und an der Stadt sowie der Festungsplan werden auch in der Weltansicht von Tschukotka verwendet. Der Server prüft die Berechtigung für den jeweils angeforderten Atlas. Bilddateien und Zeichnungen liegen außerhalb von `public`.

Die Geländegrundlage bilden Mapzen Terrain, Gewässer aus Natural Earth und die unbeschrifteten Kartenausschnitte. Das [Werkzeug](../../tools/maps/build_kratersee.py) erwartet Terrarium-Kacheln im Format `{z}-{x}-{y}.png` und das ZIP-Archiv der Flüsse im Maßstab 1:10 Mio.

```sh
python3 tools/maps/build_kratersee.py /pfad/terrarium /pfad/ne_10m_rivers_lake_centerlines.zip --region magadan
```

Die [Abdeckung](../../resources/maps/maddraxiversum/magadan/coverage.json) reicht von Z7 bis Z12. Ab Z10 ergänzen die feineren Blöcke das durchgehende Z9-Relief rund um die Orte. Außerhalb dieser Ausschnitte wird die Elternkachel vergrößert. Die persönliche Nebelmaske wird erst in der angeforderten Auflösung angewandt. Die [Feature-Tests](../../tests/Feature/MaddraxiversumMagadanTest.php) prüfen die Zugriffe, die Bildmaße, die Verknüpfungen, das Gelände und beide Grenzübergänge.
