<?php
// Llistat Repartidor (albarans per vehicle o per ruta) i Llistat Comisió (albarans per representant o per repartidor, amb la base
// imposable i la comissió segons el % del representant / repartidor). Com FACWIN.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $com = ($g['m'] ?? '') === 'com'; $titol = t($com ? 'Llistat Comisió' : 'Llistat Repartidor');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
$w = ['a.`any` BETWEEN ? AND ?', 'a.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
$rng = fn($k, $c) => null;
foreach (($com ? ['cli' => 'a.alb_cli'] : ['via' => 'CAST(a.alb_via AS UNSIGNED)', 'ruta' => 'a.alb_ruta']) as $k => $c) {
    if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; }
}
if (!$com) series_filtre($g, 'a.alb_serie', $w, $p);   // (2.25) una o vàries sèries
filtre_grup_cam($g, 'c.cli_gcli', "COALESCE(NULLIF(a.alb_veh, ''), c.cli_veh)", $w, $p);   // 2.571
$err = ''; $rs = [];
try {
    if ($com) {
        $perRep = ($g['per'] ?? 'com') === 'rep'; [$camp, $taula] = $perRep ? ['alb_rep', 'reparte'] : ['alb_com', 'repres'];
        $rs = q("SELECT a.alb_fec, a.alb_serie, a.alb_num, a.alb_cli, c.cli_raz, a.alb_dto, COALESCE(a.alb_bim1, 0) + COALESCE(a.alb_bim2, 0) + COALESCE(a.alb_bim3, 0) base,
                        a.$camp grup, r.g_des grup_des, COALESCE(r.g_com, 0) pc
                 FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli JOIN `$taula` r ON r.g_cod = a.$camp
                 WHERE " . implode(' AND ', $w) . " ORDER BY a.$camp, " . (($g['ord'] ?? 'data') === 'cli' ? 'a.alb_cli, a.alb_serie, a.alb_num' : 'a.alb_fec, a.alb_serie, a.alb_num'), $p);
    } else {
        $perRuta = ($g['ord'] ?? 'veh') === 'ruta';
        $rs = q("SELECT a.alb_fec, a.alb_serie, a.alb_num, a.alb_cli, c.cli_raz, a.alb_via, a.alb_rep, a.alb_pts, " . ($perRuta ? "a.alb_ruta grup, COALESCE(ru.g_des, '') grup_des" : "a.alb_veh grup, COALESCE(v.g_des, '') grup_des") . "
                 FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli LEFT JOIN vehiculo v ON v.g_mat = a.alb_veh LEFT JOIN gruta ru ON ru.g_cod = a.alb_ruta
                 WHERE " . implode(' AND ', $w) . ' ORDER BY ' . ($perRuta ? 'a.alb_ruta, a.alb_via' : 'a.alb_veh, a.alb_cli, a.alb_via'), $p);
    }
} catch (Throwable $e) { error_log('erpweb repart: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $en = fn($x) => number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cols = $com
    ? '<colgroup><col style="width:19mm"><col style="width:20mm"><col style="width:14mm"><col><col style="width:13mm"><col style="width:26mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Albarà')) . '</th><th>' . h(t('Client')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Base Imp.')) . '</th></tr></thead>'
    : '<colgroup><col style="width:19mm"><col style="width:20mm"><col style="width:14mm"><col><col style="width:12mm"><col style="width:20mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Número')) . '</th><th>' . h(t('Codi')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Viatge')) . '</th><th class="n">' . h(t('Repartidor')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead>';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$nc = $com ? 6 : 7; $files = []; $ant = null; $sub = 0.0; $tot = 0.0; $pc = 0.0; $tcom = 0.0;
$tanca = function () use (&$files, &$sub, &$pc, &$tcom, $com, $nc, $en) {
    if ($com) { $c = round($sub * $pc / 100, 2); $tcom += $c; $files[] = '<tr class="lsub"><td colspan="' . ($nc - 1) . '">' . h(t('Total')) . ($pc ? ' · ' . h(t('Comissió')) . ' ' . (float)$pc . '% = ' . $en($c) : '') . '</td><td class="n">' . $en($sub) . '</td></tr>'; }
    else $files[] = '<tr class="lsub"><td colspan="' . ($nc - 1) . '">' . h(t('Total')) . '</td><td class="n">' . $en($sub) . '</td></tr>';
};
foreach ($rs as $r) {
    if ($r['grup'] !== $ant) {
        if ($ant !== null) { $tanca(); if (!empty($g['salt'])) $files[] = '__SALT__'; }
        $etq = $com ? $r['grup'] . ' - ' . $r['grup_des'] : (($g['ord'] ?? 'veh') === 'ruta' ? t('RUTA') . ' ' . $r['grup'] . ' ' . $r['grup_des'] : trim($r['grup_des'] . '  ' . $r['grup']));
        $files[] = '<tr class="lgrup"><td colspan="' . $nc . '">' . h($etq !== '' ? $etq : t('(sense)')) . '</td></tr>'; $ant = $r['grup']; $sub = 0.0; $pc = (float)($r['pc'] ?? 0);
    }
    $imp = $com ? (float)$r['base'] : (float)$r['alb_pts']; $sub += $imp; $tot += $imp;
    $files[] = '<tr><td>' . h(date('d/m/Y', strtotime((string)$r['alb_fec']))) . '</td><td>' . h($r['alb_serie'] . '-' . $r['alb_num']) . '</td><td>' . h((string)$r['alb_cli']) . '</td><td>' . h((string)$r['cli_raz']) . '</td>'
             . ($com ? '<td class="n">' . ((float)$r['alb_dto'] ? h((string)(float)$r['alb_dto']) : '') . '</td>' : '<td class="n">' . h((string)$r['alb_via']) . '</td><td class="n">' . h((string)($r['alb_rep'] ?? '')) . '</td>') . '<td class="n">' . $en($imp) . '</td></tr>';
}
if ($rs) { $tanca(); $files[] = '<tr class="ltot"><td colspan="' . ($nc - 1) . '">' . h(t('TOTAL')) . ($com && $tcom ? ' · ' . h(t('Comissions')) . ' ' . $en($tcom) : '') . '</td><td class="n">' . $en($tot) . '</td></tr>'; }
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, 52) as $pg) $pagines[] = $pg;
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . $nc . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol);
