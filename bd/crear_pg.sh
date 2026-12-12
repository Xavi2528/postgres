#!/bin/bash
# fleca360 · CREAR LA BASE POSTGRESQL D'UNA WEB (12/12/2026, l'usuari: «un script que le digamos el dominio y el nombre, que dé de alta
# todo y nos dé el usuario y la contraseña»). S'executa al servidor Plesk per SSH, com a root:
#
#     sudo bash crear_pg.sh fleca360.com fleca360_pg
#
# Fa: 1) crea a Plesk la base PostgreSQL (per al domini) i el seu usuari, amb una contrasenya a l'atzar;
#     2) fa l'usuari propietari de la base (si no, no pot crear els esquemes de fleca360);
#     3) posa 'pg_base', 'pg_user' i 'pg_password' a tpvweb/config.local.php d'aquella web (en guarda una còpia abans);
#     4) escriu a la pantalla l'usuari i la contrasenya (no es desen enlloc més).
# NO toca la base MariaDB ni posa 'motor' => 'pgsql': la web continua igual fins que a fleca360.com/erpweb/pg_copiar.php es fa
# «Empresa a zero» (o «Copiar-ho tot») i després es posa el motor.
set -euo pipefail

DOMINI="${1:-}"; BASE="${2:-}"; USUARI="${3:-${BASE}_u}"
if [[ -z "$DOMINI" || -z "$BASE" ]]; then echo "Ús: sudo bash crear_pg.sh <domini> <nom_de_la_base> [usuari]"; echo "Exemple: sudo bash crear_pg.sh fleca360.com fleca360_pg"; exit 1; fi
[[ "$BASE" =~ ^[a-z][a-z0-9_]{1,40}$ ]] || { echo "El nom de la base: lletres minúscules, números i _ (començant per lletra)."; exit 1; }
[[ "$USUARI" =~ ^[a-z][a-z0-9_]{1,40}$ ]] || { echo "El nom de l'usuari: lletres minúscules, números i _ (començant per lletra)."; exit 1; }
[[ $EUID -eq 0 ]] || { echo "S'ha d'executar com a root (sudo)."; exit 1; }
command -v plesk >/dev/null || { echo "Aquest servidor no té Plesk."; exit 1; }

# la carpeta de la web (on hi ha tpvweb/config.local.php)
# la carpeta de la web segons Plesk (fleca360.com pot ser a /var/www/vhosts/cangirabent.es/fleca360)
ARREL=$(plesk bin site --info "$DOMINI" 2>/dev/null | sed -n 's/^ *WWW-Root: *//p' | head -n 1 || true)
[[ -z "$ARREL" ]] && ARREL=$(plesk bin domain --info "$DOMINI" 2>/dev/null | sed -n 's/^ *WWW-Root: *//p' | head -n 1 || true)
CFG=""
[[ -n "$ARREL" && -f "$ARREL/tpvweb/config.local.php" ]] && CFG="$ARREL/tpvweb/config.local.php"
[[ -z "$CFG" ]] && CFG=$(find "/var/www/vhosts/$DOMINI" /var/www/vhosts/*/"$DOMINI" -maxdepth 4 -path '*/tpvweb/config.local.php' 2>/dev/null | head -n 1 || true)
[[ -n "$CFG" ]] || { echo "No trobo tpvweb/config.local.php de $DOMINI a /var/www/vhosts."; exit 1; }
echo "Web: $DOMINI · configuració: $CFG"
read -r -p "És aquesta? (s/n) " R; [[ "$R" =~ ^[sSyY] ]] || { echo "Aturat. No s'ha fet res."; exit 1; }

# el PHP de Plesk (per reescriure config.local.php sense errors)
PHP=$(ls -1 /opt/plesk/php/*/bin/php 2>/dev/null | sort -V | tail -n 1 || true); [[ -n "$PHP" ]] || PHP=$(command -v php || true)
[[ -n "$PHP" ]] || { echo "No trobo el PHP."; exit 1; }
if "$PHP" -r '$c = include $argv[1]; exit(is_array($c) && !empty($c["pg_base"]) ? 0 : 1);' "$CFG"; then
    echo "Aquesta web ja té 'pg_base' a config.local.php. No faig res."; exit 1
fi

# (abans: tr </dev/urandom | head → amb pipefail el tr acabava amb SIGPIPE i el script s'aturava sense dir res)
CLAU=$(openssl rand -hex 16 2>/dev/null || date +%s%N | sha256sum | cut -c1-32)
[[ ${#CLAU} -ge 24 ]] || { echo "No he pogut fer la contrasenya."; exit 1; }
trap 'echo "ERROR a la línia $LINENO: s ha aturat aquí (mira el missatge de sobre)."' ERR

echo "1/4 Creant la base PostgreSQL «$BASE» a Plesk..."
plesk bin database --create "$BASE" -domain "$DOMINI" -type postgresql -server localhost:5432
echo "2/4 Creant l'usuari «$USUARI»..."
plesk bin database --create-dbuser "$USUARI" -passwd "$CLAU" -domain "$DOMINI" -server localhost:5432 -database "$BASE"
echo "    L'usuari, propietari de la base (per poder crear els esquemes)..."
sudo -u postgres psql -v ON_ERROR_STOP=1 -q -c "ALTER DATABASE \"$BASE\" OWNER TO \"$USUARI\";" -c "GRANT ALL ON DATABASE \"$BASE\" TO \"$USUARI\";" \
  || PGPASSWORD="$(cat /etc/psa/.psa.shadow 2>/dev/null || true)" psql -h localhost -U admin -d postgres -v ON_ERROR_STOP=1 -q -c "ALTER DATABASE \"$BASE\" OWNER TO \"$USUARI\";" \
  || echo "    AVÍS: no he pogut fer-lo propietari. Si pg_copiar diu «no pot crear esquemes», fes-ho a Plesk."

echo "3/4 Escrivint config.local.php (còpia a ${CFG}.abans-pg)..."
cp -p "$CFG" "${CFG}.abans-pg"
F360_B="$BASE" F360_U="$USUARI" F360_P="$CLAU" "$PHP" -r '
  $f = $argv[1]; $c = include $f; if (!is_array($c)) { fwrite(STDERR, "config.local.php no torna una llista\n"); exit(1); }
  $c["pg_base"] = getenv("F360_B"); $c["pg_user"] = getenv("F360_U"); $c["pg_password"] = getenv("F360_P"); $c["pg_host"] = $c["pg_host"] ?? "localhost";
  $t = "<?php\n// Reescrit per bd/crear_pg.sh el " . date("d/m/Y H:i") . " (l\x27original: config.local.php.abans-pg)\nreturn " . var_export($c, true) . ";\n";
  if (file_put_contents($f . ".nou", $t) === false || !rename($f . ".nou", $f)) { fwrite(STDERR, "No es pot escriure\n"); exit(1); }' "$CFG"
"$PHP" -l "$CFG" >/dev/null || { echo "ERROR: el config nou no és bo; torno a posar l'original."; cp -p "${CFG}.abans-pg" "$CFG"; exit 1; }

echo "4/4 Fet."
echo
echo "=============================================="
echo "  Web:         $DOMINI"
echo "  Base:        $BASE"
echo "  Usuari:      $USUARI"
echo "  Contrasenya: $CLAU"
echo "=============================================="
echo "Guarda-la en un lloc segur (no la enviïs per xat). Ja és a config.local.php."
echo "Ara: https://$DOMINI/erpweb/pg_copiar.php → llave maestra → «Empresa a zero»."
