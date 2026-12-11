<?php
// fleca360-postgres (10/12/2026): carrega la base PostgreSQL al servidor, pas a pas, des del navegador (no hi ha accés per consola).
// Només amb la llave maestra. Les dades de l'empresa NO són a la web: es pugen amb Plesk a la carpeta «dades_pg», al costat de httpdocs
// (fora de la web), com a gir001_parts.zip (fet amb bd/partir.py). Ordre: compat.sql → can_central → trossos de gir001 → gir001_tpv.
// Cada pas és una sola transacció: si en falla un, no queda a mitges i es pot tornar a provar.
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
@set_time_limit(600); @ini_set('memory_limit', '512M');

$arrel = dirname(__DIR__);
$ll = function (string $f): array { if (!is_file($f)) return []; ob_start(); try { $r = (array)(require $f); } catch (Throwable $e) { $r = []; } ob_end_clean(); return $r; };
$c = $ll($arrel . '/tpvweb/config.local.php'); $e = $ll($arrel . '/erpweb/config.local.php');
$claus = array_values(array_filter([(string)($c['clave_maestra'] ?? ''), (string)($e['clave_maestra'] ?? '')], 'strlen'));
// 11/12/2026: un sol programa per a MariaDB i PostgreSQL; aquesta pàgina només existeix a les webs amb 'motor' => 'pgsql'
if (strtolower((string)($e['motor'] ?? $c['motor'] ?? '')) !== 'pgsql') { http_response_code(404); exit; }
// la carpeta: al costat de la carpeta de la web, o a qualsevol carpeta de la subscripció de Plesk (/var/www/vhosts/<domini>/*/dades_pg)
$docr = rtrim(str_replace('\\', '/', (string)(realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: $arrel)), '/');
$dir = dirname($docr) . '/dades_pg'; $public = false;
if (!is_file($dir . '/gir001_parts.zip')) {
    foreach (array_merge((array)glob(dirname($docr) . '/*/dades_pg', GLOB_ONLYDIR), (array)glob(dirname($docr) . '/*/*/dades_pg', GLOB_ONLYDIR)) as $d) {
        if (is_file($d . '/gir001_parts.zip')) { $dir = rtrim(str_replace('\\', '/', (string)realpath($d)), '/'); break; }
    }
}
$public = str_starts_with($dir . '/', $docr . '/');   // dins de la web: qualsevol el podria baixar
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

function pgc_pagina(string $cos, bool $seguir = false): never {
    echo '<!doctype html><html lang="ca"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Carregar PostgreSQL</title>'
        . ($seguir ? '<meta http-equiv="refresh" content="1">' : '')
        . '<style>body{font:18px system-ui,sans-serif;margin:24px;color:#000;background:#f6f6f6}h1{font-size:26px}.ok{color:#0a6b0a}.ko{color:#b00000;white-space:pre-wrap}'
        . 'button,input{font:inherit;padding:8px 14px;color:#000}button{background:#e6eef8;border:1px solid #889;border-radius:6px;cursor:pointer;margin:4px}'
        . 'table{border-collapse:collapse;background:#fff}td{border:1px solid #ccc;padding:4px 10px}</style></head><body><h1>Carregar la base PostgreSQL</h1>'
        . $cos . '</body></html>';
    exit;
}

if (strtolower((string)($c['motor'] ?? '')) !== 'pgsql') pgc_pagina('<p class="ko">Aquesta web no té \'motor\' => \'pgsql\' a tpvweb/config.local.php.</p>');
if (!$claus) pgc_pagina('<p class="ko">No hi ha llave maestra a config.local.php.</p>');

// entrar amb la llave maestra: galeta signada amb la mateixa llave (no depèn de les sessions de PHP), val fins a mitjanit
$tokAvui = hash_hmac('sha256', 'pgc|' . date('Ymd'), implode('|', $claus));
$avis = '';
if (isset($_POST['mestra'])) {
    $in = trim((string)$_POST['mestra']); $ok = false;
    foreach ($claus as $k) if ($in !== '' && ((str_starts_with($k, '$2y$') || str_starts_with($k, '$argon')) ? password_verify($in, $k) : hash_equals($k, $in))) $ok = true;
    if ($ok) { setcookie('pgc', $tokAvui, ['path' => '/erpweb/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Strict']); header('Location: pg_carregar.php'); exit; }
    sleep(3); $avis = '<p class="ko">Llave maestra incorrecta.</p>';
}
// 11/12/2026: també val la d'ahir (el servidor canvia de dia a l'hora UTC, a mitja tarda de feina de nit)
$tokAhir = hash_hmac('sha256', 'pgc|' . date('Ymd', time() - 86400), implode('|', $claus));
$galeta = (string)($_COOKIE['pgc'] ?? '');
$tok = (hash_equals($tokAvui, $galeta) || hash_equals($tokAhir, $galeta)) ? $galeta : '';
if ($tok === '') pgc_pagina($avis . '<form method="post"><p>Llave maestra: <input class="pwd" name="mestra" autocomplete="off" autofocus style="-webkit-text-security:disc"></p><button>Entrar</button></form>');
$tokOk = hash_equals($tok, (string)($_REQUEST['t'] ?? ''));

// connexió directa (sense el traductor: aquí l'SQL ja és de PostgreSQL)
try {
    $pdo = new PDO('pgsql:host=' . ($c['host'] ?? 'localhost') . ';port=' . (int)($c['pg_port'] ?? 5432) . ';dbname=' . ((string)($c['pg_base'] ?? '') ?: 'fleca360'),
        (string)($c['pg_user'] ?? $c['user'] ?? ''), (string)($c['pg_password'] ?? $c['password'] ?? ''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (Throwable $x) { pgc_pagina('<p class="ko">No es pot connectar amb PostgreSQL: ' . $h($x->getMessage()) . '</p>'); }

// els passos
// can_central: amb les dades (dades_pg/can_central_pg.sql, fet amb bd/mysql_a_pg.py) si hi és; si no, només l'estructura
$ccDades = $dir . '/can_central_pg.sql';
$passos = ['compat' => ['fitxer', $arrel . '/bd/compat.sql'], 'can_central' => ['fitxer', is_file($ccDades) ? $ccDades : $arrel . '/bd/estructura/can_central.sql']];
$zipf = $dir . '/gir001_parts.zip'; $zip = null; $trossos = [];
if (is_file($zipf) && class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zipf) === true) { for ($i = 0; $i < $zip->numFiles; $i++) { $n = (string)$zip->getNameIndex($i); if (str_ends_with($n, '.sql')) $trossos[] = $n; } sort($trossos); }
    foreach ($trossos as $n) $passos[$n] = ['zip', $n];
}
$passos['gir001_tpv'] = ['fitxer', $arrel . '/bd/estructura/gir001_tpv.sql'];
// 11/12/2026: arreglos de la base ja carregada (bd/arreglos/NNN_*.sql), un pas cadascun i per ordre: es fan una sola vegada
$arr = (array)glob($arrel . '/bd/arreglos/*.sql'); sort($arr);
foreach ($arr as $fa) $passos['arreglo ' . basename($fa)] = ['fitxer', $fa];

$estf = $dir . '/estat.json';
$est = is_file($estf) ? (array)json_decode((string)file_get_contents($estf), true) : [];
$fets = (array)($est['fets'] ?? []); $error = (string)($est['error'] ?? '');
// compat.sql (només CREATE OR REPLACE): si ha canviat des de l'última vegada, es torna a passar
$compatMd5 = (string)@md5_file($arrel . '/bd/compat.sql');
if ($compatMd5 !== (string)($est['compat_md5'] ?? '') && in_array('compat', $fets, true)) $fets = array_values(array_diff($fets, ['compat']));
// i can_central igual: si el fitxer ha canviat (p. ex. ara hi ha les dades), es torna a fer de nou (s'esborra l'esquema abans)
$ccMd5 = (string)@md5_file($passos['can_central'][1]);
if ($ccMd5 !== (string)($est['cc_md5'] ?? '') && in_array('can_central', $fets, true)) $fets = array_values(array_diff($fets, ['can_central']));
$desa = function () use ($estf, &$fets, &$error, $compatMd5, $ccMd5) { @file_put_contents($estf, json_encode(['fets' => $fets, 'error' => $error, 'compat_md5' => in_array('compat', $fets, true) ? $compatMd5 : '',
    'cc_md5' => in_array('can_central', $fets, true) ? $ccMd5 : ''], JSON_UNESCAPED_UNICODE)); };

$acc = $tokOk ? (string)($_REQUEST['a'] ?? '') : '';
if ($acc === 'esborrar' && isset($_POST['si'])) {
    try { $pdo->exec('DROP SCHEMA IF EXISTS gir001_tpv CASCADE; DROP SCHEMA IF EXISTS gir001 CASCADE; DROP SCHEMA IF EXISTS can_central CASCADE'); $fets = []; $error = ''; $desa(); }
    catch (Throwable $x) { $error = 'Esborrar: ' . $x->getMessage(); $desa(); }
}
$seguir = false;
if (($acc === 'seguent' || $acc === 'auto') && (!$trossos || $public || !is_writable($dir))) { $acc = ''; $error = !$trossos ? 'Falta gir001_parts.zip a la carpeta dades_pg.' : ($public ? 'La carpeta dades_pg és dins de la web: mou-la fora (al costat de httpdocs).' : 'No es pot escriure a la carpeta dades_pg.'); }
if ($acc === 'seguent' || $acc === 'auto') {
    $error = '';
    foreach ($passos as $nom => [$tipus, $on]) {
        if (in_array($nom, $fets, true)) continue;
        $sql = $tipus === 'zip' ? ($zip ? $zip->getFromName($on) : false) : @file_get_contents($on);
        if ($sql === false || $sql === '') { $error = $nom . ': no es pot llegir'; $desa(); break; }
        if ($nom === 'can_central') $sql = "DROP SCHEMA IF EXISTS can_central CASCADE;\n" . $sql;   // de nou, amb el que porti el fitxer
        $t0 = microtime(true);
        try { $pdo->exec($sql); $fets[] = $nom; $est['temps'][$nom] = round(microtime(true) - $t0, 1); }   // tot el text en una sola transacció
        catch (Throwable $x) { $error = $nom . ': ' . $x->getMessage(); }
        unset($sql); $desa();
        $seguir = $error === '' && $acc === 'auto' && count($fets) < count($passos);
        break;
    }
}

// la pàgina
$falta = []; if (!is_dir($dir)) $falta[] = 'la carpeta'; elseif (!$trossos) $falta[] = 'gir001_parts.zip';
if ($public) $falta[] = 'moure-la fora de la web';
$cos = '<p>Carpeta de les dades (fora de la web): <b>' . $h($dir) . '</b>' . ($falta ? ' — <span class="ko">hi falta ' . $h(implode(', ', $falta)) . '</span>' : '') . '</p>';
$cos .= '<p>Fets: <b>' . count($fets) . '</b> de <b>' . count($passos) . '</b> passos' . ($seguir ? ' · <b>continuant…</b>' : '') . '</p>';
if ($error !== '') $cos .= '<p class="ko">' . $h(mb_substr($error, 0, 2000)) . '</p>';
try {   // qui som i de qui és la base (si no és nostra, no es poden crear els esquemes)
    $qui = $pdo->query("SELECT current_user u, pg_get_userbyid(d.datdba) o, has_database_privilege(current_user, current_database(), 'CREATE') c, (SELECT rolsuper FROM pg_roles WHERE rolname = current_user) s FROM pg_database d WHERE d.datname = current_database()")->fetch(PDO::FETCH_ASSOC);
    $cc = []; foreach (['empresas', 'tiendas', 'usuarios'] as $tc) { try { $cc[] = $tc . ' ' . (int)$pdo->query('SELECT COUNT(*) FROM can_central.' . $tc)->fetchColumn(); } catch (Throwable $x) { $cc[] = $tc . ' ?'; } }
    $fl = []; foreach ((array)@scandir($dir) as $fn) if ($fn !== '.' && $fn !== '..') $fl[] = $fn . ' (' . (int)@filesize($dir . '/' . $fn) . ')';
    $cos .= '<p>A la carpeta: ' . $h(implode(' · ', $fl)) . '</p>';
    $cos .= '<p>can_central: ' . $h(implode(' · ', $cc)) . ' · fitxer: ' . $h(basename($passos['can_central'][1])) . ' (' . (int)@filesize($passos['can_central'][1]) . ' bytes)</p>';
    $cos .= '<p>Usuari: <b>' . $h($qui['u']) . '</b> · la base és de <b>' . $h($qui['o']) . '</b> · pot crear esquemes: <b>' . ($qui['c'] ? 'sí' : 'no') . '</b>' . ($qui['s'] ? ' · administrador' : '') . '</p>';
} catch (Throwable $x) {}
$u = 'pg_carregar.php?t=' . urlencode($tok);
if (!$seguir) {
    $cos .= '<p><a href="' . $h($u . '&a=auto') . '"><button>Carregar-ho tot</button></a> <a href="' . $h($u . '&a=seguent') . '"><button>Només el pas següent</button></a></p>';
    $cos .= '<form method="post" action="' . $h($u . '&a=esborrar') . '" onsubmit="return confirm(\'Esborrar can_central, gir001 i gir001_tpv de PostgreSQL?\')"><input type="hidden" name="si" value="1"><button>Esborrar-ho i tornar a començar</button></form>';
} else { $cos = str_replace('</h1>', '', $cos); header('Refresh: 1; url=' . $u . '&a=auto'); }
$cos .= '<table><tr><td>Pas</td><td>Estat</td></tr>';
foreach ($passos as $nom => $x) $cos .= '<tr><td>' . $h($nom) . '</td><td>' . (in_array($nom, $fets, true) ? '<span class="ok">fet' . (isset($est['temps'][$nom]) ? ' (' . $est['temps'][$nom] . ' s)' : '') . '</span>' : '') . '</td></tr>';
$cos .= '</table>';
pgc_pagina($cos);
