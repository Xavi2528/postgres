<?php
// fleca360-postgres (10/12/2026): banc de proves del traductor (tpvweb/inc/pg.php) al servidor, que és on hi ha PHP i PostgreSQL.
// Llegeix tots els .php, en treu l'SQL de q() / q1() / ex() / empw_q() / ->prepare() / ->query() / ->exec() (amb el tokenitzador de PHP),
// el tradueix i el prova amb EXPLAIN (les consultes) o dins d'una transacció que es desfà (CREATE / ALTER...). No canvia res de la base.
// Les parts que són variables ($taula, {$a}...) es posen amb un valor que s'hi assembla; per això alguna fallada pot ser «de mentida».
// Només amb la llave maestra (la mateixa entrada que pg_carregar.php).
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
@set_time_limit(600); @ini_set('memory_limit', '512M');   // la zona horària, després de mirar la galeta (pg_carregar.php la fa amb la del servidor)

$arrel = dirname(__DIR__);
$ll = function (string $f): array { if (!is_file($f)) return []; ob_start(); try { $r = (array)(require $f); } catch (Throwable $e) { $r = []; } ob_end_clean(); return $r; };
$c = $ll($arrel . '/tpvweb/config.local.php'); $e = $ll($arrel . '/erpweb/config.local.php');
$claus = array_values(array_filter([(string)($c['clave_maestra'] ?? ''), (string)($e['clave_maestra'] ?? '')], 'strlen'));
// 11/12/2026: un sol programa per a MariaDB i PostgreSQL; aquesta pàgina només existeix a les webs amb 'motor' => 'pgsql'
if (strtolower((string)($e['motor'] ?? $c['motor'] ?? '')) !== 'pgsql') { http_response_code(404); exit; }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (!$claus || !(hash_equals(hash_hmac('sha256', 'pgc|' . date('Ymd'), implode('|', $claus)), (string)($_COOKIE['pgc'] ?? ''))
                 || hash_equals(hash_hmac('sha256', 'pgc|' . date('Ymd', time() - 86400), implode('|', $claus)), (string)($_COOKIE['pgc'] ?? '')))) {   // 11/12/2026: també la d'ahir
    http_response_code(403); echo 'Entra primer per <a href="pg_carregar.php">pg_carregar.php</a> amb la llave maestra.'; exit;
}
date_default_timezone_set('Europe/Madrid');
require_once $arrel . '/tpvweb/inc/pg.php';
// ?log=1: les consultes que han fallat fent servir el programa (tpvweb/inc/pg.php les apunta a dades_pg/pg_errors.log) · ?log=buidar: comença de nou
if (isset($_GET['log'])) {
    $lf = dirname(rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/')) . '/dades_pg/pg_errors.log';
    if ($_GET['log'] === 'buidar') { @unlink($lf); header('Location: pg_provar.php?log=1'); exit; }
    $ls = is_file($lf) ? array_filter(array_map(fn($x) => json_decode($x, true), (array)file($lf, FILE_IGNORE_NEW_LINES))) : [];
    echo '<!doctype html><meta charset="utf-8"><title>Errors PostgreSQL</title><style>body{font:14px system-ui;margin:16px;color:#000}pre{white-space:pre-wrap;margin:2px 0 10px;background:#f4f4f4;padding:4px}h2{font-size:15px;margin:16px 0 2px}</style>';
    echo '<h1>Consultes que han fallat</h1><p>' . count($ls) . ' apuntades · <a href="pg_provar.php?log=buidar">Buidar</a></p>';
    $g = [];
    foreach ($ls as $x) { $k = preg_replace(['/"[^"]*"/', '/\d+/', '/LINE.*$/s', '/^SQLSTATE\[\w+\]: [^:]*: \d+ ERROR:\s*/'], ['"…"', 'N', '', ''], strtok((string)$x['e'], "\n")) . ' · ' . $x['p']; $g[$k][] = $x; }
    uasort($g, fn($a, $b) => strcmp((string)end($b)['t'], (string)end($a)['t']));
    foreach ($g as $k => $xs) { $x = end($xs); echo '<h2>' . count($xs) . ' × ' . $h($k) . ' <small>(' . $h($x['t']) . ')</small></h2><pre>' . $h($x['e']) . "\n\n" . $h($x['o']) . "\n\n→ " . $h($x['q']) . '</pre>'; }
    exit;
}
$esq = preg_match('/^\w+$/', (string)($_GET['esq'] ?? '')) ? (string)$_GET['esq'] : 'gir001';
$pdo = f360_pg_pdo($c, $esq);

const PGP_MARCA = "\x05";
/** El primer argument d'una crida, a partir del token $i (just després del «(»): el text, amb PGP_MARCA on hi ha una variable. */
function pgp_arg(array $t, int $i): array {
    $s = ''; $niv = 0; $lit = 0; $var = 0; $cur = 0; $str = false;
    $marca = function () use (&$s, &$var) { if (!str_ends_with($s, PGP_MARCA)) { $s .= PGP_MARCA; $var++; } };
    for ($n = count($t); $i < $n; $i++) {
        $x = $t[$i]; $id = is_array($x) ? $x[0] : null; $v = is_array($x) ? $x[1] : $x;
        if ($cur > 0) { if ($id === T_CURLY_OPEN || $v === '{') $cur++; elseif ($v === '}') $cur--; continue; }   // {$x['a']} dins d'un text
        if ($id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) { $marca(); $cur = 1; continue; }
        if ($id === null) {
            if ($v === '"') { $str = !$str; continue; }
            if ($str) continue;                                        // "$a[0]": els [ ] són de la variable
            if ($v === '(' || $v === '[') { if ($niv === 0) $marca(); $niv++; continue; }
            if ($v === ')' || $v === ']') { if ($niv === 0) break; $niv--; continue; }
            if ($v === ',' && $niv === 0) break;
            continue;
        }
        if ($niv > 0) continue;
        if ($str && $id !== T_ENCAPSED_AND_WHITESPACE) { $marca(); continue; }
        if ($id === T_CONSTANT_ENCAPSED_STRING) {
            $q = $v[0]; $in = substr($v, 1, -1);
            $s .= $q === "'" ? str_replace(["\\'", '\\\\'], ["'", '\\'], $in) : preg_replace('/\{?\$[\w>\-\[\]\'"]+\}?/', PGP_MARCA, stripcslashes($in));
            $lit++; continue;
        }
        if ($id === T_ENCAPSED_AND_WHITESPACE) { $s .= stripcslashes($v); $lit++; continue; }
        if ($id === T_START_HEREDOC || $id === T_END_HEREDOC || $id === T_WHITESPACE || $id === T_COMMENT || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) continue;
        if ($id === T_VARIABLE || $id === T_STRING || $id === T_LNUMBER || $id === T_DNUMBER || $id === T_NAME_QUALIFIED) { $marca(); continue; }
    }
    return [$s, $lit, $var];
}
/** Posa un valor a cada marca segons on és. */
function pgp_omple(string $s, string $esq): string {
    return preg_replace_callback('/(.{0,12})' . PGP_MARCA . '+(.?)/s', function ($m) use ($esq) {
        $a = $m[1]; $d = $m[2];
        if ($d === '.' || preg_match('/`$/', $a) && $d === '`') return $a . $esq . $d;                       // `$base`.taula
        if (preg_match('/[\w.]$/', $a) || preg_match('/^[A-Za-z_]$/', $d)) return $a . $d;                   // {$a}col, t$any
        if (preg_match('/\b(WHERE|AND|OR|ON|HAVING|NOT)\s*\(?\s*$/i', $a)) return $a . 'true ' . $d;
        if (preg_match('/\b(FROM|JOIN|INTO|UPDATE|TABLE|EXISTS)\s+$/i', $a)) return $a . 'empresa ' . $d;
        if (preg_match('/\bIN\s*\(\s*$/i', $a)) return $a . 'NULL' . $d;
        if (preg_match("/'$/", $a)) return $a . 'x' . $d;
        return $a . '1 ' . $d;
    }, $s) ?? $s;
}

// recollir
$fun = ['q', 'q1', 'ex', 'empw_q', 'empw_q1', 'empw_ex', 'empw_qt', 'qa', 'q_all', 'ctot_q', 'ctot_ex', 'fac_rect_q', 'fw_env_q', 'f_rejilla_q', 'qc', 'qc1', 'exc', 'envio_q',
        'prv_q', 'prv_q1', 'vf_q', 'albt_q1', 'albt_ex'];
$funPdo = ['prv_q', 'prv_q1', 'vf_q', 'albt_q1', 'albt_ex'];   // el primer argument és la connexió: l'SQL és el segon
$met = ['prepare', 'query', 'exec'];
$sqls = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($arrel, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (!str_ends_with($p, '.php') || preg_match('#/(vendor|FUENTES|\.git|proves)/#', $p) || str_ends_with($p, '/inc/pg.php') || str_ends_with($p, '/pg_provar.php')) continue;
    $t = @token_get_all((string)file_get_contents($p)); $rel = substr($p, strlen($arrel) + 1);
    for ($i = 0, $n = count($t); $i < $n; $i++) {
        if (!is_array($t[$i]) || $t[$i][0] !== T_STRING) continue;
        $nom = strtolower($t[$i][1]); $esMet = in_array($nom, $met, true) && is_array($t[$i - 1] ?? null) && in_array($t[$i - 1][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true);
        if (!$esMet && !(in_array($nom, $fun, true) && !(is_array($t[$i - 1] ?? null) && in_array($t[$i - 1][0], [T_FUNCTION, T_OBJECT_OPERATOR], true)))) continue;
        $j = $i + 1; while (is_array($t[$j] ?? null) && $t[$j][0] === T_WHITESPACE) $j++;
        if (($t[$j] ?? null) !== '(') continue;
        if (!$esMet && in_array($nom, $funPdo, true)) {   // salta fins a la primera coma del primer nivell
            $niv = 0; for ($j++; $j < $n; $j++) { $v = is_array($t[$j]) ? $t[$j][1] : $t[$j];
                if (!is_array($t[$j]) && ($v === '(' || $v === '[')) $niv++; elseif (!is_array($t[$j]) && ($v === ')' || $v === ']')) { if (!$niv--) break; } elseif ($v === ',' && !$niv && !is_array($t[$j])) break; }
        }
        [$s, $lit, $var] = pgp_arg($t, $j + 1);
        if ($lit === 0 || !preg_match('/^\s*(\(?\s*SELECT|INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP|SHOW|WITH|SET|TRUNCATE|RENAME)\b/i', $s)) continue;
        $sqls[] = [$rel, $t[$i][2], $s, $var];
    }
}

// provar
$filtre = (string)($_GET['f'] ?? '');
$ok = 0; $mal = []; $salt = 0;
$pdo->directe('BEGIN');
foreach ($sqls as $k => [$fit, $lin, $s, $var]) {
    if ($filtre !== '' && stripos($fit, $filtre) === false) { $salt++; continue; }
    if (isset($_GET['v']) && $var > (int)$_GET['v']) { $salt++; continue; }
    $sql = pgp_omple($s, $esq); $l = [$sql];
    try {
        $pdo->directe('SAVEPOINT p');
        $l = [$sql]; $l = f360_pg_sql($sql, $pdo);
        // els ? i :nom com ho fa PDO: un valor (NULL) al seu lloc, fora dels textos
        $l = array_map(fn($q) => preg_replace_callback("/'(?:[^']|'')*'|(?<![:\w])(\?|:[A-Za-z_]\w*)/", fn($m) => isset($m[1]) && $m[1] !== '' ? 'NULL' : $m[0], $q), $l);
        foreach ($l as $x => $q) {
            $ultim = $x === count($l) - 1;
            if ($ultim && preg_match('/^\s*(\(?\s*SELECT|INSERT|UPDATE|DELETE|WITH)\b/i', $q)) $pdo->directe('EXPLAIN ' . $q);
            elseif (preg_match('/^\s*(CREATE|ALTER|DROP|SET|TRUNCATE|SELECT)\b/i', $q)) $pdo->directe($q);
        }
        $pdo->directe('ROLLBACK TO SAVEPOINT p'); $ok++;
    } catch (Throwable $x) {
        try { $pdo->directe('ROLLBACK TO SAVEPOINT p'); } catch (Throwable $y) {}
        $msg = preg_replace('/^SQLSTATE\[\w+\]: [^:]*: \d+ ERROR:\s*/', '', $x->getMessage());
        $mal[] = [$fit, $lin, $msg, isset($l) ? end($l) : $sql, $var];
    }
}
try { $pdo->directe('ROLLBACK'); } catch (Throwable $x) {}

// resultat: agrupat pel missatge
$grups = [];
foreach ($mal as $m) { $clau = preg_replace(['/"[^"]*"/', '/\d+/', '/LINE.*$/s'], ['"…"', 'N', ''], strtok($m[2], "\n")); $grups[$clau][] = $m; }
uasort($grups, fn($a, $b) => count($b) <=> count($a));
echo '<!doctype html><meta charset="utf-8"><title>Provar SQL</title><style>body{font:14px system-ui;margin:16px;color:#000}h2{font-size:16px;margin:18px 0 4px}pre{white-space:pre-wrap;margin:2px 0 10px;background:#f4f4f4;padding:4px}</style>';
echo '<h1>Provar l\'SQL a PostgreSQL (esquema ' . $h($esq) . ')</h1><p>Trobades: <b>' . count($sqls) . '</b> · bé: <b>' . $ok . '</b> · fallen: <b>' . count($mal) . '</b>' . ($salt ? ' · saltades pel filtre: ' . $salt : '') . '</p>';
foreach ($grups as $g => $ll2) {
    echo '<h2>' . count($ll2) . ' × ' . $h($g) . '</h2>';
    foreach (array_slice($ll2, 0, (int)($_GET['n'] ?? 4)) as [$fit, $lin, $msg, $q, $var]) echo '<div>' . $h($fit . ':' . $lin) . ($var ? ' <i>(amb ' . $var . ' variables)</i>' : '') . '</div><pre>' . $h(mb_substr($q, 0, 700)) . '</pre>';
}
