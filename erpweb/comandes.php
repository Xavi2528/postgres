<?php
// 1.60: COMANDES DE VENDA (comcab / comlin): les de l'Oficina i les que fan les botigues des del tpvweb (Funcions › COMANDA OFICINA).
// Pendents = encara no passades a albarà · Passades = amb l'albarà (alb_fact). Es marquen i «Passar a albarà» en fa un albarà per comanda
// (amb els preus de la comanda; inc/comanda.php comanda_a_albara), com fa l'Oficina amb les comandes de compra.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/form.php';
require __DIR__ . '/inc/comanda.php';
require_login();
comanda_taula();   // fora de cap transacció
$any = any_actual(); $g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : "$any-01-01";
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : "$any-12-31";
$est = in_array($g['est'] ?? '', ['pen', 'pas', 'tot'], true) ? $g['est'] : 'pen';
$cli = (int)($g['cli'] ?? 0); $tie = (int)($g['tie'] ?? 0); $via = preg_match('/^[1-9]$/', (string)($g['via'] ?? '')) ? (string)$g['via'] : '';
$msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $sel = array_values(array_filter((array)($_POST['sel'] ?? []), fn($x) => preg_match('/^[A-Za-z0-9]{1,12}$/', (string)$x)));
    $fecA = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_POST['fec'] ?? '')) ? (string)$_POST['fec'] : '';
    $fets = []; $errs = [];
    if (!$sel) $err = 'Marca alguna comanda.';
    foreach ($sel as $kc) {   // una transacció per comanda: si una no es pot passar, les altres sí
        try { db()->beginTransaction(); $fets[] = comanda_a_albara($any, $kc, $fecA); db()->commit(); }
        catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); error_log('erpweb comandes passar ' . $kc . ': ' . $e->getMessage()); $errs[] = $e instanceof PDOException ? motivo_bd($e) : $e->getMessage(); }
    }
    if ($fets) $msg = t('Albarans fets') . ': ' . count($fets) . ' (' . implode(', ', $fets) . ')';
    if ($errs) $err = implode(' · ', array_map('t', $errs));
}
$w = ['a.`any` = ?', 'a.alb_fec BETWEEN ? AND ?']; $p = [$any, $des, $fin];
if ($est === 'pen') $w[] = "COALESCE(a.alb_fact, '') = ''"; elseif ($est === 'pas') $w[] = "COALESCE(a.alb_fact, '') <> ''";
if ($cli) { $w[] = 'a.alb_cli = ?'; $p[] = $cli; }
if ($tie === -1) $w[] = 'a.com_tie IS NULL'; elseif ($tie) { $w[] = 'a.com_tie = ?'; $p[] = $tie; }
if ($via !== '') { $w[] = 'a.alb_via = ?'; $p[] = $via; }
$rs = [];
try {
    $rs = q('SELECT a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_via, a.alb_cli, c.cli_raz, a.alb_ref, a.alb_pts, a.alb_fact, a.com_tie,
                    (SELECT COUNT(*) FROM comlin l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave) nlin
             FROM comcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE ' . implode(' AND ', $w) . ' ORDER BY a.alb_fec, a.alb_via, a.alb_serie, a.alb_num LIMIT 1000', $p);
} catch (Throwable $e) { error_log('erpweb comandes: ' . $e->getMessage()); $err = $err ?: motivo_bd($e); }
$bots = []; try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $r) $bots[(int)$r['em_cod']] = trim((string)$r['em_nom']) ?: t('Botiga') . ' ' . (int)$r['em_cod']; } catch (Throwable $e) {}
head('Comandes de Venda');
finestra('Comandes de Venda', 'compra', [
    // 2.199 (l'usuari): Impressora i Pantalla (el llistat amb els filtres de dalt) i, obert des de la comanda, Tornar
    ['cercar', 'Mostrar', 'id:bmostra'], ['nou', 'Comanda nova', 'href:comanda.php?nou=1'], ['albara', 'Passar a albarà', 'id:bpassar'], '|',
    ['imprimir', 'Impressora', 'id:bimp'], ['pantalla', 'Pantalla', 'id:bpant'], ...(boto_tornar() ? ['|', boto_tornar()] : []), ['sortir', 'Sortir', 'href:inici.php'],
],($msg ? '<span class="okmsg">' . h($msg) . '</span>' : '') . ($err ? '<span class="err">' . h(t($err)) . '</span>' : ''));
$m = fn($x) => number_format((float)$x, 2, ',', '.');
?>
<form method="get" id="ffil" class="fila filtre" action="comandes.php" data-llistat="llistalb_imp.php"><input type="hidden" name="doc" value="comv"><?= boto_tornar() ? '<input type="hidden" name="torna" value="' . h((string)$_GET['torna']) . '">' : '' ?>
  <fieldset class="caixeta fila"><?php foreach (['pen' => 'Pendents', 'pas' => 'Passades a albarà', 'tot' => 'Totes'] as $k => $v) echo '<label class="k"><input type="radio" name="est" value="' . $k . '"' . ($est === $k ? ' checked' : '') . '> ' . h(t($v)) . '</label>'; ?></fieldset>
  <label class="c"><span><?= h(t('Des de')) ?></span><input type="date" name="des" value="<?= h($des) ?>"></label>
  <label class="c"><span><?= h(t('Fins a')) ?></span><input type="date" name="fin" value="<?= h($fin) ?>"></label>
  <label class="c"><span><?= h(t('Client')) ?></span><input name="cli" value="<?= $cli ?: '' ?>" class="n" style="width:8ch" data-cerca="clients"></label>
  <label class="c"><span><?= h(t('Botiga')) ?></span><select name="tie"><option value="0"><?= h(t('Totes')) ?></option><option value="-1"<?= $tie === -1 ? ' selected' : '' ?>><?= h(t('Oficina')) ?></option>
    <?php foreach ($bots as $c => $n) echo '<option value="' . $c . '"' . ($tie === $c ? ' selected' : '') . '>' . h($c . ' - ' . $n) . '</option>'; ?></select></label>
  <label class="c"><span><?= h(t('Viatge')) ?></span><select name="via"><option value=""></option><?php for ($i = 1; $i <= 9; $i++) echo '<option' . ($via === (string)$i ? ' selected' : '') . '>' . $i . '</option>'; ?></select></label>
</form>
<form method="post" id="fpas" action="comandes.php?<?= h(http_build_query($g)) ?>" data-msg="<?= h(t('Es farà un albarà de cada comanda marcada (amb els preus de la comanda). És correcte?')) ?>" data-msg-cap="<?= h(t('Marca alguna comanda.')) ?>">
<input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<p class="fila"><label class="c" title="<?= h(t('Buida: la data de cada comanda')) ?>"><span><?= h(t('Data dels albarans')) ?></span><input type="date" name="fec"></label> <span class="mut"><?= h(t('Buida: la data de cada comanda.')) ?></span></p>
<div class="rej" style="max-height:62vh"><table><thead><tr><th><input type="checkbox" id="tots" title="<?= h(t('Marcar tots')) ?>"></th><th><?= h(t('Comanda')) ?></th><th><?= h(t('Data')) ?></th><th class="n"><?= h(t('Viatge')) ?></th><th class="n"><?= h(t('Client')) ?></th><th><?= h(t('Raó Social')) ?></th>
  <th><?= h(t('Botiga')) ?></th><th><?= h(t('Referència')) ?></th><th class="n"><?= h(t('Lín.')) ?></th><th class="n"><?= h(t('Total')) ?></th><th><?= h(t('Albarà')) ?></th></tr></thead><tbody>
<?php $tot = 0.0;
foreach ($rs as $r) { $tot += (float)$r['alb_pts']; $pas = trim((string)$r['alb_fact']) !== '';
    echo '<tr' . ($pas ? ' class="pagat"' : '') . '><td>' . ($pas ? '' : '<input type="checkbox" name="sel[]" value="' . h((string)$r['alb_clave']) . '">') . '</td><td><a href="comanda.php?k=' . h(rawurlencode((string)$r['alb_clave'])) . '">' . h($r['alb_serie'] . '-' . $r['alb_num']) . '</a></td>'
       . '<td>' . h(date('d/m/Y', strtotime((string)$r['alb_fec']))) . '</td><td class="n">' . h((string)$r['alb_via']) . '</td><td class="n">' . h((string)$r['alb_cli']) . '</td><td>' . h((string)$r['cli_raz']) . '</td>'
       . '<td>' . h($r['com_tie'] ? ($bots[(int)$r['com_tie']] ?? t('Botiga') . ' ' . (int)$r['com_tie']) : t('Oficina')) . '</td><td>' . h((string)$r['alb_ref']) . '</td><td class="n">' . (int)$r['nlin'] . '</td><td class="n">' . $m($r['alb_pts']) . '</td>'
       . '<td>' . ($pas ? '<a href="albara.php?k=' . h(rawurlencode((string)$r['alb_fact'])) . '">' . h((string)$r['alb_fact']) . '</a>' : '') . '</td></tr>'; }
if (!$rs) echo '<tr><td colspan="11" class="mut">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr>'; ?>
</tbody><tfoot><tr><th colspan="9"><?= count($rs) ?> <?= h(t('comandes')) ?><?= count($rs) >= 1000 ? ' · ' . h(t('(només les 1.000 primeres: afina els filtres)')) : '' ?></th><th class="n"><?= $m($tot) ?></th><th></th></tr></tfoot></table></div>
</form>
<script>
(function () {
  var ff = document.getElementById('ffil'), fp = document.getElementById('fpas');
  document.getElementById('bmostra').addEventListener('click', function () { ff.submit(); });
  ff.addEventListener('change', function (ev) { if (ev.target.name === 'est' || ev.target.tagName === 'SELECT') ff.submit(); });
  document.getElementById('tots').addEventListener('change', function () { var v = this.checked; fp.querySelectorAll('input[name="sel[]"]').forEach(function (c) { c.checked = v; }); });
  document.getElementById('bpassar').addEventListener('click', function () {
    if (!fp.querySelector('input[name="sel[]"]:checked')) { window.erpPregunta(fp.dataset.msgCap, true); return; }
    window.erpPregunta(fp.dataset.msg).then(function (si) { if (si) fp.submit(); });
  });
})();
</script>
<?php finestra_fi(); foot();
