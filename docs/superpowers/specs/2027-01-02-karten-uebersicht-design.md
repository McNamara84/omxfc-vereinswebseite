# Kartenübersicht `/karten`

Freigegeben am 2. Januar 2027.

## Ziel

Aus einer Karte sollen vier werden: Erde, Mond, Mars und Novis im Jahr 2557. Der Menüpunkt „MAPDRAX“ heißt deshalb „Karten“ und öffnet eine Übersicht. Verlinkt ist vorerst nur die Erde. Die drei anderen Karten folgen in eigenen PRs und sind bis dahin mit „Folgt“ angekündigt.

## Festlegungen

- `/karten` (`karten.index`) ist die Übersicht, `/karten/erde` (`karten.erde.index`) die bisherige Seite `/maddraxiversum`. Alle Unteradressen und Routennamen ziehen mit um.
- Die alten Adressen leiten dauerhaft weiter. Unterpfad und Parameter bleiben erhalten, damit geteilte Kartenpositionen und Prüflinks aus Feedback-Mails weiter funktionieren. Der Statuscode 308 behält auch die Methode bei, falls beim Deployment noch ein Tab offen ist.
- Die Übersicht sehen alle, die bisher den Menüpunkt gesehen haben. Der Grundzugang zur Erdkarte und sein Preis ändern sich nicht.
- „MAPDRAX“ bleibt der Name der Arbeitsgruppe und des Projekts. Die Menüsuche findet „Karten“ auch über „MAPDRAX“, „Maddraxiversum“ und „Weltkarte“.
- Klassen, Dateien, Cache-Schlüssel und Belohnungs-Slugs heißen weiter `maddraxiversum`. Gekaufte Freischaltungen hängen an diesen Slugs.

## Belohnung „Karte der Erde“

Mond, Mars und Novis bekommen später je eine eigene Belohnung. Der bisherige Grundzugang „Maddraxiversum“ heißt deshalb „Karte der Erde“. Eine Migration ändert nur den Titel und den Verweis in den Beschreibungen der Erweiterungen. Der Slug `maddraxiversum` bleibt, damit alle Freischaltungen gültig sind. Der `RewardSeeder` leitet Slugs aus dem Titel ab und bekommt diesen Slug fest vorgegeben, sonst entstünde eine zweite Belohnung.

## Kartenjahr 2557

Die Haupthandlung der Romane ist im Jahr 2557 angekommen. Die Karte nennt dieses Jahr überall, wo sie ihren eigenen Stand beschreibt. Datierte Ereignisse und Belege aus dem Jahr 2556 bleiben stehen, zum Beispiel „Im Herbst 2556 durchbrach die Dark Force das Tor“.

In der Chronik von Coellen gehört der Knopf „2556“ zum Blackout. Der neue Knopf „2557“ führt zurück zum Kartenstand.

Die Arbeitspläne unter `docs/plans/` behalten Namen und Inhalt, weil sie den Stand ihrer Entstehung dokumentieren.

## Geprüfte Wege

1. **Eigene Übersicht und Umzug aller Adressen (gewählt).** Jede weitere Karte bekommt einen Platz unter `/karten/…`.
2. **Nur `/maddraxiversum` umbenennen, Kacheln unter der alten Adresse lassen.** Weniger Änderungen, aber zwei Adressbäume für eine Karte.
3. **Untermenü mit vier Einträgen statt einer Übersicht.** Drei Einträge wären vorerst ohne Ziel.
