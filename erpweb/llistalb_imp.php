<?php
// Llistat Albarans (com FACWIN): General (un albarà per línia), Total (suma per client) o Detallat (per client, amb subtotals).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
// doc: alb (albarans de venda) · fac (factures emeses) · albc (albarans de compra) · com (comandes a proveïdor), com FACWIN (ListAlb, ListAlbc, ListAlbP)
$DOCS = ['alb' => ['albcab', 'Llistat Albarans'], 'fac' => ['faccabc', 'Llistat Factures'], 'albc' => ['albmc', 'Llistat Albarans de Compra'], 'com' => ['albmped', 'Llistat Comandes'],
         'facc' => ['facmc', 'Llistat Factures Rebudes'],   // 2.26: factures de compra
         'comv' => ['comcab', 'Llistat Comandes de Venda']];   // 2.199: comandes de venda (Impressora / Pantalla de comandes.php)
// 2.199: els filtres de comandes.php (cli, via, est, tie) com els d'aquest llistat
if (($g['doc'] ?? '') === 'comv') {
    if ((int)($g['cli'] ?? 0)) $g['cli_i'] = $g['cli_f'] = (int)$g['cli'];
    if (preg_match('/^[1-9]$/', (string)($g['via'] ?? ''))) $g['via'] = [(string)$g['via']];
}
$doc = isset($DOCS[$g['doc'] ?? '']) ? $g['doc'] : 'alb'; [$tc, $titol] = $DOCS[$doc]; $titol = t($titol);
$fac = $doc === 'fac'; $compra = in_array($doc, ['albc', 'com', 'facc'], true);
[$tp, $tpk, $tpr] = $compra ? ['proveed', 'g_cod', 'g_des'] : ['clients', 'cli_cod', 'cli_raz'];
$tip = in_array($g['tip'] ?? '', ['gen', 'tot', 'det'], true) ? $g['tip'] : 'gen';
$w = ['a.`any` BETWEEN ? AND ?', 'a.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'a.alb_serie', $w, $p);   // (l'usuari, 2.24) una o vàries sèries; (2.27) a compres també només amb el permís privat
foreach (['cli_i' => 'a.alb_cli >= ?', 'cli_f' => 'a.alb_cli <= ?', 'num_i' => 'a.alb_num >= ?', 'num_f' => 'a.alb_num <= ?'] as $k => $c) if ((int)($g[$k] ?? 0)) { $w[] = $c; $p[] = (int)$g[$k]; }
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'a.alb_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
$gcli = array_values(array_filter(array_map('intval', (array)($g['gcli'] ?? []))));
if ($doc === 'comv') {
    $est = $g['est'] ?? 'tot'; $tie = (int)($g['tie'] ?? 0);
    if ($est === 'pen') $w[] = "COALESCE(a.alb_fact, '') = ''"; elseif ($est === 'pas') $w[] = "COALESCE(a.alb_fact, '') <> ''";
    if ($tie === -1) $w[] = 'a.com_tie IS NULL'; elseif ($tie > 0) { $w[] = 'a.com_tie = ?'; $p[] = $tie; }
    $titol .= ' · ' . t(['pen' => 'Pendents', 'pas' => 'Passades a albarà'][$est] ?? 'Totes');
}
if ($gcli && !$compra) { $w[] = 'c.cli_gcli IN (' . implode(',', array_fill(0, count($gcli), '?')) . ')'; $p = array_merge($p, $gcli); }
if ($doc === 'alb') filtre_grup_cam($g, '', "COALESCE(NULLIF(a.alb_veh, ''), c.cli_veh)", $w, $p);   // 2.571 (gcli ja hi era)
$ordN = ['data' => 'Data', 'num' => 'Número', 'codi' => 'Codi', 'alfa' => 'Alfabètic'];
$ord = isset($ordN[$g['ord'] ?? '']) ? $g['ord'] : 'data';
$err = ''; $rs = [];
try {
    if ($tip === 'tot') {
        $rs = q("SELECT a.alb_cli, MAX(c.$tpr) cli_raz, COUNT(*) n, SUM(a.alb_pts) alb_pts FROM `$tc` a LEFT JOIN `$tp` c ON c.$tpk = a.alb_cli WHERE " . implode(' AND ', $w)
              . ' GROUP BY a.alb_cli ORDER BY ' . ($ord === 'alfa' ? 'cli_raz' : 'a.alb_cli'), $p);
    } else {
        $o = ['data' => 'a.alb_fec, a.alb_serie, a.alb_num', 'num' => 'a.alb_serie, a.alb_num', 'codi' => 'a.alb_cli, a.alb_fec, a.alb_num', 'alfa' => "c.$tpr, a.alb_fec, a.alb_num"][$ord];
        if ($tip === 'det') $o = ($ord === 'alfa' ? "c.$tpr, " : 'a.alb_cli, ') . 'a.alb_fec, a.alb_num';
        $rs = q("SELECT a.alb_fec, a.alb_serie, a.alb_num, a.alb_fact, a.alb_ref, a.alb_veh, a.alb_cli, c.$tpr cli_raz, a.alb_via, a.alb_dto, a.alb_pts FROM `$tc` a LEFT JOIN `$tp` c ON c.$tpk = a.alb_cli WHERE "
              . implode(' AND ', $w) . ' ORDER BY ' . $o, $p);
    }
} catch (Throwable $e) { error_log('erpweb llistalb: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa();
$en = fn($x) => number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cols = $tip === 'tot'
    ? '<colgroup><col style="width:20mm"><col><col style="width:22mm"><col style="width:28mm"></colgroup><thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Albarans')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead>'
    : '<colgroup><col style="width:19mm"><col style="width:20mm"><col style="width:18mm"><col style="width:14mm"><col><col style="width:12mm"><col style="width:13mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t($compra ? 'Document' : ($fac ? 'Factura' : ($doc === 'comv' ? 'Comanda' : 'Albarà')))) . '</th><th>' . h(t($compra ? 'Doc. Prov.' : ($fac ? 'Referència' : ($doc === 'comv' ? 'Albarà' : 'Factura')))) . '</th><th>' . h(t('Codi')) . '</th><th>' . h(t('Raó Social')) . '</th><th class="n">' . h(t('Viatge')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead>';
$cap = function (int $pag) use ($emp, $des, $fin, $dia, $ordN, $ord, $cols, $titol) {
    return '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
         . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Per') . ' ' . t($ordN[$ord])) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $pag . '</div>'
         . '<table class="ll">' . $cols . '<tbody>';
};
$files = []; $total = 0.0; $nAlb = 0;
if ($tip === 'tot') {
    foreach ($rs as $r) { $files[] = '<tr><td>' . h((string)$r['alb_cli']) . '</td><td>' . h((string)$r['cli_raz']) . '</td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . $en($r['alb_pts']) . '</td></tr>'; $total += (float)$r['alb_pts']; $nAlb += (int)$r['n']; }
    if ($rs) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $nAlb . '</td><td class="n">' . $en($total) . '</td></tr>';
} else {
    $fila = fn($r) => '<tr><td>' . h(date('d/m/Y', strtotime((string)$r['alb_fec']))) . '</td><td>' . h($r['alb_serie'] . '-' . $r['alb_num']) . '</td><td>' . h((string)($compra ? ($r['alb_veh'] ?? '') : ($fac ? ($r['alb_ref'] ?? '') : ($r['alb_fact'] ?? '')))) . '</td><td>' . h((string)$r['alb_cli']) . '</td><td>'
        . h((string)$r['cli_raz']) . '</td><td class="n">' . h((string)($r['alb_via'] ?? '')) . '</td><td class="n">' . ((float)$r['alb_dto'] ? h(number_format((float)$r['alb_dto'], 2, '.', '')) : '') . '</td><td class="n">' . $en($r['alb_pts']) . '</td></tr>';
    $antCli = null; $sub = 0.0; $nSub = 0; $pendentSalt = false;
    $tancaSub = function () use (&$files, &$sub, &$nSub, $en, $compra) { $files[] = '<tr class="lsub"><td colspan="5">' . h(t($compra ? 'Total proveïdor' : 'Total client')) . ' (' . $nSub . ')</td><td></td><td></td><td class="n">' . $en($sub) . '</td></tr>'; };
    foreach ($rs as $r) {
        if ($tip === 'det' && $r['alb_cli'] !== $antCli) {
            if ($antCli !== null) { $tancaSub(); if (!empty($g['salt'])) $files[] = '__SALT__'; }
            $files[] = '<tr class="lgrup"><td colspan="8">' . h($r['alb_cli'] . ' - ' . $r['cli_raz']) . '</td></tr>'; $antCli = $r['alb_cli']; $sub = 0.0; $nSub = 0;
        }
        $files[] = $fila($r); $sub += (float)$r['alb_pts']; $nSub++; $total += (float)$r['alb_pts']; $nAlb++;
    }
    if ($tip === 'det' && $antCli !== null) $tancaSub();
    if ($rs) $files[] = '<tr class="ltot"><td colspan="5">' . h(t('TOTAL')) . ' (' . $nAlb . ' ' . h(t($compra ? 'documents' : ($doc === 'comv' ? 'comandes' : 'albarans'))) . ')</td><td></td><td></td><td class="n">' . $en($total) . '</td></tr>';
}
// Salt de pàgina per client: cada bloc comença pàgina nova
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) { foreach (llistat_pagines(fn($n) => $cap(count($pagines) + $n), $b, 52) as $pg) $pagines[] = $pg; }
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="8">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol);
