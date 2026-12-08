<?php
// 2.336 (03/12/2026, l'usuari: «tengo un android 7.0, es para llevar el almacén y coger códigos de barras» → «inventario y entrar mercancía»):
// PDA del magatzem per al mòbil (entrada PDA de la portada). Entra el treballador amb el seu codi i la seva clau (la de sempre:
// cal que tingui Oficina o Obrador) o amb la llau mestra. Dues feines:
//   · INVENTARI: es tria el magatzem, es llegeixen els codis de barres i es posa quant n'hi ha. En desar va a l'inventari d'AVUI
//     d'aquell magatzem (inventari / inventari_lin, inc/estoc.php): si encara no n'hi havia, es crea amb l'estoc calculat de tots
//     els articles i després es posen els comptats; si ja n'hi havia, només es canvien els comptats.
//   · ENTRADA DE MERCADERIA: es tria el proveïdor, es llegeixen els codis i les quantitats i en desar es fa l'albarà de compra
//     (albmc / albml, sèrie A) amb els preus del proveïdor (artprov), com la Compra de l'obrador (obcompra.php).
// El codi llegit es busca al Codi Barres de l'article (art_bar), al codi de l'article i al codi del proveïdor (artprov.art_cfab).
// El lector de codis de barres (Bluetooth / USB) escriu com un teclat i acaba amb Enter. Si el navegador sap llegir codis amb la
// càmera (BarcodeDetector), surt el botó 📷. No fa servir la sessió de l'Oficina (com xofer.php).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/estoc.php';
require __DIR__ . '/inc/obrador.php';
require_once __DIR__ . '/inc/lots.php';   // 2.628: lot i caducitat de la mercaderia que entra
$err = ''; $ok = '';
const PDA_INACTIU = 3600;   // 1 hora sense fer res: surt
$pda = (int)($_SESSION['pda'] ?? 0) ?: (!empty($_SESSION['pda_mestra']) ? -1 : 0);
if ($pda && time() - (int)($_SESSION['pda_ult'] ?? 0) > PDA_INACTIU) { unset($_SESSION['pda'], $_SESSION['pda_nom'], $_SESSION['pda_ult'], $_SESSION['pda_mestra']); header('Location: pda.php?inactiu=1'); exit; }
if ($pda) $_SESSION['pda_ult'] = time();
if (isset($_GET['sortir'])) { unset($_SESSION['pda'], $_SESSION['pda_nom'], $_SESSION['pda_ult'], $_SESSION['pda_mestra']); header('Location: pda.php'); exit; }
if (isset($_GET['inactiu'])) $err = 'Sessió tancada: 1 hora sense fer res. Torna a entrar.';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['acc'] ?? '') === 'entrar') {
    csrf_check();
    $u = trim((string)($_POST['usuari'] ?? '')); $c = trim((string)($_POST['clau'] ?? ''));
    if (freno_bloqueado('pda')) $err = 'Massa intents. Espera 15 minuts.';
    elseif (es_maestra($c)) {   // llau mestra: entra (amb el treballador escrit, si existeix)
        freno_ok('pda'); session_regenerate_id(true);
        $tm = ctype_digit($u) ? q1('SELECT g_cod, g_des FROM trabajo WHERE g_cod = ?', [(int)$u]) : null;
        $_SESSION['pda'] = $tm ? (int)$tm['g_cod'] : 0; $_SESSION['pda_mestra'] = 1; $_SESSION['pda_nom'] = $tm ? (string)$tm['g_des'] : 'Mestra'; $_SESSION['pda_ult'] = time();
        registre('pda_entrar', 'llau mestra', (string)$_SESSION['pda_nom']); header('Location: pda.php'); exit;
    } elseif ($t = treballador_ok($u, $c)) {
        freno_ok('pda'); session_regenerate_id(true);
        $_SESSION['pda'] = (int)$t['g_cod']; $_SESSION['pda_nom'] = (string)$t['g_des']; $_SESSION['pda_ult'] = time(); unset($_SESSION['pda_mestra']);
        registre('pda_entrar', '', (string)$t['g_des']); header('Location: pda.php'); exit;
    } else { freno_fallo('pda'); usleep(600000); $err = 'Codi o clau incorrectes (cal que el treballador tingui Oficina o Obrador).'; }
}
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
/** Article per un codi llegit: codi de barres, codi de l'article o codi del proveïdor (si se'n dona un, primer el seu). */
function pda_article(string $c, int $prov = 0): ?array {
    $c = trim($c); if ($c === '') return null;
    $sel = 'SELECT a.art_cod, a.art_des, a.art_bar, a.art_alm, a.art_uc med FROM articles a ';
    $a = q1($sel . 'WHERE TRIM(a.art_bar) = ? ORDER BY (a.art_baj IS NOT NULL), a.art_cod LIMIT 1', [$c]);
    if (!$a && ltrim($c, '0') !== $c && ltrim($c, '0') !== '') $a = q1($sel . 'WHERE TRIM(a.art_bar) = ? LIMIT 1', [ltrim($c, '0')]);   // EAN amb zeros davant
    if (!$a && $prov) { $p = q1('SELECT art_cod FROM artprov WHERE art_prov = ? AND TRIM(art_cfab) = ? LIMIT 1', [$prov, $c]); if ($p) $a = q1($sel . 'WHERE a.art_cod = ?', [(int)$p['art_cod']]); }
    if (!$a && ctype_digit($c) && strlen($c) <= 7) $a = q1($sel . 'WHERE a.art_cod = ?', [(int)$c]);
    if (!$a) { $p = q1('SELECT art_cod FROM artprov WHERE TRIM(art_cfab) = ? LIMIT 1', [$c]); if ($p) $a = q1($sel . 'WHERE a.art_cod = ?', [(int)$p['art_cod']]); }
    return $a ?: null;
}
/** Preu de compra d'un article per a un proveïdor (com ob_materia d'obcompra.php). */
function pda_materia(int $prov, int $art): ?array {
    $a = q1('SELECT a.art_cod, a.art_des, a.art_pcom, a.art_gru, a.art_alm, t.tpci FROM articles a LEFT JOIN tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?', [$art]);
    if (!$a) return null;
    $p = q1('SELECT art_des, art_pp, art_dto, art_cenv, art_pob FROM artprov WHERE art_prov = ? AND art_cod = ? ORDER BY art_ob DESC, art_num LIMIT 1', [$prov, $art]);
    return ['art' => (int)$a['art_cod'], 'des' => (string)($p['art_des'] ?? '') ?: (string)$a['art_des'], 'pre' => (float)($p['art_pp'] ?? $a['art_pcom'] ?? 0), 'dto' => (float)($p['art_dto'] ?? 0),
            'env' => (float)($p['art_cenv'] ?? 0), 'fab' => $p['art_pob'] ?? null, 'iva' => (float)($a['tpci'] ?? 0), 'gru' => $a['art_gru'], 'alm' => (int)($a['art_alm'] ?? 0) ?: 1];
}
/** 2.340: el que s'ha anat entrant de cada comanda / albarà (per poder sortir i tornar-hi) i l'estat del document a la PDA. */
function pda_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS pda_rebut (tip CHAR(3) NOT NULL, `any` INT NOT NULL, k VARCHAR(20) NOT NULL, n INT NOT NULL, a INT NOT NULL, can DECIMAL(14,4) NOT NULL DEFAULT 0,
        treb INT NULL, upd DATETIME NULL, PRIMARY KEY (tip, `any`, k, n, a)) DEFAULT CHARSET=utf8mb4');
    ex('CREATE TABLE IF NOT EXISTS pda_doc (tip CHAR(3) NOT NULL, `any` INT NOT NULL, k VARCHAR(20) NOT NULL, estat CHAR(1) NOT NULL DEFAULT \'M\', alb VARCHAR(20) NULL,
        treb INT NULL, upd DATETIME NULL, PRIMARY KEY (tip, `any`, k)) DEFAULT CHARSET=utf8mb4');
    // 2.628: el lot i la caducitat de cada línia. Si d'un article n'arriben dos lots, el segon va en una línia a part (n negatiu)
    if (!q1("SHOW COLUMNS FROM pda_rebut LIKE 'lot'")) ex('ALTER TABLE pda_rebut ADD COLUMN lot VARCHAR(35) NULL, ADD COLUMN cad DATE NULL');
    lot_taules();
}
if ($pda && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($_POST['acc'] ?? '', ['reb', 'bar'], true)) {
    csrf_check();
    try {
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $treb = $pda > 0 ? $pda : null;
        if ($_POST['acc'] === 'bar') {   // posar el codi de barres a un article
            $a = (int)($d['a'] ?? 0); $c = trim((string)($d['c'] ?? ''));
            if ($a < 1 || $c === '' || !preg_match('/^[\x21-\x7E]+$/', $c)) throw new RuntimeException('Codi incorrecte.');
            $mx = (int)(q1("SELECT CHARACTER_MAXIMUM_LENGTH m FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'articles' AND COLUMN_NAME = 'art_bar'")['m'] ?? 0);
            if ($mx && strlen($c) > $mx) throw new RuntimeException(sprintf(t('El codi és massa llarg (màxim %d).'), $mx));
            $ja = q1('SELECT art_cod, art_des FROM articles WHERE TRIM(art_bar) = ? AND art_cod <> ? LIMIT 1', [$c, $a]);
            if ($ja) throw new RuntimeException(sprintf(t('Aquest codi ja és de l\'article %d %s.'), (int)$ja['art_cod'], trim((string)$ja['art_des'])));
            ex('UPDATE articles SET art_bar = ? WHERE art_cod = ?', [$c, $a]);
            registre('pda_codi_barres', "article $a: $c", (string)($_SESSION['pda_nom'] ?? ''));
            json_out(['ok' => 1, 'msg' => t('Codi de barres desat a l\'article.')]);
        }
        // entrada d'una línia: s'hi suma (o es posa, si set) la quantitat que ha arribat
        pda_taules();
        $tip = ($d['tip'] ?? '') === 'com' ? 'com' : 'alb'; $any = (int)($d['any'] ?? 0); $k = (string)preg_replace('/[^A-Za-z0-9]/', '', (string)($d['k'] ?? ''));
        $n = (int)($d['n'] ?? 0); $a = (int)($d['a'] ?? 0); $can = round($N($d['can'] ?? 0), 4);
        if (($e = q1('SELECT estat FROM pda_doc WHERE tip = ? AND `any` = ? AND k = ?', [$tip, $any, $k])) && $e['estat'] === 'T') throw new RuntimeException('Aquest document ja està tancat.');
        if (!q1($tip === 'com' ? 'SELECT 1 x FROM albmped WHERE `any` = ? AND alb_clave = ?' : 'SELECT 1 x FROM albmc WHERE `any` = ? AND alb_clave = ?', [$any, $k])) throw new RuntimeException('Aquest document no existeix.');
        $lot = lot_net($d['lot'] ?? ''); $cad = lot_data($d['cad'] ?? '');
        if (empty($d['set']) && $lot !== '') {   // la línia ja té un ALTRE lot: línia a part, amb el seu
            $fs = q('SELECT n, lot, can FROM pda_rebut WHERE tip = ? AND `any` = ? AND k = ? AND a = ?', [$tip, $any, $k, $a]); $xoc = false; $mateix = null;
            foreach ($fs as $r) { if ((int)$r['n'] === $n && trim((string)$r['lot']) !== '' && trim((string)$r['lot']) !== $lot) $xoc = true; if (trim((string)$r['lot']) === $lot) $mateix = (int)$r['n']; }
            if (!$xoc && $tip === 'alb' && $n > 0 && !array_filter($fs, fn($r) => (int)$r['n'] === $n)) { $o = lot_de_compra($any, $k)[$n]['lot'] ?? ''; $xoc = $o !== '' && $o !== $lot; }
            if ($xoc && $mateix === null && $tip === 'alb') foreach (lot_de_compra($any, $k) as $nl => $o) if ($o['lot'] === $lot && q1('SELECT 1 x FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_num = ? AND lin_art = ?', [$any, $k, $nl, $a])) $mateix = $nl;   // ja és en una altra línia de l'albarà
            if ($xoc) $n = $mateix ?? min(0, ...array_map(fn($r) => (int)$r['n'], $fs), ...[0]) - 1;
        }
        if (!empty($d['set'])) ex('INSERT INTO pda_rebut (tip, `any`, k, n, a, can, treb, upd) VALUES (?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE can = VALUES(can), treb = VALUES(treb), upd = NOW()', [$tip, $any, $k, $n, $a, $can, $treb]);
        else ex('INSERT INTO pda_rebut (tip, `any`, k, n, a, can, treb, upd) VALUES (?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE can = can + VALUES(can), treb = VALUES(treb), upd = NOW()', [$tip, $any, $k, $n, $a, $can, $treb]);
        $nou = (float)(q1('SELECT can FROM pda_rebut WHERE tip = ? AND `any` = ? AND k = ? AND n = ? AND a = ?', [$tip, $any, $k, $n, $a])['can'] ?? 0);
        if ($lot !== '' || $cad || !empty($d['set'])) ex('UPDATE pda_rebut SET ' . (empty($d['set']) ? 'lot = COALESCE(?, lot), cad = COALESCE(?, cad)' : 'lot = ?, cad = ?') . ' WHERE tip = ? AND `any` = ? AND k = ? AND n = ? AND a = ?', [$lot ?: null, $cad, $tip, $any, $k, $n, $a]);
        if (abs($nou) < 0.00001) ex('DELETE FROM pda_rebut WHERE tip = ? AND `any` = ? AND k = ? AND n = ? AND a = ?', [$tip, $any, $k, $n, $a]);
        ex("INSERT INTO pda_doc (tip, `any`, k, estat, treb, upd) VALUES (?,?,?,'M',?,NOW()) ON DUPLICATE KEY UPDATE treb = VALUES(treb), upd = NOW()", [$tip, $any, $k, $treb]);
        json_out(['ok' => 1, 'can' => $nou, 'n' => $n, 'lot' => $lot, 'cad' => $cad]);
    } catch (Throwable $e) { error_log('erpweb pda: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
if ($pda && isset($_GET['f'])) {   // consultes del mòbil (JSON)
    try {
        if ($_GET['f'] === 'art') {
            $g1 = lot_gs1((string)($_GET['c'] ?? ''));   // 2.628: codi de fàbrica amb l'article, el lot i la caducitat
            $a = pda_article((string)($_GET['c'] ?? ''), (int)($_GET['prov'] ?? 0));
            if (!$a && $g1 && $g1['gtin'] !== '') { $a = pda_article($g1['gtin'], (int)($_GET['prov'] ?? 0)) ?? pda_article(ltrim($g1['gtin'], '0'), (int)($_GET['prov'] ?? 0));
                if (!$a) json_out(['error' => t('No trobo cap article amb aquest codi') . ': ' . ltrim($g1['gtin'], '0')]); }
            if (!$a) json_out(['error' => t('No trobo cap article amb aquest codi') . ': ' . (string)($_GET['c'] ?? '')]);
            $o = ['a' => (int)$a['art_cod'], 'd' => trim((string)$a['art_des']), 'm' => (float)($a['med'] ?? 0) > 0 ? t('Caixa de') . ' ' . rtrim(rtrim(number_format((float)$a['med'], 2, ',', ''), '0'), ',') : ''];
            if (($alm = (int)($_GET['alm'] ?? 0)) > 0) { inv_taules(); $st = estoc_magatzem($alm, date('Y-m-d')); $o['st'] = $st ? ($st[(int)$a['art_cod']] ?? 0) : null; }
            $o['mp'] = in_array($o['a'], lot_materies(), true) ? 1 : 0; $o['lot'] = $g1['lot'] ?? ''; $o['cad'] = $g1['cad'] ?? '';
            json_out(['ok' => 1] + $o);
        }
        // 2.340 (l'usuari: «después nos saldrán dos iconos, pedidos o albaranes; una lista para entrar al número de albarán, y nos enseñará
        // las líneas para poder añadir o corregir y entrar el código de barras de los artículos»)
        // Colors (l'usuari): verd = per començar, taronja = a mitges (ja s'hi ha entrat alguna cosa), vermell = tancat.
        if ($_GET['f'] === 'docs') {
            pda_taules(); $prov = (int)($_GET['prov'] ?? 0); $y = (int)date('Y'); $com = ($_GET['tip'] ?? '') === 'com'; $tip = $com ? 'com' : 'alb';
            $est = "(SELECT d.estat FROM pda_doc d WHERE d.tip = '$tip' AND d.`any` = c.`any` AND d.k = c.alb_clave) pe, (SELECT COUNT(*) FROM pda_rebut r WHERE r.tip = '$tip' AND r.`any` = c.`any` AND r.k = c.alb_clave) pr";
            if ($com)   // les pendents i les tancades dels darrers 15 dies
                $ls = q("SELECT c.`any`, c.alb_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_ref r, c.alb_pts t, c.alb_fact ct, $est, (SELECT COUNT(*) FROM albmlp l WHERE l.`any` = c.`any` AND l.lin_clave = c.alb_clave) nl
                         FROM albmped c WHERE c.alb_cli = ? AND c.`any` >= ? AND (COALESCE(c.alb_fact, '') = '' OR c.alb_fec >= ?) ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT 40", [$prov, $y - 1, date('Y-m-d', strtotime('-15 days'))]);
            else
                $ls = q("SELECT c.`any`, c.alb_clave k, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_veh r, c.alb_pts t, IF(c.alb_cont = 'S', 'S', '') ct, $est, (SELECT COUNT(*) FROM albml l WHERE l.`any` = c.`any` AND l.lin_clave = c.alb_clave) nl
                         FROM albmc c WHERE c.alb_cli = ? AND c.`any` >= ? ORDER BY c.alb_fec DESC, c.alb_num DESC LIMIT 40", [$prov, $y - 1]);
            json_out(['ok' => 1, 'ls' => array_map(fn($r) => ['any' => (int)$r['any'], 'k' => (string)$r['k'], 'nom' => trim($r['s'] . '-' . $r['n']), 'f' => $r['f'] ? date('d/m/Y', strtotime((string)$r['f'])) : '',
                'r' => trim((string)($r['r'] ?? '')), 't' => (float)$r['t'], 'nl' => (int)$r['nl'],
                'e' => ($r['pe'] ?? '') === 'T' || trim((string)($r['ct'] ?? '')) !== '' ? 'T' : ((int)$r['pr'] > 0 ? 'M' : '')], $ls)]);
        }
        if ($_GET['f'] === 'doc') {
            pda_taules(); $com = ($_GET['tip'] ?? '') === 'com'; $tip = $com ? 'com' : 'alb'; [$tc, $tl] = $com ? ['albmped', 'albmlp'] : ['albmc', 'albml'];
            $any = (int)($_GET['any'] ?? 0); $k = (string)preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
            $c = q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if (!$c) json_out(['error' => t('Aquest document no existeix.')]);
            $pd = q1('SELECT estat FROM pda_doc WHERE tip = ? AND `any` = ? AND k = ?', [$tip, $any, $k]);
            $tanc = ($pd['estat'] ?? '') === 'T' || ($com ? trim((string)($c['alb_fact'] ?? '')) !== '' : strtoupper((string)($c['alb_cont'] ?? '')) === 'S');
            $reb = []; $rl = []; $lc = $com ? [] : lot_de_compra($any, $k); $mp = array_flip(lot_materies()); foreach (q('SELECT n, a, can, lot, cad FROM pda_rebut WHERE tip = ? AND `any` = ? AND k = ?', [$tip, $any, $k]) as $r) { $reb[(int)$r['n'] . '/' . (int)$r['a']] = (float)$r['can']; $rl[(int)$r['n'] . '/' . (int)$r['a']] = $r; }
            $ls = [];
            foreach (q("SELECT l.lin_num n, l.lin_art a, l.lin_des d, l.lin_can can, a.art_bar bar FROM `$tl` l LEFT JOIN articles a ON a.art_cod = l.lin_art WHERE l.`any` = ? AND l.lin_clave = ? ORDER BY l.lin_num", [$any, $k]) as $r)
                $ls[] = ['n' => (int)$r['n'], 'a' => (int)$r['a'], 'd' => trim((string)$r['d']), 'dem' => (float)$r['can'], 'can' => $reb[(int)$r['n'] . '/' . (int)$r['a']] ?? 0, 'bar' => trim((string)($r['bar'] ?? '')) !== '' ? 1 : 0,
                         'mp' => isset($mp[(int)$r['a']]) ? 1 : 0, 'lot' => (string)($rl[(int)$r['n'] . '/' . (int)$r['a']]['lot'] ?? $lc[(int)$r['n']]['lot'] ?? ''), 'cad' => (string)($rl[(int)$r['n'] . '/' . (int)$r['a']]['cad'] ?? $lc[(int)$r['n']]['cad'] ?? '')];
            // articles que han arribat i no hi eren
            foreach (q('SELECT r.n, r.lot, r.cad, r.a, r.can, a.art_des d, a.art_bar bar FROM pda_rebut r LEFT JOIN articles a ON a.art_cod = r.a WHERE r.tip = ? AND r.`any` = ? AND r.k = ? AND r.n <= 0 ORDER BY r.n DESC', [$tip, $any, $k]) as $r)
                $ls[] = ['n' => (int)$r['n'], 'mp' => isset($mp[(int)$r['a']]) ? 1 : 0, 'lot' => (string)($r['lot'] ?? ''), 'cad' => (string)($r['cad'] ?? ''), 'a' => (int)$r['a'], 'd' => trim((string)$r['d']), 'dem' => null, 'can' => (float)$r['can'], 'bar' => trim((string)($r['bar'] ?? '')) !== '' ? 1 : 0];
            json_out(['ok' => 1, 'ref' => trim((string)($com ? '' : ($c['alb_veh'] ?? ''))), 'tanc' => $tanc ? 1 : 0, 'ls' => $ls]);
        }
        if ($_GET['f'] === 'prov') {
            $q = trim((string)($_GET['q'] ?? '')); $like = '%' . $q . '%';
            json_out(['ok' => 1, 'ls' => q("SELECT g_cod c, g_des d, g_pob p FROM proveed WHERE g_baj IS NULL AND (? = '' OR CAST(g_cod AS CHAR) = ? OR g_des LIKE ? OR g_nom LIKE ?) ORDER BY g_des LIMIT 40", [$q, $q, $like, $like])]);
        }
        json_out(['error' => 'f?']);
    } catch (Throwable $e) { error_log('erpweb pda: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : $e->getMessage()]); }
}
if ($pda && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($_POST['acc'] ?? '', ['inv', 'alb'], true)) {
    csrf_check();
    try {
        $d = json_decode((string)($_POST['dades'] ?? ''), true); if (!is_array($d)) throw new RuntimeException('Dades incorrectes.');
        $ls = []; foreach ((array)($d['ls'] ?? []) as $l) { $a = (int)($l['a'] ?? 0); if ($a > 0) $ls[$a] = ($ls[$a] ?? 0) + round($N($l['can'] ?? 0), 4); }
        if (!$ls) throw new RuntimeException('No hi ha cap article.');
        $treb = $pda > 0 ? $pda : null; $nom = (string)($_SESSION['pda_nom'] ?? '');
        if ($_POST['acc'] === 'inv') {
            inv_taules();
            $alm = (int)($d['alm'] ?? 0); if (!q1('SELECT 1 x FROM almacen WHERE g_cod = ?', [$alm])) throw new RuntimeException('Tria el magatzem.');
            $avui = date('Y-m-d');
            $calc = estoc_magatzem($alm, $avui, true, $info);
            if (!$info) {   // magatzem sense cap inventari: l'estoc que va venir de FACWIN (artst), com els informes d'estoc
                try { foreach (q('SELECT art_cod a, SUM(art_st) s FROM artst WHERE art_alm = ? GROUP BY art_cod', [$alm]) as $r) $calc[(int)$r['a']] = round((float)$r['s'], 4); } catch (Throwable $e) {}
            }
            db()->beginTransaction();
            $iv = q1('SELECT id FROM inventari WHERE alm = ? AND data = ? FOR UPDATE', [$alm, $avui]);
            if ($iv) $id = (int)$iv['id'];
            else {   // inventari nou d'avui: tots els articles amb l'estoc calculat, perquè els que no es compten no quedin a zero
                ex('INSERT INTO inventari (alm, data, creat, treb, nota) VALUES (?, ?, NOW(), ?, ?)', [$alm, $avui, $treb, 'PDA']); $id = (int)db()->lastInsertId();
                foreach ($calc as $a => $v) if ($a > 0 && abs((float)$v) > 0.00001) ex('INSERT INTO inventari_lin (inv, art, can, calc) VALUES (?, ?, ?, ?)', [$id, $a, $v, $v]);
            }
            foreach ($ls as $a => $v) ex('INSERT INTO inventari_lin (inv, art, can, calc) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE can = VALUES(can)', [$id, $a, $v, $calc[$a] ?? null]);
            ex('UPDATE inventari SET creat = NOW(), treb = COALESCE(?, treb) WHERE id = ?', [$treb, $id]);
            db()->commit();
            registre('pda_inventari', "magatzem $alm $avui: " . count($ls) . ' articles', $nom);
            json_out(['ok' => 1, 'msg' => sprintf(t('Inventari desat: %d articles al magatzem %d (avui).'), count($ls), $alm)]);
        }
        // ---- entrada de mercaderia: albarà de compra (nou, a partir d'una comanda, o corregir-ne un) ----
        $prov = (int)($d['prov'] ?? 0); if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Tria el proveïdor.');
        $doc = (array)($d['doc'] ?? []); $dt = (string)($doc['t'] ?? 'nou'); $dAny = (int)($doc['any'] ?? 0); $dK = (string)preg_replace('/[^A-Za-z0-9]/', '', (string)($doc['k'] ?? ''));
        $ref = mb_substr(trim((string)($d['ref'] ?? '')), 0, 12) ?: null;
        $almP = prov_alm($prov); $fab = null;
        $LIN = ['lin_art', 'lin_numc', 'lin_des', 'lin_uni', 'lin_env', 'lin_can', 'lin_pre', 'lin_iva', 'lin_dto', 'lin_imp', 'lin_gru1', 'lin_alm', 'lin_ten', 'lin_pv', 'lin_imp2'];
        $nova = function (int $a, float $can) use ($prov, $almP, &$fab): ?array {   // línia nova amb el preu del proveïdor
            $m = pda_materia($prov, $a); if (!$m) return null; $fab ??= $m['fab'];
            return ['lin_art' => $a, 'lin_des' => mb_substr($m['des'], 0, 35), 'lin_env' => $m['env'] ?: null, 'lin_can' => $can, 'lin_pre' => $m['pre'], 'lin_iva' => $m['iva'], 'lin_dto' => $m['dto'],
                    'lin_imp' => round($can * $m['pre'] * (1 - $m['dto'] / 100), 2), 'lin_gru1' => $m['gru'], 'lin_alm' => $almP ?: $m['alm']];
        };
        $amb = function (array $r, float $can): array { $r['lin_can'] = $can; $r['lin_imp'] = round($can * (float)$r['lin_pre'] * (1 - (float)($r['lin_dto'] ?? 0) / 100), 2); return $r; };
        // línies que envia el mòbil: n = número de línia del document (0 = nova), a = article, can = quantitat
        pda_taules();   // abans de la transacció (CREATE TABLE la tancaria)
        $env = []; foreach ((array)($d['ls'] ?? []) as $l) $env[] = ['n' => max(0, (int)($l['n'] ?? 0)), 'a' => (int)($l['a'] ?? 0), 'can' => round($N($l['can'] ?? 0), 4), 'x' => ['ant' => max(0, (int)($l['n'] ?? 0)), 'lot' => (string)($l['lot'] ?? ''), 'cad' => (string)($l['cad'] ?? '')]];
        $X = [];   // 2.628: el lot i la caducitat de cada línia que es desa, en el mateix ordre que $L
        db()->beginTransaction();
        if ($dt === 'alb') {   // corregir un albarà que ja existeix
            $any = $dAny; $cab = q1('SELECT * FROM albmc WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$any, $dK]);
            if (!$cab || (int)$cab['alb_cli'] !== $prov) throw new RuntimeException('Aquest document no existeix.');
            if (strtoupper((string)($cab['alb_cont'] ?? '')) === 'S') throw new RuntimeException('Ja està comptabilitzat: no es pot modificar.');
            $orig = []; foreach (q('SELECT * FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$any, $dK]) as $r) $orig[(int)$r['lin_num']] = $r;
            $L = [];
            foreach ($env as $l) {
                if ($l['n'] && isset($orig[$l['n']])) { $L[] = $amb($orig[$l['n']], $l['can']); $X[] = $l['x']; }
                elseif (!$l['n'] && $l['a'] && ($r = $nova($l['a'], $l['can']))) { $L[] = $r; $X[] = $l['x']; }
            }
            $k = $dK; $serie = (string)$cab['alb_serie']; $num = (int)$cab['alb_num']; $fec = (string)$cab['alb_fec'];
        } else {   // albarà nou (buit o a partir d'una comanda)
            $com = null; $orig = [];
            if ($dt === 'com') {
                $com = q1('SELECT * FROM albmped WHERE `any` = ? AND alb_clave = ? FOR UPDATE', [$dAny, $dK]);
                if (!$com || (int)$com['alb_cli'] !== $prov) throw new RuntimeException('Aquest document no existeix.');
                if (trim((string)($com['alb_fact'] ?? '')) !== '') throw new RuntimeException('Aquesta comanda ja està passada a un albarà.');
                foreach (q('SELECT * FROM albmlp WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$dAny, $dK]) as $r) $orig[(int)$r['lin_num']] = $r;
            }
            $L = [];
            foreach ($env as $l) {
                if ($l['can'] == 0.0) continue;
                if ($l['n'] && isset($orig[$l['n']])) { $r = array_intersect_key($orig[$l['n']], array_flip($LIN)); if ($almP) $r['lin_alm'] = $almP; $L[] = $amb($r, $l['can']); $X[] = $l['x']; }
                elseif (!$l['n'] && $l['a'] && ($r = $nova($l['a'], $l['can']))) { $L[] = $r; $X[] = $l['x']; }
            }
            if (!$L) throw new RuntimeException('No hi ha cap article.');
            $any = (int)date('Y'); $fec = date('Y-m-d'); $serie = prov_obrador($prov) ? SERIE_OBRADOR : 'A';
            $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1); $k = $serie . $num;
            $cab = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $prov, 'alb_fec' => $fec, 'alb_fecf' => $fec, 'alb_tip' => 'F', 'alb_cen' => (int)$fab ?: null, 'alb_dto' => 0, 'alb_des' => 0, 'alb_pts' => 0];
            if ($com) { $cab['alb_dto'] = (float)($com['alb_dto'] ?? 0); $cab['alb_re'] = (int)($com['alb_re'] ?? 0); }
            ex('INSERT INTO albmc (`' . implode('`,`', array_keys($cab)) . '`) VALUES (' . implode(',', array_fill(0, count($cab), '?')) . ')', array_values($cab));
            if ($com) ex('UPDATE albmped SET alb_fact = ? WHERE `any` = ? AND alb_clave = ?', [$k, $dAny, $dK]);   // la comanda queda passada a aquest albarà (com a l'Oficina)
        }
        // totals per IVA (fins a 3), amb el descompte general i el recàrrec de l'albarà; IRPF de les línies (lin_imp2 = %)
        $dto = (float)($cab['alb_dto'] ?? 0); $re = !empty($cab['alb_re']);
        $per = []; $ret = 0.0;
        foreach ($L as $l) { $iv = (string)(float)$l['lin_iva']; $per[$iv] = ($per[$iv] ?? 0.0) + (float)$l['lin_imp']; if ((float)($l['lin_imp2'] ?? 0) != 0.0) $ret += (float)$l['lin_imp'] * (1 - $dto / 100) * (float)$l['lin_imp2'] / 100; }
        ksort($per, SORT_NUMERIC); if (count($per) > 3) throw new RuntimeException('Un albarà no pot tenir més de 3 tipus d\'IVA: fes-ne dos.');
        $tot = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
        foreach ($per as $iv => $b) { $i++; $rq = $re ? (float)(q1('SELECT tpcr FROM tiva WHERE tpci = ? LIMIT 1', [(float)$iv])['tpcr'] ?? 0) : 0.0;
            $des = round($b * $dto / 100, 2); $base = round($b - $des, 2); $q = round($base * (float)$iv / 100, 2); $r = $re ? round($base * $rq / 100, 2) : 0.0;
            $tot["alb_bru$i"] = round($b, 2); $tot["alb_bim$i"] = $base; $tot["alb_iva$i"] = $q; $tot["alb_tiva$i"] = (float)$iv; $tot["alb_req$i"] = $r; $tot["alb_treq$i"] = $re ? $rq : 0;
            $tot['alb_pts'] += $base + $q + $r; $tot['alb_des'] += $des; }
        for ($j = $i + 1; $j <= 3; $j++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $tot["alb_$c$j"] = 0;
        $tot['alb_pts'] = round($tot['alb_pts'], 2); $ret = round($ret, 2); $tot['alb_des2'] = $ret; $tot['alb_pts2'] = $ret != 0.0 ? round($tot['alb_pts'] - $ret, 2) : 0;
        $tot['alb_veh'] = $ref;
        $ss = []; $vv = []; foreach ($tot as $c => $v) { $ss[] = "`$c` = ?"; $vv[] = $v; }
        ex('UPDATE albmc SET ' . implode(', ', $ss) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($vv, [$any, $k]));
        $X = array_values($X); foreach ($X as $i => &$x) { $x['num'] = $i + 1; if ($dt !== 'alb') $x['ant'] = 0; } unset($x);
        if ($dt === 'alb') $X = lot_numera($any, $k, $X);   // amb lots, cada línia conserva el número (és a l'etiqueta dels sacs)
        ex('DELETE FROM albml WHERE `any` = ? AND lin_clave = ?', [$any, $k]);
        foreach ($L as $i => $l) {
            $l = array_merge($l, ['any' => $any, 'lin_clave' => $k, 'lin_num' => $X[$i]['num'], 'lin_serie' => $serie, 'lin_doc' => $num, 'lin_cli' => $prov]); $l['lin_fec'] ??= $fec;
            if ($dt !== 'alb') $l['lin_fec'] = $fec;
            ex('INSERT INTO albml (`' . implode('`,`', array_keys($l)) . '`) VALUES (' . implode(',', array_fill(0, count($l), '?')) . ')', array_values($l));
            $X[$i] += ['art' => (int)($l['lin_art'] ?? 0), 'des' => (string)($l['lin_des'] ?? ''), 'uni' => $l['lin_uni'] ?? null, 'env' => $l['lin_env'] ?? null, 'can' => $l['lin_can']];
        }
        lot_desa_compra($any, $k, $X);
        if ($dt === 'com' || $dt === 'alb') {   // document tancat (vermell): ja no es pot anar entrant
            [$pt, $pa, $pk] = $dt === 'com' ? ['com', $dAny, $dK] : ['alb', $any, $k];
            ex("INSERT INTO pda_doc (tip, `any`, k, estat, alb, treb, upd) VALUES (?,?,?,'T',?,?,NOW()) ON DUPLICATE KEY UPDATE estat = 'T', alb = VALUES(alb), treb = VALUES(treb), upd = NOW()", [$pt, $pa, $pk, $k, $treb]);
            ex('DELETE FROM pda_rebut WHERE tip = ? AND `any` = ? AND k = ?', [$pt, $pa, $pk]);
        }
        db()->commit();
        try { require_once __DIR__ . '/inc/compres.php'; if (function_exists('compra_actualitzar_costos')) compra_actualitzar_costos('albmc', 'albml', $any, $k); } catch (Throwable $e) { error_log('erpweb pda costos: ' . $e->getMessage()); }
        $que = $dt === 'alb' ? 'corregit' : ($dt === 'com' ? "de la comanda $dK" : 'nou');
        registre('pda_entrada', "albarà compra $serie-$num ($que) proveïdor $prov: " . count($L) . ' línies', $nom);
        json_out(['ok' => 1, 'msg' => sprintf(t($dt === 'alb' ? 'Albarà de compra %s corregit (%d línies).' : 'Albarà de compra desat: %s (%d línies). Revisa els preus a l\'Oficina.'), "$serie-$num", count($L))]);
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb pda: ' . $e->getMessage()); json_out(['error' => $e instanceof PDOException ? motivo_bd($e) : t($e->getMessage())]); }
}
$alms = []; if ($pda) { try { foreach (q('SELECT g_cod, g_des FROM almacen ORDER BY g_cod') as $r) $alms[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {} }
$provsT = []; if ($pda) { try { foreach (q('SELECT g_cod, g_des, g_nom, g_pob FROM proveed WHERE g_baj IS NULL ORDER BY g_des') as $r) $provsT[] = ['c' => (int)$r['g_cod'], 'd' => trim((string)$r['g_des']), 'n' => trim((string)$r['g_nom']), 'p' => trim((string)$r['g_pob'])]; } catch (Throwable $e) {} }
$J = fn($s) => json_encode(t($s), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>PDA · fleca360</title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2">
<style>
body{margin:0;font:18px/1.35 system-ui,Arial,sans-serif;background:#f3efe8;color:#000}
.cap{background:#e8d6b8;border-bottom:2px solid #8a5a1f;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:8px}.cap a{color:#000;font-weight:700}
main{padding:12px;max-width:560px;margin:0 auto}
label{display:block;margin:10px 0 4px;font-weight:600}
input,select,button{font:inherit;color:#000}
input,select{width:100%;box-sizing:border-box;padding:10px;border:1px solid #a08560;border-radius:6px;background:#fff}
input.pwd{-webkit-text-security:disc;text-security:disc}
.bt{display:block;width:100%;padding:14px;margin:10px 0;border:2px solid #8a5a1f;border-radius:10px;background:#fff6e6;font-weight:700;font-size:20px;cursor:pointer;text-align:center}
.bt.verd{background:#c8e6c9;border-color:#2e7d32}.bt.gran{padding:26px 14px;font-size:24px}
.err{background:#ffcdd2;border:1px solid #c62828;padding:10px;border-radius:6px;margin:8px 0}.ok{background:#c8e6c9;border:1px solid #2e7d32;padding:10px;border-radius:6px;margin:8px 0}
.lect{display:flex;gap:6px}.lect input{font-size:22px;letter-spacing:1px}.lect button{flex:none;padding:0 14px;border:2px solid #8a5a1f;border-radius:6px;background:#fff6e6;font-size:24px}
.lots{display:flex;gap:6px;margin-top:6px}.lots label{flex:1;margin:0;font-size:14px}.lots.fa input{background:#ffe0b2}.fl{color:#b3261e;font-weight:700}.art{background:#fff;border:2px solid #2e7d32;border-radius:8px;padding:10px;margin:10px 0}.art b{font-size:20px}.art .q{display:flex;gap:6px;margin-top:8px}.art .q input{font-size:24px;text-align:right}.art .q button{flex:none;padding:0 18px;border:2px solid #2e7d32;border-radius:6px;background:#c8e6c9;font-weight:700}
table{width:100%;border-collapse:collapse;background:#fff;margin-top:8px}td,th{border-bottom:1px solid #ddd;padding:6px 4px;text-align:left}td.n{text-align:right;white-space:nowrap}td.x button{border:1px solid #c62828;background:#ffcdd2;border-radius:4px;padding:2px 8px}
.mut{color:#555;font-size:15px}#cam{width:100%;max-height:260px;background:#000;border-radius:8px;display:none;margin-top:8px}
.llis button{display:block;width:100%;text-align:left;padding:10px;margin:4px 0;border:1px solid #a08560;border-radius:6px;background:#fff;color:#000}
.llis{max-height:55vh;overflow-y:auto;border:1px solid #c9b28a;border-radius:6px;padding:2px 4px;margin-top:4px;background:#fbf8f2}
.llis button:focus{outline:3px solid #1e66c8}
/* 2.340 colors: verd per començar, taronja a mitges, vermell tancat */
.llis button.d-verd{background:#c8e6c9;border-color:#2e7d32}.llis button.d-tar{background:#ffd8a8;border-color:#e07b00}.llis button.d-verm{background:#ffcdd2;border-color:#c62828}.llis button.d-nou{background:#fff6e6;border:2px dashed #8a5a1f;font-weight:700}
tr.l-verd td{background:#e3f4e4}tr.l-tar td{background:#ffe6c7}tr.l-verm td{background:#ffd5d8}tr.l-nov td{background:#e6eefc}
td.x button{margin:1px 0}.sc{color:#b3261e;font-weight:700}#doct{cursor:pointer;font-weight:700}#tria .bt{margin:6px 0}
@media (max-width:400px),(max-height:480px){
body{font-size:15px;line-height:1.25}.cap{padding:3px 6px;font-size:13px;flex-wrap:wrap;gap:2px}
main{padding:5px}label{margin:5px 0 2px;font-size:14px}input,select{padding:5px}
.bt{padding:7px;margin:5px 0;font-size:16px;border-radius:7px}.bt.gran{padding:12px 6px;font-size:18px}
.err,.ok{padding:5px;margin:4px 0}.lect input{font-size:17px}.lect button{padding:0 8px;font-size:18px}
.art{padding:5px;margin:5px 0}.art b{font-size:15px}.art .q{margin-top:4px}.art .q input{font-size:18px}.art .q button{padding:0 10px}
td,th{padding:3px 2px;font-size:14px}.mut{font-size:12px}.llis button{padding:6px;margin:2px 0}#cam{max-height:160px}
}
</style></head><body>
<div class="cap"><b>📦 PDA · <?= h(t('Magatzem')) ?></b><?php if ($pda) { ?><span><?= h((string)($_SESSION['pda_nom'] ?? '')) ?> · <a href="pda.php?sortir=1">🚪 <?= h(t('Sortir')) ?></a></span><?php } else { ?><span><a href="../index.php"><?= h(t('Portada')) ?></a> · <a href="../adeu.php">🚪 <?= h(t('Sortir')) ?></a></span><?php } ?></div>
<main>
<?php if ($err) echo '<div class="err">' . h(t($err)) . '</div>'; ?>
<?php if (!$pda) { ?>
 <form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="entrar">
  <label><?= h(t('Codi de treballador')) ?></label><input name="usuari" inputmode="numeric" autofocus required>
  <label><?= h(t('Clau')) ?></label><input name="clau" class="pwd" inputmode="numeric" autocomplete="off" required>
  <button class="bt verd"><?= h(t('Entrar')) ?></button>
 </form>
 <script>if (!(window.CSS && CSS.supports && (CSS.supports('-webkit-text-security', 'disc') || CSS.supports('text-security', 'disc')))) document.querySelectorAll('input.pwd').forEach(function (i) { i.type = 'password'; });</script>
<?php } else { ?>
 <div id="menu">
  <button type="button" class="bt gran" data-m="inv">📋 <?= h(t('Inventari')) ?></button>
  <button type="button" class="bt gran" data-m="alb">🚚 <?= h(t('Entrada de mercaderia')) ?></button>
 </div>
 <div id="feina" hidden>
  <div id="cinv" hidden><label><?= h(t('Magatzem')) ?></label><select id="alm"><?php foreach ($alms as $k => $v) echo '<option value="' . $k . '">' . $k . ' · ' . h($v) . '</option>'; ?></select></div>
  <div id="calb" hidden><label><?= h(t('Proveïdor')) ?></label><input id="provq" placeholder="<?= h(t('Nom o codi del proveïdor')) ?>"><div id="provs" class="llis"></div><div id="provt" class="art" hidden></div>
   <div id="tria" hidden><button type="button" class="bt gran" data-t="com">📋 <?= h(t('Comandes')) ?></button><button type="button" class="bt gran" data-t="alb">🚚 <?= h(t('Albarans')) ?></button></div>
   <div id="docs" class="llis" hidden></div>
   <div id="doct" class="art" hidden></div>
   <div id="cref" hidden><label><?= h(t('Núm. albarà del proveïdor')) ?> <span class="mut">(<?= h(t('opcional')) ?>)</span></label><input id="ref" maxlength="12"></div>
  </div>
  <div id="msg"></div>
  <div id="clect">
   <label><?= h(t('Codi de barres')) ?> <span class="mut">(<?= h(t('5*codi = entren 5')) ?>)</span></label>
   <div class="lect"><input id="codi" autocomplete="off" placeholder="<?= h(t('Llegeix o escriu el codi i Enter')) ?>"><button type="button" id="bcam" hidden title="<?= h(t('Càmera')) ?>">📷</button></div>
   <video id="cam" playsinline muted></video>
   <div id="art" class="art" hidden><b id="anom"></b><div class="mut" id="ainf"></div>
    <div class="lots" id="alots" hidden><label><?= h(t('Lot')) ?><input id="alot" maxlength="120" autocomplete="off" autocapitalize="characters"></label><label><?= h(t('Caducitat')) ?><input id="acad" type="date"></label></div>
    <div class="q"><input id="acan" inputmode="decimal" autocomplete="off"><button type="button" id="aok"><?= h(t('Afegir')) ?></button></div></div>
   <table><tbody id="llista"></tbody></table>
   <button type="button" class="bt verd" id="bdesar"></button>
  </div>
  <button type="button" class="bt" id="btorna">⬅ <?= h(t('Tornar')) ?></button>
 </div>
<script src="assets/lot.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<script>
(function () {
  if (!Element.prototype.closest) Element.prototype.closest = function (s) { var e = this, m = e.matches || e.webkitMatchesSelector || e.msMatchesSelector; while (e && e.nodeType === 1) { if (m.call(e, s)) return e; e = e.parentElement; } return null; };
  var $ = function (i) { return document.getElementById(i); }, CSRF = <?= json_encode(csrf()) ?>, mode = '', prov = 0, actual = null, ls = [];
  // 2.340: entrada de mercaderia per passos: prov (triar proveïdor) → tria (Comandes / Albarans) → docs (llista) → doc (línies)
  var pas = 'prov', doc = null, tipDocs = '', posaBar = -1, codiPend = '';
  var TX = {inv: <?= $J('Desar inventari') ?>, alb: <?= $J('Desar albarà de compra') ?>, tanca: <?= $J('Tancar l\'albarà') ?>, st: <?= $J('Estoc calculat') ?>, cap: <?= $J('Encara no has llegit cap article.') ?>, prov: <?= $J('Tria el proveïdor.') ?>,
    seg: <?= $J('Segur que vols desar?') ?>, segT: <?= $J('Tancar l\'albarà? Ja no s\'hi podrà entrar res més.') ?>, falta: <?= $J('Hi ha línies que no han arribat del tot.') ?>, buidar: <?= $J('Hi ha articles sense desar. Sortir igualment?') ?>,
    reb: <?= $J('Rebut') ?>, de: <?= $J('de') ?>, falten: <?= $J('falten') ?>, dem: <?= $J('demanat') ?>, nova: <?= $J('no era al document') ?>, sense: <?= $J('sense codi') ?>, entra: <?= $J('Entrada') ?>, canvia: <?= $J('Canviar') ?>, afegir: <?= $J('Afegir') ?>,
    nou: <?= $J('Albarà nou') ?>, cap2: <?= $J('No n\'hi ha cap.') ?>, linies: <?= $J('línies') ?>, tancat: <?= $J('Tancat: només es pot mirar.') ?>, canviar: <?= $J('canviar') ?>,
    llegeixBar: <?= $J('Llegeix el codi de barres de') ?>, pend: <?= $J('Si és d\'un article de la llista, toca 🏷 a la seva línia i s\'hi posarà aquest codi.') ?>, carrega: <?= $J('Carregant…') ?>, sensecon: <?= $J('Sense connexió amb el servidor.') ?>,
    lot: <?= $J('Lot') ?>, senselot: <?= $J('FALTA EL LOT') ?>, sensecad: <?= $J('sense caducitat') ?>};
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
  var num = function (v) { return parseFloat(String(v).replace(',', '.')) || 0; };
  var fx = function (v) { return String(Math.round(v * 1000) / 1000).replace('.', ','); };
  // 2.628: lot i caducitat (la matèria primera que no en té, en vermell). Al camp Lot també s'hi pot llegir el codi de fàbrica (GS1)
  var dma = function (f) { return f ? String(f).slice(0, 10).split('-').reverse().join('/') : ''; };
  var lotTxt = function (l) { if (mode !== 'alb') return ''; var fa = l.mp && l.can > 0 && (!l.lot || !l.cad); if (!fa && !l.lot && !l.cad) return '';
    return '<span class="' + (fa ? 'fl' : '') + '">' + esc((l.lot ? TX.lot + ' ' + l.lot : TX.senselot) + (l.cad ? ' · ' + dma(l.cad) : ' · ' + TX.sensecad)) + '</span>'; };
  function llegeixLot() { var g = window.F360lot && F360lot.gs1($('alot').value); if (!g) return false; $('alot').value = g.lot; if (g.cad) $('acad').value = g.cad; colLot(); return true; }
  function colLot() { $('alots').className = 'lots' + (actual && actual.mp && (!$('alot').value.trim() || !$('acad').value) ? ' fa' : ''); }
  var enDoc = function () { return mode === 'alb' && pas === 'doc' && doc && doc.t !== 'nou'; };
  function msg(t, ok) { $('msg').innerHTML = t ? '<div class="' + (ok ? 'ok' : 'err') + '">' + esc(t) + '</div>' : ''; }
  function post(acc, dades) { var fd = new FormData(); fd.append('csrf', CSRF); fd.append('acc', acc); fd.append('dades', JSON.stringify(dades));
    return fetch('pda.php', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }); }
  function desa() { try { localStorage.setItem('pda_' + <?= json_encode(empw_w('')) ?> + mode, JSON.stringify({ls: enDoc() ? [] : ls, prov: prov, provn: $('provt').textContent, alm: $('alm').value, ref: $('ref').value, pas: pas, doc: doc, tipDocs: tipDocs})); } catch (e) {} }
  function veu() {
    var alb = mode === 'alb';
    $('provq').hidden = $('provs').hidden = !(alb && pas === 'prov'); $('provt').hidden = !(alb && pas !== 'prov');
    $('tria').hidden = !(alb && pas === 'tria'); $('docs').hidden = !(alb && pas === 'docs');
    $('doct').hidden = $('cref').hidden = !(alb && pas === 'doc'); $('clect').hidden = alb && pas !== 'doc';
    $('bdesar').hidden = !!(doc && doc.tanc);
    if (alb && pas === 'doc') $('doct').innerHTML = (doc.t === 'com' ? '📋 ' : '🚚 ') + esc(doc.nom) + (doc.f ? ' · ' + esc(doc.f) : '') + ' <span class="mut">(✖ ' + esc(TX.canviar) + ')</span>';
  }
  function colLin(l) { if (l.dem == null) return 'nov'; if (l.can <= 0) return 'verd'; return l.can + 0.00001 < l.dem ? 'tar' : 'verm'; }
  function pinta() {
    var d = enDoc();
    $('llista').innerHTML = ls.length ? ls.map(function (l, i) {
      var inf = d ? (l.dem != null ? TX.reb + ' <b>' + fx(l.can) + '</b> ' + TX.de + ' ' + fx(l.dem) + (l.can + 0.00001 < l.dem ? ' · ' + TX.falten + ' ' + fx(l.dem - l.can) : '') : TX.reb + ' <b>' + fx(l.can) + '</b> · ' + TX.nova) : '';
      if (d && l.a && !l.bar) inf += ' · <span class="sc">' + esc(TX.sense) + '</span>';
      var lt = lotTxt(l); if (lt) inf += (inf ? ' · ' : '') + lt;
      return '<tr data-i="' + i + '" class="' + (d ? 'l-' + colLin(l) : '') + '"><td>' + esc(l.d) + (inf ? '<br><span class="mut">' + inf + '</span>' : '') + '</td>' + (d ? '' : '<td class="n"><b>' + fx(l.can) + '</b></td>') +
        '<td class="x">' + (d && l.a && !l.bar && !doc.tanc ? '<button type="button" data-b="' + i + '" title="' + esc(TX.llegeixBar) + '">🏷</button> ' : '') + (doc && doc.tanc ? '' : '<button type="button" data-x="' + i + '">✖</button>') + '</td></tr>'; }).join('') : '<tr><td class="mut">' + esc(TX.cap) + '</td></tr>';
    $('bdesar').textContent = '✔ ' + (d ? TX.tanca : TX[mode]) + (ls.length && !d ? ' (' + ls.length + ')' : '');
    desa();
  }
  function obre(m) {
    mode = m; $('menu').hidden = true; $('feina').hidden = false; $('cinv').hidden = m !== 'inv'; $('calb').hidden = m !== 'alb';
    var s = null; try { s = JSON.parse(localStorage.getItem('pda_' + <?= json_encode(empw_w('')) ?> + m) || 'null'); } catch (e) {}
    ls = s && s.ls || []; prov = s && s.prov || 0; if (s && s.alm) $('alm').value = s.alm; $('ref').value = s && s.ref || '';
    doc = null; pas = 'prov'; tipDocs = s && s.tipDocs || '';
    if (m === 'alb' && prov) { $('provt').textContent = s.provn; pas = s.pas || 'tria'; doc = s.doc || null; if (pas === 'doc' && !doc) pas = 'tria'; }
    msg(''); $('art').hidden = true; posaBar = -1; codiPend = '';
    if (m === 'alb' && pas === 'prov') { $('provq').value = ''; llistaProv(); }
    if (m === 'alb' && pas === 'docs') carregaDocs(tipDocs);
    else if (enDoc()) carregaDoc(doc);
    veu(); pinta(); focus();
  }
  function focus() { var e = mode === 'alb' ? ({prov: $('provq'), tria: $('tria').querySelector('button'), docs: $('docs').querySelector('button'), doc: $('codi')})[pas] : $('codi'); if (e) e.focus(); }
  document.querySelectorAll('#menu [data-m]').forEach(function (b) { b.onclick = function () { obre(b.getAttribute('data-m')); }; });
  $('btorna').onclick = function () {
    parar(); msg('');
    if (mode === 'alb' && pas === 'doc') { if (doc.t === 'nou' && ls.length && !confirm(TX.buidar)) return; if (doc.t === 'nou') ls = []; doc = null; pas = tipDocs ? 'docs' : 'tria'; if (tipDocs) carregaDocs(tipDocs); ls = []; veu(); pinta(); focus(); return; }
    if (mode === 'alb' && pas === 'docs') { pas = 'tria'; veu(); desa(); focus(); return; }
    if (mode === 'alb' && pas === 'tria') { prov = 0; pas = 'prov'; $('provq').value = ''; llistaProv(); veu(); desa(); focus(); return; }
    $('feina').hidden = true; $('menu').hidden = false; };
  $('alm').onchange = desa; $('ref').oninput = desa;
  // proveïdor
  // 2.339 (l'usuari: «tiene que salir una lista vertical para escoger el proveedor con búsqueda por nombre»): llista de tots, la cerca la filtra
  var PROVS = <?= json_encode($provsT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var sa = function (s) { s = String(s || '').toLowerCase(); return s.normalize ? s.normalize('NFD').replace(/[̀-ͯ]/g, '') : s; };
  function llistaProv() { var q = sa($('provq').value.trim());
    var r = PROVS.filter(function (p) { return !q || sa(p.d).indexOf(q) >= 0 || sa(p.n).indexOf(q) >= 0 || String(p.c) === q; });
    $('provs').innerHTML = r.length ? r.map(function (p) { return '<button type="button" data-c="' + p.c + '">' + esc(p.d) + ' <span class="mut">' + p.c + (p.p ? ' · ' + esc(p.p) : '') + '</span></button>'; }).join('') : '<p class="mut">' + esc(<?= $J('Cap proveïdor') ?>) + '</p>'; }
  $('provq').oninput = llistaProv;
  // llistes verticals: fletxes amunt / avall amb les tecles de la PDA
  function fletxes(cont, abans) {
    return function (e) { var b = document.activeElement; if (!b || b.parentNode !== cont) return;
      if (e.key === 'ArrowDown' || e.keyCode === 40) { e.preventDefault(); var s = b.nextElementSibling; while (s && s.tagName !== 'BUTTON') s = s.nextElementSibling; if (s) s.focus(); }
      else if (e.key === 'ArrowUp' || e.keyCode === 38) { e.preventDefault(); var p = b.previousElementSibling; while (p && p.tagName !== 'BUTTON') p = p.previousElementSibling; if (p) p.focus(); else if (abans) abans().focus(); } };
  }
  $('provq').onkeydown = function (e) { var b = $('provs').querySelector('button');
    if (e.key === 'Enter' && b) { e.preventDefault(); b.click(); } else if ((e.key === 'ArrowDown' || e.keyCode === 40) && b) { e.preventDefault(); b.focus(); } };
  $('provs').onkeydown = fletxes($('provs'), function () { return $('provq'); });
  $('docs').onkeydown = fletxes($('docs'));
  $('tria').onkeydown = fletxes($('tria'));
  $('provs').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; prov = +b.getAttribute('data-c'); $('provt').textContent = b.textContent + '  (✖ ' + TX.canviar + ')'; pas = 'tria'; veu(); desa(); focus(); };
  $('provt').onclick = function () { if (pas === 'doc' && doc && doc.t === 'nou' && ls.length && !confirm(TX.buidar)) return; prov = 0; doc = null; ls = []; pas = 'prov'; $('provq').value = ''; llistaProv(); veu(); pinta(); $('provq').focus(); };
  // Comandes / Albarans: llista amb colors (verd per començar, taronja a mitges, vermell tancat)
  $('tria').onclick = function (e) { var b = e.target.closest('button[data-t]'); if (b) carregaDocs(b.getAttribute('data-t')); };
  function carregaDocs(t) {
    tipDocs = t; pas = 'docs'; veu(); $('docs').innerHTML = '<p class="mut">' + esc(TX.carrega) + '</p>';
    fetch('pda.php?f=docs&tip=' + t + '&prov=' + prov, {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { msg(j.error); return; }
      var h = t === 'alb' ? '<button type="button" class="d-nou" data-nou="1">➕ ' + esc(TX.nou) + '</button>' : '';
      h += (j.ls || []).map(function (x, i) { return '<button type="button" class="d-' + (x.e === 'T' ? 'verm' : x.e === 'M' ? 'tar' : 'verd') + '" data-i="' + i + '"><b>' + esc(x.nom) + '</b> · ' + esc(x.f) + (x.r ? ' · ' + esc(x.r) : '') + ' <span class="mut">' + x.nl + ' ' + esc(TX.linies) + '</span></button>'; }).join('');
      $('docs').innerHTML = h || '<p class="mut">' + esc(TX.cap2) + '</p>'; $('docs').llista = j.ls || []; desa(); focus();
    }).catch(function () { msg(TX.sensecon); });
  }
  $('docs').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; msg('');
    if (b.getAttribute('data-nou')) { doc = {t: 'nou', nom: TX.nou}; ls = []; $('ref').value = ''; pas = 'doc'; veu(); pinta(); focus(); return; }
    var x = $('docs').llista[+b.getAttribute('data-i')]; carregaDoc({t: tipDocs, any: x.any, k: x.k, nom: x.nom, f: x.f}); };
  function carregaDoc(dc) {
    fetch('pda.php?f=doc&tip=' + dc.t + '&any=' + dc.any + '&k=' + encodeURIComponent(dc.k), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { msg(j.error); return; }
      doc = dc; doc.tanc = j.tanc ? 1 : 0; ls = j.ls || []; $('ref').value = j.ref || ''; pas = 'doc'; posaBar = -1; codiPend = '';
      veu(); pinta(); if (doc.tanc) msg(TX.tancat); focus();
    }).catch(function () { msg(TX.sensecon); });
  }
  $('doct').onclick = function () { $('btorna').onclick(); };
  // posar codis de barres als articles
  function posaCodi(i, c) {
    var l = ls[i]; post('bar', {a: l.a, c: c}).then(function (j) {
      if (j.error) { msg(j.error); return; }
      ls.forEach(function (x) { if (x.a === l.a) x.bar = 1; }); codiPend = ''; posaBar = -1; pinta(); msg(j.msg + ' ' + l.d, true); $('codi').focus();
    }).catch(function () { msg(TX.sensecon); });
  }
  // entrada d'una línia d'una comanda / albarà: es desa al servidor al moment (es pot sortir i tornar-hi)
  function entra(i, a, d, q, set, lot, cad, mp) {
    var l = i >= 0 ? ls[i] : null;
    post('reb', {tip: doc.t, any: doc.any, k: doc.k, n: l ? l.n : 0, a: l ? l.a : a, can: q, set: set ? 1 : 0, lot: lot || '', cad: cad || ''}).then(function (j) {
      if (j.error) { msg(j.error); return; }
      if (l && l.n !== j.n) { i = -1; mp = l.mp; a = l.a; d = l.d; l = null; ls.forEach(function (x, z) { if (x.a === a && x.n === j.n) { l = x; i = z; } }); }   // un altre lot: línia a part
      if (l) l.can = j.can; else if (j.can) { l = {n: j.n, a: a, d: d, dem: null, can: j.can, bar: 1, mp: mp}; ls.push(l); i = ls.length - 1; }
      if (l && (j.lot || j.cad || set)) { l.lot = j.lot || (set ? '' : l.lot || ''); l.cad = j.cad || (set ? '' : l.cad || ''); }
      if (l && l.n <= 0 && !j.can) ls.splice(i, 1);
      pinta(); if (navigator.vibrate) navigator.vibrate(60);
      var x = l || ls[ls.length - 1]; if (x) msg(x.d + ': ' + TX.reb + ' ' + fx(x.can) + (x.dem != null ? ' ' + TX.de + ' ' + fx(x.dem) : ''), true);
    }).catch(function () { msg(TX.sensecon); });
  }
  function cerca(a) { for (var i = 0; i < ls.length; i++) if (ls[i].a === a && ls[i].dem != null && ls[i].can + 0.00001 < ls[i].dem) return i; for (i = 0; i < ls.length; i++) if (ls[i].a === a) return i; return -1; }
  // targeta de l'article: entrada (suma) o corregir (posa)
  function targeta(o) {
    actual = o; $('anom').textContent = (o.a ? o.a + ' · ' : '') + o.d; var inf = [];
    if (enDoc()) { var l = o.i >= 0 ? ls[o.i] : null;
      if (l) inf.push(TX.reb + ' ' + fx(l.can) + (l.dem != null ? ' ' + TX.de + ' ' + fx(l.dem) + (l.can + 0.00001 < l.dem ? ' · ' + TX.falten + ' ' + fx(l.dem - l.can) : '') : ''));
      else inf.push(TX.nova);
      $('acan').value = o.set ? fx(l.can) : (l && l.dem != null && l.can + 0.00001 < l.dem ? fx(l.dem - l.can) : '1');
      $('aok').textContent = o.set ? TX.canvia : TX.entra;
    } else { var ja = ls.filter(function (x) { return x.a === o.a; })[0];
      inf = [o.m, (o.st != null ? TX.st + ': ' + fx(o.st) : ''), (ja ? '✔ ' + <?= $J('ja comptat') ?> + ': ' + fx(ja.can) : '')];
      $('acan').value = mode === 'alb' ? '1' : ''; $('aok').textContent = TX.afegir; }
    if (o.m && enDoc()) inf.push(o.m);
    var lv = enDoc() && o.i >= 0 && o.set ? ls[o.i] : null;   // en corregir, el lot que ja té; en entrar-ne més, el del codi llegit
    $('alots').hidden = mode !== 'alb'; $('alot').value = o.lot || (lv && lv.lot) || ''; $('acad').value = o.cad || (lv && lv.cad) || ''; colLot();
    $('ainf').textContent = inf.filter(Boolean).join(' · '); $('art').hidden = false; $('acan').focus(); $('acan').select();
  }
  // lectura del codi («5*codi» o «5x codi» = n'entren 5 de cop)
  function busca(c) {
    c = String(c).trim(); if (!c) return; $('codi').value = '';
    var qd = null, mm = c.match(/^(\d+(?:[.,]\d+)?)\s*[*xX]\s*(.+)$/); if (mm) { qd = num(mm[1]); c = mm[2].trim(); }
    if (posaBar >= 0) { posaCodi(posaBar, c); return; }
    msg('');
    fetch('pda.php?f=art&c=' + encodeURIComponent(c) + (mode === 'alb' ? '&prov=' + prov : '&alm=' + encodeURIComponent($('alm').value)), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { if (enDoc()) { codiPend = c; msg(j.error + '. ' + TX.pend); } else msg(j.error); $('art').hidden = true; $('codi').focus(); if (navigator.vibrate) navigator.vibrate([80, 60, 80]); return; }
      if (enDoc()) { var i = cerca(j.a);
        if (qd !== null) { entra(i, j.a, j.d, qd, false, j.lot, j.cad, j.mp); $('art').hidden = true; $('codi').focus(); return; }
        targeta({a: j.a, d: j.d, m: j.m, i: i, set: false, lot: j.lot, cad: j.cad, mp: j.mp}); }
      else if (qd !== null) { afegeixQ(j.a, j.d, qd, j.lot, j.cad, j.mp); }
      else targeta({a: j.a, d: j.d, m: j.m, st: j.st, i: -1, lot: j.lot, cad: j.cad, mp: j.mp});
      if (navigator.vibrate) navigator.vibrate(60);
    }).catch(function () { msg(TX.sensecon); });
  }
  $('codi').addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.keyCode === 13) { e.preventDefault(); busca(this.value); } });
  function afegeixQ(a, d, q, lot, cad, mp) { lot = mode === 'alb' ? lot || '' : ''; var l = ls.filter(function (x) { return x.a === a && (mode !== 'alb' || !lot || !x.lot || x.lot === lot); })[0];   // un altre lot = una altra línia
    if (l) { l.can = Math.round((l.can + q) * 10000) / 10000; if (lot) l.lot = lot; if (cad) l.cad = cad; } else ls.unshift({a: a, d: d, can: q, lot: lot, cad: cad || '', mp: mp}); pinta(); msg(d + ': ' + fx(l ? l.can : q), true); $('codi').focus(); }
  function afegeix() {
    if (!actual) return; var v = $('acan').value.trim(); if (v === '') { $('acan').focus(); return; }
    llegeixLot(); var lot = $('alot').value.trim().slice(0, 35), cad = $('acad').value;
    var q = num(v), o = actual; actual = null; $('art').hidden = true;
    if (enDoc()) entra(o.i, o.a, o.d, q, o.set, lot, cad, o.mp); else afegeixQ(o.a, o.d, q, lot, cad, o.mp);
    $('codi').focus();
  }
  $('aok').onclick = afegeix; $('alot').addEventListener('change', function () { llegeixLot(); colLot(); }); $('acad').addEventListener('change', colLot);
  $('alot').addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.keyCode === 13) { e.preventDefault(); if (llegeixLot() && $('acad').value) $('acan').focus(); else $('acad').focus(); } });
  $('acan').addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.keyCode === 13) { e.preventDefault(); afegeix(); } });
  $('llista').onclick = function (e) {
    var b = e.target.closest('button'), tr = e.target.closest('tr[data-i]');
    if (b && b.getAttribute('data-x') !== null) { var i = +b.getAttribute('data-x');
      if (enDoc()) { entra(i, ls[i].a, ls[i].d, 0, true); } else { ls.splice(i, 1); pinta(); } return; }
    if (b && b.getAttribute('data-b') !== null) { var k = +b.getAttribute('data-b');
      if (codiPend) { posaCodi(k, codiPend); return; }
      posaBar = k; msg(TX.llegeixBar + ': ' + ls[k].d, true); $('codi').focus(); return; }
    if (tr && enDoc() && !doc.tanc) { var n = +tr.getAttribute('data-i'); targeta({a: ls[n].a, d: ls[n].d, i: n, set: true, mp: ls[n].mp}); }
  };
  $('bdesar').onclick = function () {
    if (!ls.length) { msg(TX.cap); return; } if (mode === 'alb' && !prov) { msg(TX.prov); return; }
    var d = enDoc(), mitges = d && ls.some(function (l) { return l.dem != null && l.can + 0.00001 < l.dem; });
    if (!confirm((mitges ? TX.falta + '\n' : '') + (d ? TX.segT : TX.seg))) return;
    $('bdesar').disabled = true;
    post(mode, {alm: +$('alm').value, prov: prov, ref: $('ref').value, doc: doc ? {t: doc.t, any: doc.any, k: doc.k} : {t: 'nou'}, ls: ls.map(function (l) { return {n: l.n || 0, a: l.a, can: l.can, lot: l.lot || '', cad: l.cad || ''}; })}).then(function (j) {
      $('bdesar').disabled = false;
      if (j.error) { msg(j.error); return; }
      ls = []; if (mode === 'alb') { doc = null; $('ref').value = ''; if (tipDocs) carregaDocs(tipDocs); else pas = 'tria'; }
      veu(); pinta(); msg(j.msg, true);
    }).catch(function () { $('bdesar').disabled = false; msg(<?= $J('Sense connexió: no s\'ha desat. Torna-ho a provar.') ?>); });
  };
  // càmera (només si el navegador sap llegir codis de barres)
  var str = null, det = null, llegint = false;
  if ('BarcodeDetector' in window) $('bcam').hidden = false;
  function parar() { llegint = false; if (str) { str.getTracks().forEach(function (t) { t.stop(); }); str = null; } $('cam').style.display = 'none'; }
  $('bcam').onclick = function () {
    if (str) { parar(); return; }
    try { det = det || new BarcodeDetector(); } catch (e) { msg(<?= $J('Aquest navegador no sap llegir codis amb la càmera.') ?>); return; }
    navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}}).then(function (s) {
      str = s; var v = $('cam'); v.srcObject = s; v.style.display = 'block'; v.play(); llegint = true;
      (function mira() { if (!llegint) return; det.detect(v).then(function (r) { if (r && r.length) { parar(); busca(r[0].rawValue); } else setTimeout(mira, 250); }).catch(function () { setTimeout(mira, 500); }); })();
    }).catch(function () { msg(<?= $J('No es pot obrir la càmera.') ?>); });
  };
})();
</script>
<?php } ?>
</main></body></html>
