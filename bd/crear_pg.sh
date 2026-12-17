#!/bin/bash
# fleca360 · PASSAR UNA WEB A POSTGRESQL (12/12/2026, l'usuari: «un script que le digamos el dominio y el nombre, que dé de alta
# todo y nos dé el usuario y la contraseña»). S'executa al servidor Plesk, al Terminal SSH de root (Eines i configuració).
#
#   1) bash crear_pg.sh <domini> <nom_de_la_base>      crea la base i l'usuari, li dona permís i ho posa a config.local.php
#   2) a https://<domini>/erpweb/pg_copiar.php: llave maestra → «Empresa a zero» (o «Copiar-ho tot»)
#   3) bash crear_pg.sh motor <domini>                   posa 'motor' => 'pgsql' (la web passa a PostgreSQL)
#
# Après amb fleca360.com (12/12): el WWW-Root de Plesk pot ser una carpeta vella → es busca la carpeta que serveix la web de debò;
# el nom de la base no es pot repetir al servidor (fleca360_pg ja era de posgres.cangirabent.es); «sudo -u postgres» no hi funciona,
# el permís de crear esquemes el dona l'administrador de PostgreSQL de Plesk (posgresadmin) i demana la seva contrasenya;
# el Terminal SSH de Plesk enganxa «^[[200~» davant: les ordres que es donen comencen per «echo ;».
set -uo pipefail

ajuda() { echo "Ús:  bash crear_pg.sh <domini> <nom_de_la_base>     (ex.: bash crear_pg.sh riera.fleca360.com riera_pg)"; echo "     bash crear_pg.sh motor <domini>               (després de pg_copiar)"; exit 1; }
[[ $EUID -eq 0 ]] || { echo "S'ha d'executar com a root (Plesk › Eines i configuració › Terminal SSH)."; exit 1; }
command -v plesk >/dev/null || { echo "Aquest servidor no té Plesk."; exit 1; }
PHP=$(ls -1 /opt/plesk/php/*/bin/php 2>/dev/null | sort -V | tail -n 1); [[ -n "$PHP" ]] || PHP=$(command -v php || true)
[[ -n "$PHP" ]] || { echo "No trobo el PHP."; exit 1; }

MODE=crear
if [[ "${1:-}" == "motor" ]]; then MODE=motor; DOMINI="${2:-}"; else DOMINI="${1:-}"; BASE="${2:-}"; fi
[[ -n "$DOMINI" ]] || ajuda
[[ "$DOMINI" =~ ^[a-z0-9.-]+$ ]] || { echo "El domini, en minúscules i sense https:// (ex.: riera.fleca360.com)."; exit 1; }

# ---- quina carpeta serveix la web de debò: s'hi deixa un fitxer i es demana per internet ----
CANDS=$(find /var/www/vhosts -maxdepth 4 -path '*/tpvweb/config.local.php' 2>/dev/null | grep -v '\.BORRAR' || true)
CFG=""; MARCA="f360marca_$(date +%s)_$RANDOM.css"   # 16/12/2026 (riera): .css i no .txt, que tpvweb/.htaccess el prohibeix (403) i no trobava mai la carpeta
for c in $CANDS; do
  d=$(dirname "$c"); echo "$MARCA" > "$d/$MARCA" 2>/dev/null || continue; chmod 644 "$d/$MARCA"
  r=$(curl -ks --max-time 10 "https://$DOMINI/tpvweb/$MARCA" || true); rm -f "$d/$MARCA"
  if [[ "$r" == "$MARCA" ]]; then CFG="$c"; break; fi
done
[[ -n "$CFG" ]] || { echo "No trobo quina carpeta fa servir https://$DOMINI (cap tpvweb/config.local.php respon). Comprova el domini."; exit 1; }
echo "Web: $DOMINI · configuració (comprovada per internet): $CFG"

llegeix() { "$PHP" -r '$c = include $argv[1]; echo is_array($c) ? ($c[$argv[2]] ?? "") : "";' "$CFG" "$1"; }
escriu() {  # escriu clau=valor ... a config.local.php, amb còpia abans
  cp -p "$CFG" "$CFG.abans-$1"; shift
  "$PHP" -r '$f = $argv[1]; $c = include $f; if (!is_array($c)) exit(1); for ($i = 2; $i + 1 < $argc; $i += 2) $c[$argv[$i]] = $argv[$i + 1];
    $t = "<?php\n// Reescrit per bd/crear_pg.sh el " . date("d/m/Y H:i") . "\nreturn " . var_export($c, true) . ";\n";
    exit(file_put_contents($f . ".nou", $t) !== false && rename($f . ".nou", $f) ? 0 : 1);' "$CFG" "$@" \
  && "$PHP" -l "$CFG" >/dev/null
}

if [[ $MODE == motor ]]; then
  [[ -n "$(llegeix pg_base)" ]] || { echo "Aquesta web encara no té base PostgreSQL: primer «bash crear_pg.sh $DOMINI <nom>»."; exit 1; }
  [[ "$(llegeix motor)" == "pgsql" ]] && { echo "Ja hi és: aquesta web ja funciona amb PostgreSQL."; exit 0; }
  escriu motor motor pgsql || { cp -p "$CFG.abans-motor" "$CFG"; echo "ERROR escrivint; he tornat a posar l'original."; exit 1; }
  echo "FET: $DOMINI ja funciona amb PostgreSQL ($(llegeix pg_base)). Per tornar enrere: cp $CFG.abans-motor $CFG"; exit 0
fi

# ---- crear ----
[[ -n "${BASE:-}" ]] || ajuda
USUARI="${BASE}_u"
[[ "$BASE" =~ ^[a-z][a-z0-9_]{1,40}$ ]] || { echo "El nom de la base: lletres minúscules, números i _ (començant per lletra)."; exit 1; }
[[ -n "$(llegeix pg_base)" ]] && { echo "Aquesta web ja té base PostgreSQL («$(llegeix pg_base)»). No faig res."; exit 1; }
if plesk db -Ne "SELECT 1 FROM data_bases WHERE name = '$BASE'" 2>/dev/null | grep -q 1; then
  echo "Ja hi ha una base que es diu «$BASE» al servidor. Tria un altre nom (ex.: ${BASE}2)."; exit 1
fi
ADMIN=$(plesk db -Ne "SELECT admin_login FROM DatabaseServers WHERE type = 'postgresql' LIMIT 1" 2>/dev/null || true); ADMIN=${ADMIN:-posgresadmin}
# 16/12/2026 (riera): Plesk nomes deixa crear bases a la subscripcio («can be created only in a subscription»), no al subdomini: es busca quina es
SUBS=$(plesk db -Ne "SELECT p.name FROM domains d JOIN domains p ON p.id = d.webspace_id WHERE d.name = '$DOMINI' LIMIT 1" 2>/dev/null || true); SUBS=${SUBS:-$DOMINI}
echo "Subscripció de Plesk: $SUBS"
read -r -p "Crear la base «$BASE» i l'usuari «$USUARI» per a $DOMINI? (s/n) " R; [[ "$R" =~ ^[sSyY] ]] || { echo "Aturat. No s'ha fet res."; exit 1; }

CLAU=$(openssl rand -hex 16)
echo "1/4 Creant la base «$BASE»..."
plesk bin database --create "$BASE" -domain "$SUBS" -type postgresql -server localhost:5432 || { echo "ERROR creant la base (mira el missatge de sobre)."; exit 1; }
echo "2/4 Creant l'usuari «$USUARI»..."
plesk bin database --create-dbuser "$USUARI" -passwd "$CLAU" -domain "$SUBS" -server localhost:5432 -database "$BASE" || { echo "ERROR creant l'usuari."; exit 1; }
echo "3/4 Permís per crear les taules. Escriu la contrasenya de «$ADMIN» (la de l'administrador de PostgreSQL; no es veu en escriure):"
for i in 1 2 3; do
  psql -h localhost -U "$ADMIN" -d "$BASE" -q -c "GRANT CREATE ON DATABASE \"$BASE\" TO \"$USUARI\";" && { echo "    fet."; OK=1; break; }
  echo "    No ha anat bé; torna-ho a provar."
done
[[ -n "${OK:-}" ]] || echo "    AVÍS: sense aquest permís pg_copiar dirà «no pot crear esquemes». Ho podem fer després."
echo "4/4 Escrivint config.local.php (còpia a $CFG.abans-pg)..."
escriu pg pg_base "$BASE" pg_user "$USUARI" pg_password "$CLAU" pg_host localhost || { cp -p "$CFG.abans-pg" "$CFG"; echo "ERROR escrivint; he tornat a posar l'original."; exit 1; }

echo
echo "=============================================="
echo "  FET.  Web: $DOMINI   Base: $BASE   Usuari: $USUARI"
echo "  Contrasenya de la base: $CLAU"
echo "=============================================="
echo "Guarda-la (no la enviïs ni en facis fotos). Ja és a config.local.php."
echo "Ara: https://$DOMINI/erpweb/pg_copiar.php → llave maestra → «Empresa a zero»."
echo "I després:  bash $0 motor $DOMINI"
