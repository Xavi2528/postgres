<?php
require __DIR__ . '/inc/app.php'; require_login();
head('Presencia', 'presencia.php');
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
$caj = (int)($_GET['c'] ?? 0);
function horas(?string $a, ?string $b): ?float {
    if (!$a || !$b) return null;
    $d = strtotime("1970-01-01 $b") - strtotime("1970-01-01 $a"); if ($d < 0) $d += 86400;   // turno que pasa de medianoche
    return $d / 3600;
}
function hhmm(float $h): string { $m = (int)round($h * 60); return intdiv($m, 60) . ':' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); }

echo '<h1>Control de presencia</h1>';
$act = q('SELECT g_des, g_fec, g_hore FROM t13tra WHERE g_act = 1 AND g_caj = 1 AND g_baja IS NULL ORDER BY g_des');
echo '<h2>Ahora en activo</h2>' . ($act ? '<ul>' : '<p>Nadie ha fichado.</p>');
foreach ($act as $a) echo '<li><b>' . h($a['g_des']) . '</b> desde las ' . h(substr((string)$a['g_hore'], 0, 5)) . ' (' . h(fecha_es($a['g_fec'])) . ')</li>';
if ($act) echo '</ul>';

echo '<form class="bar" method="get"><label>Mes <input type="month" name="mes" value="' . h($mes) . '"></label> <label>Dependienta <select name="c"><option value="0">Todas</option>';
foreach (q('SELECT g_cod, g_des FROM t13tra WHERE g_caj = 1 ORDER BY g_des') as $t) echo '<option value="' . (int)$t['g_cod'] . '"' . ($caj === (int)$t['g_cod'] ? ' selected' : '') . '>' . h($t['g_des']) . '</option>';
echo '</select></label> <button>Ver</button></form>';

any_de_data($mes . '-01');
$p = [$mes . '-01', $mes . '-31']; $w = 'g_fec BETWEEN ? AND ?'; if ($caj) { $w .= ' AND g_cod = ?'; $p[] = $caj; }
$rows = q("SELECT g_cod, g_des, g_fec, g_hore, g_hors FROM t60pres WHERE $w ORDER BY g_des, g_fec, g_hore", $p);
$tot = [];
foreach ($rows as $r) { $h = horas($r['g_hore'], $r['g_hors']); if ($h !== null) $tot[$r['g_des']] = ($tot[$r['g_des']] ?? 0) + $h; }
if ($tot) {
    echo '<h2>Horas del mes</h2><div class="scroll"><table><tr><th>Dependienta</th><th class="n">Horas</th></tr>';
    foreach ($tot as $n => $h) echo '<tr><td>' . h($n) . '</td><td class="n">' . hhmm($h) . '</td></tr>';
    echo '</table></div>';
}
echo '<h2>Fichajes</h2><div class="scroll"><table><tr><th>Dependienta</th><th>Fecha</th><th>Entrada</th><th>Salida</th><th class="n">Horas</th></tr>';
foreach ($rows as $r) { $h = horas($r['g_hore'], $r['g_hors']);
    echo '<tr><td>' . h($r['g_des']) . '</td><td>' . h(fecha_es($r['g_fec'])) . '</td><td>' . h(substr((string)$r['g_hore'], 0, 5)) . '</td><td>' . h(substr((string)$r['g_hors'], 0, 5)) . '</td><td class="n">' . ($h === null ? '—' : hhmm($h)) . '</td></tr>'; }
if (!$rows) echo '<tr><td colspan="5">Sin fichajes en este mes.</td></tr>';
echo '</table></div>';
foot();
