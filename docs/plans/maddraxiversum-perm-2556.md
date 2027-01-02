# Region Perm im Maddraxiversum

Nach dem [Grundkauf](../maddraxiversum-laender.md) kostet die gesamte Region **20 Baxx**. Die [Gebietsgrenze](../../resources/maps/maddraxiversum/fog/perm.json) folgt RU-PER aus Natural Earth 1:10 Mio. Dazu gehört auch das Gebiet um Kudymkar im früheren Autonomen Kreis der Komi-Permjaken. Die nördlich angrenzende [Republik Komi](maddraxiversum-komi-2556.md) bleibt separat erhältlich.

Die [Kaufvorschau](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1407-10033) und der [Ausschnitt auf Z10](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1408-11523) zeigen die Region auf der durchgehenden Weltkarte. Beim Kauf bleiben Ausschnitt und Zoom erhalten. Im Ortsblatt führt **Auf der Karte vergrößern** bis Z12.

## Schauplätze und Belege

| Ab | Ortsblatt bis Z12 | Position | Grundlage |
| --- | --- | --- | --- |
| Z6 | [Perm](https://de.maddraxikon.com/index.php?title=Perm&oldid=125908) | 58,010455° N · 56,229443° O | Ruinenstadt an der Kama |
| Z7 | [Perm I](https://de.maddraxikon.com/index.php?title=Perm_I&oldid=125909) | 58,010455° N · 56,229443° O | Der Große Peter liegt unter dem Stadtzentrum. |
| Z7 | [Perm II](https://de.maddraxikon.com/index.php?title=Perm_II&oldid=125910) | ≈ 58,3° N · 55,7° O | Geschätzte Lage nordwestlich von Perm I |
| Z7 | [Westhang des Urals](https://de.maddraxikon.com/index.php?title=Ural&oldid=124483) | 58,665° N · 58,74° O | Gebirgshang auf Höhe von Perm, auch unter „Uraal“ zu finden |
| Z8 | [Kama](https://de.maddraxikon.com/index.php?title=Kama&oldid=125907) | 58,01519° N · 56,10718° O | Flussabschnitt bei der Ruinenstadt |
| Z8 | [Kams’koe-See](https://de.maddraxikon.com/index.php?title=Putwin&oldid=122145) | ≈ 58,1544° N · 56,34132° O | Südteil des Sees am heutigen Ausfluss der Kama |
| Z11 | [Militärlager](https://de.maddraxikon.com/index.php?title=Perm_II&oldid=125910) | ≈ 58,3° N · 55,7° O | Ruinen über dem zweiten Bunker |

Die zwei Bunker teilen ihre Koordinaten jeweils mit dem Schauplatz an der Oberfläche. Versetzte Symbole mit Verbindungslinie machen beide Ebenen einzeln anwählbar. Das Maddraxikon nennt rund 49 km zwischen den Bunkern. Die dort angegebenen Koordinaten ergeben 44,7 km Luftlinie. Der gestrichelte Kreis bei Perm II auf Z8 bis Z11 zeigt den Spielraum von ±15 km aus der [Routenplanung](reiserouten/4-Kratersee.md).

Fluss, See und Berghang haben je einen repräsentativen Kartenpunkt. Der genaue Standort der Brücke südlich von Perm und die Uferlinie im Jahr 2556 sind unbekannt. Die [Quellennotizen in Figma](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1413-15016) und die 33 Einträge im [Katalog](../../resources/maps/maddraxiversum/perm.json) erläutern die Zuordnung. Unter **Hintergrund und Quellen** lassen sich die Texte und die zugehörigen Maddraxikon-Artikel aufrufen.

## Reiseroute

Mit [Zyklus 4](../maddraxiversum-reiserouten.md) und Perm erscheint [MX 86](https://de.maddraxikon.com/index.php?title=Die_Bunkerliga&oldid=122792) bei Perm I in der Romanliste. Die Fahrt im ARET führt vom geschätzten Tura-Pass über Perm I zu Perm II. Der geplante Passpunkt bei 58,8° N und 59,3° O liegt außerhalb der Region. MX 88 beginnt bei Perm II. Der Weg zur M7 ist unbekannt, daher erscheint die Weiterfahrt nach Moska gestrichelt. Die Karte schneidet beide Etappen am persönlichen Kartennebel ab.

## Gelände

Die 17 unbeschrifteten Vorlagen mit je 1152 × 812 Pixeln liefern das Relief von Z4 bis Z12. Die Weltkarte verwendet [59 Geländeblöcke](../../resources/maps/maddraxiversum/perm/coverage.json) mit regionaler Abdeckung von Z7 bis Z9 und feinerem Relief bei den Schauplätzen bis Z12. Zur Neuberechnung werden die Vorlagen, die Terrarium-Höhenkacheln als `{z}-{x}-{y}.png` und die Flussdaten von Natural Earth benötigt.

```sh
python3 tools/maps/build_kratersee.py /pfad/terrarium /pfad/ne_10m_rivers_lake_centerlines.zip --region perm
```

Die [Feature-Tests](../../tests/Feature/MaddraxiversumPermTest.php) prüfen den Kauf, die Sichtbarkeit unter Kartennebel, die Koordinaten, die Vorlagen und den Anschluss der beiden Reiseetappen.
