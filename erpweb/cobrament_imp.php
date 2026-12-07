<?php
// Llistat Cobrament (com FACWIN): Cobrat = cada cobrament (data, albarà, concepte, import cobrat, total i saldo), per client;
// Pendents = albarans on el cobrat no arriba al total.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_once __DIR__ . '/inc/albara.php';
require_login();
albpag_taula();   // 1.60: taula albcob (un cobrament per fila)
$g = $_GET; $pen = ($g['tip'] ?? 'cob') === 'pen'; $perData = ($g['ord'] ?? 'data') === 'data' && !$pen;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
$w = ['p.lin_fec BETWEEN ? AND ?']; $pp = [$des, $fin];
foreach (['cli' => 'p.lin_cli', 'rep' => 'p.lin_rep'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $pp[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $pp[] = (int)$g[$k . '_f']; } }
$err = ''; $rs = [];
try {
    $rs = $pen
        ? q('SELECT p.lin_serie, p.lin_doc, p.lin_clave, p.lin_cli, MAX(c.cli_raz) cli_raz, SUM(COALESCE(p.lin_can, 0)) lin_can, MAX(COALESCE(p.lin_tot, 0)) lin_tot FROM albpag p LEFT JOIN clients c ON c.cli_cod = p.lin_cli WHERE '
            . implode(' AND ', $w) . ' GROUP BY p.lin_serie, p.lin_doc, p.lin_clave, p.lin_cli HAVING ROUND(SUM(COALESCE(p.lin_can, 0)), 2) <> ROUND(MAX(COALESCE(p.lin_tot, 0)), 2) ORDER BY p.lin_serie, p.lin_doc', $pp)
        // 1.60: Cobrat = UNA LÍNIA PER COBRAMENT (albcob), amb el seu dia i la seva subcompta; el total i el saldo, els de l'albarà (albpag)
        : q('SELECT p.*, c.cli_raz FROM (SELECT b.cob_fec lin_fec, p.lin_doc, p.lin_clave, b.cob_cta lin_con, p.lin_serie, p.lin_cli, p.lin_rep, b.cob_imp lin_can, p.lin_tot, p.lin_sal, b.id bid
                FROM albcob b JOIN albpag p ON p.id = (SELECT MIN(z.id) FROM albpag z WHERE z.`any` = b.`any` AND z.lin_clave = b.lin_clave)) p
                LEFT JOIN clients c ON c.cli_cod = p.lin_cli WHERE ' . implode(' AND ', $w) . ' ORDER BY ' . ($perData ? 'p.lin_cli, p.lin_fec, p.lin_serie, p.lin_doc, p.bid' : 'p.lin_serie, p.lin_doc, p.lin_fec, p.bid'), $pp);
} catch (Throwable $e) { error_log('erpweb cobrament: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $en = fn($x) => number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$titol = t('Llistat Cobrament') . ' - ' . t($pen ? 'Pendents' : 'Cobrat');
$cols = $pen
    ? '<colgroup><col style="width:22mm"><col style="width:16mm"><col><col style="width:24mm"><col style="width:24mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Albarà')) . '</th><th>' . h(t('Cli.')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Total')) . '</th><th class="n">' . h(t('Cobrat')) . '</th><th class="n">' . h(t('Pendent')) . '</th></tr></thead>'
    : '<colgroup><col style="width:19mm"><col style="width:20mm"><col style="width:14mm"><col><col style="width:12mm"><col style="width:22mm"><col style="width:22mm"><col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Albarà')) . '</th><th>' . h(t('Cli.')) . '</th><th>' . h(t('Concepte')) . '</th><th class="n">' . h(t('Rep.')) . '</th><th class="n">' . h(t('Import')) . '</th><th class="n">' . h(t('Total')) . '</th><th class="n">' . h(t('Saldo')) . '</th></tr></thead>';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$files = []; $tot = 0.0;
if ($pen) {
    $tT = 0.0; $tC = 0.0;
    foreach ($rs as $r) { $files[] = '<tr><td>' . h($r['lin_serie'] . '-' . $r['lin_doc']) . '</td><td>' . h((string)$r['lin_cli']) . '</td><td>' . h((string)$r['cli_raz']) . '</td><td class="n">' . $en($r['lin_tot']) . '</td><td class="n">' . $en($r['lin_can']) . '</td><td class="n">' . $en((float)$r['lin_tot'] - (float)$r['lin_can']) . '</td></tr>'; $tT += (float)$r['lin_tot']; $tC += (float)$r['lin_can']; }
    if ($rs) $files[] = '<tr class="ltot"><td colspan="3">' . h(t('TOTAL')) . '</td><td class="n">' . $en($tT) . '</td><td class="n">' . $en($tC) . '</td><td class="n">' . $en($tT - $tC) . '</td></tr>';
} else {
    $ant = null; $sub = 0.0;
    foreach ($rs as $r) {
        if ($perData && $r['lin_cli'] !== $ant) {
            if ($ant !== null) { $files[] = '<tr class="lsub"><td colspan="5">' . h(t('Total client')) . '</td><td class="n">' . $en($sub) . '</td><td></td><td></td></tr>'; if (!empty($g['salt'])) $files[] = '__SALT__'; }
            $files[] = '<tr class="lgrup"><td colspan="8">' . h($r['lin_cli'] . ' - ' . $r['cli_raz']) . '</td></tr>'; $ant = $r['lin_cli']; $sub = 0.0;
        }
        $files[] = '<tr><td>' . h(date('d/m/Y', strtotime((string)$r['lin_fec']))) . '</td><td>' . h($r['lin_serie'] . '-' . $r['lin_doc']) . '</td><td>' . h((string)$r['lin_cli']) . '</td><td>' . h((string)($r['lin_con'] ?? '')) . '</td><td class="n">' . h((string)($r['lin_rep'] ?? '')) . '</td>'
                 . '<td class="n">' . $en($r['lin_can']) . '</td><td class="n">' . $en($r['lin_tot']) . '</td><td class="n">' . $en($r['lin_sal']) . '</td></tr>';
        $sub += (float)$r['lin_can']; $tot += (float)$r['lin_can'];
    }
    if ($perData && $ant !== null) $files[] = '<tr class="lsub"><td colspan="5">' . h(t('Total client')) . '</td><td class="n">' . $en($sub) . '</td><td></td><td></td></tr>';
    if ($rs) $files[] = '<tr class="ltot"><td colspan="5">' . h(t('TOTAL')) . '</td><td class="n">' . $en($tot) . '</td><td></td><td></td></tr>';
}
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, 52) as $pg) $pagines[] = $pg;
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="8">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol);
