<?php
// Impressió del Llistat Vendes/Dev. Setmana: 7 dies des de la data inicial; per cada client (capçalera "codi NOM (POBLACIÓ)")
// els articles amb Can./Dev. de cada dia ("-----" si és zero) i T.Can / T.Dev. "Salt de Pàgina": cada client comença full.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
serie_privada();
$g = $_GET; $titol = t('Llistat Vendes/Dev. Setmana');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d', strtotime('monday this week'));
$fin = date('Y-m-d', strtotime($des . ' +6 days'));
$dies = []; for ($i = 0; $i < 7; $i++) $dies[] = date('Y-m-d', strtotime($des . " +$i days"));
$w = ['l.`any` BETWEEN ? AND ?', 'l.lin_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'l.lin_serie', $w, $p);   // (2.25) una o vàries sèries
foreach (['cli' => 'l.lin_cli', 'rep' => 'c.alb_rep', 'ruta' => 'l.lin_rut'] as $k => $c) {
    if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; }
}
if ((int)($g['via_i'] ?? 0)) { $w[] = 'l.lin_via >= ?'; $p[] = (string)(int)$g['via_i']; }
if ((int)($g['via_f'] ?? 0)) { $w[] = 'l.lin_via <= ?'; $p[] = (string)(int)$g['via_f']; }
foreach (['gcli' => 'cl.cli_gcli', 'cfab' => 'l.lin_cfab', 'gart' => 'a.art_gru', 'prod' => 'l.lin_gru1'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
filtre_grup_cam($g, '', "COALESCE(NULLIF(c.alb_veh, ''), cl.cli_veh)", $w, $p);   // 2.571
$err = ''; $rs = [];
try {
    $rs = q('SELECT l.lin_cli cli, MAX(cl.cli_raz) raz, MAX(cl.cli_pob) pob, l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_fec fec, SUM(l.lin_can) q, SUM(l.lin_dev) d
             FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN clients cl ON cl.cli_cod = l.lin_cli LEFT JOIN articles a ON a.art_cod = l.lin_art
             WHERE ' . implode(' AND ', $w) . ' AND l.lin_art IS NOT NULL AND (COALESCE(l.lin_can, 0) <> 0 OR COALESCE(l.lin_dev, 0) <> 0)
             GROUP BY l.lin_cli, l.lin_art, l.lin_fec ORDER BY l.lin_cli, l.lin_art', $p);
} catch (Throwable $e) { error_log('erpweb setmana: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa();
$n0 = fn($x) => (float)$x == 0 ? '-----' : rtrim(rtrim(number_format((float)$x, 3, '.', ''), '0'), '.');
$nT = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ''), '0'), '.');
$nomDia = fn($d) => t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cols = '<colgroup><col style="width:10mm"><col>' . str_repeat('<col style="width:8.5mm">', 14) . '<col style="width:11mm"><col style="width:11mm"></colgroup><thead><tr><th></th><th></th>';
foreach ($dies as $d) $cols .= '<th colspan="2" class="dia">' . h($nomDia($d)) . '</th>';
$cols .= '<th></th><th></th></tr><tr><th>' . h(t('Art.')) . '</th><th></th>' . str_repeat('<th class="n">' . h(t('Can.')) . '</th><th class="n">' . h(t('Dev.')) . '</th>', 7) . '<th class="n">' . h(t('T.Can')) . '</th><th class="n">' . h(t('T.Dev')) . '</th></tr></thead>';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 30)) . '</span></div>'
    . '<div class="lemp"><b>' . h(t('DATA') . ' ' . date('d/m/Y', strtotime($des)) . ' ' . $nomDia($des) . ' ' . t('a') . ' ' . date('d/m/Y', strtotime($fin)) . ' ' . $nomDia($fin)) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
// Agrupa: client → article → dia
$clis = [];
foreach ($rs as $r) {
    $c = (int)$r['cli'];
    $clis[$c] ??= ['nom' => trim((string)$r['raz']) . (trim((string)$r['pob']) !== '' ? ' (' . trim((string)$r['pob']) . ')' : ''), 'arts' => []];
    $clis[$c]['arts'][(int)$r['art']] ??= ['des' => (string)$r['des'], 'q' => [], 'd' => []];
    $clis[$c]['arts'][(int)$r['art']]['q'][$r['fec']] = (float)$r['q'];
    $clis[$c]['arts'][(int)$r['art']]['d'][$r['fec']] = (float)$r['d'];
}
$blocs = [];
foreach ($clis as $c => $x) {
    $b = ['<tr class="lclient"><td colspan="18">' . $c . ' ' . h($x['nom']) . '</td></tr>'];
    foreach ($x['arts'] as $a => $y) {
        $f = '<tr><td>' . $a . '</td><td>' . h(mb_substr($y['des'], 0, 24)) . '</td>';
        foreach ($dies as $d) $f .= '<td class="n">' . $n0($y['q'][$d] ?? 0) . '</td><td class="n">' . $n0($y['d'][$d] ?? 0) . '</td>';
        $b[] = $f . '<td class="n"><b>' . $nT(array_sum($y['q'])) . '</b></td><td class="n"><b>' . $nT(array_sum($y['d'])) . '</b></td></tr>';
    }
    $blocs[] = $b;
}
$pagines = [];
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$blocs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="18">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
elseif (!empty($g['salt'])) foreach ($blocs as $b) { $ini = count($pagines); foreach (llistat_pagines(fn($n) => $cap($ini + $n), $b, 50) as $pg) $pagines[] = $pg; }
else $pagines = llistat_pagines($cap, array_merge(...$blocs), 50);
llistat_sortida($pagines, $titol, '.ll td,.ll th{font-size:2.5mm;padding:.3mm .6mm}.ll th.dia{text-align:center;font-size:3mm;border-bottom:0}'
    . '.ll tr.lclient td{text-align:center;font-weight:bold;font-size:3.4mm;padding-top:2mm;border-bottom:.3mm solid #000}.ll thead tr:last-child th{border-bottom:.3mm solid #000}');
