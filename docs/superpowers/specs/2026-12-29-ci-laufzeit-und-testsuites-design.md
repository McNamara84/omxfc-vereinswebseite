# CI-Laufzeit senken und Test-Suites überarbeiten

Stand: 29. Dezember 2026

## Anlass

Ein vollständiger Durchlauf auf `main` (Push bis fertiges Test-Deployment und
abgeschlossene Workflows) dauert regelmäßig über 40 Minuten. Die Test-Suites
sollen überarbeitet werden, ohne dass die Testabdeckung merklich sinkt.

## Messwerte vom 29. Dezember 2026

| Strecke | Dauer | Engpass |
|---|---|---|
| Pull Request bis „CI erforderlich“ | 24–27 min | Firefox-Shards 24–26 min, PHP-Shards 17–19 min |
| `main`: Test Impact Baseline | 46–51 min | ein ungeteilter Xdebug-Lauf, 44 min |
| `main`: Deployment Testinstanz | 36–73 min | Image bauen (11 min) und scannen (9 min), Warten auf Checks |
| `main`: Browser Tests im schlechten Fall | 65 min | ein Firefox-Shard startete nach 31 min Wartezeit |

Weitere Befunde:

- Ein Push auf `main` startet rund 20 Jobs gleichzeitig; ein Teil wartet auf
  freie Runner.
- `actions/checkout` dauert je Job 1–3 Minuten, im Deployment-Build 189 s.
- Playwright läuft in der CI mit einem Worker je Shard.
- Die PHP-Suite ist seit Oktober 2026 auf Pest umgestellt. Coverage-Untergrenzen
  in `tests/coverage-baselines/` gelten insgesamt und je Datei.
- 14 Jobnamen sind Pflichtchecks (`.github/required-status-checks.json`,
  Ruleset „Secure main“).

## Ziele

- Pull Request: „CI erforderlich“ in höchstens 15 Minuten.
- `main`: alle Workflows einschließlich Test-Deployment in höchstens 30 Minuten.
- Die Coverage-Untergrenzen für PHP und JavaScript bleiben unverändert in Kraft.

## Nicht-Ziele

- Kein Wechsel des Test-Runners oder der CI-Plattform, keine bezahlten Runner.
- Keine Abschwächung von Sicherheitsprüfungen (Image-Scans, Dependency Review,
  PHP-8.6-Gate, Mutation-Gates).
- WebKit bleibt in der CI ausgeschaltet.

## Was das Vorhaben scheitern ließe

- Eine Prüfung verschwindet stillschweigend: eine Eingabe, Rolle, Grenze oder
  Seiteneffektprüfung geht beim Zusammenlegen verloren.
- Ein Pflichtcheck wird umbenannt, ohne dass Ruleset und
  `.github/required-status-checks.json` im selben Schritt folgen.
- Schnellere, aber instabile Läufe (parallele Browser-Tests auf gemeinsamer
  Datenbank).

## Betrachtete Wege

1. **CI-Struktur umbauen, dann Tests überarbeiten (gewählt).** Die größten
   Zeitblöcke liegen außerhalb der Testinhalte: ungeteilte TIA-Aufzeichnung,
   Checkout, Warteschlange, Image-Build. Diese Änderungen berühren keinen Test
   und gefährden die Abdeckung nicht. Die Arbeit an den Tests folgt mit
   belastbaren Messwerten.
2. **Nur Tests kürzen.** Greift nicht: Der längste Block (TIA, Deployment) hängt
   nicht an einzelnen Tests, und jede Streichung riskiert Abdeckung.
3. **Volle Suite nur noch nachts, in PRs nur betroffene Tests (TIA).** Schnellste
   PR-Rückmeldung, schwächt aber die Pflichtchecks vor dem Merge. Verworfen.

## Entwurf

Reihenfolge nach Wirkung und Risiko; jeder Schritt ist ein eigener Pull Request
mit Vorher-/Nachher-Messung.

1. **Test Impact Baseline vom Push lösen.** `tia-baseline.yml` läuft nicht mehr
   bei jedem Push auf `main`, sondern nachts und per Hand. Sie ist kein
   Pflichtcheck. Entlastet die Runner-Warteschlange um den längsten Job.
2. **Browser-Tests beschleunigen.** Zuerst prüfen, ob die Playwright-Tests je
   Worker eine eigene Datenbank und einen eigenen PHP-Server bekommen können.
   Wenn ja: zwei Worker je Shard. Wenn nein: Firefox auf drei Shards. Der
   ARIA-Vorablauf bleibt erhalten.
3. **Checkout verschlanken.** Messen, was die Checkout-Zeit treibt (Arbeitsbaum,
   LFS, Kartendaten). Jobs, die große Daten nicht brauchen, holen sie per
   Sparse-Checkout nicht mehr.
4. **PHP-Tests auf mehr Shards verteilen.** Drei bis vier Shards statt zwei,
   `.pest/shards.json` erneuern, die längsten Testdateien nach Themen aufteilen.
   Das Zusammenführen der Coverage (`tools/testing/php-coverage.php`) und
   `wait-for-runtime-tests.mjs` folgen der Shard-Zahl.
5. **Deployment-Build beschleunigen.** Docker-Layer-Cache für den
   Anwendungs-Build; Scans bleiben vollständig.
6. **Tests überarbeiten.** Anhand der JUnit-Laufzeiten die langsamsten Dateien
   angehen (teure Vorbereitung teilen, Datasets statt Wiederholung). Prüfungen,
   die Browser- und Feature-Tests identisch abdecken, einmal behalten – dort,
   wo sie am billigsten laufen. Eigenständige Browser- und HTTP-Verträge bleiben
   getrennt (`tests/README.md`).

## Randbedingungen

- Schritte 2 und 4 ändern Pflichtcheck-Namen. `.github/required-status-checks.json`
  wird im selben Pull Request angepasst; das Ruleset „Secure main“ stellt der
  Repository-Eigentümer um.
- `tests/README.md`, `README.md` und `CLAUDE.md` werden mitgeführt.
- Coverage-Baselines werden nicht gesenkt. Sinkt eine Datei unter ihre Grenze,
  wird der Test nachgezogen, nicht die Grenze.

## Dem Umsetzenden überlassen

- Genaue Shard- und Worker-Zahl nach Messung.
- Uhrzeit des nächtlichen TIA-Laufs.
- Welche Testdateien in Schritt 6 zuerst drankommen.
