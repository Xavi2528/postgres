<?php
// 2.627: OPERACIONS DEL GRUP (societat holding): participacions, dividends i préstecs. Cada operació fa el seu apunt (sèrie A, lin_tras = 'H/<id>');
// en modificar-la es refà amb el mateix número i en esborrar-la s'esborra. A sota, la situació amb cada empresa i les factures de gestió.
require __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/comptabilitat.php';
require_once __DIR__ . '/inc/holding.php';
require_login();
ho_entra('apunts.php');
$any = any_actual(); $msg = (string)($_SESSION['ho_msg'] ?? ''); unset($_SESSION['ho_msg']); $err = ''; $emps = $socis = [];
try {
    ho_taules();
    foreach (q('SELECT * FROM hold_emp ORDER BY baixa IS NOT NULL, nom, id') as $x) $emps[(int)$x['id']] = $x;
    foreach (q('SELECT * FROM hold_soci ORDER BY nom, id') as $x) $socis[(int)$x['id']] = $x;
} catch (Throwable $e) { error_log('erpweb holding_ops: ' . $e->getMessage()); $err = motivo_bd($e); }
$id = (int)($_GET['id'] ?? 0);
$op = $id ? q1('SELECT * FROM hold_op WHERE id = ? AND `any` = ?', [$id, $any]) : null; if (!$op) $id = 0;
$obert = function (string $f) use ($any): void { if (($m = cont_periode_obert($any, substr($f, 0, 10))) !== '') throw new RuntimeException($m); };

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check(); $util = (string)($_POST['util'] ?? '');
    try {
        if ($util === 'pla') {
            if (in_array($any, anys_tancats(), true)) throw new RuntimeException(sprintf(t('L\'exercici %d està tancat: no es pot fer.'), $any));
            db()->beginTransaction(); $n = ho_pla($any); db()->commit(); registre('holding_comptes', "exercici $any · $n comptes");
            $_SESSION['ho_msg'] = sprintf(t('Comptes creats: %d.'), $n); header('Location: holding_ops.php'); exit;
        }
        if ($util === 'client') {
            $e = $emps[(int)($_POST['emp'] ?? 0)] ?? null; if (!$e) throw new RuntimeException(t('Tria l\'empresa o el soci.'));
            if (ho_nif($e['nif']) === '') throw new RuntimeException(t('Falta el NIF de l\'empresa a la fitxa de la societat.'));
            foreach (q('SELECT cli_cod, cli_dni FROM clients') as $c) if (ho_nif($c['cli_dni']) === ho_nif($e['nif'])) throw new RuntimeException(t('Ja hi ha un client amb aquest NIF') . ': ' . $c['cli_cod']);
            db()->beginTransaction();
            $c = (int)q1('SELECT COALESCE(MAX(cli_cod), 0) + 1 m FROM clients FOR UPDATE')['m']; $cta = ho_cta_crea($any, 'cli', false, $e);
            ex("INSERT INTO clients (cli_cod, cli_raz, cli_nom, cli_dni, cli_con, cli_al, cli_tar, cli_serie, cli_cen, cli_fes, cli_alb, cli_ialb, cli_ncop, cli_nce, cli_ncop1, cli_ncopr, cli_esp) VALUES (?,?,?,?,?,?,1,'A',1,'0',1,1,'1','1','1','1',-1)",
                [$c, mb_substr($e['nom'], 0, 40), mb_substr($e['nom'], 0, 40), mb_substr((string)$e['nif'], 0, 12), $cta, date('Y-m-d')]);
            db()->commit(); registre('client_alta', "client $c · holding"); $_SESSION['ho_msg'] = sprintf(t('Client %d creat: completa\'n l\'adreça a la seva fitxa.'), $c); header('Location: holding_ops.php'); exit;
        }
        if ($util === 'esborrar') {
            if (!$op) throw new RuntimeException(t('Aquesta operació no existeix.')); $obert((string)$op['fec']);
            db()->beginTransaction(); cont_esborrar($any, 'H/' . $id); ex('DELETE FROM hold_op WHERE id = ?', [$id]); db()->commit();
            registre('holding_op_esborrar', "operació $id · {$op['tip']} · {$op['fec']} · {$op['imp']}"); $_SESSION['ho_msg'] = t('Operació esborrada, amb el seu apunt.'); header('Location: holding_ops.php'); exit;
        }
        // ---- Desar ----
        if ($id === 0 && !empty($_GET['id'])) throw new RuntimeException(t('Aquesta operació no existeix.'));
        $P = fn(string $c): string => is_string($_POST[$c] ?? null) ? trim($_POST[$c]) : '';
        $tip = $P('tip'); if (!isset(HO_OPS[$tip])) throw new RuntimeException(t('Tria l\'operació.'));
        [, $amb, $camps] = HO_OPS[$tip]; $te = fn(string $c): bool => in_array($c, $camps, true);
        $soci = $P('qui') !== '' && $P('qui')[0] === 's'; $qid = (int)substr($P('qui'), 1); $qui = $soci ? ($socis[$qid] ?? null) : ($emps[$qid] ?? null);
        if (!$qui || ($amb === 'emp' && $soci) || ($amb === 'soci' && !$soci)) throw new RuntimeException(t($amb === 'emp' ? 'Tria una empresa controlada.' : ($amb === 'soci' ? 'Tria un soci.' : 'Tria l\'empresa o el soci.')));
        $fec = ho_data($P('fec')); if (!$fec) throw new RuntimeException(t('Posa la data.')); $obert($fec); if ($op) $obert((string)$op['fec']);
        $n = function (string $c, string $et) use ($P): float { $x = ho_num($P($c), false); if ($x === false) throw new RuntimeException(t($et) . ' ' . t('no és correcte.')); return round((float)$x, 2); };
        $o = ['any' => $any, 'tip' => $tip, 'fec' => $fec, 'emp_id' => $soci ? null : $qid, 'soci_id' => $soci ? $qid : null, 'imp' => $n('imp', 'Import'), 'inte' => $te('int') ? $n('inte', 'Interessos') : 0.0, 'ret' => $te('ret') ? $n('ret', 'Retenció') : 0.0,
              'cost' => $te('cost') ? $n('cost', 'Cost de compra') : 0.0, 'curt' => $te('curt') && $P('curt') === '1' ? 1 : 0, 'exempt' => 0, 'cta' => $P('cta'), 'orig' => $te('orig') ? $P('orig') : null, 'des' => mb_substr($P('des'), 0, 30) ?: null];
        if ($o['imp'] <= 0 && !($te('int') && $o['inte'] > 0)) throw new RuntimeException(t('Posa l\'import.'));
        if ($o['ret'] > ($te('int') ? $o['inte'] : $o['imp'])) throw new RuntimeException(t($te('int') ? 'La retenció és més gran que els interessos.' : 'La retenció és més gran que l\'import.'));
        if ($te('cost') && $o['cost'] <= 0) throw new RuntimeException(t('Posa el cost de compra de les participacions venudes.'));
        if ($te('ex')) $o['exempt'] = $P('ex') === '1' || ($P('ex') === '' && ho_5i1($qui, $fec)) ? 1 : 0;
        foreach (['cta' => 'Banc o contrapartida', 'orig' => 'Reserves que es reparteixen'] as $c => $et) if ($c === 'cta' || $te('orig')) if (!q1('SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod = ?', [$any, (string)$o[$c]])) throw new RuntimeException(t($et) . ': ' . sprintf(t('La subcompta %s no existeix.'), $o[$c]));
        db()->beginTransaction();
        if ($op) ex('UPDATE hold_op SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($o))) . ' WHERE id = ?', array_merge(array_values($o), [$id]));
        else { ex('INSERT INTO hold_op (`' . implode('`,`', array_keys($o)) . '`) VALUES (' . implode(',', array_fill(0, count($o), '?')) . ')', array_values($o)); $id = (int)db()->lastInsertId(); }
        $ls = ho_linies($o, $qui); $alt = ''; foreach ($ls as $l) if ($l['cta'] !== $o['cta']) { $alt = $l['cta']; break; }
        cont_desar($any, 'H/' . $id, 'A', '11', $fec, $ls, $o['cta'], $alt);
        $ap = (string)(q1('SELECT lin_clave FROM diario WHERE `any` = ? AND lin_tras = ? LIMIT 1', [$any, 'H/' . $id])['lin_clave'] ?? '');
        db()->commit(); registre('holding_op', "operació $id · $tip · $fec · {$o['imp']} · apunt $ap");
        $_SESSION['ho_msg'] = t('Operació desada') . ' · ' . t('Apunt') . ' ' . $ap; header('Location: ' . (!empty($_POST['sortir']) ? 'inici.php' : 'holding_ops.php')); exit;
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); if ($e instanceof PDOException) error_log('erpweb holding_ops: ' . $e->getMessage()); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); $id = $op ? (int)$op['id'] : 0; }
}

$E = fn($x): string => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, ',', '.'); $D = fn($d): string => $d ? date('d/m/y', strtotime((string)$d)) : '';
$ops = $sal = $fet = $clis = $fac = []; $teCtes = false;
try {
    $ops = q('SELECT * FROM hold_op WHERE `any` = ? ORDER BY fec DESC, id DESC', [$any]);
    foreach (q("SELECT lin_tras, MIN(lin_clave) k, MIN(lin_doc) n FROM diario WHERE `any` = ? AND lin_tras LIKE 'H/%' GROUP BY lin_tras", [$any]) as $x) $fet[(string)$x['lin_tras']] = $x;
    foreach (q("SELECT lin_cta c, SUM(COALESCE(lin_deb, 0)) - SUM(COALESCE(lin_hab, 0)) s FROM diario WHERE `any` = ? AND lin_ser = 'A' AND COALESCE(lin_tip, 0) NOT IN (10, 11) GROUP BY lin_cta", [$any]) as $x) $sal[(string)$x['c']] = (float)$x['s'];
    foreach (q('SELECT cli_cod, cli_dni FROM clients') as $c) if (ho_nif($c['cli_dni']) !== '') $clis[ho_nif($c['cli_dni'])] ??= (int)$c['cli_cod'];
    foreach (q("SELECT alb_cli, SUM(COALESCE(alb_bim1, 0) + COALESCE(alb_bim2, 0) + COALESCE(alb_bim3, 0)) b FROM faccabc WHERE `any` = ? AND COALESCE(alb_serie, '') <> '" . SERIE_PRIVADA . "' GROUP BY alb_cli", [$any]) as $x) $fac[(int)$x['alb_cli']] = (float)$x['b'];
    $teCtes = (bool)q1("SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod LIKE '572%' LIMIT 1", [$any]) && (bool)q1("SELECT 1 x FROM subcta WHERE `any` = ? AND g_cod LIKE '113%' LIMIT 1", [$any]);
} catch (Throwable $e) { error_log('erpweb holding_ops: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
$post = $err !== '' && isset($_POST['tip']);
$bd = $op ? ['qui' => $op['soci_id'] ? 's' . $op['soci_id'] : 'e' . $op['emp_id'], 'ex' => (string)$op['exempt']] + array_map(fn($x) => (string)$x, $op) : [];
$v = fn(string $c, string $def = ''): string => $post ? (is_string($_POST[$c] ?? null) ? $_POST[$c] : '') : (string)($bd[$c] ?? $def);
$vn = fn(string $c): string => $post ? $v($c) : $E($bd[$c] ?? 0);
$bc = (string)(q1("SELECT g_cod FROM subcta WHERE `any` = ? AND g_cod LIKE '572%' ORDER BY g_cod LIMIT 1", [$any])['g_cod'] ?? ''); $avui = date('Y') == $any ? date('Y-m-d') : "$any-12-31";
$avis = ($msg ? '<span class="okmsg" role="status">' . h($msg) . '</span>' : '') . ($err ? '<span class="err" role="alert">' . h(t($err)) . '</span>' : '');
head('Operacions del grup');
finestra('Operacions del grup', 'cobrament', array_merge($id ? [['nou', 'Nova operació', 'href:holding_ops.php'], ['esborrar', 'Esborrar', 'id:hoesb']] : [], [['desar', 'Desar (Ctrl+S)', 'submit:desar'], ['inf', 'INF', 'id:hoinfb'], ['sortir', 'Sortir', 'href:inici.php']]), $avis);
?>
<style>.hop{color:#000;display:flex;flex-direction:column;gap:12px;max-width:1150px}.hop .inf{background:#fffbe6;border:1px solid #e0c96a;padding:8px 12px;border-radius:4px}.hop .cmp{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:end}.hop .cmp label{display:flex;flex-direction:column;gap:3px}.hop .cmp [hidden]{display:none}
.hop h3{margin:4px 0}.hop .bt,.hop .cmp button{color:#000;background:#eef3fb;border:1px solid #9fb3d6;border-radius:8px;padding:6px 12px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block}.hop .rej a{color:#000}.hop form.lin{display:inline}</style>
<div class="hop">
<div class="inf" id="hoinf" hidden><ul>
 <li><?= h(t('Tria l\'operació, amb qui es fa, la data i l\'import. En desar es fa sol l\'apunt comptable.')) ?></li>
 <li><b><?= h(t('Banc o contrapartida')) ?></b>: <?= h(t('la subcompta per on entren o surten els diners. Si no han passat pel banc, la que toqui.')) ?></li>
 <li><b><?= h(t('Retenció')) ?></b>: <?= h(t('en euros. Entre empreses, amb el 5 % i un any, el dividend normalment no en porta; als socis persones, el 19 %. Ho confirma el gestor.')) ?></li>
 <li><b><?= h(t('Exempció del 95 %')) ?></b>: <?= h(t('només per al resum d\'impostos. Automàtica = 5 % o més i un any a la data de l\'operació.')) ?></li>
 <li><?= h(t('Per modificar o esborrar una operació, obre-la a la llista. No la canviïs des d\'Entrada d\'Apunts.')) ?></li></ul></div>
<?php if (!$teCtes): ?><form method="post" action="holding_ops.php" class="inf" data-no-pregunta><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="pla"><b><?= h(sprintf(t('A l\'exercici %d encara no hi ha els comptes per començar.'), $any)) ?></b> <button class="bt"><?= h(t('Crear els comptes')) ?></button></form><?php endif; ?>
<?php if (!$emps): ?><p class="inf"><?= h(t('Primer posa les empreses controlades a la fitxa de la societat.')) ?> <a class="bt" href="holding.php"><?= h(t('Fitxa de la societat')) ?></a></p><?php endif; ?>
<form method="post" id="fitxa" class="fitxa" action="holding_ops.php<?= $id ? '?id=' . $id : '' ?>" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="sortir" value="">
 <div class="cmp">
  <label><span><?= h(t('Operació')) ?></span><select name="tip" id="htip" autofocus><option value=""></option><?php foreach (HO_OPS as $k => [$tx, $amb, $cs]) echo '<option value="' . $k . '" data-amb="' . $amb . '" data-c="' . implode(' ', $cs) . '"' . ($v('tip') === $k ? ' selected' : '') . '>' . h(t($tx)) . '</option>'; ?></select></label>
  <label><span><?= h(t('Empresa o soci')) ?></span><select name="qui" id="hqui"><option value=""></option><?php foreach ([['e', $emps], ['s', $socis]] as [$p, $l]) foreach ($l as $i => $x) echo '<option value="' . $p . $i . '"' . ($v('qui') === $p . $i ? ' selected' : '') . '>' . h($x['nom'] . ($p === 's' ? ' (' . t('Soci') . ')' : '')) . '</option>'; ?></select></label>
  <label><span><?= h(t('Data')) ?></span><input type="date" name="fec" value="<?= h($v('fec', $avui)) ?>"></label>
  <label><span><?= h(t('Import')) ?></span><input name="imp" class="n" inputmode="decimal" style="width:14ch" value="<?= h($vn('imp')) ?>"></label>
  <label data-c="int"><span><?= h(t('Interessos')) ?></span><input name="inte" class="n" inputmode="decimal" style="width:12ch" value="<?= h($vn('inte')) ?>"></label>
  <label data-c="cost"><span><?= h(t('Cost de compra')) ?></span><input name="cost" class="n" inputmode="decimal" style="width:14ch" value="<?= h($vn('cost')) ?>"></label>
  <label data-c="ret"><span><?= h(t('Retenció')) ?> €</span><input name="ret" class="n" inputmode="decimal" style="width:12ch" value="<?= h($vn('ret')) ?>"></label>
  <button type="button" data-c="ret" id="h19">19 %</button>
  <label data-c="curt"><span><?= h(t('Termini')) ?></span><select name="curt"><option value="0"><?= h(t('Més d\'un any')) ?></option><option value="1"<?= $v('curt') === '1' ? ' selected' : '' ?>><?= h(t('Un any o menys')) ?></option></select></label>
  <label data-c="ex"><span><?= h(t('Exempció del 95 %')) ?></span><select name="ex"><option value=""><?= h(t('Automàtica')) ?></option><option value="1"<?= $v('ex') === '1' ? ' selected' : '' ?>><?= h(t('Sí')) ?></option><option value="0"<?= $v('ex') === '0' ? ' selected' : '' ?>><?= h(t('No')) ?></option></select></label>
  <label data-c="orig"><span><?= h(t('Reserves que es reparteixen')) ?></span><input name="orig" maxlength="10" style="width:12ch" data-cerca="subctes" value="<?= h($v('orig', ho_cta0($any, '113')) ?: ho_cta0($any, '113')) ?>"></label>
  <label><span><?= h(t('Banc o contrapartida')) ?></span><input name="cta" maxlength="10" style="width:12ch" data-cerca="subctes" value="<?= h($v('cta', $bc)) ?>"></label>
  <label><span><?= h(t('Concepte')) ?></span><input name="des" maxlength="30" style="width:30ch" value="<?= h($v('des')) ?>"></label>
 </div>
</form>
<?php if ($id): ?><form method="post" id="fesb" action="holding_ops.php?id=<?= $id ?>" data-no-pregunta><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"></form><?php endif; ?>
<div><h3><?= h(t('Operacions')) ?> <?= $any ?></h3><div class="rej"><table><thead><tr><?php foreach (['Data', 'Operació', 'Empresa o soci'] as $x) echo '<th>' . h(t($x)) . '</th>'; foreach (['Import', 'Interessos', 'Retenció'] as $x) echo '<th class="n">' . h(t($x)) . '</th>'; ?><th><?= h(t('Apunt')) ?></th></tr></thead><tbody>
<?php foreach ($ops as $o) { $q = $o['soci_id'] ? ($socis[(int)$o['soci_id']] ?? null) : ($emps[(int)$o['emp_id']] ?? null); $a = $fet['H/' . $o['id']] ?? null;
    echo '<tr><td>' . h($D($o['fec'])) . '</td><td><a href="holding_ops.php?id=' . (int)$o['id'] . '"><b>' . h(t(HO_OPS[$o['tip']][0] ?? $o['tip'])) . '</b></a></td><td>' . h((string)($q['nom'] ?? '?')) . '</td><td class="n">' . $E($o['imp']) . '</td><td class="n">' . $E($o['inte']) . '</td><td class="n">' . $E($o['ret']) . '</td><td>'
       . ($a ? '<a href="apunts.php?s=A&amp;n=' . (int)$a['n'] . '">' . h((string)$a['k']) . '</a>' : '⚠ ' . h(t('sense apunt: obre-la i torna-la a desar'))) . '</td></tr>'; }
if (!$ops) echo '<tr><td colspan="7">' . h(t('Encara no n\'hi ha cap.')) . '</td></tr>'; ?></tbody></table></div></div>
<?php if ($emps): $s = function (array $ks, int $i, int $sg) use ($sal, $any): float { $r = 0.0; foreach ($ks as $k) $r += $sal[ho_cta_de($any, $k, false, $i)] ?? 0.0; return $sg * $r; }; ?>
<div><h3><?= h(t('Situació amb cada empresa')) ?></h3><div class="rej"><table><thead><tr><th><?= h(t('Empresa')) ?></th><?php foreach (['Participacions', 'Dividends de l\'any', 'Ens deu (préstecs)', 'Li devem (préstecs)', 'Facturat sense IVA'] as $x) echo '<th class="n">' . h(t($x)) . '</th>'; ?><th><?= h(t('Factures de gestió')) ?></th></tr></thead><tbody>
<?php foreach ($emps as $i => $e) { $c = $clis[ho_nif($e['nif'])] ?? 0;
    echo '<tr><td>' . h($e['nom']) . ($e['baixa'] ? ' (' . h(t('venuda')) . ')' : '') . '</td><td class="n">' . $E($s(['part'], $i, 1)) . '</td><td class="n">' . $E($s(['div'], $i, -1)) . '</td><td class="n">' . $E($s(['donL', 'donC'], $i, 1)) . '</td><td class="n">' . $E($s(['rebL', 'rebC'], $i, -1)) . '</td><td class="n">' . $E($fac[$c] ?? 0) . '</td><td>'
       . ($c ? '<a class="bt" href="factura.php?nou=1&amp;cli=' . $c . '">' . h(t('Fer una factura')) . '</a>' : '<form method="post" action="holding_ops.php" class="lin" data-no-pregunta><input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="util" value="client"><input type="hidden" name="emp" value="' . $i . '"><button class="bt">' . h(t('Crear el client')) . '</button></form>') . '</td></tr>'; } ?></tbody></table></div></div>
<?php endif; ?>
</div>
<script>(function () {
  var t = document.getElementById('htip'), q = document.getElementById('hqui'), f = document.getElementById('fitxa'), b = document.getElementById('hoesb');
  function pinta() {
    var o = t.selectedOptions[0], c = (o.dataset.c || '').split(' '), a = o.dataset.amb || 'tots';
    f.querySelectorAll('[data-c]').forEach(function (x) { if (x.tagName !== 'OPTION') x.hidden = c.indexOf(x.dataset.c) < 0; });
    Array.prototype.forEach.call(q.options, function (x) { var no = x.value !== '' && a !== 'tots' && x.value.charAt(0) !== a.charAt(0); x.hidden = x.disabled = no; if (no && x.selected) q.value = ''; });
  }
  t.addEventListener('change', pinta); pinta();
  function num(s) { s = s.replace(/[\s€]/g, ''); if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.'); else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, ''); return parseFloat(s) || 0; }
  document.getElementById('h19').addEventListener('click', function () { var i = (t.selectedOptions[0].dataset.c || '').split(' ').indexOf('int') >= 0; f.elements.ret.value = (Math.round(num(f.elements[i ? 'inte' : 'imp'].value) * 19) / 100).toFixed(2).replace('.', ','); });
  document.getElementById('hoinfb').onclick = function (e) { e.preventDefault(); var p = document.getElementById('hoinf'); p.hidden = !p.hidden; };
  if (b) b.addEventListener('click', function () { document.getElementById('fesb').submit(); });
})();</script>
<?php finestra_fi(); foot();
