<?php
// Llistat de Producció: quantitat de cada article de producció (lin_artp, l'equivalent de producció) dels albarans dels dies triats.
//   Detallat per viatge: una columna per viatge. Detallat grup producció: per grups de producció (lin_gru1) amb subtotals.
// Llistat de Repartiment: cada article amb una columna per client ("-----" si no en porta), com FACWIN; 8 clients per full.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $rep = ($g['m'] ?? '') === 'rep'; $titol = t($rep ? 'Llistat de Repartiment' : 'Llistat de Producció');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
$w = ['c.`any` BETWEEN ? AND ?', 'c.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'c.alb_serie', $w, $p);   // (2.25) una o vàries sèries
$art = $rep ? 'l.lin_art' : 'COALESCE(l.lin_artp, l.lin_art)';
foreach (['art' => $art, 'cli' => 'c.alb_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
foreach (['cfab' => 'l.lin_cfab', 'prod' => 'l.lin_gru1', 'ruta' => 'COALESCE(c.alb_ruta, cl.cli_rut)', 'tip' => 'a.art_mod', 'obr' => 'a.art_rt', 'repr' => 'cl.cli_rep'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
if (($g['veh'] ?? '') !== '') { $w[] = 'cl.cli_veh = ?'; $p[] = (string)$g['veh']; }
$in = function (string $k, string $c) use (&$w, &$p, $g) { $v = array_values(array_filter(array_map('intval', (array)($g[$k] ?? [])))); if ($v) { $w[] = "$c IN (" . implode(',', array_fill(0, count($v), '?')) . ')'; $p = array_merge($p, $v); } };
$in('cli', 'c.alb_cli'); $in('gart', 'a.art_gru'); $in('gprod', 'l.lin_gru1');
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'c.alb_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
$ord = ['grup' => 'MAX(a.art_gru), art', 'form' => 'MAX(a.art_blc), art', 'alfa' => 'des, art'][$g['ord'] ?? ''] ?? 'art';
$detGrup = !empty($g['detgrup']); $detVia = !$rep && !empty($g['detvia']);
$from = "FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli LEFT JOIN articles a ON a.art_cod = $art LEFT JOIN gprod gp ON gp.g_cod = l.lin_gru1
         WHERE " . implode(' AND ', $w) . " AND $art IS NOT NULL AND COALESCE(l.lin_can, 0) <> 0";
$err = ''; $rs = [];
try {
    if ($rep) $rs = q("SELECT $art art, MAX(COALESCE(a.art_des, l.lin_des)) des, c.alb_cli cli, MAX(cl.cli_raz) raz, MAX(cl.cli_nom) nom, SUM(l.lin_can) q $from GROUP BY $art, c.alb_cli ORDER BY 1", $p);
    else $rs = q("SELECT $art art, MAX(COALESCE(a.art_des, l.lin_des)) des, " . ($detGrup ? 'l.lin_gru1 gp, MAX(gp.g_des) gpd, ' : '') . ($detVia ? 'c.alb_via via, ' : '') . "SUM(l.lin_can) q $from GROUP BY " . ($detGrup ? 'l.lin_gru1, ' : '') . "$art" . ($detVia ? ', c.alb_via' : '') . ' ORDER BY ' . ($detGrup ? 'l.lin_gru1, ' : '') . $ord, $p);
} catch (Throwable $e) { error_log('erpweb produccio: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $q0 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ','), '0'), '.');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$capBase = fn(int $n, string $cols) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div><div class="lsub">' . date('d/m/Y') . ' · ' . date('H:i') . '</div>'
    . '<div class="lemp"><b>' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 22)) . '</b><span>' . h(t('VIATGE')) . ' ' . h(implode(',', $vies)) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = [];
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $capBase(1, '') . '<tr><td>' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
elseif ($rep && ($g['tipus'] ?? '') === 'tot') {
    // ---- 2.61 (25/11/2026, l'usuari: Picking de l'Obrador «totals o detallats»): Totals = cada article amb la quantitat total, sense columnes de clients ----
    $arts = []; foreach ($rs as $r) { $a = (int)$r['art']; $arts[$a] ??= ['des' => $r['des'], 'q' => 0.0]; $arts[$a]['q'] += (float)$r['q']; }
    if (($g['ord'] ?? '') === 'alfa') uasort($arts, fn($x, $y) => strcmp((string)$x['des'], (string)$y['des'])); else ksort($arts);
    $cols = '<colgroup><col style="width:16mm"><col><col style="width:28mm"></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Total')) . '</th></tr></thead>';
    $files = []; $tot = 0.0;
    foreach ($arts as $a => $x) { if (!$x['q']) continue; $tot += $x['q']; $files[] = '<tr><td>' . $a . '</td><td>' . h((string)$x['des']) . '</td><td class="n"><b>' . $q0($x['q']) . '</b></td></tr>'; }
    $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $q0($tot) . '</td></tr>';
    $pagines = llistat_pagines(fn($n) => $capBase($n, $cols), $files, 46);
} elseif ($rep) {
    // ---- Repartiment: articles (files) × clients (columnes), 8 clients per full ----
    $arts = []; $clis = []; $q = [];
    foreach ($rs as $r) { $arts[(int)$r['art']] = $r['des']; $clis[(int)$r['cli']] = !empty($g['nomcli']) ? mb_substr((string)($r['nom'] ?: $r['raz']), 0, 10) : (string)$r['cli']; $q[(int)$r['art']][(int)$r['cli']] = (float)$r['q']; }
    if (($g['ord'] ?? '') === 'alfa') asort($arts); elseif (($g['ord'] ?? 'codi') === 'codi') ksort($arts);
    ksort($clis);
    foreach (array_chunk($clis, 8, true) as $cc) {
        $cols = '<colgroup><col style="width:12mm"><col style="width:52mm">' . str_repeat('<col>', count($cc)) . (!empty($g['total']) ? '<col>' : '') . '</colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>';
        foreach ($cc as $nom) $cols .= '<th class="n">' . h($nom) . '</th>'; if (!empty($g['total'])) $cols .= '<th class="n">' . h(t('Total')) . '</th>';
        $cols .= '</tr></thead>';
        $files = [];
        foreach ($arts as $a => $d) {
            $f = '<tr><td>' . $a . '</td><td>' . h((string)$d) . '</td>'; $t = 0.0;
            foreach ($cc as $c => $_) { $v = $q[$a][$c] ?? 0; $t += $v; $f .= '<td class="n">' . ($v ? $q0($v) : '-----') . '</td>'; }
            if (!$t && empty($g['total'])) { $tot = array_sum($q[$a] ?? []); if (!$tot) continue; }
            $files[] = $f . (!empty($g['total']) ? '<td class="n"><b>' . $q0(array_sum($q[$a] ?? [])) . '</b></td>' : '') . '</tr>';
        }
        foreach (llistat_pagines(fn($n) => $capBase(count($pagines) + $n, $cols), $files, 46) as $pg) $pagines[] = $pg;
    }
} else {
    // ---- Producció ----
    $viesCol = $detVia ? (array_values(array_unique(array_map(fn($r) => (int)$r['via'], $rs))) ?: [1]) : []; sort($viesCol);
    $cols = '<colgroup><col style="width:14mm"><col style="width:70mm">' . ($detVia ? str_repeat('<col>', count($viesCol)) : '') . '<col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>';
    foreach ($viesCol as $v) $cols .= '<th class="n">' . h(t('V.')) . ' ' . $v . '</th>';
    $cols .= '<th class="n">' . h(t('Quant.')) . '</th></tr></thead>';
    $files = []; $files0 = []; $per = [];
    foreach ($rs as $r) { $k = ($detGrup ? $r['gp'] : '') . '|' . $r['art']; $per[$k] ??= ['art' => $r['art'], 'des' => $r['des'], 'gp' => $r['gp'] ?? null, 'gpd' => $r['gpd'] ?? '', 'v' => []]; $per[$k]['v'][(int)($r['via'] ?? 0)] = ($per[$k]['v'][(int)($r['via'] ?? 0)] ?? 0) + (float)$r['q']; }
    $ant = null; $sub = 0.0; $tot = 0.0;
    foreach ($per as $x) {
        if ($detGrup && $x['gp'] !== $ant) { if ($ant !== null) $files[] = '<tr class="lsub"><td></td><td>' . h(t('Total grup')) . '</td>' . str_repeat('<td></td>', count($viesCol)) . '<td class="n">' . $q0($sub) . '</td></tr>'; $files[] = '<tr class="lgrup"><td colspan="' . (3 + count($viesCol)) . '">' . h($x['gp'] . ' - ' . $x['gpd']) . '</td></tr>'; $ant = $x['gp']; $sub = 0.0; }
        $s = array_sum($x['v']); $sub += $s; $tot += $s;
        $f = '<tr><td>' . h((string)$x['art']) . '</td><td>' . h((string)$x['des']) . '</td>'; foreach ($viesCol as $v) $f .= '<td class="n">' . $q0($x['v'][$v] ?? 0) . '</td>';
        $files[] = $f . '<td class="n">' . $q0($s) . '</td></tr>';
    }
    if ($detGrup && $ant !== null) $files[] = '<tr class="lsub"><td></td><td>' . h(t('Total grup')) . '</td>' . str_repeat('<td></td>', count($viesCol)) . '<td class="n">' . $q0($sub) . '</td></tr>';
    if (!empty($g['total'])) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td>' . str_repeat('<td></td>', count($viesCol)) . '<td class="n">' . $q0($tot) . '</td></tr>';
    $pagines = llistat_pagines(fn($n) => $capBase($n, $cols), $files, 52);
}
llistat_sortida($pagines, $titol, '.ll tr{border-bottom:.15mm solid #000}' . ($rep ? '.ll td,.ll th{border-bottom:.15mm solid #555}' : ''));
