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
if ($pda && isset($_GET['f'])) {   // consultes del mòbil (JSON)
    try {
        if ($_GET['f'] === 'art') {
            $a = pda_article((string)($_GET['c'] ?? ''), (int)($_GET['prov'] ?? 0));
            if (!$a) json_out(['error' => t('No trobo cap article amb aquest codi') . ': ' . (string)($_GET['c'] ?? '')]);
            $o = ['a' => (int)$a['art_cod'], 'd' => trim((string)$a['art_des']), 'm' => (float)($a['med'] ?? 0) > 0 ? t('Caixa de') . ' ' . rtrim(rtrim(number_format((float)$a['med'], 2, ',', ''), '0'), ',') : ''];
            if (($alm = (int)($_GET['alm'] ?? 0)) > 0) { inv_taules(); $st = estoc_magatzem($alm, date('Y-m-d')); $o['st'] = $st ? ($st[(int)$a['art_cod']] ?? 0) : null; }
            json_out(['ok' => 1] + $o);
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
        // ---- entrada de mercaderia: albarà de compra ----
        $any = (int)date('Y'); $fec = date('Y-m-d');
        $prov = (int)($d['prov'] ?? 0); if (!q1('SELECT 1 x FROM proveed WHERE g_cod = ?', [$prov])) throw new RuntimeException('Tria el proveïdor.');
        $serie = 'A'; $almP = prov_alm($prov);
        $L = []; $n = 0; $fab = null;
        foreach ($ls as $a => $can) {
            $m = pda_materia($prov, $a); if (!$m) continue;
            if ($almP) $m['alm'] = $almP; $fab ??= $m['fab'];
            $L[] = $m + ['num' => ++$n, 'can' => $can, 'imp' => round($can * $m['pre'] * (1 - $m['dto'] / 100), 2)];
        }
        if (!$L) throw new RuntimeException('No hi ha cap article.');
        db()->beginTransaction();
        $num = (int)(q1('SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM albmc WHERE `any` = ? AND alb_serie = ? FOR UPDATE', [$any, $serie])['n'] ?? 1); $k = $serie . $num;
        $per = []; foreach ($L as $l) { $iv = (string)$l['iva']; $per[$iv] = ($per[$iv] ?? 0.0) + $l['imp']; } ksort($per, SORT_NUMERIC);
        if (count($per) > 3) throw new RuntimeException('Un albarà no pot tenir més de 3 tipus d\'IVA: fes-ne dos.');
        $tot = ['alb_pts' => 0.0]; $i = 0;
        foreach ($per as $iv => $b) { $i++; $q = round($b * (float)$iv / 100, 2); $tot["alb_bru$i"] = round($b, 2); $tot["alb_bim$i"] = round($b, 2); $tot["alb_iva$i"] = $q; $tot["alb_tiva$i"] = (float)$iv; $tot['alb_pts'] += round($b, 2) + $q; }
        $tot['alb_pts'] = round($tot['alb_pts'], 2);
        $cab = ['any' => $any, 'alb_clave' => $k, 'alb_num' => $num, 'alb_serie' => $serie, 'alb_cli' => $prov, 'alb_fec' => $fec, 'alb_fecf' => $fec, 'alb_tip' => 'F', 'alb_cen' => (int)$fab ?: null,
                'alb_veh' => mb_substr(trim((string)($d['ref'] ?? '')), 0, 12) ?: null, 'alb_dto' => 0, 'alb_des' => 0] + $tot;
        ex('INSERT INTO albmc (`' . implode('`,`', array_keys($cab)) . '`) VALUES (' . implode(',', array_fill(0, count($cab), '?')) . ')', array_values($cab));
        foreach ($L as $l) ex('INSERT INTO albml (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_env, lin_can, lin_pre, lin_iva, lin_dto, lin_imp, lin_fec, lin_cli, lin_gru1, lin_alm) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                              [$any, $k, $l['num'], $serie, $num, $l['art'], mb_substr($l['des'], 0, 35), $l['env'] ?: null, $l['can'], $l['pre'], $l['iva'], $l['dto'], $l['imp'], $fec, $prov, $l['gru'], $l['alm']]);
        db()->commit();
        try { require_once __DIR__ . '/inc/compres.php'; if (function_exists('compra_actualitzar_costos')) compra_actualitzar_costos('albmc', 'albml', $any, $k); } catch (Throwable $e) { error_log('erpweb pda costos: ' . $e->getMessage()); }
        registre('pda_entrada', "albarà compra $serie-$num proveïdor $prov: " . count($L) . ' línies', $nom);
        json_out(['ok' => 1, 'msg' => sprintf(t('Albarà de compra desat: %s (%d línies). Revisa els preus a l\'Oficina.'), "$serie-$num", count($L))]);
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
.art{background:#fff;border:2px solid #2e7d32;border-radius:8px;padding:10px;margin:10px 0}.art b{font-size:20px}.art .q{display:flex;gap:6px;margin-top:8px}.art .q input{font-size:24px;text-align:right}.art .q button{flex:none;padding:0 18px;border:2px solid #2e7d32;border-radius:6px;background:#c8e6c9;font-weight:700}
table{width:100%;border-collapse:collapse;background:#fff;margin-top:8px}td,th{border-bottom:1px solid #ddd;padding:6px 4px;text-align:left}td.n{text-align:right;white-space:nowrap}td.x button{border:1px solid #c62828;background:#ffcdd2;border-radius:4px;padding:2px 8px}
.mut{color:#555;font-size:15px}#cam{width:100%;max-height:260px;background:#000;border-radius:8px;display:none;margin-top:8px}
#provs button{display:block;width:100%;text-align:left;padding:10px;margin:4px 0;border:1px solid #a08560;border-radius:6px;background:#fff}
#provs{max-height:55vh;overflow-y:auto;border:1px solid #c9b28a;border-radius:6px;padding:2px 4px;margin-top:4px;background:#fbf8f2}
#provs button:focus{outline:3px solid #e09a00;background:#fff3d6}
@media (max-width:400px),(max-height:480px){
body{font-size:15px;line-height:1.25}.cap{padding:3px 6px;font-size:13px;flex-wrap:wrap;gap:2px}
main{padding:5px}label{margin:5px 0 2px;font-size:14px}input,select{padding:5px}
.bt{padding:7px;margin:5px 0;font-size:16px;border-radius:7px}.bt.gran{padding:12px 6px;font-size:18px}
.err,.ok{padding:5px;margin:4px 0}.lect input{font-size:17px}.lect button{padding:0 8px;font-size:18px}
.art{padding:5px;margin:5px 0}.art b{font-size:15px}.art .q{margin-top:4px}.art .q input{font-size:18px}.art .q button{padding:0 10px}
td,th{padding:3px 2px;font-size:14px}.mut{font-size:12px}#provs button{padding:6px;margin:2px 0}#cam{max-height:160px}
}
</style></head><body>
<div class="cap"><b>📦 PDA · <?= h(t('Magatzem')) ?></b><?php if ($pda) { ?><span><?= h((string)($_SESSION['pda_nom'] ?? '')) ?> · <a href="pda.php?sortir=1"><?= h(t('Sortir')) ?></a></span><?php } else { ?><a href="../index.php"><?= h(t('Portada')) ?></a><?php } ?></div>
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
  <div id="calb" hidden><label><?= h(t('Proveïdor')) ?></label><input id="provq" placeholder="<?= h(t('Nom o codi del proveïdor')) ?>"><div id="provs"></div><div id="provt" class="art" hidden></div>
   <label><?= h(t('Núm. albarà del proveïdor')) ?> <span class="mut">(<?= h(t('opcional')) ?>)</span></label><input id="ref" maxlength="12"></div>
  <label><?= h(t('Codi de barres')) ?></label>
  <div class="lect"><input id="codi" inputmode="numeric" autocomplete="off" placeholder="<?= h(t('Llegeix o escriu el codi i Enter')) ?>"><button type="button" id="bcam" hidden title="<?= h(t('Càmera')) ?>">📷</button></div>
  <video id="cam" playsinline muted></video>
  <div id="msg"></div>
  <div id="art" class="art" hidden><b id="anom"></b><div class="mut" id="ainf"></div>
   <div class="q"><input id="acan" inputmode="decimal" autocomplete="off"><button type="button" id="aok"><?= h(t('Afegir')) ?></button></div></div>
  <table><tbody id="llista"></tbody></table>
  <button type="button" class="bt verd" id="bdesar"></button>
  <button type="button" class="bt" id="btorna">⬅ <?= h(t('Tornar')) ?></button>
 </div>
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); }, CSRF = <?= json_encode(csrf()) ?>, mode = '', prov = 0, actual = null, ls = [];
  var TX = {inv: <?= $J('Desar inventari') ?>, alb: <?= $J('Desar albarà de compra') ?>, st: <?= $J('Estoc calculat') ?>, cap: <?= $J('Encara no has llegit cap article.') ?>, prov: <?= $J('Tria el proveïdor.') ?>, seg: <?= $J('Segur que vols desar?') ?>, buidar: <?= $J('Hi ha articles sense desar. Sortir igualment?') ?>};
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; }); };
  var num = function (v) { return parseFloat(String(v).replace(',', '.')) || 0; };
  function msg(t, ok) { $('msg').innerHTML = t ? '<div class="' + (ok ? 'ok' : 'err') + '">' + esc(t) + '</div>' : ''; }
  function desa() { try { localStorage.setItem('pda_' + mode, JSON.stringify({ls: ls, prov: prov, provn: $('provt').textContent, alm: $('alm').value, ref: $('ref').value})); } catch (e) {} }
  function pinta() {
    $('llista').innerHTML = ls.length ? ls.map(function (l, i) { return '<tr><td>' + esc(l.d) + '</td><td class="n"><b>' + String(l.can).replace('.', ',') + '</b></td><td class="x"><button type="button" data-i="' + i + '">✖</button></td></tr>'; }).join('') : '<tr><td class="mut">' + esc(TX.cap) + '</td></tr>';
    $('bdesar').textContent = '✔ ' + TX[mode] + (ls.length ? ' (' + ls.length + ')' : '');
    desa();
  }
  function obre(m) {
    mode = m; $('menu').hidden = true; $('feina').hidden = false; $('cinv').hidden = m !== 'inv'; $('calb').hidden = m !== 'alb';
    var s = null; try { s = JSON.parse(localStorage.getItem('pda_' + m) || 'null'); } catch (e) {}
    ls = s && s.ls || []; prov = s && s.prov || 0; if (s && s.alm) $('alm').value = s.alm; $('ref').value = s && s.ref || '';
    if (prov) { $('provt').textContent = s.provn; veuProv(false); } else veuProv(true);
    msg(''); $('art').hidden = true; pinta(); (m === 'alb' && !prov ? $('provq') : $('codi')).focus();
  }
  document.querySelectorAll('#menu [data-m]').forEach(function (b) { b.onclick = function () { obre(b.dataset.m); }; });
  $('btorna').onclick = function () { parar(); $('feina').hidden = true; $('menu').hidden = false; };
  $('alm').onchange = desa; $('ref').oninput = desa;
  // proveïdor
  // 2.339 (l'usuari: «tiene que salir una lista vertical para escoger el proveedor con búsqueda por nombre»): llista de tots, la cerca la filtra
  var PROVS = <?= json_encode($provsT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var sa = function (s) { return String(s || '').toLowerCase().normalize ? String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '') : String(s || '').toLowerCase(); };
  function llistaProv() { var q = sa($('provq').value.trim());
    var r = PROVS.filter(function (p) { return !q || sa(p.d).indexOf(q) >= 0 || sa(p.n).indexOf(q) >= 0 || String(p.c) === q; });
    $('provs').innerHTML = r.length ? r.map(function (p) { return '<button type="button" data-c="' + p.c + '">' + esc(p.d) + ' <span class="mut">' + p.c + (p.p ? ' · ' + esc(p.p) : '') + '</span></button>'; }).join('') : '<p class="mut">' + esc(<?= $J('Cap proveïdor') ?>) + '</p>'; }
  function veuProv(si) { $('provt').hidden = si; $('provq').hidden = !si; $('provs').hidden = !si; if (si) { $('provq').value = ''; llistaProv(); } }
  $('provq').oninput = llistaProv;
  $('provq').onkeydown = function (e) { var b = $('provs').querySelector('button');
    if (e.key === 'Enter' && b) { e.preventDefault(); b.click(); } else if ((e.key === 'ArrowDown' || e.keyCode === 40) && b) { e.preventDefault(); b.focus(); } };
  $('provs').onkeydown = function (e) { var b = document.activeElement; if (!b || b.parentNode !== $('provs')) return;
    if (e.key === 'ArrowDown' || e.keyCode === 40) { e.preventDefault(); if (b.nextElementSibling) b.nextElementSibling.focus(); }
    else if (e.key === 'ArrowUp' || e.keyCode === 38) { e.preventDefault(); (b.previousElementSibling || $('provq')).focus(); } };
  $('provs').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; prov = +b.getAttribute('data-c'); $('provt').textContent = b.textContent + '  (✖ ' + <?= $J('canviar') ?> + ')'; veuProv(false); desa(); $('codi').focus(); };
  $('provt').onclick = function () { prov = 0; veuProv(true); $('provq').focus(); desa(); };
  // lectura del codi
  function busca(c) {
    c = String(c).trim(); if (!c) return;
    if (mode === 'alb' && !prov) { msg(TX.prov); $('provq').focus(); return; }
    msg(''); $('codi').value = '';
    fetch('pda.php?f=art&c=' + encodeURIComponent(c) + (mode === 'alb' ? '&prov=' + prov : '&alm=' + encodeURIComponent($('alm').value)), {credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      if (j.error) { msg(j.error); $('art').hidden = true; $('codi').focus(); if (navigator.vibrate) navigator.vibrate([80, 60, 80]); return; }
      actual = j; $('anom').textContent = j.a + ' · ' + j.d;
      var ja = ls.filter(function (l) { return l.a === j.a; })[0];
      $('ainf').textContent = [j.m, (j.st != null ? TX.st + ': ' + String(j.st).replace('.', ',') : ''), (ja ? '✔ ' + <?= $J('ja comptat') ?> + ': ' + String(ja.can).replace('.', ',') : '')].filter(Boolean).join(' · ');
      $('art').hidden = false; $('acan').value = mode === 'alb' ? '1' : ''; $('acan').focus(); $('acan').select();
      if (navigator.vibrate) navigator.vibrate(60);
    }).catch(function () { msg(<?= $J('Sense connexió amb el servidor.') ?>); });
  }
  $('codi').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); busca(this.value); } });
  function afegeix() {
    if (!actual) return; var v = $('acan').value.trim(); if (v === '') { $('acan').focus(); return; }
    var q = num(v), l = ls.filter(function (x) { return x.a === actual.a; })[0];
    if (l) l.can = Math.round((l.can + q) * 10000) / 10000; else ls.unshift({a: actual.a, d: actual.d, can: q});
    actual = null; $('art').hidden = true; pinta(); $('codi').focus();
  }
  $('aok').onclick = afegeix; $('acan').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); afegeix(); } });
  $('llista').onclick = function (e) { var b = e.target.closest('button[data-i]'); if (b) { ls.splice(+b.dataset.i, 1); pinta(); } };
  $('bdesar').onclick = function () {
    if (!ls.length) { msg(TX.cap); return; } if (mode === 'alb' && !prov) { msg(TX.prov); return; }
    if (!confirm(TX.seg)) return;
    var fd = new FormData(); fd.append('csrf', CSRF); fd.append('acc', mode);
    fd.append('dades', JSON.stringify({alm: +$('alm').value, prov: prov, ref: $('ref').value, ls: ls.map(function (l) { return {a: l.a, can: l.can}; })}));
    $('bdesar').disabled = true;
    fetch('pda.php', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (j) {
      $('bdesar').disabled = false;
      if (j.error) { msg(j.error); return; }
      ls = []; if (mode === 'alb') { prov = 0; $('ref').value = ''; veuProv(true); }
      pinta(); msg(j.msg, true);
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
