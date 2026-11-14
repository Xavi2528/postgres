<?php
// Caixa parcial: cuadro del Z abierto sin cerrarlo (consulta; el cierre se hace en "Tancar caixa").
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(17)) { header('Location: funciones.php?no=17'); exit; }
$zr = q1('SELECT num_z, num_fec, num_hor, tic_zant FROM t23sal LIMIT 1');
head('Caixa parcial', 'funciones.php');
if (!$zr) { echo '<h1>Caixa parcial</h1><p>No hay un Z abierto.</p>'; foot(); exit; }
$z = (int)$zr['num_z']; $r = resumen_z($z); $fondo = (float)$zr['tic_zant'];
$esperado = round($fondo + $r['efe'] + $r['ent'] - $r['sal'], 2);
$m = fn($v) => number_format((float)$v, 2, ',', '.') . ' €';
$formas = q("SELECT COALESCE(t.g_des, 'EFECTIVO') f, COUNT(*) n, SUM(h.tpv_tot) t FROM t21cab h LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? GROUP BY COALESCE(t.g_des, 'EFECTIVO') ORDER BY 3 DESC", [$z]);
$cajs = q('SELECT tpv_nom n, COUNT(*) k, SUM(tpv_tot) t FROM t21cab WHERE tpv_z = ? GROUP BY tpv_nom ORDER BY 3 DESC', [$z]);
$movs = q('SELECT g_hor h, g_des d, g_nom n, g_imp i, g_tip t, g_nomj j FROM t42mov WHERE g_numz = ? AND g_tip IN (0,1) ORDER BY g_hor', [$z]);
$gr = q('SELECT COALESCE(g.g_des, \'(sin grupo)\') g, SUM(l.tpv_imp) t FROM t21lin l LEFT JOIN t31ven g ON g.g_cod = l.tpv_gru WHERE l.tpv_z = ? GROUP BY g.g_des ORDER BY 2 DESC', [$z]);
?>
<h1>Caixa parcial · Z <?= $z ?></h1>
<p class="mut">Abierto el <?= h(fecha_es($zr['num_fec'])) ?> a las <?= h(substr((string)$zr['num_hor'], 0, 5)) ?> · consulta a las <?= date('H:i') ?> (el Z sigue abierto)</p>
<div class="card" style="max-width:520px"><table style="width:100%">
<tr><td>Tickets</td><td style="text-align:right"><?= $r['n'] ?></td></tr>
<tr><td>Ventas totales</td><td style="text-align:right"><b><?= $m($r['tot']) ?></b></td></tr>
<tr><td>Cobrado en efectivo</td><td style="text-align:right"><?= $m($r['efe']) ?></td></tr>
<tr><td>Fiado (crédito)</td><td style="text-align:right"><?= $m($r['cre']) ?></td></tr>
<tr><td>Fondo con el que empezó</td><td style="text-align:right"><?= $m($fondo) ?></td></tr>
<tr><td>Entradas de efectivo</td><td style="text-align:right;color:#1b7f2a">+ <?= $m($r['ent']) ?></td></tr>
<tr><td>Salidas de efectivo</td><td style="text-align:right;color:#b00020">− <?= $m($r['sal']) ?></td></tr>
<tr style="font-size:18px"><td><b>Efectivo que debería haber ahora</b></td><td style="text-align:right"><b><?= $m($esperado) ?></b></td></tr></table></div>
<h2>Por forma de cobro</h2><div class="scroll"><table><tr><th>Forma</th><th class="n">Tickets</th><th class="n">Importe</th></tr>
<?php foreach ($formas as $f) echo '<tr><td>' . h($f['f']) . '</td><td class="n">' . (int)$f['n'] . '</td><td class="n">' . $m($f['t']) . '</td></tr>'; ?></table></div>
<h2>Por dependienta</h2><div class="scroll"><table><tr><th>Dependienta</th><th class="n">Tickets</th><th class="n">Importe</th></tr>
<?php foreach ($cajs as $f) echo '<tr><td>' . h($f['n']) . '</td><td class="n">' . (int)$f['k'] . '</td><td class="n">' . $m($f['t']) . '</td></tr>'; ?></table></div>
<h2>Por grupo de venta</h2><div class="scroll"><table><tr><th>Grupo</th><th class="n">Importe</th></tr>
<?php foreach ($gr as $f) echo '<tr><td>' . h($f['g']) . '</td><td class="n">' . $m($f['t']) . '</td></tr>'; ?></table></div>
<?php if ($movs): ?><h2>Movimientos</h2><div class="scroll"><table><tr><th>Hora</th><th>Tipo</th><th>Descripción</th><th>Dependienta</th><th class="n">Importe</th></tr>
<?php foreach ($movs as $f) echo '<tr><td>' . h($f['h']) . '</td><td>' . h($f['d']) . '</td><td>' . h($f['n']) . '</td><td>' . h($f['j']) . '</td><td class="n" style="color:' . ($f['t'] == 1 ? '#b00020' : '#1b7f2a') . '">' . ($f['t'] == 1 ? '−' : '+') . $m($f['i']) . '</td></tr>'; ?></table></div><?php endif; ?>
<p><button onclick="window.print()">Imprimir</button> <a class="btn sec" href="funciones.php">◂ Funciones</a> <a class="btn" href="cerrar.php">Cerrar la caja (Z)</a></p>
<?php foot();
