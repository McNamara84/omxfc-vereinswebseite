# Republik Komi im Maddraxiversum

Die Republik kostet **20 Baxx** und setzt den [Grundzugang](../maddraxiversum-laender.md) voraus. Die [Gebietsgrenze](../../resources/maps/maddraxiversum/fog/komi.json) folgt dem historischen Verwaltungsteil RU-KO aus Natural Earth 1:10 Mio. Östlich schließt die separat erhältliche Oblast Tjumen an.

Die Weltkarte folgt der [Übersicht auf Z4](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1392-37649). Die Hauptreihe führt zum Manaraga. Die fünf weiteren Zoomfolgen beginnen auf Z6. Die [Kaufvorschau](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1392-37532) entspricht im Projekt dem Kaufdialog mit aktuellem Guthaben.

## Quellenlage und Kartenpunkte

Bei der Prüfung der 987 Koordinateneinträge des Maddraxikons lag kein Punkt innerhalb der Republik. Auch die Suche nach den Ortsnamen und ihren Schreibvarianten ergab keine eindeutig in Komi verortete Romanhandlung. Der Artikel [Ruland](https://de.maddraxikon.com/index.php?title=Ruland) ordnet das Land ein. Der Artikel [Ural](https://de.maddraxikon.com/index.php?title=Ural) beschreibt den gebietsübergreifenden Gebirgszug.

Die sechs Punkte dienen der geografischen Orientierung. Die vier braunen Ortszeichen kennzeichnen frühere Städte. Ihr Zustand im Jahr 2556 ist unbekannt. Die beiden goldenen Dreiecke markieren Naturorte. Die Koordinaten beziehen sich auf die Stadtlage, den Gipfel oder die Felsgruppe.

| Weltkarte ab | Ortsblatt bis Z12 | Position | Zuordnung |
| --- | --- | --- | --- |
| Z7 | [Syktywkar](https://en.wikipedia.org/wiki/Syktyvkar) | 61,667° N · 50,817° O | Frühere Hauptstadt an Sysola und Wytschegda |
| Z7 | [Uchta](https://de.wikipedia.org/wiki/Uchta) | 63,567° N · 53,700° O | Frühere Industriestadt am gleichnamigen Fluss |
| Z7 | [Petschora](https://de.wikipedia.org/wiki/Petschora) | 65,133° N · 57,217° O | Früherer Stadtstandort am rechten Ufer |
| Z7 | [Workuta](https://de.wikipedia.org/wiki/Workuta) | 67,500° N · 64,033° O | Frühere Bergbaustadt nördlich des Polarkreises |
| Z8 | [Manaraga](https://en.wikipedia.org/wiki/Manaraga) | 65,044° N · 59,755° O | Gipfel im Nationalpark Jugyd Wa |
| Z8 | [Manpupuner](https://en.wikipedia.org/wiki/Manpupuner_rock_formations) | 62,258° N · 59,298° O | Sieben Felssäulen auf dem Plateau |

Im Ortsblatt erscheinen die Texte des [Katalogs](../../resources/maps/maddraxiversum/komi.json) unter **Hintergrund und Quellen**. Die Auswahl **Uraal** führt zu den Romanbezügen. Für die geografischen Angaben dienen auch das [Regionalportal](https://tourism.rkomi.ru/en/about/cities) und die [UNESCO](https://whc.unesco.org/en/list/719/). Die Artikelstände 125887 für Ruland und 124483 für den Ural sind als `oldid` hinterlegt. Die Ortssuche kennt unter anderem Syktyvkar, Vorkuta und Uraal.

## Uraal und Reiseroute

Die [Romanblätter](https://www.figma.com/design/6Tau95fWdKDKxEzYjIWRUk/Maddraxiversum?node-id=1392-46934) behandeln den ARET am Tura-Pass (MX 86), den Namen Uraal (MX 97), die Bunkerzivilisationen (MX 139), die beiden Übergänge der Heere (MX 148) und die Folgen der Explosion am Kratersee (MX 150). Die Lage der Bunker und des Osijanka-Passes bleibt offen.

Die [Route von Matt und Aruula](../maddraxiversum-reiserouten.md) führt in MX 85 nach Nydda und in MX 86 zum geschätzten Übergang bei 58,8° N und 59,3° O. Beide Strecken verlaufen außerhalb der Republik. Durch den Kauf von Komi wird keine zusätzliche Etappe sichtbar.

## Gelände

Die 44 unbeschrifteten WebP-Karten mit je 1152 × 812 Pixeln dienen als Vorlagen für das Gelände. Marker, Namen und Maßstäbe liegen darüber. Der Server wendet den persönlichen Kartennebel auf den jeweiligen Ausschnitt an. Die Weltkarte verwendet [140 Geländeblöcke](../../resources/maps/maddraxiversum/komi/coverage.json) mit voller Abdeckung bis Z9 und feinerem Relief rund um die sechs Ziele bis Z12.

Zum Neuberechnen der Blöcke werden die Kartenausschnitte, die Terrarium-Höhenkacheln als `{z}-{x}-{y}.png` und die Flussdaten von Natural Earth benötigt.

```sh
python3 tools/maps/build_kratersee.py /pfad/terrarium /pfad/ne_10m_rivers_lake_centerlines.zip --region komi
```

Die [Feature-Tests](../../tests/Feature/MaddraxiversumKomiTest.php) prüfen Kauf, Rechte, Quellen, Zoomfolgen und den unveränderten Verlauf der Reise.
