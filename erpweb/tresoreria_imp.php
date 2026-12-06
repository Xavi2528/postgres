<?php
// Botigues Tresoreria (m=tes) i Botigues Desquadrament (m=des), com els informes de FACWIN (captures de l'usuari, 21/11/2026).
// Font: t24cie (tancament de cada Z) i t42mov (moviments de caixa, amb el nom del tipus de t41tip de la botiga).
//   Tresoreria, per Z: saldo anterior + efectiu, crèdit, * A Compte (tic_por), la suma de cada tipus de moviment (+ entrada, - sortida,
//   sense signe = només informa: targeta...), TOTAL (tot_cai), SORTIDA (tic_sal), SALDO (tot_sal), CANVI (tic_can) i QUADRAMENT.
//   Desquadrament, una línia per Z: vendes, crèdit, T.Caixa, targeta (moviments tipus 2), sortida, T Sortida (moviments tipus 1),
//   Total S, canvi, QUADRA. (= -tic_cua: el que sobra en positiu) i Real; totals per botiga amb C.POSITIU / C.NEGATIU / RESTA.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $m = ($g['m'] ?? '') === 'des' ? 'des' : 'tes';
$re = '/^\d{4}-\d{2}-\d{2}$/';
$des = preg_match($re, (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match($re, (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
$tdas = array_values(array_filter(array_map('intval', (array)($g['tda'] ?? [])), fn($x) => $x > 0));
$titol = t($m === 'des' ? 'Informe Desquadrament' : 'Informe Tresoreria');
$en = fn($x) => number_format((float)$x, 2, '.', ',');
$e0 = fn($x) => ($x === null || abs((float)$x) < 0.005) ? '' : number_format((float)$x, 2, '.', ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
define('EFE_T', 'CASE WHEN COALESCE(h.tpv_efe,0) < ' . tic_tot('h.') . ' THEN GREATEST(COALESCE(h.tpv_efe,0),0) ELSE ' . tic_tot('h.') . ' END');

$err = ''; $zs = []; $noms = []; $movs = []; $efe = []; $treb = [];
try {
    foreach (q('SELECT em_cod, em_nom FROM t49ten') as $r) $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']);
    try { foreach (q('SELECT g_cod, g_des FROM trabajo') as $r) $treb[(int)$r['g_cod']] = trim((string)$r['g_des']); } catch (Throwable $e) {}
    $w = 'c.tienda > 0 AND c.num_fec BETWEEN ? AND ?'; $p = [$des, $fin];
    if ($tdas) { $w .= ' AND c.tienda IN (' . implode(',', array_fill(0, count($tdas), '?')) . ')'; $p = array_merge($p, $tdas); }
    $zs = q("SELECT c.* FROM t24cie c WHERE $w ORDER BY c.tienda, " . ($m === 'des' && !empty($g['ord']) ? 'c.tic_cua DESC, ' : '') . 'c.num_fec, c.`any`, c.num_z', $p);
    if ($zs) {
        // moviments de cada Z, sumats per tipus (el nom, el del tipus de la botiga; si no en té, el del moviment)
        foreach (q("SELECT m.tienda, m.`any`, m.g_numz z, m.g_cod, m.g_tip, SUM(COALESCE(m.g_imp,0)) i, MAX(m.g_des) d, MAX(tp.g_des) dt
                    FROM t42mov m JOIN t24cie c ON c.tienda = m.tienda AND c.`any` = m.`any` AND c.num_z = m.g_numz
                    LEFT JOIN (SELECT tienda, g_cod, MAX(g_des) g_des FROM t41tip GROUP BY tienda, g_cod) tp ON tp.tienda = m.tienda AND tp.g_cod = m.g_cod
                    WHERE $w GROUP BY m.tienda, m.`any`, m.g_numz, m.g_cod, m.g_tip ORDER BY m.g_cod, m.g_tip", $p) as $x)
            $movs[$x['tienda'] . '|' . $x['any'] . '|' . $x['z']][] = $x;
        // efectiu de les Z que no el porten al tancament (les tancades al tpvweb): el dels tiquets
        foreach (q('SELECT h.tienda, h.`any`, h.tpv_z z, SUM(' . EFE_T . ") e FROM t21cab h JOIN t24cie c ON c.tienda = h.tienda AND c.`any` = h.`any` AND c.num_z = h.tpv_z
                    WHERE $w AND c.tic_efe IS NULL GROUP BY h.tienda, h.`any`, h.tpv_z", $p) as $x) $efe[$x['tienda'] . '|' . $x['any'] . '|' . $x['z']] = (float)$x['e'];
    }
} catch (Throwable $e) { error_log('erpweb tresoreria: ' . $e->getMessage()); $err = motivo_bd($e); }
$nomT = fn(int $t) => $t . ' - ' . ($noms[$t] ?? t('Botiga') . ' ' . $t);
$qua = fn($c) => (float)$c['tic_can'] == 0 ? '' : t((float)$c['tic_cua'] > 0 ? 'QUADRAMENT NEGATIU' : 'QUADRAMENT POSITIU');

$files = [];
if ($m === 'tes') {
    // ---------------- Informe Tresoreria: un bloc per Z ----------------
    $cols = '<colgroup><col style="width:52mm"><col style="width:8mm"><col style="width:26mm"><col></colgroup>';
    $cap = fn(int $n) => '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll tes">' . $cols . '<tbody>';
    $fl = fn($et, $sg, $v, $cl = '') => '<tr' . ($cl ? ' class="' . $cl . '"' : '') . '><td>' . h($et) . '</td><td>' . h($sg) . '</td><td class="n">' . $v . '</td><td></td></tr>';
    $acum = [];
    foreach ($zs as $c) {
        $k = $c['tienda'] . '|' . $c['any'] . '|' . $c['num_z']; $tda = (int)$c['tienda'];
        $ef = $c['tic_efe'] !== null ? (float)$c['tic_efe'] : ($efe[$k] ?? 0.0);
        $a = &$acum[$tda]; $a ??= ['n' => 0, 'tic' => 0, 'ven' => 0.0, 'efe' => 0.0, 'cre' => 0.0, 'sal' => 0.0, 'mov' => []];
        $a['n']++; $a['tic'] += (int)$c['num_tic']; $a['ven'] += (float)$c['tic_tot']; $a['efe'] += $ef; $a['cre'] += (float)$c['tic_cre']; $a['sal'] += (float)$c['tic_sal'];
        $files[] = '<tr class="tcap"><td colspan="4">' . h(t('INFORME TRESORERIA')) . '</td></tr>';
        $files[] = '<tr class="lgrup"><td colspan="4">' . h($nomT($tda)) . '</td></tr>';
        $files[] = '<tr><td colspan="4"><b>' . h(t('NUM. Z')) . ':</b> ' . (int)$c['num_z'] . ' &nbsp; ' . h($dia((string)$c['num_fec'])) . '</td></tr>';
        $files[] = '<tr><td colspan="4"><b>' . h(t('TIQUETS')) . ':</b> ' . (int)$c['num_tic'] . ' &nbsp; &nbsp; <b>' . h(t('HORA')) . ':</b> ' . h((string)$c['num_hor']) . '</td></tr>';
        $files[] = '<tr><td colspan="4"><b>' . h(t('VENDES')) . ':</b> ' . $en($c['tic_tot']) . ' &nbsp; &nbsp; <b>' . h(t('APERTURA')) . ':</b> ' . (int)$c['num_ape'] . ' &nbsp; ' . (int)$c['tic_canc'] . '</td></tr>';
        $files[] = '<tr class="tlin"><td colspan="4"><b>' . h(t('CAIXER/A')) . ':</b> ' . h((string)$c['num_cai']) . ' &nbsp; ' . h(mb_substr($treb[(int)$c['num_cai']] ?? '', 0, 20)) . '</td></tr>';
        $files[] = $fl(t('SALDO ANTERIOR'), '+', $en($c['tic_zant']), 'b');
        $files[] = $fl(t('EFECTIU'), '+', $en($ef), 'b');
        $files[] = $fl(t('CREDIT'), '', $e0($c['tic_cre']), 'b');
        if ($c['tic_por'] !== null && (float)$c['tic_por'] != 0) $files[] = $fl('* ' . t('A Compte'), '', $en($c['tic_por']), 'b');
        foreach ($movs[$k] ?? [] as $x) {
            $sg = (int)$x['g_tip'] === 0 ? '+' : ((int)$x['g_tip'] === 1 ? '-' : '');
            $nm = mb_substr(trim((string)($x['dt'] ?: $x['d'])), 0, 20);
            $files[] = $fl($nm, $sg, $en($x['i']), 'b');
            $mk = $x['g_cod'] . '|' . $x['g_tip']; $a['mov'][$mk] ??= ['n' => $nm, 's' => $sg, 'i' => 0.0]; $a['mov'][$mk]['i'] += (float)$x['i'];
        }
        $files[] = $fl(t('TOTAL'), '', $en($c['tot_cai']), 'b tlin');
        $files[] = $fl(t('SORTIDA'), '', $en($c['tic_sal']), 'b');
        if ((float)$c['tic_can'] != 0) {
            $files[] = $fl(t('SALDO'), '', $en($c['tot_sal']), 'b');
            $files[] = $fl(t('CANVI'), '', $en($c['tic_can']), 'b');
            $files[] = $fl($qua($c), '', $en(abs((float)$c['tic_cua'])), 'b');
        }
        if (trim((string)$c['tic_des']) !== '') { $files[] = $fl(t('REAL'), '', $e0($c['tic_cua1']), 'b'); $files[] = '<tr><td colspan="4">' . h((string)$c['tic_des']) . '</td></tr>'; }
        if (!empty($g['mon'])) {   // Plantilla de monedes: sortida i canvi
            $files[] = '<tr class="b tlin"><td></td><td></td><td class="n">' . h(t('SORTIDA')) . '</td><td style="padding-left:6mm">' . h(t('CANVI')) . '</td></tr>';
            foreach (['01' => '1 Ct', '02' => '2 Ct', '05' => '5 Ct', '10' => '10 Ct', '20' => '20 Ct', '50' => '50 Ct', 'e1' => '1 €', 'e2' => '2 €', 'e5' => '5 €', 'e10' => '10 €', 'e20' => '20 €', 'e50' => '50 €', 'e100' => '100 €', 'e200' => '200 €'] as $mc => $mt) {
                $s1 = (int)($c['em_' . $mc] ?? 0); $s2 = (int)($c['em_' . $mc . 'c'] ?? 0);
                if ($s1 || $s2) $files[] = '<tr><td style="padding-left:6mm">' . h($mt) . '</td><td></td><td class="n">' . ($s1 ?: '') . '</td><td style="padding-left:6mm">' . ($s2 ?: '') . '</td></tr>';
            }
        }
        $files[] = '<tr class="tsep"><td colspan="4"></td></tr>';
        unset($a);
    }
    if (!empty($g['tot'])) foreach ($acum as $tda => $a) {     // Total de cada botiga del període
        $files[] = '<tr class="tcap"><td colspan="4">' . h(t('TOTAL') . ' ' . $nomT($tda)) . '</td></tr>';
        $files[] = '<tr><td colspan="4"><b>' . h(t('Z')) . ':</b> ' . $a['n'] . ' &nbsp; <b>' . h(t('TIQUETS')) . ':</b> ' . $a['tic'] . ' &nbsp; <b>' . h(t('VENDES')) . ':</b> ' . $en($a['ven']) . '</td></tr>';
        $files[] = $fl(t('EFECTIU'), '+', $en($a['efe']), 'b tlin'); $files[] = $fl(t('CREDIT'), '', $e0($a['cre']), 'b');
        foreach ($a['mov'] as $x) $files[] = $fl($x['n'], $x['s'], $en($x['i']), 'b');
        $files[] = $fl(t('SORTIDA'), '', $en($a['sal']), 'b tlin');
        $files[] = '<tr class="tsep"><td colspan="4"></td></tr>';
    }
    $pagines = llistat_pagines($cap, $files, 60);
    $css = '.ll.tes{width:120mm}.ll.tes td{height:3.9mm}.ll tr.tcap td{font-weight:700;text-decoration:underline;padding-top:3mm;padding-left:16mm}.ll tr.b td:first-child,.ll tr.b td:nth-child(2){font-weight:700}'
         . '.ll tr.tlin td{border-top:.3mm solid #000}.ll tr.tsep td{height:4mm}';
    $ample = 210; $alt = 297;
} else {
    // ---------------- Informe Desquadrament: una línia per Z ----------------
    $hd = ['Data', 'Hora', 'Z', 'Tiq.', 'Cai.', 'Vendes', 'Crèdit', 'T.Caixa', 'Targeta', 'Sortida', 'T Sortida', 'Total S', 'Canvi', 'QUADRA.', 'Real'];
    $amp = [13, 11, 11, 11, 10, 20, 16, 18, 18, 18, 18, 18, 18, 18, 16];
    $cols = '<colgroup>' . implode('', array_map(fn($w) => '<col style="width:' . $w . 'mm">', $amp)) . '</colgroup><thead><tr>'
          . implode('', array_map(fn($x, $i) => '<th' . ($i >= 2 ? ' class="n"' : '') . '>' . h(t($x)) . '</th>', $hd, array_keys($hd))) . '</tr></thead>';
    $cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Del') . ' ' . $dia($des) . ' ' . t('al') . ' ' . $dia($fin)) . '</span></div>'
        . '<div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
    $sum = fn() => ['ven' => 0.0, 'cre' => 0.0, 'cai' => 0.0, 'tar' => 0.0, 'sal' => 0.0, 'tsal' => 0.0, 'ts' => 0.0, 'can' => 0.0, 'pos' => 0.0, 'neg' => 0.0];
    $filaTot = fn($et, $s) => '<tr class="ltot"><td colspan="5">' . h($et) . '</td><td class="n">' . $en($s['ven']) . '</td><td class="n">' . $en($s['cre']) . '</td><td class="n">' . $en($s['cai']) . '</td><td class="n">' . $en($s['tar']) . '</td><td class="n">'
        . $en($s['sal']) . '</td><td class="n">' . $en($s['tsal']) . '</td><td class="n">' . $en($s['ts']) . '</td><td class="n">' . $en($s['can']) . '</td><td></td><td></td></tr>';
    $G = $sum(); $T = null; $tAnt = null; $nT = 0;
    $tanca = function () use (&$files, &$T, $filaTot, $en) {
        $files[] = $filaTot(t('TOTAL'), $T);
        $files[] = '<tr class="lsub"><td colspan="15">' . h(t('C.POSITIU')) . ': <b>' . $en($T['pos']) . '</b> &nbsp; &nbsp; &nbsp; ' . h(t('C.NEGATIU')) . ': <b>' . $en($T['neg']) . '</b> &nbsp; &nbsp; &nbsp; ' . h(t('RESTA')) . ': <b>' . $en($T['pos'] - $T['neg']) . '</b></td></tr>';
    };
    foreach ($zs as $c) {
        $tda = (int)$c['tienda']; $k = $c['tienda'] . '|' . $c['any'] . '|' . $c['num_z'];
        if ($tda !== $tAnt) { if ($tAnt !== null) $tanca(); $files[] = '<tr class="lgrup"><td colspan="15" style="padding-left:40mm">' . h($nomT($tda)) . '</td></tr>'; $T = $sum(); $tAnt = $tda; $nT++; }
        $tar = (float)($c['tic_tarj'] ?? 0); $tsal = 0.0; $hiTar = $c['tic_tarj'] !== null;
        foreach ($movs[$k] ?? [] as $x) { if ((int)$x['g_tip'] === 1) $tsal += (float)$x['i']; elseif ((int)$x['g_tip'] === 2 && !$hiTar) $tar += (float)$x['i']; }
        $q = (float)$c['tic_can'] != 0 ? -(float)$c['tic_cua'] : null;
        $v = ['ven' => (float)$c['tic_tot'], 'cre' => (float)$c['tic_cre'], 'cai' => (float)$c['tot_cai'], 'tar' => $tar, 'sal' => (float)$c['tic_sal'], 'tsal' => $tsal, 'ts' => (float)$c['tic_sal'] + $tsal, 'can' => (float)$c['tic_can']];
        foreach ($v as $kk => $x) { $T[$kk] += $x; $G[$kk] += $x; }
        if ($q !== null) { if ($q > 0) { $T['pos'] += $q; $G['pos'] += $q; } else { $T['neg'] -= $q; $G['neg'] -= $q; } }
        $files[] = '<tr><td>' . h(date('d/m', strtotime((string)$c['num_fec']))) . '</td><td>' . h((string)$c['num_hor']) . '</td><td class="n">' . (int)$c['num_z'] . '</td><td class="n">' . (int)$c['num_tic'] . '</td><td class="n">' . h((string)$c['num_cai']) . '</td>'
            . '<td class="n">' . $en($v['ven']) . '</td><td class="n">' . $e0($v['cre']) . '</td><td class="n">' . $en($v['cai']) . '</td><td class="n">' . $e0($v['tar']) . '</td><td class="n">' . $e0($v['sal']) . '</td><td class="n">' . $e0($v['tsal']) . '</td>'
            . '<td class="n">' . $e0($v['ts']) . '</td><td class="n">' . $e0($v['can']) . '</td><td class="n">' . ($q === null ? '' : $en($q)) . '</td><td class="n">' . (trim((string)$c['tic_des']) !== '' ? $e0($c['tic_cua1']) : '') . '</td></tr>';
    }
    if ($tAnt !== null) $tanca();
    if ($zs) $files[] = $filaTot(t('SUMA TOTAL'), $G);
    $pagines = llistat_pagines($cap, $files, 38);
    $css = '.ll td,.ll th{font-size:8pt}';
    $ample = 297; $alt = 210;
}
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$zs) $pagines = ['<div class="lfull"><h1 style="font:15pt Tahoma,Arial;text-decoration:underline">' . h($titol) . '</h1><p>' . h(t('No hi ha Dades entre aquests valors')) . '</p></div>'];
llistat_sortida($pagines, $titol, $css, $ample, $alt);
