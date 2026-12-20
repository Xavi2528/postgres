<?php
// Informe Z (com FACWIN InformeZ, opció 1): per cada botiga, una línia per Z amb els tiquets i el total (tic_tot + tpv_tmon) dels
// tiquets de les dates triades. La data és la del tancament de la Z (t24cie.num_fec) i la columna del costat, num_pend (com FACWIN).
// Opcions: dia = una línia per data i Z (data del tiquet) · sub = subtotal per dia · term = sota cada Z, el que ha fet cada terminal (t21lin).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$re = '/^\d{4}-\d{2}-\d{2}$/';
$des = preg_match($re, (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match($re, (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
$perDia = !empty($g['dia']); $sub = !empty($g['sub']); $term = !empty($g['term']);
$tdas = array_values(array_filter(array_map('intval', (array)($g['tda'] ?? [])), fn($x) => $x > 0));
$tur = (int)($g['tur'] ?? 0); $turNom = '';
$titol = t('Informe Z');
$err = ''; $rs = []; $noms = []; $terms = [];
try {
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    if ($tur > 0) { try { $turNom = trim((string)(q1('SELECT MAX(g_des) d FROM t49turno WHERE g_cod = ?', [$tur])['d'] ?? '')); } catch (Throwable $e) {} }
    $w = 'h.tienda > 0 AND h.tpv_fec BETWEEN ? AND ?'; $p = [$des, $fin];
    if ($tdas) { $w .= ' AND h.tienda IN (' . implode(',', array_fill(0, count($tdas), '?')) . ')'; $p = array_merge($p, $tdas); }
    // 2.347 (l'usuari): filtre de torn (t21cab.tpv_tur): només els tiquets d'aquest torn
    if ($tur > 0) { $w .= ' AND h.tpv_tur = ?'; $p[] = $tur; }
    $rs = q('SELECT x.*, c.num_fec, c.num_pend FROM (SELECT h.tienda, h.`any`, h.tpv_z, ' . ($perDia ? 'h.tpv_fec' : 'MAX(h.tpv_fec)') . ' tpv_fec, COUNT(h.tpv_doc) n,
                    SUM(' . tic_tot('h.') . ' + COALESCE(h.tpv_tmon,0)) imp FROM t21cab h WHERE ' . $w . '
                    GROUP BY h.tienda, h.`any`, h.tpv_z' . ($perDia ? ', h.tpv_fec' : '') . ') x
             LEFT JOIN t24cie c ON c.tienda = x.tienda AND c.`any` = x.`any` AND c.num_z = x.tpv_z', $p);
    // 2.862: el torn (o torns) dels tiquets de cada Z, a l'última columna
    $tNoms = []; $tZ = []; try { foreach (q('SELECT g_cod, MAX(g_des) d FROM t49turno GROUP BY g_cod') as $x) $tNoms[(int)$x['g_cod']] = trim((string)$x['d']); } catch (Throwable $e) {}
    foreach (q('SELECT DISTINCT h.tienda, h.`any`, h.tpv_z, ' . ($perDia ? 'h.tpv_fec' : "''") . ' f, h.tpv_tur t FROM t21cab h WHERE ' . $w . ' AND COALESCE(h.tpv_tur, 0) > 0 ORDER BY h.tpv_tur', $p) as $x)
        $tZ[$x['tienda'] . '|' . $x['any'] . '|' . $x['tpv_z'] . '|' . $x['f']][] = ($tNoms[(int)$x['t']] ?? '') !== '' ? $tNoms[(int)$x['t']] : t('Torn') . ' ' . (int)$x['t'];
    foreach ($rs as &$r) {
        $r['torn'] = implode(' + ', $tZ[$r['tienda'] . '|' . $r['any'] . '|' . $r['tpv_z'] . '|' . ($perDia ? $r['tpv_fec'] : '')] ?? []);
        $r['f'] = (!$perDia && !empty($r['num_fec'])) ? (string)$r['num_fec'] : (string)$r['tpv_fec'];   // com FACWIN: data de la Z, si no la del tiquet
        $r['cai'] = $perDia ? '' : trim((string)($r['num_pend'] ?? ''));
    } unset($r);
    // 2.290 (01/12/2026, l'usuari: «en el listado de tienda en Z no salen las tiendas que marcamos»): cada botiga marcada surt sempre,
    // encara que no tingui cap Z en aquestes dates (línia «Sense Z» a 0)
    $amb = array_flip(array_map(fn($r) => (int)$r['tienda'], $rs));
    foreach ($tdas as $td) if (!isset($amb[$td])) $rs[] = ['tienda' => $td, 'any' => '', 'tpv_z' => '', 'f' => '', 'cai' => '', 'n' => 0, 'imp' => 0, 'buida' => 1];
    usort($rs, fn($a, $b) => [$a['tienda'], $a['f'], $a['any'], $a['tpv_z']] <=> [$b['tienda'], $b['f'], $b['any'], $b['tpv_z']]);
    if ($term && $rs) {      // diners i tiquets de cada terminal a cada Z (tota la Z, com FACWIN)
        // amb torn: només les línies dels tiquets d'aquest torn
        foreach (q('SELECT l.tienda, l.`any`, l.tpv_z, l.tpv_term, COUNT(DISTINCT l.tpv_doc) n, SUM(COALESCE(l.tpv_imp,0)) imp FROM t21lin l
                    JOIN (SELECT DISTINCT h.tienda, h.`any`, h.tpv_z FROM t21cab h WHERE ' . $w . ') z ON z.tienda = l.tienda AND z.`any` = l.`any` AND z.tpv_z = l.tpv_z'
                    . ($tur > 0 ? ' JOIN t21cab c2 ON c2.tienda = l.tienda AND c2.`any` = l.`any` AND c2.tpv_z = l.tpv_z AND c2.tpv_doc = l.tpv_doc AND c2.tpv_tur = ' . $tur : '') . '
                    GROUP BY l.tienda, l.`any`, l.tpv_z, l.tpv_term ORDER BY l.tpv_term', $p) as $x)
            if ((float)$x['imp'] != 0 || (int)$x['n']) $terms[$x['tienda'] . '|' . $x['any'] . '|' . $x['tpv_z']][] = $x;
    }
} catch (Throwable $e) { error_log('erpweb llistz: ' . $e->getMessage()); $err = motivo_bd($e); }

$en = fn($x) => number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cols = '<colgroup><col style="width:14mm"><col style="width:16mm"><col style="width:12mm"><col><col style="width:22mm"><col style="width:28mm"><col style="width:30mm"></colgroup>'
      . '<thead><tr><th class="n">' . h(t('Num. Z')) . '</th><th></th><th></th><th>' . h(t('Data')) . '</th><th class="n">' . h(t('Nº Tiq.')) . '</th><th class="n">' . h(t('Total')) . '</th><th>' . h(t('Torn')) . '</th></tr></thead>';
$cap = fn(int $pag) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Del') . ' ' . $dia($des) . ' ' . t('al') . ' ' . $dia($fin) . ($tur > 0 ? ' · ' . t('Torn') . ' ' . $tur . ($turNom !== '' ? ' ' . $turNom : '') : '')) . '</span></div>'
    . '<div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $pag . '</div><table class="ll">' . $cols . '<tbody>';

$files = []; $tdaAnt = null; $fAnt = null; $tN = 0; $tI = 0.0; $sN = 0; $sI = 0.0; $gN = 0; $gI = 0.0; $nTdas = 0;
$tancaDia = function () use (&$files, &$sN, &$sI, &$fAnt, $en, $dia, $sub) {
    if ($sub && $fAnt !== null) $files[] = '<tr class="lsub"><td colspan="3"></td><td>' . h(t('Subtotal') . ' ' . $dia($fAnt)) . '</td><td class="n">' . $sN . '</td><td class="n">' . $en($sI) . '</td><td></td></tr>';
    $sN = 0; $sI = 0.0;
};
$tancaTda = function () use (&$files, &$tN, &$tI, $en) { $files[] = '<tr class="ltot"><td colspan="3"></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $tN . '</td><td class="n">' . $en($tI) . '</td><td></td></tr>'; $tN = 0; $tI = 0.0; };
foreach ($rs as $r) {
    $tda = (int)$r['tienda'];
    if ($tda !== $tdaAnt) {
        if ($tdaAnt !== null) { $tancaDia(); $tancaTda(); }
        $files[] = '<tr class="lgrup"><td colspan="7">' . h($tda . '  -  ' . ($noms[$tda] ?? t('Botiga') . ' ' . $tda)) . '</td></tr>';
        $tdaAnt = $tda; $fAnt = null; $nTdas++;
    }
    if (!empty($r['buida'])) { $files[] = '<tr><td colspan="3"></td><td>' . h(t('Sense Z en aquestes dates')) . '</td><td class="n">0</td><td class="n">' . $en(0) . '</td><td></td></tr>'; continue; }   // 2.290
    if ($r['f'] !== $fAnt) { if ($fAnt !== null) $tancaDia(); $fAnt = $r['f']; }
    $files[] = '<tr><td class="n">' . h((string)$r['tpv_z']) . '</td><td class="n">' . h($r['cai']) . '</td><td></td><td>' . h($dia($r['f'])) . '</td><td class="n">' . (int)$r['n'] . '</td><td class="n">' . $en($r['imp']) . '</td><td>' . h($r['torn']) . '</td></tr>';
    foreach ($terms[$tda . '|' . $r['any'] . '|' . $r['tpv_z']] ?? [] as $x)
        $files[] = '<tr class="lterm"><td></td><td></td><td></td><td>' . h(t('Terminal') . ' ' . $x['tpv_term']) . '</td><td class="n">' . (int)$x['n'] . '</td><td class="n">' . $en($x['imp']) . '</td><td></td></tr>';
    $n = (int)$r['n']; $i = (float)$r['imp'];
    $tN += $n; $tI += $i; $sN += $n; $sI += $i; $gN += $n; $gI += $i;
}
if ($tdaAnt !== null) { $tancaDia(); $tancaTda(); }
if ($nTdas > 1 || ($sub && $rs)) $files[] = '<tr class="ltot"><td colspan="3"></td><td>' . h(t('TOTAL GENERAL')) . '</td><td class="n">' . $gN . '</td><td class="n">' . $en($gI) . '</td><td></td></tr>';

$pagines = llistat_pagines($cap, $files, 54);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="7">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll tr.lterm td{font-style:italic;color:#333}.ll tr.lgrup td{padding-left:20mm}');
