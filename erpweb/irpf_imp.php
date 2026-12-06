<?php
// Llistat Factures IRPF (2.513, com FACWIN ListIrpf.pas + RepIrpf): taula facmc de l'exercici. Una línia per tipus d'IVA; les dades de la
// factura (data, número, proveïdor, total, retenció alb_des2 i total a pagar alb_pts2) només a la primera. Sèrie privada només amb veu_serie().
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual(); $titol = t('Llistat Factures IRPF');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : "$any-01-01";
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : "$any-12-31";
$camp = ($g['per'] ?? '') === 'fecf' ? 'alb_fecf' : 'alb_fec';
$e0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, '.', ','); $en = fn($x) => number_format((float)$x, 2, '.', ',');
$pc = fn($x) => (float)$x ? (string)((float)$x + 0) : ''; $dd = fn($d) => $d ? date('d/m/y', strtotime((string)$d)) : '';
$emp = ficha_empresa(); $files = []; $err = '';
try {
    $w = ['f.`any` = ?', "f.$camp BETWEEN ? AND ?"]; $p = [$any, $des, $fin];
    $pi = trim((string)($g['prov_i'] ?? '')); $pf = trim((string)($g['prov_f'] ?? '')); if ($pf === '') $pf = $pi; if ($pi === '') $pi = $pf;
    if ($pi !== '') { $w[] = 'f.alb_cli BETWEEN ? AND ?'; array_push($p, (int)$pi, (int)$pf); }
    if (!empty($g['irpf'])) $w[] = 'COALESCE(f.alb_des2, 0) <> 0';
    series_filtre($g, 'f.alb_serie', $w, $p);
    $ord = ['num' => 'f.alb_serie, f.alb_num', 'prov' => "f.alb_cli, f.$camp, f.alb_num", 'nom' => "pv.g_des, f.$camp, f.alb_num"][$g['ord'] ?? ''] ?? "f.$camp, f.alb_serie, f.alb_num";
    $t = ['b' => 0.0, 'i' => 0.0, 'r' => 0.0, 't' => 0.0, 'ir' => 0.0, 'p' => 0.0]; $n = 0;
    foreach (q('SELECT f.*, pv.g_des pnom, pv.g_dni pnif FROM facmc f LEFT JOIN proveed pv ON pv.g_cod = f.alb_cli WHERE ' . implode(' AND ', $w) . " ORDER BY $ord", $p) as $f) {
        $pri = true; $tipus = []; for ($i = 1; $i <= 5; $i++) if (abs((float)($f["alb_bim$i"] ?? 0)) >= 0.005) $tipus[] = $i;
        $pagar = (float)$f['alb_pts'] - (float)$f['alb_des2']; $n++;
        foreach ($tipus ?: [0] as $i) {
            $b = $i ? (float)$f["alb_bim$i"] : 0.0; $iv = $i ? (float)$f["alb_iva$i"] : 0.0; $rq = $i ? (float)$f["alb_req$i"] : 0.0;
            $files[] = '<tr><td>' . ($pri ? h($dd($f['alb_fec'])) : '') . '</td><td>' . ($pri ? h((string)$f['alb_clave']) : '') . '</td><td>' . ($pri ? h((string)($f['alb_veh'] ?? '')) : '') . '</td><td>' . ($pri ? h($dd($f['alb_fecf'])) : '') . '</td>'
                . '<td class="n">' . ($pri ? h((string)$f['alb_cli']) : '') . '</td><td>' . ($pri ? h((string)$f['pnom']) : '') . '</td><td>' . ($pri ? h((string)$f['pnif']) : '') . '</td>'
                . '<td class="n">' . $e0($b) . '</td><td class="n">' . ($i ? h($pc($f["alb_tiva$i"])) : '') . '</td><td class="n">' . $e0($iv) . '</td><td class="n">' . $e0($rq) . '</td>'
                . '<td class="n">' . ($pri ? $en($f['alb_pts']) : '') . '</td><td class="n">' . ($pri ? $e0($f['alb_des2']) : '') . '</td><td class="n">' . ($pri ? $en($pagar) : '') . '</td></tr>';
            $t['b'] += $b; $t['i'] += $iv; $t['r'] += $rq; $pri = false;
        }
        $t['t'] += (float)$f['alb_pts']; $t['ir'] += (float)$f['alb_des2']; $t['p'] += $pagar;
    }
    if ($files) $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . ' · ' . $n . ' ' . h(t('factures')) . '</td><td class="n">' . $en($t['b']) . '</td><td></td><td class="n">' . $en($t['i']) . '</td><td class="n">' . $e0($t['r']) . '</td><td class="n">' . $en($t['t']) . '</td><td class="n">' . $en($t['ir']) . '</td><td class="n">' . $en($t['p']) . '</td></tr>';
    else $files[] = '<tr><td colspan="14">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr>';
} catch (Throwable $e) { error_log('erpweb irpf: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:15mm"><col style="width:14mm"><col style="width:24mm"><col style="width:15mm"><col style="width:13mm"><col><col style="width:21mm"><col style="width:20mm"><col style="width:10mm"><col style="width:18mm"><col style="width:15mm"><col style="width:20mm"><col style="width:18mm"><col style="width:20mm"></colgroup><thead><tr>';
foreach ([['Data', 0], ['Registre', 0], ['Factura', 0], ['D.Fra.', 0], ['Codi', 1], ['Proveïdor', 0], ['NIF', 0], ['Base Imp.', 1], ['% IVA', 1], ['IVA', 1], ['Equiv.', 1], ['Total', 1], ['IRPF', 1], ['A pagar', 1]] as [$x, $num]) $cols .= '<th' . ($num ? ' class="n"' : '') . '>' . h(t($x)) . '</th>';
$cols .= '</tr></thead>';
$rang = t($camp === 'alb_fecf' ? 'Data de la factura' : 'Data') . ': ' . date('d/m/Y', strtotime($des)) . ' ' . t('a') . ' ' . date('d/m/Y', strtotime($fin));
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
llistat_sortida($err ? ['<div class="lfull"><p>' . h($err) . '</p></div>'] : llistat_pagines($cap, $files, 33), $titol, '', 297, 210);
