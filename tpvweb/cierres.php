<?php
require __DIR__ . '/inc/app.php'; require_login();
$yC = any_consulta(); $yQ = $yC ? '&any=' . $yC : '';   // 5.58: ?any= per veure les Z d'un altre any
if (isset($_GET['mmm'], $_GET['z'])) {                 // descargar el envío a la central de ese Z (se vuelve a generar)
    require_once __DIR__ . '/inc/envio.php';
    $c = q1('SELECT num_fec FROM t24cie WHERE num_z = ? AND num_fec IS NOT NULL', [(int)$_GET['z']]);
    if ($c) {
        $dia = substr((string)$c['num_fec'], 0, 10); [$nombre, $bytes] = envio_paquete($dia, $dia);
        header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $nombre . '"'); header('Content-Length: ' . strlen($bytes));
        echo $bytes; exit;
    }
}
head('Cierres', 'cierres.php');

if (isset($_GET['z'])) {
    $z = (int)$_GET['z'];
    $c = q1('SELECT * FROM t24cie WHERE num_z = ?', [$z]);
    any_torna(); $open = $yC === any_ara() ? z_abierto() : null; any_posa($yC);
    if (isset($_GET['cerrado'])) echo '<p style="background:#e5f4e5;padding:10px;border-radius:8px"><b>Z ' . $z . ' cerrado correctamente.</b> Ya está abierto el siguiente.</p>';
    echo '<h1>Z ' . $z . '</h1><p><a href="cierres.php?x=1' . $yQ . '">← Todos los cierres</a>' . ($open && (int)$open['num_z'] === $z ? ' · <b>Z abierto actualmente</b>' : '') . '</p>';
    $s = q1('SELECT COUNT(*) n, COALESCE(SUM(tpv_tot),0) t, MIN(tpv_fec) d1, MAX(tpv_fec) d2 FROM t21cab WHERE tpv_z = ?', [$z]);
    echo '<div class="kpis"><div class="kpi"><span>Tickets de este Z</span><b>' . (int)$s['n'] . '</b></div><div class="kpi"><span>Total calculado</span><b>' . money($s['t']) . '</b></div>';
    if ($c) echo '<div class="kpi"><span>Total grabado en el cierre</span><b>' . money($c['tic_tot']) . '</b></div>';
    echo '</div><h2>Por forma de cobro</h2><div class="scroll"><table><tr><th>Cobro</th><th class="n">Tickets</th><th class="n">Importe</th></tr>';
    foreach (q('SELECT t.g_des cobro, COUNT(*) n, SUM(h.tpv_tot) s FROM t21cab h LEFT JOIN t41tip t ON t.g_cod = h.tpv_cob WHERE h.tpv_z = ? GROUP BY t.g_des ORDER BY s DESC', [$z]) as $r)
        echo '<tr><td>' . h($r['cobro'] ?: 'Efectivo') . '</td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . money($r['s']) . '</td></tr>';
    echo '</table></div><h2>Por familia</h2><div class="scroll"><table><tr><th>Familia</th><th class="n">Importe</th></tr>';
    foreach (q('SELECT g.g_des fam, SUM(l.tpv_imp) s FROM t21lin l LEFT JOIN t32cai g ON g.g_cod = l.tpv_gcai WHERE l.tpv_z = ? GROUP BY g.g_des ORDER BY s DESC', [$z]) as $r)
        echo '<tr><td>' . h($r['fam'] ?: '(sin familia)') . '</td><td class="n">' . money($r['s']) . '</td></tr>';
    echo '</table></div>';
    if ($c && $c['num_fec']) echo '<p><a class="btn sec" href="cierres.php?z=' . $z . $yQ . '&mmm=1">⬇ Envío a la central (.MMM) del ' . fecha_es($c['num_fec']) . '</a></p>';
    if ($c && $c['num_fec']) {
        $cu = (float)$c['tic_cua'];
        echo '<div class="card"><b>Saldo de caja:</b> ' . money($c['tot_cai']) . ' · <b>Salida:</b> ' . money($c['tic_sal']) . ' · <b>Queda:</b> ' . money($c['tic_can']) . ' · '
           . ((float)$c['tic_sal'] == 0.0 ? '<b>Sin cuadre</b> (no se indicó salida; el saldo pasó al siguiente)' : ($cu == 0.0 && (float)$c['tic_can'] == 0.0 ? '<b>Sin cuadre</b> (no se contó lo que queda)' : ($cu == 0.0 ? '<b style="color:#1b7f2a">Cuadra</b>' : ($cu < 0 ? '<b style="color:#b00020">Descuadre positivo: sobran ' . money(-$cu) . '</b>' : '<b style="color:#b00020">Descuadre negativo: faltan ' . money($cu) . '</b>')))) . '</div>';
    }
    if ($c) {
        echo '<h2>Datos del cierre (tal como los grabó el programa)</h2><div class="scroll"><table>';
        foreach ($c as $k => $v) if ($v !== null && $v !== '' && (float)$v !== 0.0) echo '<tr><td>' . h($k) . '</td><td class="n">' . h($v) . '</td></tr>';
        echo '</table></div>';
    }
    foot(); exit;
}
any_torna(); $ab = z_abierto(); any_posa($yC);
if (any_ara()) { echo '<p>'; for ($y = any_ara(); $y >= 2024; $y--) echo '<a class="btn' . ($y === $yC ? '' : ' sec') . '" href="cierres.php?any=' . $y . '">' . $y . '</a> '; echo '</p>'; }
echo '<h1>Cierres de caja (Z)</h1><p>' . ($ab ? 'Z abierto: <b>' . (int)$ab['num_z'] . '</b> · ' : '') . '<a class="btn" href="cerrar.php">Cerrar caja (hacer Z)</a></p>';
echo '<div class="scroll"><table><tr><th>Z</th><th>Fecha</th><th>Hora</th><th class="n">Tickets</th><th class="n">Total tickets</th><th class="n">Caja</th></tr>';
foreach (q('SELECT num_z, num_fec, num_hor, num_tic, tic_tot, tot_cai FROM t24cie WHERE num_fec IS NOT NULL ORDER BY num_z DESC LIMIT 200') as $r)
    echo '<tr><td><a href="?z=' . (int)$r['num_z'] . $yQ . '">' . (int)$r['num_z'] . '</a></td><td>' . fecha_es($r['num_fec']) . '</td><td>' . h($r['num_hor']) . '</td><td class="n">' . (int)$r['num_tic'] . '</td><td class="n">' . money($r['tic_tot']) . '</td><td class="n">' . money($r['tot_cai']) . '</td></tr>';
echo '</table></div>';
foot();
