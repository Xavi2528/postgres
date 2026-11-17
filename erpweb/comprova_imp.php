<?php
// Comprovació Albarans: cada client (del rang) amb els seus albarans del període. Sense albarà: "----------".
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
$det = ($g['tip'] ?? 'tot') === 'det';
$wc = ['1 = 1']; $pc = [];
if ((int)($g['cli_i'] ?? 0)) { $wc[] = 'cli_cod >= ?'; $pc[] = (int)$g['cli_i']; } if ((int)($g['cli_f'] ?? 0)) { $wc[] = 'cli_cod <= ?'; $pc[] = (int)$g['cli_f']; }
if (!empty($g['baixa'])) { $wc[] = '(cli_baj IS NULL OR cli_baj > ?)'; $pc[] = $des; }
$wa = ['`any` BETWEEN ? AND ?', 'alb_fec BETWEEN ? AND ?']; $pa = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
if (empty($g['totes']) && ($s = preg_replace('/[^A-Za-z0-9]/', '', (string)($g['serie'] ?? ''))) !== '') { $wa[] = 'alb_serie = ?'; $pa[] = $s; }
$err = ''; $clis = []; $albs = [];
try {
    $clis = q('SELECT cli_cod, cli_raz FROM clients WHERE ' . implode(' AND ', $wc) . ' ORDER BY cli_cod', $pc);
    foreach (q('SELECT alb_cli, alb_fec, alb_serie, alb_num, alb_via, alb_dto, alb_pts FROM albcab WHERE ' . implode(' AND ', $wa) . ' ORDER BY alb_cli, alb_fec, alb_via', $pa) as $a) $albs[(int)$a['alb_cli']][] = $a;
} catch (Throwable $e) { error_log('erpweb comprova: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $en = fn($x) => number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cap = fn(int $n) => '<div class="lcap"><h1>' . h(t('Comprovació Albarans')) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
    . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
    . '<table class="ll"><colgroup><col style="width:16mm"><col><col style="width:20mm"><col style="width:22mm"><col style="width:13mm"><col style="width:13mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Raó Social')) . '</th><th>' . h(t('Data')) . '</th><th>' . h(t('Albarà')) . '</th><th class="n">' . h(t('Viatge')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead><tbody>';
$files = []; $sense = 0; $total = 0.0; $nAlb = 0;
foreach ($clis as $c) {
    $as = $albs[(int)$c['cli_cod']] ?? [];
    if (!$as) { $sense++; $files[] = '<tr class="sense"><td>' . h((string)$c['cli_cod']) . '</td><td>' . h((string)$c['cli_raz']) . '</td><td>----------</td><td>----------</td><td></td><td></td><td></td></tr>'; continue; }
    if (!empty($g['nomes'])) continue;
    $sub = array_sum(array_column($as, 'alb_pts')); $total += $sub; $nAlb += count($as);
    if ($det) {
        foreach ($as as $i => $a) $files[] = '<tr><td>' . ($i ? '' : h((string)$c['cli_cod'])) . '</td><td>' . ($i ? '' : h((string)$c['cli_raz'])) . '</td><td>' . h(date('d/m/Y', strtotime((string)$a['alb_fec']))) . '</td><td>' . h($a['alb_serie'] . '-' . $a['alb_num']) . '</td><td class="n">' . h((string)$a['alb_via']) . '</td><td class="n">' . ((float)$a['alb_dto'] ? h(number_format((float)$a['alb_dto'], 2)) : '') . '</td><td class="n">' . $en($a['alb_pts']) . '</td></tr>';
        if (count($as) > 1) $files[] = '<tr class="lsub"><td></td><td>' . h(t('Total client')) . '</td><td></td><td>' . count($as) . '</td><td></td><td></td><td class="n">' . $en($sub) . '</td></tr>';
    } else $files[] = '<tr><td>' . h((string)$c['cli_cod']) . '</td><td>' . h((string)$c['cli_raz']) . '</td><td></td><td>' . count($as) . ' ' . h(t('albarans')) . '</td><td></td><td></td><td class="n">' . $en($sub) . '</td></tr>';
}
if ($clis) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . ' · ' . h(t('Clients sense albarà')) . ': ' . $sense . '</td><td></td><td>' . $nAlb . '</td><td></td><td></td><td class="n">' . $en($total) . '</td></tr>';
$pagines = $err ? ['<div class="lfull"><p>' . h($err) . '</p></div>'] : llistat_pagines($cap, $files, 52);
llistat_sortida($pagines, t('Comprovació Albarans'), '.ll tr.sense td{color:#b00000;font-weight:700}');
