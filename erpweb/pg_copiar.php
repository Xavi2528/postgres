<?php
// 11/12/2026 (l'usuari: passar cancoll, cangirabent i riera a PostgreSQL, «limpio + paquete FACWIN»): copia les bases MariaDB de la web
// a la base PostgreSQL de la mateixa web, al servidor, sense volcats ni fitxers. Només amb la llave maestra (la mateixa galeta que pg_carregar).
// Funciona ABANS de canviar la web: només cal que tpvweb/config.local.php tingui 'pg_base', 'pg_user' i 'pg_password'; mentre no s'hi posa
// 'motor' => 'pgsql', la web continua amb MariaDB. Cada base de MariaDB (la central, les de cada empresa i les botigues a part) = un esquema.
// Passos: compat.sql → estructura (plantilles de bd/estructura amb el nom canviat; les taules que no hi són, des de MariaDB) → dades → comptadors.
// Les bases de MariaDB no es toquen mai (només SELECT).
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
@set_time_limit(120); @ini_set('memory_limit', '512M');

$arrel = dirname(__DIR__);
$ll = function (string $f): array { if (!is_file($f)) return []; ob_start(); try { $r = (array)(require $f); } catch (Throwable $e) { $r = []; } ob_end_clean(); return $r; };
$c = $ll($arrel . '/tpvweb/config.local.php') + $ll($arrel . '/tpvweb/config.php'); $e = $ll($arrel . '/erpweb/config.local.php');
if ((string)($c['pg_base'] ?? $e['pg_base'] ?? '') === '') {   // web sense base PostgreSQL: diu què hi falta (només si hi és o no, mai els valors)
    http_response_code(404); header('Content-Type: text/plain; charset=utf-8');
    $fl = $arrel . '/tpvweb/config.local.php'; $lc = $ll($fl);
    echo "Falta la base PostgreSQL a tpvweb/config.local.php.\n\n";
    echo 'tpvweb/config.local.php: ' . (is_file($fl) ? (count($lc) ? 'es llegeix bé' : 'NO ES POT LLEGIR (falta una coma o una cometa?)') : 'NO EXISTEIX') . "\n";
    foreach (['pg_base', 'pg_user', 'pg_password'] as $k) echo "  '$k': " . (isset($lc[$k]) && (string)$lc[$k] !== '' ? 'hi és' : 'NO HI ÉS') . "\n";
    exit;
}
foreach (['pg_base', 'pg_port', 'pg_user', 'pg_password', 'pg_host'] as $k) if (!isset($c[$k]) && isset($e[$k])) $c[$k] = $e[$k];
$claus = array_values(array_filter([(string)($c['clave_maestra'] ?? ''), (string)($e['clave_maestra'] ?? '')], 'strlen'));
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

function pgx_pagina(string $cos, bool $seguir = false): never {
    echo '<!doctype html><html lang="ca" translate="no"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Copiar MariaDB a PostgreSQL</title>'
        . ($seguir ? '<meta http-equiv="refresh" content="1;url=' . htmlspecialchars((string)($GLOBALS['pgx_seguir_url'] ?? ''), ENT_QUOTES) . '">' : '')
        . '<style>body{font:18px system-ui,sans-serif;margin:24px;color:#000;background:#f6f6f6}h1{font-size:26px}.ok{color:#0a6b0a}.ko{color:#b00000;white-space:pre-wrap}'
        . 'button,input{font:inherit;padding:8px 14px;color:#000}button{background:#e6eef8;border:1px solid #889;border-radius:6px;cursor:pointer;margin:4px}button.vermell{background:#f8e0e0}'
        . 'table{border-collapse:collapse;background:#fff}td{border:1px solid #ccc;padding:4px 10px}td.n{text-align:right}</style></head><body><h1>Copiar MariaDB a PostgreSQL</h1>'
        . $cos . '</body></html>';
    exit;
}
if (!$claus) pgx_pagina('<p class="ko">No hi ha llave maestra a config.local.php.</p>');

// entrar amb la llave maestra: la mateixa galeta que pg_carregar.php (val fins a mitjanit, també la d'ahir)
$tokAvui = hash_hmac('sha256', 'pgc|' . date('Ymd'), implode('|', $claus));
$tokAhir = hash_hmac('sha256', 'pgc|' . date('Ymd', time() - 86400), implode('|', $claus));
$avis = '';
if (isset($_POST['mestra'])) {
    $in = trim((string)$_POST['mestra']); $ok = false;
    foreach ($claus as $k) if ($in !== '' && ((str_starts_with($k, '$2y$') || str_starts_with($k, '$argon')) ? password_verify($in, $k) : hash_equals($k, $in))) $ok = true;
    if ($ok) { setcookie('pgc', $tokAvui, ['path' => '/erpweb/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']); header('Location: pg_copiar.php'); exit; }
    sleep(3); $avis = '<p class="ko">Llave maestra incorrecta.</p>';
}
$galeta = (string)($_COOKIE['pgc'] ?? '');
$tok = (hash_equals($tokAvui, $galeta) || hash_equals($tokAhir, $galeta)) ? $galeta : '';
if ($tok === '') pgx_pagina($avis . '<form method="post"><p>Llave maestra: <input class="pwd" name="mestra" autocomplete="off" autofocus style="-webkit-text-security:disc"></p><button>Entrar</button></form>');
$tokOk = hash_equals($tok, (string)($_REQUEST['t'] ?? ''));

// les dues connexions
try {
    $pg = new PDO('pgsql:host=' . ($c['pg_host'] ?? $c['host'] ?? 'localhost') . ';port=' . (int)($c['pg_port'] ?? 5432) . ';dbname=' . (string)$c['pg_base'],
        (string)($c['pg_user'] ?? ''), (string)($c['pg_password'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $pg->exec("SET client_encoding = 'UTF8'");
} catch (Throwable $x) { pgx_pagina('<p class="ko">No es pot connectar amb PostgreSQL: ' . $h($x->getMessage()) . '</p>'); }
try {
    $my = new PDO('mysql:host=' . ($c['host'] ?? 'localhost') . ';port=' . (int)($c['port'] ?? 3306) . ';charset=utf8mb4',
        (string)($c['user'] ?? $e['user'] ?? ''), (string)($c['password'] ?? $e['password'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (Throwable $x) { pgx_pagina('<p class="ko">No es pot connectar amb MariaDB: ' . $h($x->getMessage()) . '</p>'); }

$nomOk = fn($n) => is_string($n) && preg_match('/^\w{1,63}$/', $n);
$id = fn(string $n) => '"' . strtolower(str_replace('"', '', $n)) . '"';
$bt = fn(string $n) => '`' . str_replace('`', '', $n) . '`';
$hiHaMy = fn(string $b) => (bool)$my->query('SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ' . $my->quote($b))->fetchColumn();
$hiHaPg = fn(string $s) => (bool)$pg->query('SELECT 1 FROM information_schema.schemata WHERE schema_name = ' . $pg->quote(strtolower($s)))->fetchColumn();

// les bases de MariaDB: la central, les de cada empresa (i la seva _tpv) i les botigues que tenen base a part
$central = (string)($c['db_central'] ?? '') ?: 'tpvweb_central';
$bases = [];   // nom => plantilla ('central', 'emp', 'tpv' o '' = sense plantilla: tot des de MariaDB)
$empNom = [];  // base de l'empresa de cada _tpv (per canviar el nom a les vistes)
if ($nomOk($central) && $hiHaMy($central)) {
    $bases[$central] = 'central';
    try {
        foreach ($my->query('SELECT base_datos, base_tpv FROM ' . $bt($central) . '.`empresas` ORDER BY id') as $r) {
            if ($nomOk($r['base_datos']) && $hiHaMy($r['base_datos'])) $bases[$r['base_datos']] ??= 'emp';
            if ($nomOk($r['base_tpv']) && $hiHaMy($r['base_tpv']) && $nomOk($r['base_datos'])) { $bases[$r['base_tpv']] ??= 'tpv'; $empNom[$r['base_tpv']] = $r['base_datos']; }
        }
        foreach ($my->query('SELECT db_nombre FROM ' . $bt($central) . '.`tiendas` WHERE COALESCE(en_empresa, 0) = 0') as $r)
            if ($nomOk($r['db_nombre']) && $hiHaMy($r['db_nombre'])) $bases[$r['db_nombre']] ??= '';
    } catch (Throwable $x) {}
}
$eb = (string)($e['base'] ?? ''); if ($nomOk($eb) && $hiHaMy($eb)) $bases[$eb] ??= 'emp';
if (!$bases) pgx_pagina('<p class="ko">No trobo cap base de MariaDB (central «' . $h($central) . '»).</p>');

// on es desa per on va: una taula a PostgreSQL (així no cal cap carpeta)
$pg->exec('CREATE TABLE IF NOT EXISTS public.f360_copia (pas varchar(200) PRIMARY KEY, fet smallint NOT NULL DEFAULT 0, n bigint NOT NULL DEFAULT 0, total bigint NOT NULL DEFAULT 0, error text)');
$pg->exec('ALTER TABLE public.f360_copia ADD COLUMN IF NOT EXISTS clau text');   // l'última clau copiada de cada taula
$estat = []; foreach ($pg->query('SELECT * FROM public.f360_copia') as $r) $estat[$r['pas']] = $r;
$desa = function (string $pas, int $fet, int $n, int $total, string $err = '') use ($pg, &$estat) {
    $pg->prepare('INSERT INTO public.f360_copia (pas, fet, n, total, error) VALUES (?, ?, ?, ?, ?) ON CONFLICT (pas) DO UPDATE SET fet = EXCLUDED.fet, n = EXCLUDED.n, total = EXCLUDED.total, error = EXCLUDED.error')
        ->execute([$pas, $fet, $n, $total, $err !== '' ? $err : null]);
    $estat[$pas] = ['pas' => $pas, 'fet' => $fet, 'n' => $n, 'total' => $total, 'error' => $err];
};

// esborrar els esquemes i tornar a començar (només els d'aquesta llista)
$acc = $tokOk ? (string)($_REQUEST['a'] ?? '') : '';
$jaPg = strtolower((string)($c['motor'] ?? $e['motor'] ?? '')) === 'pgsql';   // la web ja hi treballa: no s'hi esborra res
if ($acc === 'esborrar' && isset($_POST['si']) && !$jaPg) {
    foreach (array_reverse(array_map('strval', array_keys($bases))) as $b) $pg->exec('DROP SCHEMA IF EXISTS ' . $id($b) . ' CASCADE');
    $pg->exec('DELETE FROM public.f360_copia'); $estat = [];
    header('Location: pg_copiar.php'); exit;
}

if ($acc === 'buida' && isset($_POST['si']) && !$jaPg) {   // empresa a zero: es copia només l'estructura
    $pg->exec('DELETE FROM public.f360_copia'); $estat = [];
    $desa('mode buida', 1, 0, 0);
    header('Location: pg_copiar.php?t=' . urlencode($tok) . '&a=auto'); exit;
}

// ---- estructura des de MariaDB (taules que la plantilla no porta, i columnes que hi falten) ----
$tipusPg = function (array $col): string {
    $t = strtolower((string)$col['DATA_TYPE']); $ct = strtolower((string)$col['COLUMN_TYPE']);
    switch ($t) {
        case 'tinyint': case 'smallint': case 'year': case 'bit': return 'smallint';
        case 'mediumint': case 'int': case 'integer': return str_contains($ct, 'unsigned') && $t === 'int' ? 'bigint' : 'integer';
        case 'bigint': return 'bigint';
        case 'decimal': case 'numeric': return 'numeric(' . (int)$col['NUMERIC_PRECISION'] . ',' . (int)$col['NUMERIC_SCALE'] . ')';
        case 'float': return 'real';
        case 'double': case 'real': return 'double precision';
        case 'date': return 'date';
        case 'datetime': case 'timestamp': return 'timestamp';
        case 'time': return 'time';
        case 'char': return 'char(' . max(1, (int)$col['CHARACTER_MAXIMUM_LENGTH']) . ')';
        case 'varchar': return 'varchar(' . max(1, (int)$col['CHARACTER_MAXIMUM_LENGTH']) . ')';
        case 'enum': case 'set': return 'varchar(255)';
        case 'tinyblob': case 'blob': case 'mediumblob': case 'longblob': case 'binary': case 'varbinary': return 'bytea';
    }
    return 'text';
};
$defPg = function (array $col, string $tp) use ($pg): string {
    $s = $col['COLUMN_DEFAULT'];
    if (str_contains(strtolower((string)$col['EXTRA']), 'auto_increment')) return ' GENERATED BY DEFAULT AS IDENTITY';
    $nn = $col['IS_NULLABLE'] === 'NO' ? ' NOT NULL' : '';
    if ($s === null || strtoupper((string)$s) === 'NULL' || $tp === 'bytea') return $nn;
    $s = (string)$s;
    if (preg_match('/^current_timestamp/i', $s)) return ' DEFAULT CURRENT_TIMESTAMP' . $nn;
    if (preg_match("/^'(.*)'$/s", $s, $m)) $s = str_replace("''", "'", $m[1]);   // MariaDB 10.2+: els textos van entre cometes
    if (str_starts_with($s, '0000-00-00')) return $nn;
    if (preg_match('/^(smallint|integer|bigint|numeric|real|double)/', $tp)) return is_numeric($s) ? ' DEFAULT ' . $s . $nn : $nn;
    return ' DEFAULT ' . $pg->quote($s) . $nn;
};
$estructuraMy = function (string $b) use ($my, $pg, $id, $tipusPg, $defPg): array {
    $avisos = [];
    $q = $my->prepare('SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH, NUMERIC_PRECISION, NUMERIC_SCALE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
        FROM information_schema.COLUMNS c WHERE TABLE_SCHEMA = ? AND EXISTS (SELECT 1 FROM information_schema.TABLES t WHERE t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME AND t.TABLE_TYPE = \'BASE TABLE\')
        ORDER BY TABLE_NAME, ORDINAL_POSITION');
    $q->execute([$b]); $taules = []; foreach ($q as $r) $taules[strtolower($r['TABLE_NAME'])][] = $r;
    $q = $pg->prepare('SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = ?'); $q->execute([strtolower($b)]);
    $hiHa = []; foreach ($q as $r) $hiHa[$r['table_name']][$r['column_name']] = true;
    $q = $pg->prepare("SELECT table_name FROM information_schema.views WHERE table_schema = ?"); $q->execute([strtolower($b)]);
    foreach ($q as $r) $hiHa[$r['table_name']]['*vista'] = true;
    $pg->exec('CREATE SCHEMA IF NOT EXISTS ' . $id($b));
    foreach ($taules as $t => $cols) {
        if (isset($hiHa[$t]['*vista'])) continue;                                          // a la plantilla és una vista: es queda la vista
        $T = $id($b) . '.' . $id($t);
        try {
            if (!isset($hiHa[$t])) {
                $def = []; foreach ($cols as $col) { $tp = $tipusPg($col); $def[] = $id($col['COLUMN_NAME']) . ' ' . $tp . $defPg($col, $tp); }
                $pg->exec('CREATE TABLE ' . $T . ' (' . implode(', ', $def) . ')');
                $k = $my->prepare('SELECT INDEX_NAME, NON_UNIQUE, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX');
                $k->execute([$b, $cols[0]['TABLE_NAME']]); $ix = [];
                foreach ($k as $r) { $ix[$r['INDEX_NAME']]['u'] = !(int)$r['NON_UNIQUE']; $ix[$r['INDEX_NAME']]['c'][] = $id($r['COLUMN_NAME']); }
                foreach ($ix as $nom => $x) {
                    try {
                        if ($nom === 'PRIMARY') $pg->exec('ALTER TABLE ' . $T . ' ADD PRIMARY KEY (' . implode(', ', $x['c']) . ')');
                        else $pg->exec('CREATE ' . ($x['u'] ? 'UNIQUE ' : '') . 'INDEX ' . $id(substr($t . '_' . strtolower($nom), 0, 63)) . ' ON ' . $T . ' (' . implode(', ', $x['c']) . ')');
                    } catch (Throwable $x2) { $avisos[] = $t . '.' . $nom . ': ' . $x2->getMessage(); }
                }
                $avisos[] = 'taula nova: ' . $t;
            } else {
                foreach ($cols as $col) {
                    if (isset($hiHa[$t][strtolower($col['COLUMN_NAME'])])) continue;
                    $tp = $tipusPg($col); $df = $defPg($col, $tp);
                    if (str_contains($df, 'IDENTITY')) $df = '';
                    $pg->exec('ALTER TABLE ' . $T . ' ADD COLUMN ' . $id($col['COLUMN_NAME']) . ' ' . $tp . str_replace(' NOT NULL', '', $df));
                    $avisos[] = 'columna nova: ' . $t . '.' . strtolower($col['COLUMN_NAME']);
                }
            }
        } catch (Throwable $x) { $avisos[] = $t . ': ' . $x->getMessage(); }
    }
    return $avisos;
};

// ---- els passos ----
$plant = ['central' => 'can_central', 'emp' => 'gir001', 'tpv' => 'gir001_tpv'];
$passos = ['compat' => ['compat']];
foreach ($bases as $b => $p) { $b = (string)$b; /* «36001» com a clau de llista és un número */ if ($p !== '') $passos['plantilla ' . $b] = ['plantilla', $b, $p]; $passos['estructura ' . $b] = ['estructura', $b]; }
// les dades: una per taula (la llista es fa quan l'estructura ja hi és)
foreach ($bases as $b => $p) {
    $b = (string)$b;
    if (empty($estat['estructura ' . $b]['fet'])) continue;
    $q = $my->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"); $q->execute([$b]);
    $ts = array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN));
    // primer les taules a què apunten les claus foranes (empresas abans que tiendas...)
    $q = $pg->prepare("SELECT cl.relname t, cf.relname f FROM pg_constraint k JOIN pg_class cl ON cl.oid = k.conrelid JOIN pg_class cf ON cf.oid = k.confrelid JOIN pg_namespace n ON n.oid = cl.relnamespace WHERE k.contype = 'f' AND n.nspname = ?");
    $q->execute([strtolower($b)]); $dep = []; foreach ($q as $r) if ($r['t'] !== $r['f']) $dep[$r['t']][] = $r['f'];
    $ordre = []; $vist = [];
    $posa = function ($t) use (&$posa, &$ordre, &$vist, $dep, $ts) { $k = strtolower($t); if (isset($vist[$k])) return; $vist[$k] = true;
        foreach ($dep[$k] ?? [] as $f) foreach ($ts as $t2) if (strtolower($t2) === $f) $posa($t2); $ordre[] = $t; };
    foreach ($ts as $t) $posa($t);
    // 12/12/2026 (l'usuari: «fleca360.com: eliminar toda la base de datos y poner la nueva de Postgres, después los datos del FACWIN» · «borrar todo»):
    // «empresa a zero» = només l'estructura; de dades, només la fila de l'empresa a la central (perquè la web sàpiga quina base és la seva)
    foreach ($ordre as $t) if (empty($estat['mode buida']['fet']) || ($p === 'central' && strtolower($t) === 'empresas')) $passos['dades ' . $b . '.' . strtolower($t)] = ['dades', $b, $t];
    $passos['comptadors ' . $b] = ['comptadors', $b];
}
// mentre no hi és l'estructura de totes, encara no se saben les taules: un pas «dades» que fa de marca
$totes = true; foreach ($bases as $b => $p) if (empty($estat['estructura ' . $b]['fet'])) $totes = false;
if (!$totes) $passos['dades'] = ['espera'];

$fer = function (array $pas, string $nom, float $fins) use ($pg, $my, $arrel, $id, $bt, $plant, $empNom, $estructuraMy, $hiHaPg, $desa, &$estat): bool {
    // torna true si el pas s'ha acabat
    switch ($pas[0]) {
        case 'compat':
            $pg->exec((string)file_get_contents($arrel . '/bd/compat.sql')); $desa($nom, 1, 0, 0); return true;
        case 'plantilla':
            [, $b, $p] = $pas;
            if ($hiHaPg($b)) throw new RuntimeException('L\'esquema «' . $b . '» ja existeix a PostgreSQL. Si és d\'una prova d\'abans, «Esborrar-ho i tornar a començar».');
            $sql = (string)file_get_contents($arrel . '/bd/estructura/' . $plant[$p] . '.sql');
            if ($p === 'tpv') { $sql = preg_replace('/(?<!\w)gir001_tpv(?!\w)/', strtolower($b), $sql); $sql = preg_replace('/(?<!\w)gir001(?!\w)/', strtolower($empNom[$b] ?? 'gir001'), $sql); }
            else $sql = preg_replace('/(?<!\w)' . $plant[$p] . '(?!\w)/', strtolower($b), $sql);
            $pg->beginTransaction(); try { $pg->exec($sql); $pg->commit(); } catch (Throwable $x) { $pg->rollBack(); throw $x; }
            $desa($nom, 1, 0, 0); return true;
        case 'estructura':
            $av = $estructuraMy($pas[1]); $desa($nom, 1, count($av), 0, implode("\n", array_slice($av, 0, 40))); return true;
        case 'dades':
            [, $b, $t] = $pas; $T = $id($b) . '.' . $id($t);
            $q = $pg->prepare('SELECT column_name, data_type FROM information_schema.columns WHERE table_schema = ? AND table_name = ?'); $q->execute([strtolower($b), strtolower($t)]);
            $tpg = []; foreach ($q as $r) $tpg[$r['column_name']] = $r['data_type'];
            $q = $my->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION'); $q->execute([$b, $t]);
            $cols = array_values(array_filter(array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN)), fn($x) => isset($tpg[strtolower($x)])));
            $q = $my->prepare("SELECT COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = 'PRIMARY' ORDER BY SEQ_IN_INDEX"); $q->execute([$b, $t]);
            $pk = array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN));
            $q = $pg->prepare('SELECT table_type FROM information_schema.tables WHERE table_schema = ? AND table_name = ?'); $q->execute([strtolower($b), strtolower($t)]);
            if ((string)$q->fetchColumn() !== 'BASE TABLE') { $desa($nom, 1, 0, 0); return true; }   // a PostgreSQL és una vista (les botigues): no es copia
            if (!$cols || !$tpg) { $desa($nom, 1, 0, 0, 'sense columnes a PostgreSQL'); return true; }
            // 11/12/2026 (cancoll001.subcta: varchar(12) a la plantilla, més llarg a MariaDB): si a MariaDB un camp és més ample, s'eixampla aquí;
            // si no es pot (el fa servir una vista), el text es talla a la mida de PostgreSQL
            $talla = [];
            $q = $pg->prepare('SELECT column_name, data_type, character_maximum_length l, numeric_precision p, numeric_scale s FROM information_schema.columns WHERE table_schema = ? AND table_name = ?'); $q->execute([strtolower($b), strtolower($t)]);
            $mpg = []; foreach ($q as $r) $mpg[$r['column_name']] = $r;
            $q = $my->prepare('SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH l, NUMERIC_PRECISION p, NUMERIC_SCALE s FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'); $q->execute([$b, $t]);
            foreach ($q as $r) {
                $cn = strtolower((string)$r['COLUMN_NAME']); $x = $mpg[$cn] ?? null; if (!$x) continue;
                $nou = null;
                if (in_array($x['data_type'], ['character varying', 'character'], true) && $r['l'] !== null && (int)$r['l'] > (int)$x['l']) $nou = ($x['data_type'] === 'character' ? 'char(' : 'varchar(') . min((int)$r['l'], 10485760) . ')';
                if ($x['data_type'] === 'numeric' && $r['p'] !== null && ((int)$r['p'] - (int)$r['s'] > (int)$x['p'] - (int)$x['s'] || (int)$r['s'] > (int)$x['s'])) $nou = 'numeric(' . max((int)$r['p'] - (int)$r['s'], (int)$x['p'] - (int)$x['s']) + max((int)$r['s'], (int)$x['s']) . ',' . max((int)$r['s'], (int)$x['s']) . ')';
                if ($x['data_type'] === 'smallint' && in_array(strtolower((string)$r['DATA_TYPE']), ['int', 'mediumint', 'bigint'], true)) $nou = strtolower((string)$r['DATA_TYPE']) === 'bigint' ? 'bigint' : 'integer';
                if ($nou === null) continue;
                try { $pg->exec('ALTER TABLE ' . $T . ' ALTER COLUMN ' . $id($cn) . ' TYPE ' . $nou); }
                catch (Throwable $x2) { if ($x['l'] !== null) $talla[$cn] = (int)$x['l']; }
            }
            $q = $pg->prepare("SELECT a.attname FROM pg_index i JOIN pg_attribute a ON a.attrelid = i.indrelid AND a.attnum = ANY(i.indkey) WHERE i.indisprimary AND i.indrelid = CAST(? AS regclass)");
            $q->execute([$T]); $pkPg = array_map('strval', $q->fetchAll(PDO::FETCH_COLUMN));
            $n = (int)($estat[$nom]['n'] ?? 0);
            $total =(int)$my->query('SELECT COUNT(*) FROM ' . $bt($b) . '.' . $bt($t))->fetchColumn();
            if ($n === 0) $pg->exec('DELETE FROM ' . $T);
            $tros = max(50, min(2000, intdiv(30000, count($cols))));
            $selC = implode(', ', array_map($bt, $cols)); $insC = implode(', ', array_map($id, $cols));
            // sense clau a MariaDB: s'ordena per les columnes (si no, els trossos amb OFFSET podrien repetir files)
            $ord = ' ORDER BY ' . ($pk ? implode(', ', array_map($bt, $pk)) : implode(', ', range(1, min(16, count($cols)))));
            // 11/12/2026 (cangirabent.es, milions de files): amb clau, cada tros continua des de l'última clau copiada (amb OFFSET cada tros anava més lent)
            $pkI = []; foreach ($pk as $kc) { $ix = array_search($kc, $cols, true); if ($ix === false) { $pkI = []; break; } $pkI[] = $ix; }
            $clau = $n > 0 && $pkI ? json_decode((string)($estat[$nom]['clau'] ?? ''), true) : null;
            $fi = false;
            while ($n < $total && microtime(true) < $fins) {
                if ($pkI && $n > 0 && is_array($clau) && count($clau) === count($pkI)) {
                    $or = []; $par = [];
                    foreach ($pk as $j => $kc) { $and = []; for ($k = 0; $k < $j; $k++) { $and[] = $bt($pk[$k]) . ' = ?'; $par[] = $clau[$k]; } $and[] = $bt($kc) . ' > ?'; $par[] = $clau[$j]; $or[] = '(' . implode(' AND ', $and) . ')'; }
                    $sq = $my->prepare('SELECT ' . $selC . ' FROM ' . $bt($b) . '.' . $bt($t) . ' WHERE ' . implode(' OR ', $or) . $ord . ' LIMIT ' . $tros); $sq->execute($par);
                    $files = $sq->fetchAll(PDO::FETCH_NUM);
                } else $files = $my->query('SELECT ' . $selC . ' FROM ' . $bt($b) . '.' . $bt($t) . $ord . ' LIMIT ' . $tros . ' OFFSET ' . $n)->fetchAll(PDO::FETCH_NUM);
                if (!$files) { $fi = true; break; }
                if ($pkI) { $ult = end($files); $clau = array_map(fn($ix) => $ult[$ix], $pkI); }
                $vals = []; $tipus = [];
                foreach ($files as $f) foreach ($cols as $i => $cn) {
                    $v = $f[$i]; $dt = $tpg[strtolower($cn)];
                    if ($v !== null) {
                        if ($dt === 'bytea') { $tipus[] = PDO::PARAM_LOB; $vals[] = $v; continue; }
                        $v = (string)$v;
                        if (($dt === 'date' || str_starts_with($dt, 'timestamp')) && (str_starts_with($v, '0000') || preg_match('/^\d{4}-(00|\d\d-00)/', $v))) $v = null;
                        elseif ($dt === 'date' || str_starts_with($dt, 'timestamp')) { if (!preg_match('/^\d{4}-\d\d-\d\d/', $v)) $v = null; }
                        elseif (in_array($dt, ['smallint', 'integer', 'bigint', 'numeric', 'real', 'double precision'], true)) { if (!is_numeric($v)) $v = null; }
                        else { $v = str_replace("\0", '', $v); if (!mb_check_encoding($v, 'UTF-8')) $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
                            if (isset($talla[strtolower($cn)])) $v = mb_substr($v, 0, $talla[strtolower($cn)]); }
                    }
                    $tipus[] = $v === null ? PDO::PARAM_NULL : PDO::PARAM_STR; $vals[] = $v;
                }
                $fila = '(' . implode(', ', array_fill(0, count($cols), '?')) . ')';
                $st = $pg->prepare('INSERT INTO ' . $T . ' (' . $insC . ') VALUES ' . implode(', ', array_fill(0, count($files), $fila)) . ' ON CONFLICT DO NOTHING');   // 11/12/2026 cancoll t21cab: una fila repetida per la clau de PostgreSQL no atura la còpia
                foreach ($vals as $i => $v) $st->bindValue($i + 1, $v, $tipus[$i]);
                $st->execute();
                $n += count($files); $desa($nom, 0, $n, $total);
                if ($pkI) $pg->prepare('UPDATE public.f360_copia SET clau = ? WHERE pas = ?')->execute([json_encode($clau), $nom]);
            }
            if ($n >= $total || $fi) {
                $dins = (int)$pg->query('SELECT COUNT(*) FROM ' . $T)->fetchColumn();
                $desa($nom, 1, $n, $total, $dins < $total ? ($total - $dins) . ' files repetides per la clau de PostgreSQL (' . implode(', ', $pkPg) . '): no copiades' : '');
                return true;
            }
            return false;
        case 'comptadors':
            $q = $pg->prepare("SELECT table_name t, column_name c FROM information_schema.columns WHERE table_schema = ? AND (is_identity = 'YES' OR column_default LIKE 'nextval(%')");
            $q->execute([strtolower($pas[1])]); $k = 0;
            foreach ($q->fetchAll() as $r) {
                $pg->query('SELECT setval(pg_get_serial_sequence(' . $pg->quote($id($pas[1]) . '.' . $id($r['t'])) . ', ' . $pg->quote($r['c']) . '), COALESCE(MAX(' . $id($r['c']) . '), 0) + 1, false) FROM ' . $id($pas[1]) . '.' . $id($r['t']));
                $k++;
            }
            $desa($nom, 1, $k, 0); return true;
    }
    return true;
};

$seguir = false; $error = '';
foreach ($estat as $r) if (!empty($r['error']) && empty($r['fet'])) $error = $r['pas'] . ': ' . $r['error'];
if ($acc === 'auto' || $acc === 'seguent') {
    $error = ''; $fins = microtime(true) + 25;
    foreach ($passos as $nom => $pas) {
        if (!empty($estat[$nom]['fet']) || $pas[0] === 'espera') continue;
        try { $acabat = $fer($pas, $nom, $fins); }
        catch (Throwable $x) { $error = $nom . ': ' . $x->getMessage(); $desa($nom, 0, (int)($estat[$nom]['n'] ?? 0), (int)($estat[$nom]['total'] ?? 0), $x->getMessage()); break; }
        if (!$acabat || microtime(true) >= $fins || $acc === 'seguent') break;
    }
    $seguir = $error === '' && $acc === 'auto';   // continua d'aquí a 1 s (tornant a fer la llista de passos)
}

// la pàgina
$fets = 0; foreach ($passos as $nom => $p) if (!empty($estat[$nom]['fet'])) $fets++;
$acabat = $totes && $fets === count($passos);
if ($acabat) $seguir = false;
$GLOBALS['pgx_seguir_url'] = 'pg_copiar.php?t=' . urlencode($tok) . '&a=auto&r=' . time();
$cos = '<p>MariaDB → PostgreSQL «<b>' . $h($c['pg_base']) . '</b>» · bases: <b>' . $h(implode(', ', array_keys($bases))) . '</b></p>';
try {   // qui som i de qui és la base: sense permís per crear esquemes no es pot fer res (a Plesk, l'usuari bo és el propietari de la base)
    $qui = $pg->query("SELECT current_user u, pg_get_userbyid(d.datdba) o, has_database_privilege(current_user, current_database(), 'CREATE') c FROM pg_database d WHERE d.datname = current_database()")->fetch();
    $cos .= '<p>Usuari: <b>' . $h($qui['u']) . '</b> · la base és de <b>' . $h($qui['o']) . '</b> · pot crear esquemes: <b>' . ($qui['c'] ? 'sí' : '<span class="ko">no</span>') . '</b></p>';
    if (!$qui['c']) $cos .= '<p class="ko">Aquest usuari no pot crear esquemes. A tpvweb/config.local.php posa \'pg_user\' => \'' . $h($qui['o']) . '\' i la contrasenya d\'aquest usuari (a Plesk: Bases de dades › ' . $h($c['pg_base']) . ' › Usuaris).</p>';
} catch (Throwable $x) {}
$cos .= '<p>Fets: <b>' . $fets . '</b> de <b>' . count($passos) . '</b> passos' . ($acabat ? ' · <span class="ok"><b>✔ Copiat tot.</b></span> Ara ja es pot posar \'motor\' => \'pgsql\' a tpvweb/config.local.php.' : '') . '</p>';
if ($error !== '') $cos .= '<p class="ko">' . $h(mb_substr($error, 0, 2000)) . '</p>';
$u = 'pg_copiar.php?t=' . urlencode($tok);
if ($seguir) $cos .= '<p><b>Copiant… no tanquis aquesta pàgina.</b></p>';
elseif (!$acabat) $cos .= '<p><a href="' . $h($u . '&a=auto') . '"><button>' . (!empty($estat['mode buida']['fet']) ? 'Seguir (empresa a zero)' : 'Copiar-ho tot') . '</button></a> <a href="' . $h($u . '&a=seguent') . '"><button>Només el pas següent</button></a></p>';
if (!$jaPg && !$seguir && empty($estat['mode buida']['fet']))
    $cos .= '<form method="post" action="' . $h($u . '&a=buida') . '" onsubmit="return confirm(\'Empresa a zero: a PostgreSQL només hi haurà l\\\'estructura, sense cap dada (ni articles, ni clients, ni terminals, ni treballadors). MariaDB no es toca. Seguir?\')"><input type="hidden" name="si" value="1"><button class="vermell">Empresa a zero: només l\'estructura, sense dades</button></form>';
if (!empty($estat['mode buida']['fet'])) $cos .= '<p><b>Empresa a zero:</b> només l\'estructura (i la fila de l\'empresa a la central). Després: \'motor\' => \'pgsql\' i el paquet de FACWIN amb «Esborrar-ho tot i entrar l\'arxiu complet».</p>';
if ($jaPg) $cos .= '<p>Aquesta web ja treballa amb PostgreSQL: des d\'aquí no s\'hi pot esborrar res.</p>';
elseif (!$seguir) $cos .= '<form method="post" action="' . $h($u . '&a=esborrar') . '" onsubmit="return confirm(\'Esborrar de PostgreSQL els esquemes ' . $h(implode(', ', array_keys($bases))) . '? (MariaDB no es toca)\')"><input type="hidden" name="si" value="1"><button class="vermell">Esborrar-ho de PostgreSQL i tornar a començar</button></form>';
$cos .= '<table><tr><td>Pas</td><td>Estat</td><td class="n">Files</td></tr>';
foreach ($passos as $nom => $p) {
    $r = $estat[$nom] ?? null;
    $st = $r && !empty($r['fet']) ? '<span class="ok">fet</span>' : ($r && !empty($r['error']) ? '<span class="ko">' . $h(mb_substr((string)$r['error'], 0, 300)) . '</span>' : ($r ? 'a mitges' : ''));
    if ($r && !empty($r['fet']) && $p[0] === 'estructura' && !empty($r['error'])) $st .= '<br><small>' . nl2br($h((string)$r['error'])) . '</small>';
    $cos .= '<tr><td>' . $h($nom) . '</td><td>' . $st . '</td><td class="n">' . ($r && $p[0] === 'dades' ? (int)$r['n'] . ' / ' . (int)$r['total'] : '') . '</td></tr>';
}
$cos .= '</table>';
pgx_pagina($cos, $seguir);
