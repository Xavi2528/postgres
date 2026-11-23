<?php
// Llistat Lot / Traçabilitat (com FACWIN): per cada albarà de compra (data, proveïdor, document, matrícula, estat) les seves línies de lot
// (taula lotes: article, quantitat, lot, caducitat, transport correcte, temperatura). Traçabilitat = només albarans amb alb_via = 'S'.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual();
$traz = ($g['m'] ?? '') === 'traz';
$titol = t($traz ? 'Llistat Traçabilitat' : 'Llistat Lot');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
$dd = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$q3 = fn($x) => $x === null ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ','), '0'), '.');
$emp = ficha_empresa(); $err = ''; $files = [];
try {
    $w = ['c.alb_fec BETWEEN ? AND ?']; $p = [$des, $fin];
    if ($traz) $w[] = "c.alb_via = 'S'";
    foreach (['cli_i' => 'c.alb_cli >= ?', 'cli_f' => 'c.alb_cli <= ?', 'num_i' => 'c.alb_num >= ?', 'num_f' => 'c.alb_num <= ?'] as $k => $c) if ((int)($g[$k] ?? 0)) { $w[] = $c; $p[] = (int)$g[$k]; }
    $wl = ''; $pl = [];
    if ((int)($g['art'] ?? 0)) { $wl .= ' AND l.lin_art = ?'; $pl[] = (int)$g['art']; }
    if (($lot = trim((string)($g['lot'] ?? ''))) !== '') { $wl .= ' AND l.lin_lot LIKE ?'; $pl[] = '%' . $lot . '%'; }
    $rs = q("SELECT c.`any`, c.alb_clave, c.alb_serie, c.alb_num, c.alb_fec, c.alb_cli, v.g_des, c.alb_veh, c.alb_cta, c.alb_tip,
                    l.lin_art, l.lin_des, l.lin_uni, l.lin_can, l.lin_lot, l.lin_fec, l.lin_ver, l.lin_tem
             FROM albmc c LEFT JOIN proveed v ON v.g_cod = c.alb_cli JOIN lotes l ON l.lin_clave = c.alb_clave AND l.lin_any = CAST(c.`any` AS CHAR)$wl
             WHERE " . implode(' AND ', $w) . ' ORDER BY c.alb_fec, c.alb_clave, l.lin_num, l.lin_nl', array_merge($pl, $p));
    // (l'usuari, 2.23) també els LOTS DE FABRICACIÓ de l'obrador (cada línia de peces: F480.1.231126.21.41), amb el treballador que l'ha feta
    try {
        $wf = $w; $pf = $p; $wfl = ''; $pfl = [];
        if (($o = (int)($_SESSION['obr'] ?? 0))) { $wf[] = 'c.alb_cli = ?'; $pf[] = $o; }   // entrant per un obrador: només els seus
        if ((int)($g['art'] ?? 0)) { $wfl .= ' AND e.art = ?'; $pfl[] = (int)$g['art']; }
        if ($lot !== '') { $wfl .= ' AND e.lot LIKE ?'; $pfl[] = '%' . $lot . '%'; }
        $wf = array_map(fn($x) => $x === "c.alb_via = 'S'" ? '1 = 1' : $x, $wf);
        $fab = q("SELECT c.`any`, c.alb_clave, c.alb_serie, c.alb_num, c.alb_fec, c.alb_cli, v.g_des, NULL alb_veh, NULL alb_cta, NULL alb_tip,
                         e.art lin_art, COALESCE(l.lin_des, a.art_des) lin_des, NULL lin_uni, l.lin_can, e.lot lin_lot, NULL lin_fec, t.g_des lin_ver, NULL lin_tem, 1 fab
                  FROM fab_envas e JOIN albmc c ON c.`any` = e.`any` AND c.alb_clave = e.fab_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli
                  LEFT JOIN albml l ON l.`any` = e.`any` AND l.lin_clave = e.fab_clave AND l.lin_num = e.lin LEFT JOIN articles a ON a.art_cod = e.art LEFT JOIN trabajo t ON t.g_cod = e.treb
                  WHERE e.lot IS NOT NULL$wfl AND " . implode(' AND ', $wf) . ' ORDER BY c.alb_fec, c.alb_clave, e.lin', array_merge($pfl, $pf));
        if ($fab) { $rs = array_merge($rs, $fab); usort($rs, fn($a, $b) => [$a['alb_fec'], $a['alb_clave']] <=> [$b['alb_fec'], $b['alb_clave']]); }
    } catch (Throwable $e) { error_log('erpweb lots (fabricació): ' . $e->getMessage()); }
    $ant = null;
    foreach ($rs as $r) {
        $k = $r['any'] . '|' . $r['alb_clave'];
        if ($k !== $ant) {
            $files[] = '<tr class="lgrup"><td>' . h($dd($r['alb_fec'])) . '</td><td colspan="3">' . h($r['alb_cli'] . ' - ' . $r['g_des']) . '</td><td colspan="2">' . h((!empty($r['fab']) ? '🏭 ' . t('Fabricació') . ' ' : t('Doc.') . ' ') . $r['alb_serie'] . '-' . $r['alb_num'] . ($r['alb_veh'] ? ' / ' . $r['alb_veh'] : '')) . '</td>'
                     . '<td colspan="2">' . h(trim(($r['alb_cta'] ? t('Matrícula') . ' ' . $r['alb_cta'] : '') . ' ' . ($r['alb_tip'] ? t('Estat') . ' ' . $r['alb_tip'] : ''))) . '</td></tr>';
            $ant = $k;
        }
        $files[] = '<tr><td></td><td class="n">' . h((string)$r['lin_art']) . '</td><td colspan="2">' . h((string)$r['lin_des']) . '</td><td class="n">' . $q3($r['lin_uni'] ?? $r['lin_can']) . '</td><td>' . h((string)$r['lin_lot']) . '</td><td>' . h($dd($r['lin_fec'])) . '</td>'
                 . '<td>' . (!empty($r['fab']) ? ($r['lin_ver'] ? '👤 ' . h((string)$r['lin_ver']) : '') : ($traz ? '' : h((string)$r['lin_ver']))) . ($r['lin_tem'] !== null ? ' ' . h($q3($r['lin_tem'])) . 'º' : '') . '</td></tr>';
    }
} catch (Throwable $e) { error_log('erpweb lots: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:19mm"><col style="width:16mm"><col><col style="width:12mm"><col style="width:18mm"><col style="width:34mm"><col style="width:20mm"><col style="width:28mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th class="n">' . h(t('Article')) . '</th><th colspan="2">' . h(t('Nom')) . '</th>'
      . '<th class="n">' . h(t('Caixa') . '/' . t('Qua.')) . '</th><th>' . h(t('Lot')) . '</th><th>' . h(t('Caducitat')) . '</th><th>' . h(t($traz ? 'Temp.' : 'Transport Correcte')) . '</th></tr></thead>';
$rang = t('Des de') . ' ' . $dd($des) . ' ' . t('a') . ' ' . $dd($fin);
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="8">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 50);
llistat_sortida($pagines, $titol);
