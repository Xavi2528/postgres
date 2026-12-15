<?php
require __DIR__ . '/inc/app.php'; require_login();
head('Ventas', 'ventas.php');

if (isset($_GET['z'], $_GET['doc'])) {
    $z = (int)$_GET['z']; $doc = (int)$_GET['doc']; $yV = any_consulta(); $yQ = $yV ? '&any=' . $yV : '';
    $c = q1('SELECT h.*, c.cli_nom, t.g_des cobro FROM t21cab h LEFT JOIN t12cli c ON c.cli_cod = h.tpv_cli LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? AND h.tpv_doc = ?', [$z, $doc]);
    if (!$c) { echo '<p class="err">Ticket no encontrado.</p>'; foot(); exit; }
    echo '<h1>Ticket Z' . $z . ' · nº ' . $doc . '</h1><p><a href="ventas.php?f=' . h($c['tpv_fec']) . '">← Volver al ' . fecha_es($c['tpv_fec']) . '</a> · <a href="ticket.php?z=' . $z . '&doc=' . $doc . $yQ . '" target="_blank">Ver para imprimir</a></p>';
    echo '<div class="card">' . fecha_es($c['tpv_fec']) . ' ' . h($c['tpv_hor']) . ' · Cajero: ' . h($c['tpv_nom']) . ($c['cli_nom'] ? ' · Cliente: ' . h($c['cli_nom']) : '') . ' · Cobro: ' . h($c['cobro'] ?: 'Efectivo') . '</div>';
    echo '<div class="scroll"><table><tr><th>Artículo</th><th class="n">Cant.</th><th class="n">Precio</th><th class="n">Importe</th></tr>';
    foreach (q('SELECT * FROM t21lin WHERE tpv_z = ? AND tpv_doc = ? ORDER BY tpv_num', [$z, $doc]) as $l)
        echo '<tr><td>' . h($l['tpv_des']) . '</td><td class="n">' . rtrim(rtrim(number_format((float)$l['tpv_can'], 3, ',', '.'), '0'), ',') . '</td><td class="n">' . money($l['tpv_pre']) . '</td><td class="n">' . money($l['tpv_imp']) . '</td></tr>';
    echo '<tr class="tot"><td colspan="3">Total</td><td class="n">' . money($c['tpv_tot']) . '</td></tr></table></div>';
    foot(); exit;
}

$f = $_GET['f'] ?? (q1('SELECT MAX(tpv_fec) m FROM t21cab')['m'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) $f = date('Y-m-d');
any_de_data($f); $yQ = any_posat() ? '&any=' . any_posat() : '';   // 5.58: les vendes d'un dia, al seu any
$prev = date('Y-m-d', strtotime($f . ' -1 day')); $next = date('Y-m-d', strtotime($f . ' +1 day'));
echo '<h1>Ventas del ' . fecha_es($f) . '</h1><form class="bar" method="get"><a class="btn sec" href="?f=' . $prev . '">←</a><input type="date" name="f" value="' . h($f) . '"><button>Ver</button><a class="btn sec" href="?f=' . $next . '">→</a></form>';

$rows = q('SELECT h.tpv_z, h.tpv_doc, h.tpv_hor, h.tpv_nom, h.tpv_tot, c.cli_nom, t.g_des cobro FROM t21cab h LEFT JOIN t12cli c ON c.cli_cod = h.tpv_cli LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_fec = ? ORDER BY h.tpv_z, h.tpv_doc', [$f]);
if (!$rows) { echo '<p class="mut">Sin ventas ese día.</p>'; foot(); exit; }
$tot = array_sum(array_column($rows, 'tpv_tot'));
echo '<div class="kpis"><div class="kpi"><span>Total del día</span><b>' . money($tot) . '</b><span>' . count($rows) . ' tickets</span></div></div>';

echo '<div class="scroll"><table><tr><th>Cobro</th><th class="n">Tickets</th><th class="n">Importe</th></tr>';
foreach (q('SELECT t.g_des cobro, COUNT(*) n, SUM(h.tpv_tot) s FROM t21cab h LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_fec = ? GROUP BY t.g_des ORDER BY s DESC', [$f]) as $r)
    echo '<tr><td>' . h($r['cobro'] ?: 'Efectivo') . '</td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . money($r['s']) . '</td></tr>';
echo '</table></div><h2>Por familia</h2><div class="scroll"><table><tr><th>Familia</th><th class="n">Importe</th></tr>';
foreach (q('SELECT g.g_des fam, SUM(l.tpv_imp) s FROM t21lin l LEFT JOIN t32cai g ON g.g_cod = l.tpv_gcai WHERE l.tpv_fec = ? GROUP BY g.g_des ORDER BY s DESC', [$f]) as $r)
    echo '<tr><td>' . h($r['fam'] ?: '(sin familia)') . '</td><td class="n">' . money($r['s']) . '</td></tr>';
echo '</table></div><h2>Tickets</h2><div class="scroll"><table><tr><th>Z</th><th>Nº</th><th>Hora</th><th>Cajero</th><th>Cliente</th><th>Cobro</th><th class="n">Total</th></tr>';
foreach ($rows as $r)
    echo '<tr><td>' . (int)$r['tpv_z'] . '</td><td><a href="?z=' . (int)$r['tpv_z'] . '&doc=' . (int)$r['tpv_doc'] . $yQ . '">' . (int)$r['tpv_doc'] . '</a></td><td>' . h($r['tpv_hor']) . '</td><td>' . h($r['tpv_nom']) . '</td><td>' . h($r['cli_nom']) . '</td><td>' . h($r['cobro'] ?: 'Efectivo') . '</td><td class="n">' . money($r['tpv_tot']) . '</td></tr>';
echo '</table></div>';
foot();
