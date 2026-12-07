<?php
// Impressió dels llistats de fabricacio.php (FACWIN Fabricacio.pas, modes 5-8). Filtres sobre les línies d'albarà (alblin) com FACWIN.
//   dev:  Devolucions — SUM(lin_dev) per article × client (8 clients per full, com el Llistat de Repartiment).
//   car:  Càrrega Vehicle — SUM(lin_can) per vehicle (lin_veh); cada vehicle comença full, article × client.
//   inc:  Incidències — línies amb lin_car / lin_enc / lin_env = 'S'; resum per article o detallat (albarà, client, import).
//   info: Informació Article — cada línia (data, albarà, client, viatge, quantitat o devolució) agrupada per article amb total.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
serie_privada();
//   est:  Estadística Producció — producció (lin_artp, sense càrrecs ni línies de comanda lin_numc) de fins a 4 períodes en columnes;
//         "Comparar amb devolucions" = període 1 i 2 amb quantitat, devolució i diferència (a FACWIN, "Comparar Empresa" amb una altra empresa/any).
//   enc:  Encàrrecs amb Text — taula cargos (codi, descripció, quantitat, client, data, albarà; títol i 3 línies de text).
$g = $_GET; $m = in_array($g['m'] ?? '', ['dev', 'car', 'inc', 'info', 'est', 'enc'], true) ? $g['m'] : 'dev';
if ($m === 'est') { $g['des'] = $g['des1'] ?? ''; $g['fin'] = $g['fin1'] ?? ''; }
$tipInc = ['car' => ['lin_car', 'Càrrec'], 'enc' => ['lin_enc', 'Encàrrec'], 'env' => ['lin_env', 'Envasat']][$g['tipus'] ?? 'car'] ?? ['lin_car', 'Càrrec'];
$titol = match ($m) { 'dev' => t('Llistat Devolucions'), 'car' => t('Llistat Càrrega Vehicle'), 'inc' => t('Llistat') . ' ' . t($tipInc[1]), 'est' => t('Estadística Producció'), 'enc' => t('Llistat Encàrrecs amb Text'), default => t('Informació Article') };
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
$w = ['l.`any` BETWEEN ? AND ?', 'l.lin_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'l.lin_serie', $w, $p);   // (2.25) una o vàries sèries
foreach (['art' => 'l.lin_art', 'cli' => 'l.lin_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
foreach (['prod' => 'l.lin_gru1', 'ruta' => 'l.lin_rut'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
if (($g['veh'] ?? '') !== '') { $w[] = 'l.lin_veh = ?'; $p[] = (string)$g['veh']; }
$in = function (string $k, string $c) use (&$w, &$p, $g) { $v = array_values(array_filter(array_map('intval', (array)($g[$k] ?? [])))); if ($v) { $w[] = "$c IN (" . implode(',', array_fill(0, count($v), '?')) . ')'; $p = array_merge($p, $v); } };
$in('cli', 'l.lin_cli'); $in('gart', 'a.art_gru');
filtre_grup_cam($g, 'cl.cli_gcli', "COALESCE(NULLIF(l.lin_veh, ''), cl.cli_veh)", $w, $p);   // 2.571
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'l.lin_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
if ($m === 'inc') $w[] = 'l.' . $tipInc[0] . " = 'S'";
$qcol = ($m === 'dev' || ($m === 'info' && ($g['tipus'] ?? '') === 'dev')) ? 'l.lin_dev' : 'l.lin_can';
if ($m !== 'inc') $w[] = "COALESCE($qcol, 0) <> 0";
$from = 'FROM alblin l LEFT JOIN articles a ON a.art_cod = l.lin_art LEFT JOIN clients cl ON cl.cli_cod = l.lin_cli WHERE ' . implode(' AND ', $w);
$detInc = $m === 'inc' && !empty($g['det']);
$err = ''; $rs = []; $per = [];
$dt = fn($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g[$k] ?? '')) ? $g[$k] : null;
if ($m === 'est') {
    // Períodes: 1 i 2 sempre; 3 i 4 si estan marcats (amb "Comparar" només 1 i 2).
    for ($i = 1; $i <= 4; $i++) if (($i <= 2 || (!empty($g['per' . $i]) && empty($g['comp']))) && ($d = $dt('des' . $i))) $per[$i] = [$d, $dt('fin' . $i) ?? $d];
}
try {
    if ($m === 'enc') {
        $we = ['c.`any` BETWEEN ? AND ?', 'c.lin_fec BETWEEN ? AND ?']; $pe = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
        if ((int)($g['cli_i'] ?? 0)) { $we[] = 'c.lin_cli >= ?'; $pe[] = (int)$g['cli_i']; } if ((int)($g['cli_f'] ?? 0)) { $we[] = 'c.lin_cli <= ?'; $pe[] = (int)$g['cli_f']; }
        filtre_grup_cam($g, 'cl.cli_gcli', '', $we, $pe);   // 2.571
        $rs = q('SELECT c.*, cl.cli_raz FROM cargos c LEFT JOIN clients cl ON cl.cli_cod = c.lin_cli WHERE ' . implode(' AND ', $we) . ' ORDER BY '
            . (['des' => 'c.lin_des', 'cli' => 'cl.cli_raz, c.lin_art'][$g['ord'] ?? ''] ?? 'c.lin_fec, c.lin_art'), $pe);
    } elseif ($m === 'est') {
        $art = 'COALESCE(l.lin_artp, l.lin_art)'; $detGrup = !empty($g['detgrup']);
        $w0 = array_slice($w, 2, -1); $p0 = array_slice($p, 4);   // filtres sense les dates ni "quantitat <> 0"
        $from0 = "FROM alblin l LEFT JOIN articles a ON a.art_cod = $art LEFT JOIN clients cl ON cl.cli_cod = l.lin_cli LEFT JOIN gprod gp ON gp.g_cod = l.lin_gru1
                  WHERE l.`any` BETWEEN ? AND ? AND l.lin_fec BETWEEN ? AND ?" . ($w0 ? ' AND ' . implode(' AND ', $w0) : '') . " AND $art IS NOT NULL AND COALESCE(l.lin_car, '') <> 'S' AND COALESCE(l.lin_numc, 0) = 0";
        foreach ($per as $i => [$d1, $d2])
            foreach (q("SELECT $art art, MAX(COALESCE(a.art_des, l.lin_des)) des, " . ($detGrup ? 'COALESCE(l.lin_gru1, 0)' : '0') . " gp, MAX(gp.g_des) gpd, SUM(l.lin_can) q, SUM(l.lin_dev) d $from0 GROUP BY 3, 1",
                         array_merge([(int)substr($d1, 0, 4), (int)substr($d2, 0, 4), $d1, $d2], $p0)) as $r) {
                $k = $r['gp'] . '|' . $r['art'];
                $rs[$k] ??= ['art' => (int)$r['art'], 'des' => $r['des'], 'gp' => (int)$r['gp'], 'gpd' => (string)$r['gpd'], 'q' => [], 'd' => []];
                $rs[$k]['q'][$i] = (float)$r['q']; $rs[$k]['d'][$i] = (float)$r['d'];
            }
        uasort($rs, fn($a, $b) => [$a['gp'], $a['art']] <=> [$b['gp'], $b['art']]);
    } else
    $rs = match (true) {
        $m === 'dev' => q("SELECT l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_cli cli, SUM(l.lin_dev) q $from GROUP BY l.lin_art, l.lin_cli ORDER BY 1", $p),
        $m === 'car' => !empty($g['cam']) ? q("SELECT COALESCE(NULLIF(l.lin_veh, ''), cl.cli_veh, '') veh, l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_cli cli, SUM(l.lin_can) q $from GROUP BY 1, l.lin_art, l.lin_cli ORDER BY 1, 2", $p)
            : q("SELECT COALESCE(l.lin_veh, '') veh, l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_cli cli, SUM(l.lin_can) q $from GROUP BY l.lin_veh, l.lin_art, l.lin_cli ORDER BY 1, 2", $p),
        $detInc => q("SELECT l.lin_clave clave, l.lin_serie serie, l.lin_doc doc, l.lin_cli cli, cl.cli_raz raz, l.lin_art art, COALESCE(a.art_des, l.lin_des) des, l.lin_can q, l.lin_imp imp $from ORDER BY " . (($g['ord'] ?? 'cli') === 'alb' ? 'l.lin_clave, l.lin_art' : 'l.lin_cli, l.lin_art'), $p),
        $m === 'inc' => q("SELECT l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, SUM(l.lin_can) q $from GROUP BY l.lin_art ORDER BY 1", $p),
        default => q("SELECT l.lin_art art, COALESCE(a.art_des, l.lin_des) des, l.lin_fec fec, l.lin_serie serie, l.lin_doc doc, l.lin_cli cli, cl.cli_raz raz, l.lin_via via, $qcol q $from ORDER BY l.lin_art, l.lin_fec, "
                     . (!empty($g['percli']) ? 'l.lin_cli, l.lin_via, l.lin_serie, l.lin_doc' : 'l.lin_serie, l.lin_doc'), $p),
    };
} catch (Throwable $e) { error_log('erpweb fabricacio: ' . $e->getMessage()); $err = motivo_bd($e); }
$emp = ficha_empresa(); $q0 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$e2 = fn($x) => number_format((float)$x, 2, ',', '.');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$filtre = trim((($g['ruta'] ?? '') !== '' ? t('Ruta') . ' ' . (int)$g['ruta'] . '  ' : '') . ($vies ? t('VIATGE') . ' ' . implode(',', $vies) : ''));
$cap = fn(int $n, string $cols, string $sub = '') => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div><div class="lsub">' . date('d/m/Y') . ' · ' . date('H:i') . '</div>'
    . '<div class="lemp"><b>' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 22)) . '</b><span>' . h(trim($sub . '  ' . $filtre)) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = [];
// Article × client (8 clients per full), com el Llistat de Repartiment de FACWIN (QReparto).
$matriu = function (array $files0, string $sub) use (&$pagines, $cap, $q0) {
    $arts = []; $clis = []; $q = [];
    foreach ($files0 as $r) { $arts[(int)$r['art']] = $r['des']; $clis[(int)$r['cli']] = true; $q[(int)$r['art']][(int)$r['cli']] = ($q[(int)$r['art']][(int)$r['cli']] ?? 0) + (float)$r['q']; }
    ksort($arts); ksort($clis);
    foreach (array_chunk(array_keys($clis), 8) as $cc) {
        $cols = '<colgroup><col style="width:12mm"><col style="width:52mm">' . str_repeat('<col>', count($cc)) . '<col></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>';
        foreach ($cc as $c) $cols .= '<th class="n">' . $c . '</th>';
        $cols .= '<th class="n">' . h(t('Total')) . '</th></tr></thead>';
        $files = [];
        foreach ($arts as $a => $d) {
            $t = 0.0; $f = '<tr><td>' . $a . '</td><td>' . h((string)$d) . '</td>';
            foreach ($cc as $c) { $v = $q[$a][$c] ?? 0; $t += $v; $f .= '<td class="n">' . ($v ? $q0($v) : '-----') . '</td>'; }
            if ($t) $files[] = $f . '<td class="n"><b>' . $q0(array_sum($q[$a])) . '</b></td></tr>';
        }
        $ini = count($pagines);
        foreach (llistat_pagines(fn($n) => $cap($ini + $n, $cols, $sub), $files, 46) as $pg) $pagines[] = $pg;
    }
};
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1, '') . '<tr><td>' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
elseif ($m === 'enc') {
    // Com QRepLisCar: Codi, Descripció, Quan., Client, Data, Alb.; a sota el títol i les 3 línies de text.
    $cols = '<colgroup><col style="width:14mm"><col style="width:62mm"><col style="width:16mm"><col><col style="width:22mm"><col style="width:20mm"></colgroup><thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quan.')) . '</th><th>' . h(t('Client')) . '</th><th>' . h(t('Data')) . '</th><th>' . h(t('Alb.')) . '</th></tr></thead>';
    $files = [];
    foreach ($rs as $r) {
        $txt = '';
        foreach (['lin_tit', 'lin_des1', 'lin_des2', 'lin_des3'] as $k) if (trim((string)($r[$k] ?? '')) !== '') $txt .= '<div' . ($k === 'lin_tit' ? ' style="font-weight:bold"' : ' style="padding-left:8mm"') . '>' . h((string)$r[$k]) . '</div>';
        $files[] = '<tr' . ($txt ? ' style="border-bottom:0"' : '') . '><td>' . h((string)$r['lin_art']) . '</td><td>' . h((string)$r['lin_des']) . '</td><td class="n">' . $q0($r['lin_can']) . '</td><td>' . h(mb_substr((string)($r['cli_raz'] ?? $r['lin_cli']), 0, 30)) . '</td><td>' . ($r['lin_fec'] ? date('d/m/Y', strtotime((string)$r['lin_fec'])) : '') . '</td><td>' . h(trim($r['lin_serie'] . ' ' . $r['lin_doc'])) . '</td></tr>';
        if ($txt) $files[] = '<tr><td></td><td colspan="5">' . $txt . '</td></tr>';
    }
    $pagines = llistat_pagines(fn($n) => $cap($n, $cols), $files, 40);
} elseif ($m === 'est') {
    // Una columna per període (Quant.1..4); amb "Comparar": Quant.1, Devol.1, Quant.2, Devol.2 i Diferència (Quant.1 - Quant.2).
    $comp = !empty($g['comp']); $detGrup = !empty($g['detgrup']);
    $heads = []; foreach ($per as $i => $_) { $heads[] = [$i, 'q', t('Quant.') . $i]; if ($comp) $heads[] = [$i, 'd', t('Devol.') . ' ' . $i]; }
    if ($comp) $heads[] = [0, 'dif', t('Diferència')];
    $cols = '<colgroup><col style="width:14mm"><col>' . str_repeat('<col style="width:20mm">', count($heads)) . '</colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>';
    foreach ($heads as [, , $txt]) $cols .= '<th class="n">' . h($txt) . '</th>';
    $cols .= '</tr></thead>';
    $files = []; $ant = null; $tot = []; $sub = [];
    $val = fn($x, $i, $c) => $c === 'dif' ? ($x['q'][1] ?? 0) - ($x['q'][2] ?? 0) : ($x[$c][$i] ?? 0);
    $filaTot = function (string $etq, array $s, string $cls) use ($heads, $q0) { $f = '<tr class="' . $cls . '"><td></td><td>' . h($etq) . '</td>'; foreach ($heads as $k => $_) $f .= '<td class="n">' . $q0($s[$k] ?? 0) . '</td>'; return $f . '</tr>'; };
    foreach ($rs as $x) {
        $hiHa = false; foreach ($heads as [$i, $c]) if ($c !== 'dif' && $val($x, $i, $c) != 0) $hiHa = true;
        if (!$hiHa) continue;
        if ($detGrup && $x['gp'] !== $ant) { if ($ant !== null) $files[] = $filaTot(t('Total grup'), $sub, 'lsub'); $files[] = '<tr class="lgrup"><td colspan="' . (2 + count($heads)) . '">' . h($x['gp'] . ' - ' . $x['gpd']) . '</td></tr>'; $ant = $x['gp']; $sub = []; }
        $f = '<tr><td>' . $x['art'] . '</td><td>' . h((string)$x['des']) . '</td>';
        foreach ($heads as $k => [$i, $c]) { $v = $val($x, $i, $c); $sub[$k] = ($sub[$k] ?? 0) + $v; $tot[$k] = ($tot[$k] ?? 0) + $v; $f .= '<td class="n">' . $q0($v) . '</td>'; }
        $files[] = $f . '</tr>';
    }
    if ($detGrup && $ant !== null) $files[] = $filaTot(t('Total grup'), $sub, 'lsub');
    $files[] = $filaTot(t('TOTAL'), $tot, 'ltot');
    $rang = []; foreach ($per as $i => [$d1, $d2]) $rang[] = $i . ': ' . date('d/m/Y', strtotime($d1)) . ' - ' . date('d/m/Y', strtotime($d2));
    $pagines = llistat_pagines(fn($n) => $cap($n, $cols, implode('   ', $rang)), $files, 50);
}
elseif ($m === 'dev') $matriu($rs, '');
elseif ($m === 'car') {
    $noms = f_veh(); $per = [];
    foreach ($rs as $r) $per[(string)$r['veh']][] = $r;
    foreach ($per as $v => $files0) $matriu($files0, t('Vehicle') . ': ' . ($v === '' ? '—' : $v . '  ' . ($noms[$v] ?? '')));
} elseif ($m === 'inc') {
    if ($detInc) {
        $cols = '<colgroup><col style="width:24mm"><col style="width:12mm"><col style="width:40mm"><col style="width:12mm"><col><col style="width:18mm"><col style="width:20mm"></colgroup><thead><tr><th>' . h(t('Albarà')) . '</th><th class="n">' . h(t('Client')) . '</th><th></th><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quant.')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead>';
        $files = []; $tq = 0.0; $ti = 0.0;
        foreach ($rs as $r) { $tq += (float)$r['q']; $ti += (float)$r['imp'];
            $files[] = '<tr><td>' . h(trim($r['serie'] . ' ' . $r['doc'])) . '</td><td class="n">' . (int)$r['cli'] . '</td><td>' . h(mb_substr((string)$r['raz'], 0, 22)) . '</td><td>' . (int)$r['art'] . '</td><td>' . h((string)$r['des']) . '</td><td class="n">' . $q0($r['q']) . '</td><td class="n">' . $e2($r['imp']) . '</td></tr>'; }
        $files[] = '<tr class="ltot"><td colspan="5">' . h(t('TOTAL')) . '</td><td class="n">' . $q0($tq) . '</td><td class="n">' . $e2($ti) . '</td></tr>';
    } else {
        $cols = '<colgroup><col style="width:14mm"><col><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quant.')) . '</th></tr></thead>';
        $files = []; $tq = 0.0;
        foreach ($rs as $r) { $tq += (float)$r['q']; $files[] = '<tr><td>' . (int)$r['art'] . '</td><td>' . h((string)$r['des']) . '</td><td class="n">' . $q0($r['q']) . '</td></tr>'; }
        $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $q0($tq) . '</td></tr>';
    }
    $pagines = llistat_pagines(fn($n) => $cap($n, $cols), $files, 52);
} else {
    // Informació Article: una capçalera per article, les seves línies i el total; amb "Salt de Pàgina" cada article comença full.
    $cols = '<colgroup><col style="width:22mm"><col style="width:24mm"><col style="width:12mm"><col><col style="width:12mm"><col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Albarà')) . '</th><th class="n">' . h(t('Client')) . '</th><th></th><th class="n">' . h(t('V.')) . '</th><th class="n">' . h(t(($g['tipus'] ?? '') === 'dev' ? 'Devol.' : 'Quantitat')) . '</th></tr></thead>';
    $grups = [];
    foreach ($rs as $r) $grups[(int)$r['art']][] = $r;
    $files = []; $salt = !empty($g['salt']);
    foreach ($grups as $a => $ls) {
        $bloc = ['<tr class="lgrup"><td colspan="6">' . $a . ' - ' . h((string)$ls[0]['des']) . '</td></tr>']; $t = 0.0;
        foreach ($ls as $r) { $t += (float)$r['q'];
            $bloc[] = '<tr><td>' . date('d/m/Y', strtotime((string)$r['fec'])) . '</td><td>' . h(trim($r['serie'] . ' ' . $r['doc'])) . '</td><td class="n">' . (int)$r['cli'] . '</td><td>' . h(mb_substr((string)$r['raz'], 0, 30)) . '</td><td class="n">' . h((string)$r['via']) . '</td><td class="n">' . $q0($r['q']) . '</td></tr>'; }
        $bloc[] = '<tr class="lsub"><td colspan="5">' . h(t('Total')) . ' ' . $a . '</td><td class="n">' . $q0($t) . '</td></tr>';
        if ($salt) { $ini = count($pagines); foreach (llistat_pagines(fn($n) => $cap($ini + $n, $cols), $bloc, 52) as $pg) $pagines[] = $pg; }
        else array_push($files, ...$bloc);
    }
    if (!$salt) $pagines = llistat_pagines(fn($n) => $cap($n, $cols), $files, 52);
}
/** Noms dels vehicles (g_mat => g_des). */
function f_veh(): array { $o = []; try { foreach (q('SELECT g_mat, g_des FROM vehiculo') as $r) $o[(string)$r['g_mat']] = (string)$r['g_des']; } catch (Throwable $e) {} return $o; }
llistat_sortida($pagines, $titol, '.ll tr{border-bottom:.15mm solid #000}' . (in_array($m, ['dev', 'car'], true) ? '.ll td,.ll th{border-bottom:.15mm solid #555}' : ''));
