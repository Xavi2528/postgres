<?php
// 2.825 (18/12/2026, l'usuari): REGULARITZAR STOCK amb el MÒBIL (adreça curta /stock?t=botiga). Lògica: inc/recompte.php. Les fitxes es fan a recompte.php.
// Entra qualsevol treballador d'alta amb el seu codi i la seva clau (o la llave maestra). No fa servir la sessió de l'Oficina (com pda.php).
// A la pantalla NO es diu mai quant hauria d'haver-hi: només si hi ha massa diferència. L'estoc es veu en validar, amb la contrasenya.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/recompte.php';
require __DIR__ . '/inc/form.php';
const RCF_INACTIU = 3600;
$S = $_SESSION['rcf'] ?? null; $err = '';
if ($S && time() - (int)$S['ult'] > RCF_INACTIU) { unset($_SESSION['rcf']); $S = null; $err = 'Sessió tancada: 1 hora sense fer res. Torna a entrar.'; }
if (isset($_GET['sortir'])) { $cx = !empty($_SESSION['rcf']['caixa']); unset($_SESSION['rcf']); header('Location: ' . ($cx ? '../tpvweb/regul.php' : 'recompte_fer.php')); exit; }
if ($S) $_SESSION['rcf']['ult'] = time();
$esPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; $acc = (string)($_POST['acc'] ?? ''); $tGet = max(0, (int)($_GET['t'] ?? $_POST['t'] ?? 0));
if ($esPost && $acc === 'entrar') {
    csrf_check(); $u = trim((string)($_POST['usuari'] ?? '')); $c = trim((string)($_POST['codi'] ?? ''));
    if (freno_bloqueado('recompte')) $err = 'Massa intents. Espera 15 minuts.';
    else {
        $t = ctype_digit($u) ? q1('SELECT * FROM trabajo WHERE g_cod = ?', [(int)$u]) : null;
        $seu = $t && treb_actiu($t) && seg_clau_treb((int)$t['g_cod'], (string)$t['g_cla'], $c); $mes = !$seu && es_maestra($c);
        if ($mes || $seu) {
            freno_ok('recompte'); session_regenerate_id(true);
            $_SESSION['rcf'] = ['treb' => $t ? (int)$t['g_cod'] : 0, 'nom' => $t ? trim((string)$t['g_des']) : 'Llave maestra', 'pot' => $mes || rec_pot($t) ? 1 : 0, 'tie' => 0, 'ult' => time()];
            registre('recompte_entrar', '', $_SESSION['rcf']['nom']); header('Location: recompte_fer.php' . ($tGet ? '?t=' . $tGet : '')); exit;
        }
        freno_fallo('recompte'); usleep(600000); $err = 'Codi o clau incorrectes.';
    }
}
if (!$S && $esPost && $acc !== 'entrar') json_out(['error' => t('La sessió ha caducat: torna a entrar.'), 'fora' => 1], 401);
$BOT = []; $tie = 0; $rec = null; $ls = []; $fs = []; $ok = ''; $pot = !empty($S['pot']); $caixa = !empty($S['caixa']); $ll = $pot && isset($_GET['ll']) ? (string)$_GET['ll'] : null; $fx = null; $arts = [];
if ($S && $pot && ($_GET['f'] ?? '') === 'arts') { try { json_out(['ls' => rec_cerca((int)($_GET['gru'] ?? 0), (string)($_GET['q'] ?? ''))]); } catch (Throwable $e) { json_out(['error' => motivo_bd($e)]); } }
if ($S) {
    try {
        rec_taules(); $BOT = rec_botigues();
        if (isset($_GET['t']) && empty($S['caixa'])) $_SESSION['rcf']['tie'] = isset($BOT[$tGet]) ? $tGet : 0;
        $tie = (int)$_SESSION['rcf']['tie']; if (!isset($BOT[$tie])) $tie = 0;
        if ($esPost) {
            csrf_check(); if (!$tie) throw new RuntimeException('Tria la botiga.');
            $id = (int)($_POST['r'] ?? 0);
            if ($acc === 'obre') { $id = rec_obre((int)($_POST['fit'] ?? 0), $tie, (int)$S['treb'], (string)$S['nom']); header('Location: recompte_fer.php?r=' . $id); exit; }
            if ($acc === 'posa') {
                $v = str_replace(',', '.', trim((string)($_POST['v'] ?? ''))); if (!preg_match('/^\d{1,6}(\.\d{1,4})?$/', $v)) throw new RuntimeException('Quantitat incorrecta.');
                $e = rec_posa($id, $tie, (int)($_POST['a'] ?? 0), (float)$v, (int)($_POST['cops'] ?? 0)); $lt = preg_replace('/\d/', '', $e);
                json_out(['ok' => 1, 'e' => $lt, 'cops' => (int)substr($e, strlen($lt))]);
            }
            if ($acc === 'modifica') {   // la contrasenya de qui compta, la d'un encarregat o la llave maestra
                $cl = trim((string)($_POST['val'] ?? '')); if (freno_bloqueado('recval')) throw new RuntimeException('Massa intents. Espera 15 minuts.');
                $w = $S['treb'] ? q1('SELECT g_cod, g_cla FROM trabajo WHERE g_cod = ?', [(int)$S['treb']]) : null;
                $qui = $cl !== '' && $w && seg_clau_igual((string)$w['g_cla'], $cl) ? (string)$S['nom'] : rec_validador($cl);
                if ($qui === null) { freno_fallo('recval'); usleep(600000); throw new RuntimeException('Contrasenya incorrecta.'); }
                freno_ok('recval'); $a = (int)($_POST['a'] ?? 0); $ab = rec_modifica($id, $tie, $a);
                registre('recompte_modificar', "botiga $tie recompte $id article $a: hi havia " . ($ab ?? '-') . " · $qui", (string)$S['nom']); json_out(['ok' => 1]);
            }
            if ($acc === 'fitxa') {   // HACER LISTA
                if (!$pot) throw new RuntimeException('No tens permís per fer llistes.');
                $fid = (int)($_POST['fit'] ?? 0); $f0 = $fid ? q1('SELECT * FROM rec_fitxa WHERE id = ? AND tie = ? AND baixa IS NULL', [$fid, $tie]) : null; if ($fid && !$f0) throw new RuntimeException('Aquesta fitxa no existeix.');
                $as = rec_codis((string)($_POST['arts'] ?? '')); $fx = ['id' => $fid, 'num' => $f0['num'] ?? rec_num_nou($tie), 'nom' => (string)($_POST['nom'] ?? '')];
                if ($as) { $nm = []; foreach (q('SELECT art_cod, art_des FROM articles WHERE art_cod IN (' . implode(',', $as) . ')') as $r) $nm[(int)$r['art_cod']] = $r; foreach ($as as $a) if (isset($nm[$a])) $arts[] = $nm[$a]; }
                $fid = rec_desa($fid, $tie, (int)$fx['num'], (string)$fx['nom'], (float)($f0['pct'] ?? REC_PCT), $as);
                registre('recompte_fitxa', "desar $fid botiga $tie: " . count($as) . ' articles', (string)$S['nom']); header('Location: recompte_fer.php?ll=&des=1'); exit;
            }
            if ($acc === 'acaba') {
                $r = q1('SELECT * FROM recompte WHERE id = ? AND tie = ?', [$id, $tie]); if (!$r) throw new RuntimeException('Aquest recompte no existeix.');
                $v = []; foreach (q('SELECT * FROM recompte_lin WHERE rec = ? ORDER BY ord', [$id]) as $l) if (rec_estat($l, (float)$r['pct']) === 'V') $v[] = $l;
                $qui = null;
                if ($v) {
                    $cl = trim((string)($_POST['val'] ?? '')); $noms = fn(bool $tot) => array_map(fn($l) => ['d' => $l['des'], 'can' => (float)$l['can']] + ($tot ? ['calc' => (float)$l['calc'], 'dif' => round((float)$l['can'] - (float)$l['calc'], 4)] : []), $v);
                    if ($cl === '') json_out(['ok' => 1, 'cal' => 1, 'ls' => $noms(false)]);
                    if (freno_bloqueado('recval')) throw new RuntimeException('Massa intents. Espera 15 minuts.');
                    $qui = rec_validador($cl); if ($qui === null) { freno_fallo('recval'); usleep(600000); throw new RuntimeException('Aquesta contrasenya no pot validar.'); }
                    freno_ok('recval'); if (empty($_POST['conf'])) json_out(['ok' => 1, 'cal' => 2, 'qui' => $qui, 'ls' => $noms(true)]);
                }
                $n = rec_acaba($id, $tie, $qui);
                registre('recompte', "botiga $tie " . $r['nom'] . ": $n articles" . ($qui !== null ? " · validat per $qui (" . count($v) . ')' : ''), (string)$S['nom']);
                json_out(['ok' => 1, 'fet' => $n]);
            }
            json_out(['error' => 'acc?'], 400);
        }
        if (isset($_GET['fet'])) $ok = sprintf(t('Fet: %d articles regularitzats.'), (int)$_GET['fet']);
        if ($tie && isset($_GET['r'])) {
            $rec = q1("SELECT * FROM recompte WHERE id = ? AND tie = ? AND estat = 'O'", [(int)$_GET['r'], $tie]);
            if ($rec) $ls = q('SELECT * FROM recompte_lin WHERE rec = ? ORDER BY ord', [(int)$rec['id']]); else $err = 'Aquest recompte ja està acabat.';
        }
        if (isset($_GET['des'])) $ok = t('Fitxa desada.');
        if ($tie && $ll !== null && ctype_digit($ll)) {   // 0 = fitxa nova
            $fx = (int)$ll ? q1('SELECT * FROM rec_fitxa WHERE id = ? AND tie = ? AND baixa IS NULL', [(int)$ll, $tie]) : ['id' => 0, 'num' => rec_num_nou($tie), 'nom' => ''];
            if (!$fx) throw new RuntimeException('Aquesta fitxa no existeix.'); $arts = $fx['id'] ? rec_articles((int)$fx['id']) : [];
        }
        if ($tie && !$rec && !$fx) $fs = rec_fitxes($tie);
    } catch (Throwable $e) {
        error_log('erpweb recompte_fer: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage();
        if ($esPost && !in_array($acc, ['obre', 'fitxa'], true)) json_out(['error' => t($err)]);
        if (!$rec && !$fx && $tie) { try { $fs = rec_fitxes($tie); } catch (Throwable $x) {} }
    }
}
$nq = fn($v): string => $v === null ? '' : rtrim(rtrim(number_format((float)$v, 4, ',', ''), '0'), ',');
$J = fn($s) => json_encode(t($s), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?><!doctype html><html lang="<?= idioma() ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate">
<meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h(t('Regularitzar stock')) ?></title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2">
<style>
*{box-sizing:border-box}body{margin:0;font:18px/1.35 system-ui,Arial,sans-serif;background:#f3efe8;color:#000}
.cap{position:sticky;top:0;z-index:5;background:#e8d6b8;border-bottom:2px solid #8a5a1f;padding:8px 12px;display:flex;justify-content:space-between;align-items:center;gap:8px}.cap a{color:#000;font-weight:700;text-decoration:none;border:2px solid #8a5a1f;border-radius:8px;background:#fff6e6;padding:6px 10px;white-space:nowrap}
.cap small{display:block;font-size:14px}main{padding:12px 12px 100px;max-width:620px;margin:0 auto}
input,select,button{font:inherit;color:#000}label{display:block;margin:10px 0 4px;font-weight:600}
.camp{width:100%;padding:12px;border:1px solid #a08560;border-radius:8px;background:#fff;font-size:22px}input.pwd{-webkit-text-security:disc;text-security:disc}
.bt{display:block;width:100%;padding:14px;margin:12px 0;border:2px solid #8a5a1f;border-radius:10px;background:#fff6e6;font-weight:700;font-size:20px;text-align:center;text-decoration:none;color:#000;cursor:pointer}.bt.verd{background:#c8e6c9;border-color:#2e7d32}
.err,.ok{padding:10px;border-radius:8px;margin:8px 0;background:#ffcdd2;border:1px solid #c62828}.ok{background:#c8e6c9;border-color:#2e7d32}
.quad{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-top:10px}.quad form{display:contents}
.raj{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:130px;padding:10px;border:2px solid #8a5a1f;border-radius:14px;background:#fff6e6;font-weight:700;font-size:19px;text-align:center;text-decoration:none;color:#000;cursor:pointer}
.raj i{font-style:normal;font-size:40px;line-height:1.1}.raj small{font-weight:400;font-size:14px}.raj.mig{background:#ffd8a8;border-color:#e07b00}.raj.fet{background:#c8e6c9;border-color:#2e7d32}
.lin{display:grid;grid-template-columns:104px 1fr 54px;gap:4px 10px;align-items:center;background:#fff;border:2px solid #d5c7ac;border-radius:10px;padding:6px 8px;margin:7px 0;cursor:pointer;scroll-margin:70px}
.lin b{font-size:18px;line-height:1.2}.lin .q{font-size:27px;font-weight:700;text-align:right;min-height:50px;line-height:34px;padding:6px 8px;border:2px solid #a08560;border-radius:8px;background:#fff;overflow:hidden}
.lin .ic{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;background:#7ddc84;border:3px solid #2e7d32;font-style:normal}
.lin p{grid-column:1/-1;margin:0;font-weight:700;display:none}.lin .mod{grid-column:1/-1;display:none;margin:2px 0;padding:10px}
.lin.K .ic,.lin.V .ic{background:#ff8a80;border-color:#c62828}.lin.R{background:#ffe6c7;border-color:#e07b00}.lin.R .ic{background:#ffb74d;border-color:#e07b00}.lin.V{background:#ffe0e2}.lin.X{border-color:#c62828;background:#ffe0e2}.lin.K .q,.lin.V .q{background:#eee}
.lin.sel{border-color:#1e66c8;box-shadow:0 0 0 3px #1e66c8}.lin.sel .q{border-color:#1e66c8}.lin.R p,.lin.V p,.lin.X p{display:block}.lin.sel.K .mod,.lin.sel.V .mod{display:block}
.tec{position:fixed;left:0;right:0;bottom:0;background:#e8d6b8;border-top:2px solid #8a5a1f;padding:6px;z-index:30}.tec .dalt{display:flex;gap:8px;align-items:center;justify-content:space-between;max-width:620px;margin:0 auto 6px}.tec .dalt b{font-size:19px}.tec .dalt .bt{margin:0;width:auto;padding:8px 22px;font-size:18px}
.tk{display:grid;grid-template-columns:repeat(4,1fr);gap:5px;max-width:620px;margin:0 auto}.tk button{min-height:50px;border:2px solid #8a5a1f;border-radius:9px;background:#fff;font-size:25px;font-weight:700;padding:0;cursor:pointer;touch-action:manipulation}.tk button:active{background:#ffe0b2}.tk .fl{background:#cfe3ff;border-color:#1e66c8}.tk .in{background:#c8e6c9;border-color:#2e7d32}
main.amb{padding-bottom:320px}@media (max-height:600px){.tk button{min-height:40px}main.amb{padding-bottom:270px}}
@media (min-width:860px) and (orientation:landscape){main.amb{max-width:none;margin-right:390px;padding-bottom:20px}.tec{left:auto;top:60px;width:380px;border-top:0;border-left:2px solid #8a5a1f;padding:14px}.tk button{min-height:84px;font-size:32px}.tec .dalt{margin-bottom:14px}.fons.teclat{right:380px}}
.rcal{max-height:44vh;overflow:auto;border:1px solid #c9b28a;border-radius:8px;background:#fff}.rcal table{width:100%;border-collapse:collapse}.rcal td{border-bottom:1px solid #ddd;padding:7px 6px}.rcal td.n{width:1%;text-align:right;color:#555;font-size:14px}.rcal tr.ja td{background:#eaf6ea}.rcb{white-space:nowrap;width:1%;text-align:right}.rcb button{border:1px solid #8a5a1f;border-radius:7px;background:#fff6e6;min-width:40px;min-height:40px;margin-left:4px;font-weight:700}
.fac{display:flex;gap:8px;margin:8px 0;flex-wrap:wrap}.fac .camp{flex:1 1 160px;width:auto;font-size:18px;min-width:0}.raj.gr{min-height:190px;font-size:22px}.raj.gr i{font-size:64px}
.fons{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);display:none;align-items:flex-start;justify-content:center;padding:14px;z-index:40;overflow:auto}.fons.on{display:flex}.fons.teclat{z-index:25;padding-bottom:310px}.caixa{background:#fff;border-radius:12px;padding:14px;width:100%;max-width:520px}
.caixa table{width:100%;border-collapse:collapse;font-size:16px}.caixa th,.caixa td{border-bottom:1px solid #ddd;padding:6px 3px;text-align:left}.caixa .n{text-align:right;white-space:nowrap}.vm{color:#b3261e;font-weight:700}
</style></head><body>
<div class="cap"><div><b>📋 <?= h(t('Regularitzar stock')) ?></b><?php if ($S) { ?><small><?= h(($tie ? $tie . ' ' . $BOT[$tie] . ' · ' : '') . $S['nom']) ?></small><?php } ?></div>
<?php if ($rec || $fx || (($ll !== null || isset($_GET['c'])) && !$caixa)) { ?><a href="recompte_fer.php<?= $rec ? '?c=1' : ($fx ? '?ll=' : '') ?>">⬅ <?= h(t($rec || $fx ? 'Fitxes' : 'Tornar')) ?></a><?php } elseif ($S) { ?><a href="recompte_fer.php?sortir=1">🚪 <?= h(t('Sortir')) ?></a><?php } else { ?><a href="../adeu.php">🚪 <?= h(t('Sortir')) ?></a><?php } ?></div>
<main<?= $rec ? ' class="amb"' : '' ?>>
<?php if ($err !== '') echo '<div class="err" role="alert">' . h(t($err)) . '</div>'; if ($ok !== '') echo '<div class="ok" role="status">✔ ' . h($ok) . '</div>'; ?>
<?php if (!$S) { ?>
<form method="post" action="recompte_fer.php" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="entrar"><input type="hidden" name="t" value="<?= $tGet ?>">
 <label for="u"><?= h(t('Codi de treballador')) ?></label><input class="camp" id="u" name="usuari" inputmode="numeric" autocomplete="off" autofocus>
 <label for="c"><?= h(t('Clau')) ?></label><input class="camp pwd" id="c" name="codi" type="text" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" required>
 <button class="bt verd"><?= h(t('Entrar')) ?></button></form>
<?php } elseif (!$tie) { ?>
<b><?= h(t('Tria la botiga')) ?></b><div class="quad"><?php foreach ($BOT as $k => $n) echo '<a class="raj" href="recompte_fer.php?t=' . $k . '"><i>🏪</i>' . h($k . ' ' . $n) . '</a>'; ?></div>
<?php } elseif ($fx) { ?>
<form method="post" action="recompte_fer.php?ll=<?= (int)$fx['id'] ?>" autocomplete="off" id="ff"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="acc" value="fitxa"><input type="hidden" name="fit" value="<?= (int)$fx['id'] ?>">
 <input type="hidden" name="arts" id="arts" value="" data-url="recompte_fer.php" data-d='<?= h(json_encode(array_map(fn($a) => ['a' => (int)$a['art_cod'], 'd' => trim((string)$a['art_des'])], $arts), JSON_UNESCAPED_UNICODE)) ?>' data-t="<?= h(t('Pujar') . '|' . t('Baixar') . '|' . t('Treure')) ?>">
 <label for="nom"><?= h(t('Fitxa')) ?> <?= (int)$fx['num'] ?> · <?= h(t('Nom')) ?></label><input class="camp" type="text" id="nom" name="nom" maxlength="40" value="<?= h((string)$fx['nom']) ?>" placeholder="<?= h(t('Begudes, Pastisseria...')) ?>">
 <label for="cgru"><?= h(t('Afegir articles')) ?></label><div class="fac"><select class="camp" id="cgru"><option value="0"><?= h(t('Grup Article')) ?>…</option><option value="-1">✔ <?= h(t('Tots els que tenen Control Stock')) ?></option><?php foreach (f_opciones('gart') as $k => $x) echo '<option value="' . h((string)$k) . '">' . h($x) . '</option>'; ?></select>
 <input class="camp" type="search" id="cq" placeholder="<?= h(t('Nom o codi')) ?>" aria-label="<?= h(t('Nom o codi')) ?>"></div>
 <div class="rcal"><table><tbody id="fora"></tbody></table></div><button type="button" class="bt" id="ctots" disabled>＋ <?= h(t('Afegir-los tots')) ?></button>
 <label><?= h(t('Articles de la fitxa')) ?> (<span id="nart"></span>)</label><div class="rcal"><table><tbody id="dins"></tbody></table></div>
 <button class="bt verd">✔ <?= h(t('Desar')) ?></button></form>
<script src="assets/recompte.js?v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script>
<?php } elseif (!$rec && $ll !== null) { ?>
<b>📝 <?= h(t('Fer llista')) ?></b><div class="quad"><?php foreach ($fs as $f) echo '<a class="raj" href="' . ($caixa ? '../tpvweb/regul.php?fitxa=' : 'recompte_fer.php?ll=') . (int)$f['id'] . '"><i>' . (int)$f['num'] . '</i>' . h((string)$f['nom']) . '<small>' . (int)$f['n'] . ' ' . h(t('articles')) . '</small></a>'; ?>
 <a class="raj" href="<?= $caixa ? '../tpvweb/regul.php?fitxa=0' : 'recompte_fer.php?ll=0' ?>" style="border-style:dashed"><i>＋</i><?= h(t('Nova fitxa')) ?></a></div><?php if ($caixa) { /* 2.831: grups sencers, com abans */ ?><a class="bt" href="recompte_fer.php?ll=0">📚 <?= h(t('Fitxa nova amb un grup sencer')) ?></a><?php } ?>
<?php } elseif (!$rec && !isset($_GET['c']) && !$caixa) { ?>
<div class="quad"><a class="raj gr" href="recompte_fer.php?c=1"><i>📋</i><?= h(t('Regularitzar')) ?></a><?php if ($pot) { ?><a class="raj gr" href="recompte_fer.php?ll="><i>📝</i><?= h(t('Fer llista')) ?></a><?php } ?></div>
<a class="bt" href="recompte_fer.php?t=0">🏪 <?= h(t('Canviar de botiga')) ?></a>
<?php } elseif (!$rec) { ?>
<b><?= h(t('Tria la fitxa que vols comptar')) ?></b><div class="quad"><?php foreach ($fs as $f) { $n = (int)$f['n']; $o = $f['ob']; if (!$n && !$o) continue;
    echo '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="acc" value="obre"><input type="hidden" name="fit" value="' . (int)$f['id'] . '"><button class="raj' . ($o ? ' mig' : (substr((string)$f['darrer'], 0, 10) === date('Y-m-d') ? ' fet' : '')) . '"><i>' . (int)$f['num'] . '</i>' . h($f['nom'])
       . '<small>' . h($o ? t('A mitges') . ': ' . (int)$o['fets'] . ' / ' . (int)$o['n'] : $n . ' ' . t('articles') . ($f['darrer'] ? ' · ' . date('d/m H:i', strtotime((string)$f['darrer'])) : '')) . '</small></button></form>'; } ?></div>
<?php if (!array_filter($fs, fn($f) => (int)$f['n'] || $f['ob'])) echo '<div class="err">' . h(t('Aquesta botiga encara no té fitxes: primer, Fer llista.')) . '</div>'; ?>
<?php } else { ?>
<b style="font-size:22px"><?= h((string)$rec['nom']) ?></b><div><?= h(t('Posa el que veus i baixa amb ⬇. Si no n\'hi ha, posa 0.')) ?></div>
<div id="ls"><?php foreach ($ls as $l) { $e = rec_estat($l, (float)$rec['pct']);
    echo '<div class="lin ' . $e . '" data-a="' . (int)$l['art'] . '" data-e="' . $e . '" data-cops="' . (int)$l['cops'] . '"><div class="q">' . h($nq($l['can'])) . '</div><b>' . h((string)$l['des']) . '</b><i class="ic" role="img"></i><p aria-live="polite"></p><button type="button" class="bt mod">✏️ ' . h(t('MODIFICAR')) . '</button></div>'; } ?></div>
<div class="tec"><div class="dalt"><b id="comp"></b><button type="button" class="bt verd" id="bfi">✔ <?= h(t('Acabar')) ?></button></div>
 <div class="tk" id="tk"><button type="button" data-k="7">7</button><button type="button" data-k="8">8</button><button type="button" data-k="9">9</button><button type="button" class="fl" data-k="up" aria-label="<?= h(t('Pujar')) ?>">⬆</button>
 <button type="button" data-k="4">4</button><button type="button" data-k="5">5</button><button type="button" data-k="6">6</button><button type="button" class="fl" data-k="dn" aria-label="<?= h(t('Baixar')) ?>">⬇</button>
 <button type="button" data-k="1">1</button><button type="button" data-k="2">2</button><button type="button" data-k="3">3</button><button type="button" data-k="bs" aria-label="<?= h(t('Esborrar')) ?>">⌫</button>
 <button type="button" data-k="0">0</button><button type="button" data-k=",">,</button><button type="button" class="in" data-k="ent" style="grid-column:span 2">ENTER ⏎</button></div></div>
<div class="fons" id="fons"><div class="caixa" role="dialog" aria-modal="true" id="cx"></div></div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf()) ?>, REC = <?= (int)$rec['id'] ?>, rs = [].slice.call(document.querySelectorAll('.lin')), $ = function (i) { return document.getElementById(i); };
  var T = {R: <?= $J('⚠ Torna a comptar: hi ha bastant diferència.') ?>, V: <?= $J('Encara hi ha bastant diferència: s\'haurà de validar amb contrasenya.') ?>, X: <?= $J('No s\'ha desat: sense connexió. Torna a prémer Enter.') ?>, mal: <?= $J('Quantitat incorrecta.') ?>,
    falten: <?= $J('Articles sense comptar') ?>, quedaran: <?= $J('El seu stock no canviarà.') ?>, segueix: <?= $J('Continuar comptant') ?>, acaba: <?= $J('Acabar igualment') ?>, val: <?= $J('Validar') ?>, torna: <?= $J('Tornar a comptar') ?>, cap: <?= $J('Encara no has comptat cap article.') ?>,
    cal: <?= $J('Aquests articles tenen bastant diferència. Els ha de validar un encarregat amb la seva contrasenya.') ?>, clau: <?= $J('Contrasenya') ?>, art: <?= $J('Article') ?>, comp: <?= $J('Comptat') ?>, est: <?= $J('Stock') ?>, dif: <?= $J('Diferència') ?>, valid: <?= $J('Valida') ?>, seg: <?= $J('Continuar') ?>, con: <?= $J('Sense connexió amb el servidor.') ?>,
    mod: <?= $J('Per modificar aquest article, posa la teva contrasenya.') ?>, canc: <?= $J('Cancel·lar') ?>, modb: <?= $J('MODIFICAR') ?>, ic: {'': <?= $J('per comptar') ?>, K: <?= $J('comptat') ?>, R: <?= $J('tornar a comptar') ?>, V: <?= $J('per validar') ?>, X: <?= $J('no desat') ?>}};
  var IC = {'': '●', K: '✔', R: '↻', V: '⚠', X: '!'}, sel = -1, buf = '', ocupat = false;
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }, nf = function (v) { return String(Math.round(v * 1000) / 1000).replace('.', ','); };
  var q = function (r) { return r.querySelector('.q'); }, tancat = function (r) { return r.dataset.e === 'K' || r.dataset.e === 'V'; };
  function post(o) { var b = new URLSearchParams(); o.csrf = CSRF; o.r = REC; for (var k in o) b.append(k, o[k]);
    return fetch('recompte_fer.php', {method: 'POST', body: b, credentials: 'same-origin'}).then(function (x) { return x.json(); }).then(function (j) { if (j.fora) location = 'recompte_fer.php'; return j; }); }
  function pinta(r, e, tx) { r.dataset.e = e; r.className = 'lin ' + e + (rs.indexOf(r) === sel ? ' sel' : ''); r.querySelector('p').textContent = tx || T[e] || ''; var i = r.querySelector('.ic'); i.textContent = IC[e]; i.setAttribute('aria-label', T.ic[e]);
    $('comp').textContent = rs.filter(tancat).length + ' / ' + rs.length; }
  function tria(n) { if (n < 0 || n >= rs.length) return; var v = rs[sel]; sel = n; buf = ''; if (v) v.classList.remove('sel'); var r = rs[n]; r.classList.add('sel'); if (!tancat(r)) q(r).textContent = '';
    var y = r.getBoundingClientRect(), t = $('tec') || document.querySelector('.tec'), baix = t.getBoundingClientRect().top > 200 ? t.getBoundingClientRect().top : innerHeight; if (y.top < 70 || y.bottom > baix - 70) scrollBy(0, y.top - Math.max(90, (baix - 60) / 2 - 40)); }
  // desa el que s'ha teclejat a la línia; torna una promesa: true = es pot passar a una altra
  function desa() {
    var r = rs[sel], v = buf; if (!r || v === '') return Promise.resolve(true);
    if (!/^\d{1,6}(,\d{1,4})?$/.test(v)) { pinta(r, 'X', T.mal); return Promise.resolve(false); }
    ocupat = true;
    return post({acc: 'posa', a: r.dataset.a, v: v, cops: r.dataset.cops}).then(function (j) {
      ocupat = false; if (j.error) { pinta(r, 'X', j.error); return false; }
      r.dataset.cops = j.cops; buf = ''; if (j.e === 'R') { q(r).textContent = ''; if (navigator.vibrate) navigator.vibrate(200); }
      pinta(r, j.e); return j.e !== 'R';
    }, function () { ocupat = false; pinta(r, 'X'); return false; });
  }
  function mou(n) { if (ocupat) return; desa().then(function (s) { if (s) tria(n); }); }
  function tecla(k) {
    var c = $('xc');
    if ($('fons').classList.contains('on')) { if (!c) return; if (k === 'bs') c.value = c.value.slice(0, -1); else if (k === 'ent') $('xb').click(); else if (/^\d$/.test(k)) c.value += k; return; }
    if (ocupat || sel < 0) return; var r = rs[sel];
    if (k === 'up') return mou(sel - 1); if (k === 'dn' || k === 'ent') return mou(sel + 1);
    if (tancat(r)) { r.querySelector('.mod').focus(); return; }
    if (k === 'bs') buf = buf.slice(0, -1); else if (k === ',') { if (buf.indexOf(',') < 0) buf = (buf || '0') + ','; } else if (buf.length < 9) buf = (buf === '0' ? '' : buf) + k;
    q(r).textContent = buf;
  }
  $('tk').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) { b.blur(); tecla(b.dataset.k); } });
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.altKey || e.metaKey) return; var a = document.activeElement;
    if (a && (a.tagName === 'INPUT' || (a.tagName === 'BUTTON' && (e.key === 'Enter' || e.key === ' ')))) return;
    var k = {ArrowUp: 'up', ArrowDown: 'dn', Enter: 'ent', Backspace: 'bs', '.': ',', ',': ',', Decimal: ','}[e.key] || (/^\d$/.test(e.key) ? e.key : ''); if (k) { e.preventDefault(); tecla(k); }
  });
  $('ls').addEventListener('click', function (e) { var r = e.target.closest('.lin'); if (!r) return; if (e.target.closest('.mod')) return modifica(r); var n = rs.indexOf(r); if (n !== sel) mou(n); });
  rs.forEach(function (r) { pinta(r, r.dataset.e); });
  tria(Math.max(0, rs.findIndex(function (r) { return !tancat(r); })));
  function obre(h, tec) { $('cx').innerHTML = h; $('fons').className = 'fons on' + (tec ? ' teclat' : ''); $('fons').scrollTop = 0; } function tanca() { $('fons').className = 'fons'; $('cx').innerHTML = ''; }
  function va(r) { tanca(); tria(rs.indexOf(r)); }
  function demana(tx, tb, boto, torna, fes) {   // contrasenya: amb el teclat de la pantalla, o tocant la casella per a les lletres
    obre('<p><b>' + esc(tx) + '</b></p>' + tb + '<form id="xf" autocomplete="off"><label for="xc">' + esc(T.clau) + '</label><input class="camp pwd" type="text" id="xc" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"><div id="xe" role="alert"></div><button class="bt verd" id="xb">' + esc(boto) + '</button></form><button type="button" class="bt" id="xs">' + esc(torna) + '</button>', true);
    $('xf').onsubmit = function (e) { e.preventDefault(); var v = $('xc').value.trim(); if (v && !$('xb').disabled) { $('xb').disabled = true; fes(v); } };
  }
  function malament(tx) { var p = $('xe'); if (p) { p.innerHTML = '<div class="err">' + esc(tx) + '</div>'; if ($('xc')) $('xc').value = ''; ['xb', 'xv'].forEach(function (i) { if ($(i)) $(i).disabled = false; }); } else { obre('<div class="err">' + esc(tx) + '</div><button type="button" class="bt" id="xs">' + esc(T.segueix) + '</button>'); $('xs').onclick = tanca; } }
  function modifica(r) {
    demana(T.mod, '<p>' + esc(r.querySelector('b').textContent) + ': <b>' + esc(q(r).textContent) + '</b></p>', T.modb, T.canc, function (v) {
      post({acc: 'modifica', a: r.dataset.a, val: v}).then(function (j) { if (j.error) return malament(j.error); r.dataset.cops = 0; pinta(r, ''); va(r); }, function () { malament(T.con); });
    });
    $('xs').onclick = tanca;
  }
  $('bfi').onclick = function () {
    if (ocupat) return;
    desa().then(function (s) {
      if (!s) return; var m = rs.filter(function (r) { return r.dataset.e === 'R' || r.dataset.e === 'X'; })[0]; if (m) return va(m);
      var b = rs.filter(function (r) { return !r.dataset.e; });
      if (b.length === rs.length) { obre('<p><b>' + esc(T.cap) + '</b></p><button type="button" class="bt" id="xs">' + esc(T.segueix) + '</button>'); $('xs').onclick = function () { va(b[0]); }; return; }
      if (!b.length) return envia({});
      obre('<p><b>' + esc(T.falten) + ': ' + b.length + '</b><br>' + esc(T.quedaran) + '</p><button type="button" class="bt verd" id="xs">' + esc(T.segueix) + '</button><button type="button" class="bt" id="xa">' + esc(T.acaba) + '</button>');
      $('xs').onclick = function () { va(b[0]); }; $('xa').onclick = function () { tanca(); envia({}); };
    });
  };
  function envia(o) {
    var cl = o.val || ''; o.acc = 'acaba';
    post(o).then(function (j) {
      if (j.fet) { location = 'recompte_fer.php?c=1&fet=' + j.fet; return; }
      if (j.error) return malament(j.error);
      var dos = j.cal === 2, tb = '<table><tr><th>' + esc(T.art) + '</th>' + (dos ? '<th class="n">' + esc(T.est) + '</th>' : '') + '<th class="n">' + esc(T.comp) + '</th>' + (dos ? '<th class="n">' + esc(T.dif) + '</th>' : '') + '</tr>' + j.ls.map(function (l) {
        return '<tr><td>' + esc(l.d) + '</td>' + (dos ? '<td class="n">' + nf(l.calc) + '</td>' : '') + '<td class="n">' + nf(l.can) + '</td>' + (dos ? '<td class="n' + (l.dif < 0 ? ' vm' : '') + '">' + (l.dif > 0 ? '+' : '') + nf(l.dif) + '</td>' : '') + '</tr>'; }).join('') + '</table>';
      if (dos) { obre('<p><b>' + esc(T.valid) + ': ' + esc(j.qui) + '</b></p>' + tb + '<div id="xe" role="alert"></div><button type="button" class="bt verd" id="xv">✔ ' + esc(T.val) + '</button><button type="button" class="bt" id="xs">' + esc(T.torna) + '</button>'); $('xv').onclick = function () { $('xv').disabled = true; envia({val: cl, conf: 1}); }; }
      else demana('⚠ ' + T.cal, tb, T.seg, T.torna, function (v) { envia({val: v}); });
      $('xs').onclick = function () { va(rs.filter(function (r) { return r.dataset.e === 'V'; })[0]); };
    }, function () { malament(T.con); });
  }
})();
</script>
<?php } ?>
</main><?php if ($caixa) { ?><script src="../tpvweb/assets/tecflot.js?s=1&amp;v=<?= h(rawurlencode(ERP_VERSION)) ?>"></script><?php } ?></body></html>
