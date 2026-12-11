<?php
// Llistat de Producció: quantitat de cada article de producció (lin_artp, l'equivalent de producció) dels albarans dels dies triats.
//   Detallat per viatge: una columna per viatge. Detallat grup producció: per grups de producció (lin_gru1) amb subtotals.
// Llistat de Repartiment: cada article amb una columna per client ("-----" si no en porta), com FACWIN; 8 clients per full.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $rep = ($g['m'] ?? '') === 'rep'; $titol = t($rep ? 'Llistat de Repartiment' : 'Ordre de producció');   // 2.688
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
// 2.359 ORDRE DE PRODUCCIÓ (l'usuari: «data, grup d'article i obrador; en blanc és tot» · «en columnes: envasos, kg i unitats»):
// els albarans del dia sumats per l'equivalent de producció. Cada línia es passa a unitats i kg amb el Pes d'una peça de l'article de producció
// (fitxa › Pes): si l'article venut és de pes (casella Pes) la quantitat són kg, si no, unitats. Envasos = unitats ÷ peces de l'envàs per defecte.
if (($g['m'] ?? '') === 'ord') {
    require_once __DIR__ . '/inc/envas.php'; require_once __DIR__ . '/inc/form.php';   // 2.567: f_opciones (sortia el número del grup sense el nom)
    $titol = t('Ordre de producció');
    $w = ['c.`any` = ?', 'c.alb_fec = ?']; $p = [(int)substr($des, 0, 4), $des];
    series_filtre($g, 'c.alb_serie', $w, $p);
    // 2.576 (l'usuari: «productes que tenen activat producció i surten en albarans, excepte la sèrie F, que està reservada a fabricació»)
    require_once __DIR__ . '/inc/enc_hores.php';
    $w[] = "COALESCE(c.alb_serie, '') <> 'F'"; $w[] = enc_sql_produccio('ap');
    if (($g['gart'] ?? '') !== '') { $w[] = 'ap.art_gru = ?'; $p[] = (int)$g['gart']; }
    // 2.365: departament de l'obrador → surt a la capçalera de l'ordre i, si no s'ha triat obrador, posa el seu obrador
    // (2.366: els departaments no tenen grups d'article, no filtra articles)
    $dep = null;
    if ((int)($g['pdep'] ?? 0) > 0) {
        require_once __DIR__ . '/inc/obrador.php';
        foreach (obr_deps() as $d) if ($d['id'] === (int)$g['pdep']) $dep = $d;
        if ($dep && (int)($g['pob'] ?? 0) <= 0) $g['pob'] = $dep['prov'];
    }
    // 2.363: «Obrador» = proveïdor amb la casella Obrador i la sèrie F (Aiguafreda, Riera...): l'article de producció el té com a proveïdor
    // (fitxa de l'article › Proveïdors, artprov) o ja l'ha fabricat aquest obrador (Fabricació: albarà de compra sèrie F d'aquest proveïdor)
    if ((int)($g['pob'] ?? 0) > 0) {
        $w[] = "(EXISTS (SELECT 1 FROM artprov x WHERE x.art_cod = ap.art_cod AND x.art_prov = ?)
                 OR EXISTS (SELECT 1 FROM fabricacio fb JOIN albmc mc ON mc.`any` = fb.`any` AND mc.alb_clave = fb.fab_clave JOIN albml ml ON ml.`any` = mc.`any` AND ml.lin_clave = mc.alb_clave
                            WHERE mc.alb_cli = ? AND ml.lin_art = ap.art_cod AND ml.lin_can > 0))";
        $p[] = (int)$g['pob']; $p[] = (int)$g['pob'];
    }
    $err = ''; $rs = [];
    try {
        $rs = q('SELECT COALESCE(l.lin_artp, l.lin_art) art, l.lin_art src, MAX(COALESCE(ap.art_des, l.lin_des)) des, MAX(COALESCE(asrc.art_pes, 0)) spes, SUM(l.lin_can) q
                 FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                 LEFT JOIN articles ap ON ap.art_cod = COALESCE(l.lin_artp, l.lin_art) LEFT JOIN articles asrc ON asrc.art_cod = l.lin_art
                 WHERE ' . implode(' AND ', $w) . ' AND COALESCE(l.lin_artp, l.lin_art) IS NOT NULL AND COALESCE(l.lin_can, 0) <> 0
                 GROUP BY COALESCE(l.lin_artp, l.lin_art), l.lin_art ORDER BY 1', $p);
    } catch (Throwable $e) { error_log('erpweb ordre produccio: ' . $e->getMessage()); $err = motivo_bd($e); }
    $esPes = fn($v) => !in_array(strtoupper(trim((string)$v)), ['', '0', 'N', 'F', 'FALSE', 'NO'], true);
    $arts = [];
    foreach ($rs as $r) {
        $a = (int)$r['art']; $q = (float)$r['q'];
        if (!isset($arts[$a])) { $pc = null; try { $pc = art_peces($a); } catch (Throwable $e) {} $arts[$a] = ['des' => (string)$r['des'], 'kg' => 0.0, 'u' => 0.0, 'pc' => $pc, 'kgok' => true, 'uok' => true]; }
        $x = &$arts[$a]; $pw = $x['pc']['pw'] ?? 0;
        if ($esPes($r['spes'])) { $x['kg'] += $q; if ($pw > 0) $x['u'] += $q / $pw; else $x['uok'] = false; }   // venut a pes: kg
        else { $x['u'] += $q; if ($pw > 0) $x['kg'] += $q * $pw; else $x['kgok'] = false; }                        // venut per unitats
        unset($x);
    }
    $n3 = fn($v) => rtrim(rtrim(number_format((float)$v, 3, ',', '.'), '0'), ',');
    $n2 = fn($v) => rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ',');
    $nomG = function (string $taula, $cod) { if ($cod === '' || $cod === null) return t('Tots'); try { $o = f_opciones($taula); return $cod . ' - ' . ($o[(int)$cod] ?? $o[$cod] ?? ''); } catch (Throwable $e) { return (string)$cod; } };
    $cols = '<colgroup><col style="width:14mm"><col><col style="width:40mm"><col style="width:22mm"><col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Envasos')) . '</th><th class="n">Kg</th><th class="n">' . h(t('Unitats')) . '</th></tr></thead>';
    $dia = date('d/m/Y', strtotime($des)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($des))]);
    $emp = ficha_empresa();
    $cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($dia) . '</span></div><div class="lsub">' . date('d/m/Y H:i') . ' · ' . h(t('Grup Article')) . ': ' . h($nomG('gart', $g['gart'] ?? '')) . ' · ' . h(t('Obrador')) . ': ' . h((int)($g['pob'] ?? 0) > 0 ? (int)$g['pob'] . ' - ' . (string)(q1('SELECT g_des FROM proveed WHERE g_cod = ?', [(int)$g['pob']])['g_des'] ?? '') : t('Tots')) . ($dep ? ' · ' . h(t('Departament')) . ': ' . h($dep['cod'] . ' - ' . $dep['des']) : '') . '</div>'
        . '<div class="lemp"><b>' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 22)) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
    $files = [];
    foreach ($arts as $a => $x) {
        $u = $x['uok'] && $x['u'] > 0 ? (float)ceil(round($x['u'], 3)) : 0.0;
        $env = ''; if ($u > 0 && ($x['pc']['ec'] ?? 0) > 0) $env = $n2($u / $x['pc']['ec']) . ' ' . ($x['pc']['en'] ?: t('envasos'));
        $files[] = '<tr><td>' . $a . '</td><td>' . h($x['des']) . '</td><td class="n">' . h($env) . '</td><td class="n">' . ($x['kgok'] && $x['kg'] > 0 ? $n3($x['kg']) : '') . '</td><td class="n"><b>' . ($u > 0 ? $n3($u) : ($x['uok'] ? '' : '?')) . '</b></td></tr>';
    }
    if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
    elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="5">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
    else $pagines = llistat_pagines($cap, $files, 46);
    llistat_sortida($pagines, $titol, '.ll tr{border-bottom:.15mm solid #000}');
    exit;
}
$w = ['c.`any` BETWEEN ? AND ?', 'c.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'c.alb_serie', $w, $p);   // (2.25) una o vàries sèries
$art = $rep ? 'l.lin_art' : 'COALESCE(l.lin_artp, l.lin_art)';
foreach (['art' => $art, 'cli' => 'c.alb_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
foreach (['cfab' => 'l.lin_cfab', 'prod' => 'l.lin_gru1', 'ruta' => 'COALESCE(c.alb_ruta, cl.cli_rut)', 'tip' => 'a.art_mod', 'obr' => 'a.art_rt', 'repr' => 'cl.cli_rep'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
if (($g['veh'] ?? '') !== '') { $w[] = 'cl.cli_veh = ?'; $p[] = (string)$g['veh']; }
$in = function (string $k, string $c) use (&$w, &$p, $g) { $v = array_values(array_filter(array_map('intval', (array)($g[$k] ?? [])))); if ($v) { $w[] = "$c IN (" . implode(',', array_fill(0, count($v), '?')) . ')'; $p = array_merge($p, $v); } };
$in('cli', 'c.alb_cli'); $in('gart', 'a.art_gru'); $in('gprod', 'l.lin_gru1');
filtre_grup_cam($g, 'cl.cli_gcli', "COALESCE(NULLIF(c.alb_veh, ''), cl.cli_veh)", $w, $p);   // 2.571
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'c.alb_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
$ord = ['grup' => 'MAX(a.art_gru), art', 'form' => 'MAX(a.art_blc), art', 'alfa' => 'des, art'][$g['ord'] ?? ''] ?? 'art';
$detGrup = !empty($g['detgrup']); $detVia = !$rep && !empty($g['detvia']);
// 2.361 (l'usuari: «a dalt quatre dates, inici i final, dos i dos, i servirà per fer les estadístiques»): segon període (des2 / fin2) = columnes per comparar
$d2a = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des2'] ?? '')) ? $g['des2'] : ''; $d2b = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin2'] ?? '')) ? $g['fin2'] : $d2a;
$dos = !$rep && $d2a !== ''; if ($dos) { $detVia = false; $titol = t('Estadística Producció'); } $rs2 = [];
$from = "FROM alblin l JOIN albcab c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli LEFT JOIN articles a ON a.art_cod = $art LEFT JOIN gprod gp ON gp.g_cod = l.lin_gru1
         WHERE " . implode(' AND ', $w) . " AND $art IS NOT NULL AND COALESCE(l.lin_can, 0) <> 0";
$err = ''; $rs = [];
try {
    if ($rep) $rs = q("SELECT $art art, MAX(COALESCE(a.art_des, l.lin_des)) des, c.alb_cli cli, MAX(cl.cli_raz) raz, MAX(cl.cli_nom) nom, SUM(l.lin_can) q $from GROUP BY $art, c.alb_cli ORDER BY 1", $p);
    else {
        $sqlP = "SELECT $art art, MAX(COALESCE(a.art_des, l.lin_des)) des, " . ($detGrup ? 'l.lin_gru1 gp, MAX(gp.g_des) gpd, ' : '') . ($detVia ? 'c.alb_via via, ' : '') . "SUM(l.lin_can) q $from GROUP BY " . ($detGrup ? 'l.lin_gru1, ' : '') . "$art" . ($detVia ? ', c.alb_via' : '') . ' ORDER BY ' . ($detGrup ? 'l.lin_gru1, ' : '') . $ord;
        $rs = q($sqlP, $p);
        if ($dos) $rs2 = q($sqlP, array_merge([(int)substr($d2a, 0, 4), (int)substr($d2b, 0, 4), $d2a, $d2b], array_slice($p, 4)));   // mateixos filtres, altres dates
    }
} catch (Throwable $e) { error_log('erpweb produccio: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $q0 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ','), '0'), '.');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$capBase = fn(int $n, string $cols) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div><div class="lsub">' . date('d/m/Y') . ' · ' . date('H:i') . '</div>'
    . '<div class="lemp"><b>' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 22)) . '</b><span>' . h(t('VIATGE')) . ' ' . h(implode(',', $vies)) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = [];
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs && !$rs2) $pagines = ['<div class="lfull">' . $capBase(1, '') . '<tr><td>' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
elseif ($dos) {
    // ---- 2.361 Estadística: dos períodes en columnes i la diferència ----
    $curt = fn($a, $b) => date('d/m/y', strtotime($a)) . ($b !== $a ? '–' . date('d/m/y', strtotime($b)) : '');
    $cols = '<colgroup><col style="width:14mm"><col><col style="width:26mm"><col style="width:26mm"><col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>'
          . '<th class="n">' . h($curt($des, $fin)) . '</th><th class="n">' . h($curt($d2a, $d2b)) . '</th><th class="n">' . h(t('Dif.')) . '</th></tr></thead>';
    $per = [];
    foreach ([1 => $rs, 2 => $rs2] as $i => $rr) foreach ($rr as $r) { $k = ($detGrup ? $r['gp'] : '') . '|' . $r['art'];
        $per[$k] ??= ['art' => $r['art'], 'des' => $r['des'], 'gp' => $r['gp'] ?? null, 'gpd' => $r['gpd'] ?? '', 1 => 0.0, 2 => 0.0]; $per[$k][$i] += (float)$r['q']; }
    uasort($per, fn($a, $b) => [(string)$a['gp'], (int)$a['art']] <=> [(string)$b['gp'], (int)$b['art']]);
    $files = []; $ant = null; $s = [1 => 0.0, 2 => 0.0]; $t = [1 => 0.0, 2 => 0.0];
    $fila = fn(string $cls, string $a, string $d, float $x1, float $x2) => '<tr' . ($cls ? ' class="' . $cls . '"' : '') . '><td>' . $a . '</td><td>' . $d . '</td><td class="n">' . $q0($x1) . '</td><td class="n">' . $q0($x2) . '</td><td class="n">' . $q0($x2 - $x1) . '</td></tr>';
    foreach ($per as $x) {
        if ($detGrup && $x['gp'] !== $ant) { if ($ant !== null) $files[] = $fila('lsub', '', h(t('Total grup')), $s[1], $s[2]); $files[] = '<tr class="lgrup"><td colspan="5">' . h($x['gp'] . ' - ' . $x['gpd']) . '</td></tr>'; $ant = $x['gp']; $s = [1 => 0.0, 2 => 0.0]; }
        foreach ([1, 2] as $i) { $s[$i] += $x[$i]; $t[$i] += $x[$i]; }
        $files[] = $fila('', h((string)$x['art']), h((string)$x['des']), $x[1], $x[2]);
    }
    if ($detGrup && $ant !== null) $files[] = $fila('lsub', '', h(t('Total grup')), $s[1], $s[2]);
    $files[] = $fila('ltot', '', h(t('TOTAL')), $t[1], $t[2]);
    $pagines = llistat_pagines(fn($n) => $capBase($n, $cols), $files, 52);
}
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
