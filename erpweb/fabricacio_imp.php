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
$g = $_GET; $m = in_array($g['m'] ?? '', ['dev', 'car', 'inc', 'info'], true) ? $g['m'] : 'dev';
$tipInc = ['car' => ['lin_car', 'Càrrec'], 'enc' => ['lin_enc', 'Encàrrec'], 'env' => ['lin_env', 'Envasat']][$g['tipus'] ?? 'car'] ?? ['lin_car', 'Càrrec'];
$titol = match ($m) { 'dev' => t('Llistat Devolucions'), 'car' => t('Llistat Càrrega Vehicle'), 'inc' => t('Llistat') . ' ' . t($tipInc[1]), default => t('Informació Article') };
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
$w = ['l.`any` BETWEEN ? AND ?', 'l.lin_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
if (empty($g['totes']) && ($s = preg_replace('/[^A-Za-z0-9]/', '', (string)($g['serie'] ?? ''))) !== '') { $w[] = 'l.lin_serie = ?'; $p[] = $s; }
foreach (['art' => 'l.lin_art', 'cli' => 'l.lin_cli'] as $k => $c) { if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; } }
foreach (['prod' => 'l.lin_gru1', 'ruta' => 'l.lin_rut'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
if (($g['veh'] ?? '') !== '') { $w[] = 'l.lin_veh = ?'; $p[] = (string)$g['veh']; }
$in = function (string $k, string $c) use (&$w, &$p, $g) { $v = array_values(array_filter(array_map('intval', (array)($g[$k] ?? [])))); if ($v) { $w[] = "$c IN (" . implode(',', array_fill(0, count($v), '?')) . ')'; $p = array_merge($p, $v); } };
$in('cli', 'l.lin_cli'); $in('gart', 'a.art_gru');
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'l.lin_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
if ($m === 'inc') $w[] = 'l.' . $tipInc[0] . " = 'S'";
$qcol = ($m === 'dev' || ($m === 'info' && ($g['tipus'] ?? '') === 'dev')) ? 'l.lin_dev' : 'l.lin_can';
if ($m !== 'inc') $w[] = "COALESCE($qcol, 0) <> 0";
$from = 'FROM alblin l LEFT JOIN articles a ON a.art_cod = l.lin_art LEFT JOIN clients cl ON cl.cli_cod = l.lin_cli WHERE ' . implode(' AND ', $w);
$detInc = $m === 'inc' && !empty($g['det']);
$err = ''; $rs = [];
try {
    $rs = match (true) {
        $m === 'dev' => q("SELECT l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_cli cli, SUM(l.lin_dev) q $from GROUP BY l.lin_art, l.lin_cli ORDER BY 1", $p),
        $m === 'car' => q("SELECT COALESCE(l.lin_veh, '') veh, l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, l.lin_cli cli, SUM(l.lin_can) q $from GROUP BY l.lin_veh, l.lin_art, l.lin_cli ORDER BY 1, 2", $p),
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
