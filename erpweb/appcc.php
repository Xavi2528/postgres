<?php
// APPCC (25/11/2026, l'usuari: «fes la pantalla d'APPCC», com FACWIN). Lògica a inc/appcc.php.
//   appcc.php            → tasques d'avui (botó APPCC de l'Obrador): botons de colors; es toca, Feta Sí/No, temperatura, comentari, qui l'ha feta (amb la seva Clau)
//   appcc.php?m=conf     → Oficina: quines tasques té cada botiga (o l'obrador) i cada quan
//   appcc.php?m=cat      → Oficina: catàleg de tasques (nom i instruccions)
//   appcc.php?m=llist    → Oficina: llistat de fetes / no fetes / caducades per dates (per a les inspeccions)
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/appcc.php';
require_login();
$m = in_array($_GET['m'] ?? '', ['conf', 'cat', 'llist'], true) ? (string)$_GET['m'] : '';
$err = ''; $msg = '';
try { appcc_taules(); } catch (Throwable $e) { $err = motivo_bd($e); }
$botigues = appcc_botigues();
$tie = isset($_REQUEST['tie']) && $_REQUEST['tie'] !== '' ? (int)$_REQUEST['tie'] : ($m === '' ? appcc_tie_terminal() : (int)array_key_first($botigues));   // obradors en negatiu (-codi del proveïdor)
$N = fn($v) => trim((string)$v);

// ---- Fer una tasca (JSON) ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') === 'fer') {
    csrf_check();
    try {
        $doc = (int)($_POST['doc'] ?? 0); $sn = ($_POST['sn'] ?? '') === 'N' ? 'N' : 'S';
        $v = q1("SELECT * FROM t61apc3 WHERE tienda = ? AND g_doc = ? AND g_sn = 'C'", [$tie, $doc]);
        if (!$v) throw new RuntimeException(t('Aquesta tasca ja no està per fer.'));
        $c = (int)($_POST['treb'] ?? 0); $clau = $N($_POST['clau'] ?? '');
        $tr = $c ? q1('SELECT g_cod, g_des, g_cla FROM trabajo WHERE g_cod = ?', [$c]) : null;
        if (!$tr) throw new RuntimeException(t('Tria qui ha fet la tasca.'));
        $fre = $_SESSION['apc_fre'] ?? ['n' => 0, 't' => 0];
        if ($fre['n'] >= 5 && time() - $fre['t'] < 300 && !es_maestra($clau)) throw new RuntimeException(t('Massa intents. Espera 5 minuts.'));
        if (!es_maestra($clau)) {   // la Clau del treballador (la de tot arreu); la llave maestra també
            $cla = trim((string)$tr['g_cla']);
            if ($cla === '' || $clau === '' || !hash_equals($cla, $clau)) { $_SESSION['apc_fre'] = ['n' => $fre['n'] + 1, 't' => time()]; usleep(600000); throw new RuntimeException(t('Clau incorrecta.')); }
        }
        $_SESSION['apc_fre'] = ['n' => 0, 't' => 0];
        $tem = str_replace(',', '.', $N($_POST['tem'] ?? '')); if ($tem !== '' && !is_numeric($tem)) throw new RuntimeException(t('La temperatura ha de ser un número.'));
        $conf = q1('SELECT g_tem FROM t61apc WHERE g_tie = ? AND g_cod = ? LIMIT 1', [$tie, (int)$v['g_cod']]);
        if (($conf['g_tem'] ?? '') === 'S' && $sn === 'S' && $tem === '') throw new RuntimeException(t('Posa la temperatura.'));
        ex('UPDATE t61apc3 SET g_sn = ?, g_fec = ?, g_hor = ?, g_caj = ?, g_nomj = ?, g_ntem = ?, g_com = ? WHERE tienda = ? AND g_doc = ?',
           [$sn, date('Y-m-d'), date('H:i:s'), (int)$tr['g_cod'], mb_substr(trim((string)$tr['g_des']), 0, 20), $tem === '' ? null : $tem, mb_substr($N($_POST['com'] ?? ''), 0, 40) ?: null, $tie, $doc]);
        registre('appcc', ($sn === 'S' ? 'feta' : 'no feta') . ': ' . $v['g_des'] . ($tem !== '' ? ' · ' . $tem . 'º' : '') . ' · ' . $tr['g_des']);
        json_out(['ok' => 1, 'msg' => ($sn === 'S' ? '✔ ' : '✖ ') . $v['g_des'] . ' · ' . trim((string)$tr['g_des'])]);
    } catch (Throwable $e) { error_log('erpweb appcc fer: ' . $e->getMessage()); json_out(['error' => $e instanceof RuntimeException ? $e->getMessage() : motivo_bd($e)]); }
}
// ---- Oficina: desar la configuració d'una botiga ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') === 'conf') {
    csrf_check();
    try {
        $files = []; $vistos = [];
        foreach ((array)($_POST['cod'] ?? []) as $i => $cod) {
            $cod = (int)$cod; if ($cod < 1 || !empty($_POST['esb'][$i])) continue;
            if (isset($vistos[$cod])) throw new RuntimeException(sprintf(t('La tasca %d hi és dues vegades.'), $cod));
            $vistos[$cod] = 1;
            $dies = []; foreach (APPCC_DIES as $k => $_) $dies[$k] = !empty($_POST['dia' . $k][$i]) ? 'S' : null;
            $sem = (bool)array_filter($dies);
            $t1 = max(1, (int)($_POST['t1'][$i] ?? 1)); $t2 = max(0, (int)($_POST['t2'][$i] ?? 0));
            $mt = in_array($_POST['mt'][$i] ?? '', ['M', 'T'], true) ? $_POST['mt'][$i] : null;
            $files[] = [$cod, $sem ? null : $t1, $sem ? null : $t2, !empty($_POST['tem'][$i]) ? 'S' : null, $mt, $dies];
        }
        db()->beginTransaction();
        ex('DELETE FROM t61apc WHERE g_tie = ?', [$tie]);
        foreach ($files as $n => [$cod, $t1, $t2, $tm, $mt, $dies])
            ex('INSERT INTO t61apc (g_tie, g_doc, g_cod, g_des, g_t1, g_t2, g_tem, g_mt, g_dia1, g_dia2, g_dia3, g_dia4, g_dia5, g_dia6, g_dia7) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
               array_merge([$tie, $n + 1, $cod, mb_substr(appcc_nom(['g_cod' => $cod]), 0, 27), $t1, $t2, $tm, $mt], array_values($dies)));
        db()->commit();
        registre('appcc_conf', ($botigues[$tie] ?? $tie) . ' · ' . count($files) . ' tasques');
        header('Location: appcc.php?m=conf&tie=' . $tie . '&desat=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof RuntimeException ? $e->getMessage() : motivo_bd($e); }
}
// ---- Oficina: desar el catàleg ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') === 'cat') {
    csrf_check();
    try {
        $files = []; $vistos = [];
        foreach ((array)($_POST['cod'] ?? []) as $i => $cod) {
            $cod = (int)$cod; $nom = mb_substr($N($_POST['nom'][$i] ?? ''), 0, 27);
            if ($cod < 1 || $nom === '' || !empty($_POST['esb'][$i])) continue;
            if (isset($vistos[$cod])) throw new RuntimeException(sprintf(t('El codi %d hi és dues vegades.'), $cod));
            $vistos[$cod] = 1; $files[] = [$cod, $nom, $N($_POST['tex'][$i] ?? '') ?: null, $N($_POST['ins'][$i] ?? '') ?: null];
        }
        db()->beginTransaction();
        ex('DELETE FROM t61apc1');
        foreach ($files as $f) ex('INSERT INTO t61apc1 (g_cod, g_nom, g_tex, g_ins) VALUES (?,?,?,?)', $f);
        db()->commit();
        registre('appcc_cataleg', count($files) . ' tasques');
        header('Location: appcc.php?m=cat&desat=1'); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof RuntimeException ? $e->getMessage() : motivo_bd($e); }
}
if (isset($_GET['desat'])) $msg = t('Desat.');
$cat = []; try { foreach (q('SELECT * FROM t61apc1 ORDER BY g_cod') as $x) $cat[(int)$x['g_cod']] = $x; } catch (Throwable $e) {}
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h($err) . '</span>' : '');
$selTie = function (string $m) use ($botigues, $tie): string {
    $o = '<form method="get" class="fila" style="gap:8px;align-items:center;margin:4px 0 8px"><input type="hidden" name="m" value="' . h($m) . '"><label class="c"><span>' . h(t('Botiga')) . '</span><select name="tie" onchange="this.form.submit()">';
    foreach ($botigues as $k => $v) $o .= '<option value="' . $k . '"' . ($k === $tie ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o . '</select></label></form>';
};
$barra = fn(string $actiu) => array_values(array_filter([
    $actiu !== '' ? ['txt', 'Tasques d\'avui', 'href:appcc.php?tie=' . $tie] : null, $actiu !== 'conf' ? ['txt', 'Configuració', 'href:appcc.php?m=conf&tie=' . $tie] : null,
    $actiu !== 'cat' ? ['txt', 'Catàleg de tasques', 'href:appcc.php?m=cat'] : null, $actiu !== 'llist' ? ['llistat', 'Llistat', 'href:appcc.php?m=llist&tie=' . $tie] : null,
    ['sortir', 'Sortir', 'href:inici.php']]));

// ================= CATÀLEG =================
if ($m === 'cat') {
    head('APPCC'); finestra('APPCC · Catàleg de tasques', 'llistat', array_merge([['desar', 'Desar (Ctrl+S)', 'submit:desar']], $barra('cat')), $avis); ?>
<form method="post" id="fitxa"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="cat"><input type="hidden" name="desar" value="1">
<div class="rej" style="max-height:none"><table><thead><tr><th class="n"><?= h(t('Codi')) ?></th><th><?= h(t('Nom')) ?></th><th><?= h(t('Instruccions (com s\'ha de fer)')) ?></th><th><?= h(t('Treure')) ?></th></tr></thead><tbody>
<?php $files = array_values($cat); for ($i = 0; $i < 5; $i++) $files[] = ['g_cod' => '', 'g_nom' => '', 'g_tex' => '', 'g_ins' => ''];
foreach ($files as $i => $x): ?>
 <tr><td><input name="cod[<?= $i ?>]" value="<?= h((string)$x['g_cod']) ?>" inputmode="numeric" class="n" style="width:6ch"><input type="hidden" name="tex[<?= $i ?>]" value="<?= h((string)($x['g_tex'] ?? '')) ?>"></td>
  <td><input name="nom[<?= $i ?>]" value="<?= h((string)$x['g_nom']) ?>" maxlength="27" style="width:26ch"></td>
  <td><textarea name="ins[<?= $i ?>]" rows="1" style="width:46ch" placeholder="<?= h((string)($x['g_tex'] ?? '') !== '' ? t('FACWIN') . ': ' . $x['g_tex'] : '') ?>"><?= h((string)($x['g_ins'] ?? '')) ?></textarea></td>
  <td><input type="checkbox" name="esb[<?= $i ?>]" value="1"></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="mut"><?= h(t('Les instruccions surten quan es toca la tasca. Al FACWIN eren fitxers .RTF: aquí s\'escriuen a la casella (el nom del fitxer antic surt en gris). Les 5 files buides de sota són per afegir-ne.')) ?></p>
<p><button><?= h(t('Desar (Ctrl+S)')) ?></button></p></form>
<?php finestra_fi(); foot(); exit; }

// ================= CONFIGURACIÓ PER BOTIGA =================
if ($m === 'conf') {
    $conf = []; try { $conf = q('SELECT * FROM t61apc WHERE g_tie = ? ORDER BY g_doc, id', [$tie]); } catch (Throwable $e) {}
    head('APPCC'); finestra('APPCC · Configuració', 'llistat', array_merge([['desar', 'Desar (Ctrl+S)', 'submit:desar']], $barra('conf')), $avis);
    echo $selTie('conf'); ?>
<form method="post" id="fitxa" action="appcc.php?m=conf&amp;tie=<?= $tie ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="a" value="conf"><input type="hidden" name="tie" value="<?= $tie ?>"><input type="hidden" name="desar" value="1">
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('Tasca')) ?></th><th class="n"><?= h(t('Cada (dies)')) ?></th><th class="n"><?= h(t('Avisar (dies abans)')) ?></th><th><?= h(t('Temp.')) ?></th><th><?= h(t('Matí/Tarda')) ?></th>
<?php foreach (APPCC_DIES as $d) echo '<th>' . h(t($d)) . '</th>'; ?><th><?= h(t('Treure')) ?></th></tr></thead><tbody>
<?php for ($i = 0; $i < 5; $i++) $conf[] = ['g_cod' => 0];
foreach ($conf as $i => $x): $cod = (int)($x['g_cod'] ?? 0); ?>
 <tr><td><select name="cod[<?= $i ?>]"><option value=""></option><?php foreach ($cat as $k => $c) echo '<option value="' . $k . '"' . ($k === $cod ? ' selected' : '') . '>' . $k . ' · ' . h(trim((string)$c['g_nom'])) . '</option>';
      if ($cod && !isset($cat[$cod])) echo '<option value="' . $cod . '" selected>' . $cod . ' · ' . h(trim((string)$x['g_des'])) . '</option>'; ?></select></td>
  <td><input name="t1[<?= $i ?>]" value="<?= $cod ? h((string)(int)($x['g_t1'] ?? 0) ?: '') : '' ?>" inputmode="numeric" class="n" style="width:5ch"></td>
  <td><input name="t2[<?= $i ?>]" value="<?= $cod ? h((string)(int)($x['g_t2'] ?? 0) ?: '') : '' ?>" inputmode="numeric" class="n" style="width:5ch"></td>
  <td><input type="checkbox" name="tem[<?= $i ?>]" value="1"<?= ($x['g_tem'] ?? '') === 'S' ? ' checked' : '' ?>></td>
  <td><select name="mt[<?= $i ?>]"><option value=""><?= h(t('Tot el dia')) ?></option><option value="M"<?= ($x['g_mt'] ?? '') === 'M' ? ' selected' : '' ?>><?= h(t('Matí')) ?></option><option value="T"<?= ($x['g_mt'] ?? '') === 'T' ? ' selected' : '' ?>><?= h(t('Tarda')) ?></option></select></td>
  <?php foreach (APPCC_DIES as $k => $_) echo '<td><input type="checkbox" name="dia' . $k . '[' . $i . ']" value="1"' . (($x['g_dia' . $k] ?? '') === 'S' ? ' checked' : '') . '></td>'; ?>
  <td><input type="checkbox" name="esb[<?= $i ?>]" value="1"></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="mut"><?= h(t('Cada (dies): 1 = cada dia, 7 = cada setmana... Avisar: quants dies abans de l\'últim dia surt en taronja (i a la meitat, en vermell). Si es marquen dies de la setmana, la tasca surt només aquells dies (i «cada» i «avisar» no compten). Temp.: en fer-la s\'ha d\'apuntar la temperatura (neveres). Matí/Tarda: la tarda comença a les 15:00. 🏭 = obradors (els proveïdors amb Obrador i F de fabricació): a l\'Obrador surten les tasques de l\'obrador triat en entrar.')) ?></p>
<p><button><?= h(t('Desar (Ctrl+S)')) ?></button></p></form>
<?php finestra_fi(); foot(); exit; }

// ================= LLISTAT =================
if ($m === 'llist') {
    $des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['des'] ?? '')) ? $_GET['des'] : date('Y-m-01');
    $fins = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['fins'] ?? '')) ? $_GET['fins'] : date('Y-m-d');
    $fe = in_array($_GET['fe'] ?? '', ['S', 'N', 'cad', 'C'], true) ? (string)$_GET['fe'] : '';
    $w = 'tienda = ? AND g_feci BETWEEN ? AND ?'; $p = [$tie, $des, $fins];
    if ($fe === 'S' || $fe === 'N') { $w .= ' AND g_sn = ?'; $p[] = $fe; }
    elseif ($fe === 'cad') { $w .= " AND g_sn = 'C' AND g_fecf < ?"; $p[] = date('Y-m-d'); }
    elseif ($fe === 'C') { $w .= " AND g_sn = 'C' AND g_fecf >= ?"; $p[] = date('Y-m-d'); }
    $files = []; try { $files = q("SELECT * FROM t61apc3 WHERE $w ORDER BY g_feci, g_des, g_doc", $p); } catch (Throwable $e) { $err = motivo_bd($e); }
    $cnt = ['S' => 0, 'N' => 0, 'cad' => 0, 'C' => 0];
    $estat = function (array $x) use (&$cnt): string { $k = $x['g_sn'] === 'S' ? 'S' : ($x['g_sn'] === 'N' ? 'N' : ((string)$x['g_fecf'] < date('Y-m-d') ? 'cad' : 'C')); $cnt[$k]++; return $k; };
    head('APPCC'); finestra('APPCC · Llistat', 'llistat', array_merge([['imprimir', 'Imprimir', 'id:bimpA']], $barra('llist')), $avis); ?>
<form method="get" class="fila" style="gap:8px;align-items:flex-end;flex-wrap:wrap;margin:4px 0 8px"><input type="hidden" name="m" value="llist">
 <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><?php foreach ($botigues as $k => $v) echo '<option value="' . $k . '"' . ($k === $tie ? ' selected' : '') . '>' . h($v) . '</option>'; ?></select></label>
 <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label><label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fins" value="<?= h($fins) ?>"></label>
 <label class="c"><span><?= h(t('Mostrar')) ?></span><select name="fe"><?php foreach (['' => 'Totes', 'S' => 'Fetes', 'N' => 'No fetes', 'cad' => 'Caducades (no s\'han fet a temps)', 'C' => 'Per fer'] as $k => $v) echo '<option value="' . $k . '"' . ($k === $fe ? ' selected' : '') . '>' . h(t($v)) . '</option>'; ?></select></label>
 <button><?= h(t('Veure')) ?></button></form>
<h3 class="nomesimp">APPCC · <?= h($botigues[$tie] ?? (string)$tie) ?> · <?= h(date('d/m/Y', strtotime($des))) ?> – <?= h(date('d/m/Y', strtotime($fins))) ?></h3>
<div class="rej" style="max-height:none"><table><thead><tr><th><?= h(t('Data')) ?></th><th><?= h(t('Fins')) ?></th><th><?= h(t('Tasca')) ?></th><th><?= h(t('Estat')) ?></th><th><?= h(t('Qui')) ?></th><th><?= h(t('Feta el')) ?></th><th class="n"><?= h(t('Temp.')) ?></th><th><?= h(t('Comentari')) ?></th></tr></thead><tbody>
<?php $txt = ['S' => ['✔ ' . t('Feta'), '#2e7d32'], 'N' => ['✖ ' . t('No feta'), '#c62828'], 'cad' => ['⚠ ' . t('Caducada'), '#c62828'], 'C' => ['… ' . t('Per fer'), '#e8650c']];
foreach ($files as $x): $k = $estat($x); ?>
 <tr><td><?= h(date('d/m/Y', strtotime((string)$x['g_feci']))) ?></td><td><?= $x['g_fecf'] !== $x['g_feci'] ? h(date('d/m/Y', strtotime((string)$x['g_fecf']))) : '' ?></td><td><?= h((string)$x['g_des']) ?></td>
  <td style="color:<?= $txt[$k][1] ?>;font-weight:700"><?= h($txt[$k][0]) ?></td><td><?= h((string)($x['g_nomj'] ?? '')) ?></td>
  <td><?= $x['g_fec'] ? h(date('d/m/Y', strtotime((string)$x['g_fec'])) . ' ' . substr((string)$x['g_hor'], 0, 5)) : '' ?></td><td class="n"><?= $x['g_ntem'] !== null ? h(str_replace('.', ',', rtrim(rtrim((string)$x['g_ntem'], '0'), '.'))) . 'º' : '' ?></td><td><?= h((string)($x['g_com'] ?? '')) ?></td></tr>
<?php endforeach; if (!$files) echo '<tr><td colspan="8" class="mut">' . h(t('Cap tasca en aquestes dates.')) . '</td></tr>'; ?>
</tbody></table></div>
<p><b><?= h(t('Fetes')) ?>: <?= $cnt['S'] ?> · <?= h(t('No fetes')) ?>: <?= $cnt['N'] ?> · <?= h(t('Caducades')) ?>: <?= $cnt['cad'] ?> · <?= h(t('Per fer')) ?>: <?= $cnt['C'] ?></b></p>
<style>.nomesimp{display:none}@media print{.nomesimp{display:block}.feines,.ftitol,form.fila,header,footer{display:none!important}}</style>
<script>document.getElementById('bimpA').addEventListener('click', function () { window.print(); });</script>
<?php finestra_fi(); foot(); exit; }

// ================= TASQUES D'AVUI (Obrador) =================
$est = in_array($_GET['est'] ?? '', ['1', '2', '3', '4', 'tot'], true) ? (string)$_GET['est'] : '';
$tasques = []; $trebs = []; $confT = [];
try {
    appcc_generar($tie); $tasques = appcc_per_fer($tie, $est); $trebs = appcc_treballadors();
    foreach (q('SELECT g_cod, g_tem FROM t61apc WHERE g_tie = ?', [$tie]) as $x) $confT[(int)$x['g_cod']] = $x['g_tem'] === 'S';
} catch (Throwable $e) { error_log('erpweb appcc: ' . $e->getMessage()); $err = motivo_bd($e); }
$jo = (int)($_SESSION['treb'] ?? 0);
head('APPCC');
?>
<style>
.apc{display:flex;flex-direction:column;gap:10px;padding:10px;max-width:1200px}
.apc h2{margin:2px 0;font:700 20px system-ui;color:#5d3a17}
.apc .filt{display:flex;gap:8px;flex-wrap:wrap}.apc .filt a{font:700 16px system-ui;padding:8px 14px;border-radius:8px;border:2px solid #cfc8b3;background:#fff;color:#333;text-decoration:none}
.apc .filt a.on{background:#5d3a17;color:#fff;border-color:#5d3a17}
.apc .tasq{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px}
.apc .tq{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:96px;padding:10px;font:800 18px system-ui;background:#fff;border:3px solid;border-radius:12px;cursor:pointer;text-align:center}
.apc .tq small{font:600 13px system-ui;color:#555}
.apc .avis{font:700 16px system-ui;min-height:22px}.apc .avis.ok{color:#2e7d32}.apc .avis.err{color:#b3261e}
#aD{border:0;border-radius:14px;padding:0;width:min(560px,96vw)}#aD::backdrop{background:rgba(0,0,0,.45)}
#aD .cap{background:#8a5a2b;color:#fff;padding:10px 14px;font:700 19px system-ui}#aD .cos{padding:12px 14px;display:flex;flex-direction:column;gap:10px;color:#111}
#aD .ins{white-space:pre-wrap;background:#fffbea;border:1px solid #e5dcc0;border-radius:8px;padding:8px;max-height:30vh;overflow:auto;font-size:15px}
#aD .sn{display:flex;gap:10px}#aD .sn button{flex:1;font:800 20px system-ui;padding:12px;border-radius:10px;border:2px solid #cfc8b3;background:#fff;color:#111}
#aD .sn button.on[data-v=S]{background:#c8e9cb;border-color:#2e7d32}#aD .sn button.on[data-v=N]{background:#f9d0cc;border-color:#c62828}
#aD label{display:flex;flex-direction:column;gap:4px;font-weight:700}#aD input,#aD select{font-size:18px;padding:6px;color:#111}
#aD .vis{font:700 26px ui-monospace,monospace;text-align:center;letter-spacing:.3em;min-height:38px;background:#fffbea;border:1px solid #e5dcc0;border-radius:8px;color:#111}
#aD .tec{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}#aD .tec button{font:700 22px system-ui;padding:10px 0;border:1px solid #cfc8b3;border-radius:10px;background:linear-gradient(#fff,#ece6d7);color:#111}
#aD .peu{display:flex;gap:10px;justify-content:flex-end}#aD .peu button{font:700 18px system-ui;padding:10px 18px}
</style>
<div class="apc" id="apc" data-csrf="<?= h(csrf()) ?>" data-tie="<?= $tie ?>">
 <h2>🧽 APPCC · <?= h($botigues[$tie] ?? (string)$tie) ?> · <?= h(date('d/m/Y')) ?> · <?= (int)date('H') >= 15 ? h(t('Tarda')) : h(t('Matí')) ?></h2>
 <?php if ($err) echo '<p class="avis err">' . h($err) . '</p>'; ?>
 <div class="filt"><?php foreach (['' => 'Urgents i diàries', '3' => 'Pendents', '4' => 'Informatives', 'tot' => 'Totes'] as $k => $v) echo '<a href="appcc.php?tie=' . $tie . ($k !== '' ? '&amp;est=' . $k : '') . '"' . ($k === $est ? ' class="on"' : '') . '>' . h(t($v)) . '</a>'; ?></div>
 <p class="avis" id="aAvis" role="status"></p>
 <div class="tasq" id="aTasq">
 <?php foreach ($tasques as $x) { $e = (int)$x['g_est']; [$etx, $col] = APPCC_EST[$e] ?? APPCC_EST[4];
     $falten = (int)floor((strtotime((string)$x['g_fecf']) - strtotime(date('Y-m-d'))) / 86400);
     $ins = trim((string)($cat[(int)$x['g_cod']]['g_ins'] ?? ''));
     echo '<button type="button" class="tq" style="border-color:' . $col . ';color:' . $col . '" data-doc="' . (int)$x['g_doc'] . '" data-n="' . h((string)$x['g_des']) . '" data-ins="' . h($ins) . '" data-tem="' . (!empty($confT[(int)$x['g_cod']]) ? 1 : 0) . '">'
        . h((string)$x['g_des']) . '<small>' . h(t($etx)) . ($falten > 0 && (int)$x['g_t1'] > 0 ? ' · ' . h(sprintf(t('Falten %d dies'), $falten)) : '') . ($x['g_mt'] === 'M' ? ' · ' . h(t('Matí')) : ($x['g_mt'] === 'T' ? ' · ' . h(t('Tarda')) : '')) . '</small></button>'; }
   if (!$tasques && !$err) echo '<p class="mut">' . h(t('No hi ha cap tasca per fer ara. (Les tasques de cada botiga es configuren a l\'Oficina: APPCC › Configuració.)')) . '</p>'; ?>
 </div>
</div>
<dialog id="aD" aria-label="APPCC">
 <div class="cap" id="aT"></div>
 <div class="cos">
  <div class="ins" id="aIns" hidden></div>
  <div class="sn"><button type="button" data-v="S">✔ <?= h(t('Feta')) ?></button><button type="button" data-v="N">✖ <?= h(t('No feta')) ?></button></div>
  <label id="aTemL" hidden><?= h(t('Temperatura (º)')) ?><input id="aTem" inputmode="decimal" autocomplete="off"></label>
  <label><?= h(t('Comentari')) ?><input id="aCom" maxlength="40" autocomplete="off"></label>
  <label><?= h(t('Qui l\'ha feta')) ?><select id="aTr"><option value=""></option><?php foreach ($trebs as $x) echo '<option value="' . (int)$x['g_cod'] . '"' . ((int)$x['g_cod'] === $jo ? ' selected' : '') . '>' . h(trim((string)$x['g_des'])) . '</option>'; ?></select></label>
  <div><b><?= h(t('La seva Clau')) ?></b><div class="vis" id="aV"></div></div>
  <div class="tec" id="aK"><?php foreach ([7, 8, 9, 4, 5, 6, 1, 2, 3] as $k) echo '<button type="button" data-k="' . $k . '">' . $k . '</button>'; ?><button type="button" data-k="X">⌫</button><button type="button" data-k="0">0</button><button type="button" data-k="C">C</button></div>
  <div class="peu"><button type="button" class="sec" id="aNo"><?= h(t('Cancel·lar')) ?></button><button type="button" id="aOk"><?= h(t('Desar')) ?></button></div>
 </div>
</dialog>
<script>
(function () {
  var A = document.getElementById('apc'), D = document.getElementById('aD'), av = document.getElementById('aAvis'), cur = null, sn = '', clau = '';
  function $(i) { return document.getElementById(i); }
  function avis(t, err) { av.textContent = t || ''; av.className = 'avis' + (t ? (err ? ' err' : ' ok') : ''); }
  function pinta() { $('aV').textContent = clau.replace(/./g, '●'); }
  function triaSn(v) { sn = v; D.querySelectorAll('.sn button').forEach(function (b) { b.classList.toggle('on', b.dataset.v === v); }); }
  $('aTasq').addEventListener('click', function (ev) { var b = ev.target.closest('.tq'); if (!b) return; cur = b;
    $('aT').textContent = b.dataset.n; $('aIns').textContent = b.dataset.ins; $('aIns').hidden = !b.dataset.ins;
    $('aTemL').hidden = b.dataset.tem !== '1'; $('aTem').value = ''; $('aCom').value = ''; clau = ''; pinta(); triaSn('S'); D.showModal(); });
  D.querySelectorAll('.sn button').forEach(function (b) { b.addEventListener('click', function () { triaSn(b.dataset.v); }); });
  $('aK').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (k === 'X') clau = clau.slice(0, -1); else if (k === 'C') clau = ''; else if (clau.length < 40) clau += k; pinta(); });
  $('aNo').addEventListener('click', function () { D.close(); });
  $('aOk').addEventListener('click', function () { if (!cur) return;
    var fd = new FormData(); fd.append('csrf', A.dataset.csrf); fd.append('a', 'fer'); fd.append('tie', A.dataset.tie); fd.append('doc', cur.dataset.doc); fd.append('sn', sn);
    fd.append('tem', $('aTem').value); fd.append('com', $('aCom').value); fd.append('treb', $('aTr').value); fd.append('clau', clau);
    fetch('appcc.php?tie=' + encodeURIComponent(A.dataset.tie), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { alert(d.error); clau = ''; pinta(); return; }
      D.close(); avis(d.msg); cur.remove(); }).catch(function () { alert('Error'); }); });
  document.addEventListener('keydown', function (ev) { if (!D.open || document.activeElement === $('aTem') || document.activeElement === $('aCom')) return;
    if (/^\d$/.test(ev.key)) { clau += ev.key; pinta(); } else if (ev.key === 'Backspace') { clau = clau.slice(0, -1); pinta(); } else if (ev.key === 'Enter') { ev.preventDefault(); $('aOk').click(); } });
})();
</script>
<?php foot();
