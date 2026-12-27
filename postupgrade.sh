#!/bin/bash
# Shelly-Weiche - postupgrade
# command <ZUFALLSKENNUNG> <NAME> <FOLDER> <VERSION> <BASEFOLDER> <TEMPFOLDER>
#
# postinstall.sh laeuft beim Upgrade ohnehin und spielt dort zurueck, was preupgrade.sh gesichert hat (Konfiguration
# nach Inhalt, gemerkte haus/klima-Themen, Geraetezustand). Hier bleibt nur das Aufraeumen von Nebendateien eines
# abgebrochenen Schreibens. Das Protokoll (log/plugins/<ordner>/) loescht purge_installation nicht.
# [upgrade_daten] Argumente des Installers festhalten und den Baustein laden; am Ende raeumt er den Stand
# [upgrade_daten] fuer den Abbruchfall ab.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"

ARGV3=$3
ARGV5=$5
PFOLDER="${ARGV3:-shellyweiche}"
BASE="${ARGV5:-$LBHOMEDIR}"
if [ -z "$BASE" ] || [ ! -d "$BASE" ]; then
    SELF=$(cd "$(dirname "$0")" && pwd)
    BASE=$(cd "$SELF/../.." 2>/dev/null && pwd)
fi
case "$PFOLDER" in
    ''|*/*|*..*) echo "<WARNING> Unzulaessiger Ordnername '$PFOLDER' - nichts aufgeraeumt."; exit 0 ;;
esac
rm -f "$BASE/config/plugins/$PFOLDER/shelly.json.tmp."* \
      "$BASE/config/plugins/$PFOLDER.backup.json.tmp."* \
      "$BASE/data/plugins/$PFOLDER/"*.json.tmp.* 2>/dev/null
echo "<OK> postupgrade abgeschlossen."
if [ -s "$BASE/data/plugins/$PFOLDER/geraete.json" ]; then
    echo "<INFO> Erkannte Geraete und ihre letzten Werte sind erhalten."
else
    echo "<INFO> Es gab keinen gesicherten Geraetezustand; die Geraete erscheinen wieder mit ihrer naechsten Meldung."
fi
# [upgrade_daten] Alles ist zurueckgespielt: den Stand fuer den Abbruchfall abraeumen.
if command -v upgrade_daten_fertig >/dev/null 2>&1; then upgrade_daten_fertig "$UPGD_ORDNER" "$UPGD_WURZEL"; fi
exit 0
