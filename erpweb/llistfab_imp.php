<?php
// Llistat Fabricació (2.31): fabricacions dels obradors (taula fabricacio + documents F de compres: la fabricació, amb els productes en positiu,
// i el document de consum, amb les matèries en negatiu). General / Detallat (línies de peces amb envàs, lot i treballador, i matèries) / Total per producte.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/envas.php';
require_login();
$g = $_GET; $any = any_actual();
$titol = t('Llistat Fabricació');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
$tip = in_array($g['tip'] ?? '', ['gen', 'det', 'tot'], true) ? $g['tip'] : 'gen';
$dd = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$q3 = fn($x) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$e2 = fn($x) => number_format((float)$x, 2, ',', '.');
$emp = ficha_empresa(); $err = ''; $files = [];
try {
    $w = ['x.`any` BETWEEN ? AND ?', 'c.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
    if (($o = (int)($_SESSION['obr'] ?? 0))) { $w[] = 'c.alb_cli = ?'; $p[] = $o; }          // entrant per un obrador: només les seves
    elseif ((int)($g['obr'] ?? 0)) { $w[] = 'c.alb_cli = ?'; $p[] = (int)$g['obr']; }
    if (trim((string)($g['for'] ?? '')) !== '') { $w[] = 'ROUND(x.for_cod, 2) = ?'; $p[] = round((float)str_replace(',', '.', (string)$g['for']), 2); }
    if (($g['est'] ?? '') === 'pen') $w[] = 'x.acabat IS NULL'; elseif (($g['est'] ?? '') === 'aca') $w[] = 'x.acabat IS NOT NULL';
    if ((int)($g['art'] ?? 0)) { $w[] = 'EXISTS (SELECT 1 FROM albml a WHERE a.`any` = x.`any` AND a.lin_clave = x.fab_clave AND a.lin_can > 0 AND a.lin_art = ?)'; $p[] = (int)$g['art']; }
    if ((int)($g['treb'] ?? 0)) { $w[] = '(x.treb = ? OR EXISTS (SELECT 1 FROM fab_envas e WHERE e.`any` = x.`any` AND e.fab_clave = x.fab_clave AND e.treb = ?))'; $p[] = (int)$g['treb']; $p[] = (int)$g['treb']; }
    $fs = q('SELECT x.*, c.alb_serie s, c.alb_num n, c.alb_fec f, c.alb_cli obr, v.g_des obrd, t.g_des trebd,
                (SELECT SUM(l.lin_can) FROM albml l WHERE l.`any` = x.`any` AND l.lin_clave = x.fab_clave AND l.lin_can > 0) peces,
                (SELECT -SUM(l.lin_imp) FROM albml l WHERE l.`any` = x.`any` AND l.lin_clave = x.cons_clave) cost
             FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli LEFT JOIN trabajo t ON t.g_cod = x.treb
             WHERE ' . implode(' AND ', $w) . ' ORDER BY c.alb_fec, c.alb_num', $p);
    $estat = fn($x) => !empty($x['acabat']) ? t('Acabada') : ((float)$x['peces'] > 0 ? t('En curs') : t('Pendent'));
    if ($tip === 'tot') {   // TOTAL PER PRODUCTE: peces de cada producte entre les dates
        $ks = array_map(fn($x) => [(int)$x['any'], (string)$x['fab_clave']], $fs); $ag = [];
        foreach ($ks as [$ay, $k]) foreach (q('SELECT lin_art a, MAX(lin_des) d, SUM(lin_can) q FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_can > 0 GROUP BY lin_art', [$ay, $k]) as $r) {
            $ag[(int)$r['a']] ??= ['d' => (string)$r['d'], 'q' => 0.0, 'n' => 0]; $ag[(int)$r['a']]['q'] += (float)$r['q']; $ag[(int)$r['a']]['n']++; }
        ksort($ag); $tq = 0.0;
        foreach ($ag as $a => $x) { $files[] = '<tr><td class="n">' . $a . '</td><td colspan="5">' . h($x['d']) . '</td><td class="n">' . $x['n'] . '</td><td class="n">' . $q3($x['q']) . '</td><td></td></tr>'; $tq += $x['q']; }
        if ($ag) $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . '</td><td class="n">' . $q3($tq) . '</td><td></td></tr>';
    } else {
        $tp = 0.0; $tc = 0.0; $envN = []; try { foreach (q('SELECT codi, nom FROM envas') as $r) $envN[(int)$r['codi']] = (string)$r['nom']; } catch (Throwable $e) {}
        foreach ($fs as $x) {
            $files[] = '<tr' . ($tip === 'det' ? ' class="lgrup"' : '') . '><td>' . h($dd($x['f'])) . '</td><td>' . h($x['s'] . '-' . $x['n']) . '</td><td>' . h(trim((string)$x['obrd'])) . '</td><td>' . h((string)$x['for_des']) . '</td>'
                     . '<td class="n">' . $q3($x['masses']) . '</td><td>' . h($estat($x)) . '</td><td>' . h(trim((string)$x['trebd'])) . (!empty($x['pesat']) ? ' ' . h(date('H:i', strtotime((string)$x['pesat']))) : '') . '</td>'
                     . '<td class="n">' . $q3($x['peces']) . '</td><td class="n">' . $e2($x['cost']) . '</td></tr>';
            $tp += (float)$x['peces']; $tc += (float)$x['cost'];
            if ($tip !== 'det') continue;
            // les línies de peces (cada una, un codi de barres / lot) i les matèries gastades
            $fe = []; try { foreach (q('SELECT e.lin, e.envas, e.n, e.lot, t.g_des tn FROM fab_envas e LEFT JOIN trabajo t ON t.g_cod = e.treb WHERE e.`any` = ? AND e.fab_clave = ?', [(int)$x['any'], $x['fab_clave']]) as $r) $fe[(int)$r['lin']] = $r; } catch (Throwable $e) {}
            foreach (q('SELECT lin_num, lin_art, lin_des, lin_can FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_can > 0 ORDER BY lin_num', [(int)$x['any'], $x['fab_clave']]) as $l) { $r = $fe[(int)$l['lin_num']] ?? null;
                $env = $r && (int)$r['envas'] ? ((float)$r['n'] != 1 ? $q3($r['n']) . ' × ' : '') . ($envN[(int)$r['envas']] ?? '') : '';
                $files[] = '<tr><td></td><td class="n">' . h((string)$l['lin_art']) . '</td><td colspan="2">' . h((string)$l['lin_des']) . ($env !== '' ? ' · 📦 ' . h($env) : '') . '</td><td colspan="2">' . h((string)($r['lot'] ?? '')) . '</td><td>' . (!empty($r['tn']) ? '👤 ' . h(trim((string)$r['tn'])) : '') . '</td><td class="n">' . $q3($l['lin_can']) . '</td><td></td></tr>'; }
            if ($x['cons_clave']) foreach (q('SELECT lin_art, lin_des, -lin_can can, -lin_imp imp FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [(int)$x['any'], $x['cons_clave']]) as $l)
                $files[] = '<tr style="color:#6d4c1f"><td></td><td class="n">' . h((string)$l['lin_art']) . '</td><td colspan="2">' . h(t('Matèria')) . ': ' . h((string)$l['lin_des']) . '</td><td class="n">' . $q3($l['can']) . '</td><td colspan="3"></td><td class="n">' . $e2($l['imp']) . '</td></tr>';
        }
        if ($fs) $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . ' (' . count($fs) . ' ' . h(t('fabricacions')) . ')</td><td class="n">' . $q3($tp) . '</td><td class="n">' . $e2($tc) . '</td></tr>';
    }
} catch (Throwable $e) { error_log('erpweb llistfab: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = $tip === 'tot'
    ? '<colgroup><col style="width:18mm"><col><col><col><col><col><col style="width:22mm"><col style="width:24mm"><col style="width:4mm"></colgroup><thead><tr><th class="n">' . h(t('Article')) . '</th><th colspan="5">' . h(t('Producte')) . '</th><th class="n">' . h(t('Fabricacions')) . '</th><th class="n">' . h(t('Peces')) . '</th><th></th></tr></thead>'
    : '<colgroup><col style="width:18mm"><col style="width:18mm"><col style="width:30mm"><col><col style="width:14mm"><col style="width:18mm"><col style="width:30mm"><col style="width:18mm"><col style="width:20mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Fabricació')) . '</th><th>' . h(t('Obrador')) . '</th><th>' . h(t('Fórmula')) . '</th><th class="n">' . h(t('Masses')) . '</th><th>' . h(t('Estat')) . '</th><th>' . h(t('Pesat per')) . '</th><th class="n">' . h(t('Peces')) . '</th><th class="n">' . h(t('Cost mat.')) . '</th></tr></thead>';
$rang = t('Des de') . ' ' . $dd($des) . ' ' . t('a') . ' ' . $dd($fin);
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="9">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 48);
llistat_sortida($pagines, $titol);
