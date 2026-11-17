<?php
// Factures Emeses (com FACWIN): la factura amb les línies dels seus albarans, els totals per IVA i, si ja és a
// comptabilitat, l'avís "No Modificable". Número + Enter obre la factura; F2 la cerca; imprimir amb el format del client.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/factura.php';
require_login();
$any = any_actual();
$k = preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? ''));
if ($k === '' && isset($_GET['n'])) { $sn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['s'] ?? 'A'))) ?: 'A'; $r = q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num = ?', [$any, $sn, (int)$_GET['n']]); $k = $r ? (string)$r['k'] : ''; if (!$r) $err0 = t('Aquesta factura no existeix.'); }
$msg = ''; $err = $err0 ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['util'] ?? '') === 'esborrar') {
    csrf_check();
    try { db()->beginTransaction(); fac_esborrar($any, $k); db()->commit(); header('Location: factura.php?esborrada=' . rawurlencode($k)); exit; }
    catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); $err = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
}
if (isset($_GET['esborrada'])) $msg = t('Factura esborrada') . ': ' . preg_replace('/[^A-Za-z0-9]/', '', (string)$_GET['esborrada']) . ' (' . t('els seus albarans tornen a estar pendents') . ')';
if ($k === '') { $u = q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? ORDER BY alb_fec DESC, alb_num DESC LIMIT 1', [$any]); $k = (string)($u['k'] ?? ''); }
$cab = $k !== '' ? q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]) : null;
$lin = $cab ? fac_linies($any, $k) : [];
$cli = $cab ? q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) : null;
$apunt = $cab ? q1("SELECT lin_clave FROM diario WHERE `any` = ? AND lin_tras LIKE ? LIMIT 1", [$any, '%/' . $k]) : null;
$bloc = $cab && fac_comptabilitzada($cab);
$albs = $cab ? q('SELECT alb_clave, alb_serie, alb_num, alb_fec, alb_pts FROM albcab WHERE `any` = ? AND alb_fact = ? ORDER BY alb_fec, alb_num', [$any, $k]) : [];
$ant = $cab ? q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num < ? ORDER BY alb_num DESC LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
$seg = $cab ? q1('SELECT alb_clave k FROM faccabc WHERE `any` = ? AND alb_serie = ? AND alb_num > ? ORDER BY alb_num LIMIT 1', [$any, $cab['alb_serie'], $cab['alb_num']]) : null;
head('Factures Emeses');
$avis = ($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h($err) . '</span>' : '');
finestra('Factures Emeses', 'factura', [
    ['albara', 'Generar Factures', 'href:generar_fac.php?m=pend'], ['llistat', 'Llistat Factures', 'href:llistalb.php?doc=fac'], '|',
    ['imprimir', 'Imprimir', $cab ? 'pdf:factura_imp.php?k=' . rawurlencode($k) : null], ['esborrar', 'Esborrar la factura', $cab && !$bloc ? 'id:besb' : null],
    ['cercar', 'Cercar factura (F2)', 'id:bcerca'], ['sortir', 'Sortir', 'href:inici.php'],
], $avis);
finestra_cerca('Cercar factura', 'api.php?f=factures', 'factura.php?k=', 'Número, codi o nom del client, data (dd/mm)...');
$m = fn($x) => number_format((float)$x, 2, '.', ',');
$q3 = fn($x) => number_format((float)$x, 3, '.', ',');
?>
<?php if ($cab && !$bloc): ?><form method="post" id="fesb" action="factura.php?k=<?= h(rawurlencode($k)) ?>"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="util" value="esborrar"></form><?php endif; ?>
<div class="fitxa factura" data-msg-esb="<?= h(t('Esborrar la factura') . ' ' . ($cab ? $cab['alb_serie'] . '-' . $cab['alb_num'] : '') . '? ' . t('Els seus albarans tornaran a estar pendents.')) ?>">
<div class="albcap">
 <div class="col">
  <div class="fila">
    <label class="c"><span><?= h(t('Sèrie')) ?></span><input id="serie" value="<?= h((string)($cab['alb_serie'] ?? 'A')) ?>" style="width:4ch"></label>
    <label class="c"><span><?= h(t('Factura')) ?></span><input id="codi" value="<?= h((string)($cab['alb_num'] ?? '')) ?>" class="n" style="width:8ch" autofocus title="<?= h(t('Escriu un número i prem Enter')) ?>"></label>
    <label class="c"><span><?= h(t('Data')) ?></span><input type="date" value="<?= h((string)($cab['alb_fec'] ?? '')) ?>" readonly tabindex="-1"></label>
    <?= $ant ? '<a class="fl" href="factura.php?k=' . rawurlencode($ant['k']) . '">' . icona_f('ant', 22) . '</a>' : '<span class="fl off">' . icona_f('ant', 22) . '</span>' ?>
    <?= $seg ? '<a class="fl" href="factura.php?k=' . rawurlencode($seg['k']) . '">' . icona_f('seg', 22) . '</a>' : '<span class="fl off">' . icona_f('seg', 22) . '</span>' ?>
  </div>
  <div class="fila"><label class="c"><span><?= h(t('Client')) ?></span><input value="<?= h((string)($cab['alb_cli'] ?? '')) ?>" class="n groc" style="width:8ch" readonly tabindex="-1"></label>
    <span class="mut"><?= $cab ? h($cab['alb_ref'] ?? '') : '' ?></span></div>
  <?php if ($cab): ?><div class="facestat"><b><?= $apunt ? h(t('Comptabilitat Apunt') . ' ' . $apunt['lin_clave']) : ($bloc ? h(t('Comptabilitzada')) : h(t('Pendent de comptabilitzar'))) ?></b><?= $bloc ? '<b>' . h(t('No Modificable')) . '</b>' : '' ?></div><?php endif; ?>
 </div>
 <div class="clidades"><?php $c = $cli ?? [];
   echo '<span class="cd">' . h($c['cli_raz'] ?? '') . '</span><span class="cd">' . h($c['cli_nom'] ?? '') . '</span><span class="cd">' . h(trim(($c['cli_dom'] ?? '') . ' ' . ($c['cli_pob'] ?? ''))) . '</span>'
      . '<span class="cd2"><span class="cd">' . h($c['cli_dni'] ?? '') . '</span><span class="cd">' . h($c['cli_te1'] ?? '') . '</span></span>'; ?></div>
</div>
<div class="rej linies"><table><thead><tr><th><?= h(t('Codi')) ?></th><th><?= h(t('Descripció')) ?></th><th class="n"><?= h(t('Quantitat')) ?></th><th class="n"><?= h(t('Devol.')) ?></th><th class="n"><?= h(t('Preu')) ?></th><th class="n"><?= h(t('Iva')) ?></th><th class="n"><?= h(t('Dte')) ?></th><th class="n"><?= h(t('Import')) ?></th><th><?= h(t('Lote')) ?></th></tr></thead><tbody>
<?php foreach ($lin as $l) echo '<tr><td class="n">' . h((string)$l['lin_art']) . '</td><td>' . h((string)$l['lin_des']) . '</td><td class="n">' . $q3($l['lin_can']) . '</td><td class="n vermell">' . $q3($l['lin_dev']) . '</td><td class="n">' . $m($l['lin_pre']) . '</td><td class="n">' . h((string)(float)$l['lin_iva']) . '</td><td class="n">' . $m($l['lin_dto']) . '</td><td class="n imp">' . $m($l['lin_imp']) . '</td><td>' . h((string)($l['lin_lot'] ?? '')) . '</td></tr>';
if (!$lin) echo '<tr><td colspan="9" class="mut">' . h($cab ? t('Aquesta factura no té línies.') : t('No hi ha factures aquest exercici.')) . '</td></tr>'; ?>
</tbody></table></div>
<?php if ($cab):
  $col = ['brut' => [], 'base' => [], 'iva' => [], 'req' => []];
  for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bru$j"] ?? 0) != 0 || (float)($cab["alb_bim$j"] ?? 0) != 0) { $col['brut'][] = $m($cab["alb_bru$j"]); $col['base'][] = $m($cab["alb_bim$j"]); $col['iva'][] = '<small>' . (float)$cab["alb_tiva$j"] . '</small> ' . $m($cab["alb_iva$j"]); $col['req'][] = '<small>' . (float)$cab["alb_treq$j"] . '</small> ' . $m($cab["alb_req$j"]); }
  $caixa = fn($t, $v) => '<div class="tcaixa"><b>' . h(t($t)) . '</b><div>' . ($v ? implode('<br>', $v) : '0.00') . '</div></div>';
  echo '<div class="totals albtot">' . $caixa('Total Brut', $col['brut']) . $caixa('Base Imp.', $col['base']) . '<div class="tcaixa"><b>' . h(t('Descompte')) . '</b><div>' . h(t('Dte')) . ' ' . h((string)(float)$cab['alb_dto']) . '<br>' . $m($cab['alb_des']) . '</div></div>'
     . $caixa('I.V.A.', $col['iva']) . $caixa('R. Equiv.', $col['req']) . '<div class="tcaixa gran"><b>' . h(t('Total')) . '</b><div>' . $m($cab['alb_pts']) . '</div></div></div>';
  if ($albs) echo '<p class="mut">' . h(t('Albarans')) . ': ' . implode(', ', array_map(fn($a) => '<a href="albara.php?k=' . h(rawurlencode($a['alb_clave'])) . '">' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</a>', $albs)) . '</p>';
endif; ?>
</div>
<script>
(function () {
  var c = document.getElementById('codi'), s = document.getElementById('serie');
  c.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); ev.stopPropagation(); var v = c.value.trim(); if (/^\d+$/.test(v)) location = 'factura.php?s=' + encodeURIComponent(s.value.trim() || 'A') + '&n=' + v; });
  var b = document.getElementById('besb'), d = document.querySelector('.fitxa.factura');
  if (b) b.addEventListener('click', function () { window.erpPregunta(d.dataset.msgEsb).then(function (si) { if (si) document.getElementById('fesb').submit(); }); });
})();
</script>
<?php finestra_fi(); foot();
