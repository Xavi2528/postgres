<?php
require __DIR__ . '/inc/app.php'; require_login();
head('Resum vendes', 'index.php');
$ult = q1('SELECT MAX(tpv_fec) m FROM t21cab')['m'] ?? null;
echo '<h1>Resumen</h1>';
if (!$ult) { echo '<p class="mut">No hay ventas en este año.</p>'; foot(); exit; }
$ini14 = date('Y-m-d', strtotime($ult . ' -13 days'));
$mes = substr($ult, 0, 7) . '-01';
$d = q1('SELECT COUNT(*) n, COALESCE(SUM(tpv_tot),0) t FROM t21cab WHERE tpv_fec = ?', [$ult]);
$m = q1('SELECT COUNT(*) n, COALESCE(SUM(tpv_tot),0) t FROM t21cab WHERE tpv_fec >= ? AND tpv_fec <= ?', [$mes, $ult]);
$a = q1('SELECT COUNT(*) n, COALESCE(SUM(tpv_tot),0) t FROM t21cab');
echo '<div class="kpis">';
echo '<div class="kpi"><span>Último día con ventas: ' . fecha_es($ult) . '</span><b>' . money($d['t']) . '</b><span>' . (int)$d['n'] . ' tickets</span></div>';
echo '<div class="kpi"><span>Mes de ' . fecha_es($ult) . '</span><b>' . money($m['t']) . '</b><span>' . (int)$m['n'] . ' tickets</span></div>';
echo '<div class="kpi"><span>Año ' . year() . '</span><b>' . money($a['t']) . '</b><span>' . (int)$a['n'] . ' tickets</span></div>';
echo '<div class="kpi"><span>Ticket medio (año)</span><b>' . money($a['n'] ? $a['t'] / $a['n'] : 0) . '</b></div></div>';

echo '<h2>Últimos 14 días</h2><div class="scroll"><table><tr><th>Día</th><th class="n">Tickets</th><th class="n">Total</th></tr>';
foreach (q('SELECT tpv_fec f, COUNT(*) n, SUM(tpv_tot) t FROM t21cab WHERE tpv_fec >= ? GROUP BY tpv_fec ORDER BY tpv_fec DESC', [$ini14]) as $r)
    echo '<tr><td><a href="ventas.php?f=' . h($r['f']) . '">' . fecha_es($r['f']) . '</a></td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . money($r['t']) . '</td></tr>';
echo '</table></div>';

echo '<h2>Artículos más vendidos (30 días)</h2><div class="scroll"><table><tr><th>Artículo</th><th class="n">Cantidad</th><th class="n">Importe</th></tr>';
$ini30 = date('Y-m-d', strtotime($ult . ' -29 days'));
foreach (q('SELECT tpv_art a, MAX(tpv_des) d, SUM(tpv_can) c, SUM(tpv_imp) i FROM t21lin WHERE tpv_fec >= ? GROUP BY tpv_art ORDER BY i DESC LIMIT 10', [$ini30]) as $r)
    echo '<tr><td>' . h($r['d']) . '</td><td class="n">' . rtrim(rtrim(number_format((float)$r['c'], 3, ',', '.'), '0'), ',') . '</td><td class="n">' . money($r['i']) . '</td></tr>';
echo '</table></div>';
foot();
