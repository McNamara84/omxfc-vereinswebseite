#!/usr/bin/env bash
# Prüft den eingeschränkten Zugang aus Sicht eines nicht angemeldeten Gastes.
#
#   Probemodus:  MX_PROBE="$(cat ~/tmp/maddraxikon-zugang/probe-cookie)" ./pruefung.sh
#   Umgestellt:  ./pruefung.sh
#
# Nicht von einem Server der Vereinswebsite starten, deren Adressen sind ausgenommen.
# Die Seiten lassen sich über Umgebungsvariablen anpassen, siehe unten.
set -u

BASIS="${MX_BASIS:-https://de.maddraxikon.com}"
GESPERRT="${MX_GESPERRT:-Matthew_Drax}"                        # Artikel, der nicht verlinkt ist
GESPERRTES_BILD="${MX_GESPERRTES_BILD:-}"                      # Pfad ab /images/, etwa /images/a/ab/Bild.jpg
GESPERRTE_VERSION="${MX_GESPERRTE_VERSION:-}"                  # Versionsnummer dieses Artikels (oldid)
OEFFENTLICHES_BILD="${MX_OEFFENTLICHES_BILD:-}"                # Bild eines Portals
OEFFENTLICHE_SEITEN="${MX_OEFFENTLICH:-Hauptseite Maddrax-Heftromane Spezial:Anmelden Spezial:Benutzerkonto_anlegen}"

OPTIONEN=(--silent --show-error --max-time 30 --user-agent "OMXFC-Zugangspruefung/1.0" --referer "$BASIS/")
if [ -n "${MX_PROBE:-}" ]; then
  OPTIONEN+=(--cookie "mxZugangProbe=$MX_PROBE")
fi
ANTWORT="$(mktemp)"
trap 'rm -f "$ANTWORT"' EXIT
FEHLER=0

# pruefe <Name> <Pfad> <erwarteter Status> [<Text, der vorkommen muss>]
pruefe() {
  local status
  status="$(curl "${OPTIONEN[@]}" --output "$ANTWORT" --write-out '%{http_code}' "$BASIS$2")"
  if [[ "$status" =~ ^($3)$ ]] && { [ -z "${4:-}" ] || grep -q -- "$4" "$ANTWORT"; }; then
    printf 'OK      %s\n' "$1"
  else
    printf 'FEHLER  %s (Status %s, erwartet %s%s)\n' "$1" "$status" "$3" "${4:+ mit „$4“}"
    FEHLER=$((FEHLER + 1))
  fi
}

for seite in $OEFFENTLICHE_SEITEN; do
  pruefe "$seite ist lesbar" "/index.php?title=$seite" 200
done
pruefe "Stile und Skripte laden" "/load.php?modules=startup&only=scripts&raw=1" 200

# MediaWiki beantwortet gesperrte Seiten mit Status 200 und einer Fehlerseite. Geprüft wird
# deshalb deren Kennung. Der Bot-Schutz hat sie nicht und fällt so als Fehler auf.
KENNUNG="permissions-errors"
for seite in "$GESPERRT" "$GESPERRT&printable=yes" "$GESPERRT&action=raw" "$GESPERRT&action=history" \
  Spezial:Letzte_Änderungen Spezial:Aktive_Benutzer Spezial:Alle_Seiten Spezial:Spezialseiten "Spezial:Suche&search=Drax" \
  "Spezial:Durchsuchen/$GESPERRT" "Spezial:RDF_exportieren/$GESPERRT" "Spezial:Linkliste/$GESPERRT"; do
  pruefe "$seite ist gesperrt" "/index.php?title=$seite" "200|403" "$KENNUNG"
done

if [ -n "$GESPERRTE_VERSION" ]; then
  pruefe "Version eines gesperrten Artikels über die Hauptseite ist gesperrt" "/index.php?title=Hauptseite&oldid=$GESPERRTE_VERSION" "200|403" "$KENNUNG"
fi

for abfrage in "action=query&prop=revisions&rvprop=content&titles=$GESPERRT" "action=query&list=recentchanges" \
  "action=parse&page=$GESPERRT" "action=ask&query=[[Kategorie:Figuren]]" \
  "action=browsebysubject&subject=$GESPERRT" "action=opensearch&search=Drax"; do
  pruefe "API ${abfrage%%&titles*} ist gesperrt" "/api.php?format=json&$(printf '%s' "$abfrage" | sed 's/\[/%5B/g; s/\]/%5D/g')" "200|403" "readapidenied"
done
pruefe "REST-Seite ist gesperrt" "/rest.php/v1/page/$GESPERRT" 403
pruefe "REST-Suche ist gesperrt" "/rest.php/v1/search/page?q=Drax" 403

if [ -n "$GESPERRTES_BILD" ]; then
  pruefe "Bild eines gesperrten Artikels ist gesperrt" "$GESPERRTES_BILD" 403
else
  printf 'FEHLT   MX_GESPERRTES_BILD ist nicht gesetzt, der Bilderschutz wurde nicht geprüft\n'
  FEHLER=$((FEHLER + 1))
fi
if [ -n "$OEFFENTLICHES_BILD" ]; then
  pruefe "Bild einer öffentlichen Seite ist lesbar" "$OEFFENTLICHES_BILD" 200
fi

if [ "$FEHLER" -gt 0 ]; then
  printf '\n%d Prüfungen fehlgeschlagen.\n' "$FEHLER"
  exit 1
fi
printf '\nAlle Prüfungen bestanden.\n'
