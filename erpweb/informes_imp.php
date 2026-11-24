<?php
// Llistats dels Informes Anuals (fet el 25/11/2026, demanat per l'usuari), com FACWIN Comptabilitat > Informes (ListCta.pas + RepCuenta):
//   ?m=tes Informe Tresoreria (Produc 70): comptes 57 del diari de l'exercici, per mesos (lin_gru), sense apertura (9), regularització (10)
//          ni tancament (11) i sense els apunts amb contrapartida 57 (traspassos entre caixa i bancs). La primera línia, SALDO ANT.,
//          és l'assentament d'apertura (tipus 9) de les comptes 57. Columnes: Ingressos (deure), Pagaments (haver), Saldo del mes i acumulat.
//   ?m=exp Informe Explotació (Produc 71): per mesos, sense regularització (10): Ingressos = haver - deure del grup 7;
//          Compra 600-612, Personal 640-649 i Despesses 620-639 + 650-699 (deure - haver); Resultat = Ingressos - les tres. Per centre de cost opcional.
//   ?m=exe Informe Exercici (FACWIN TFrmInfAnu): ja el fa infanu_imp.php, s'hi passa amb els mateixos filtres.
// La sèrie B només amb veu_serie(); sense aquest permís sempre és la sèrie A.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$m = in_array($g['m'] ?? '', ['tes', 'exp', 'exe'], true) ? $g['m'] : 'tes';
if ($m === 'exe') { $qs = $g; unset($qs['m']); header('Location: infanu_imp.php' . ($qs ? '?' . http_build_query($qs) : '')); exit; }
$any = any_actual();
$serie = 'A';
if (veu_serie()) $serie = !empty($g['totes']) ? null : (($g['serie'] ?? 'A') === 'B' ? 'B' : 'A');
$cens = $m === 'exp' && !empty($g['percen']) ? array_values(array_filter(array_map('intval', (array)($g['cen'] ?? [])))) : [];

$w = ['`any` = ?']; $p = [$any];
if ($serie !== null) { $w[] = 'lin_ser = ?'; $p[] = $serie; }
if ($cens) { $w[] = 'lin_cen IN (' . implode(',', array_fill(0, count($cens), '?')) . ')'; $p = array_merge($p, $cens); }
$where = implode(' AND ', $w);
$mesSql = 'COALESCE(lin_gru, MONTH(lin_fec))';

$emp = ficha_empresa();
$titol = t($m === 'tes' ? 'Informe Tresoreria' : 'Informe Explotació');
$sufix = $serie === null ? ' - ' . t('Total') : ($serie === 'B' ? ' - B' : '');
$mesos = [1 => 'Gener', 'Febrer', 'Març', 'Abril', 'Maig', 'Juny', 'Juliol', 'Agost', 'Setembre', 'Octubre', 'Novembre', 'Desembre'];
$nomMes = fn(int $k) => mb_strtoupper(t($mesos[$k]));
$en = fn($x) => number_format((float)$x, 2, '.', ',');
$e0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, '.', ',');
$err = ''; $files = []; $cols = ''; $ncol = 6;

try {
    if ($m === 'tes') {
        // ---- Informe Tresoreria ----
        $mov = array_fill(0, 13, ['d' => 0.0, 'h' => 0.0]);
        $hiHa = false;
        foreach (q("SELECT $mesSql mes, SUM(COALESCE(lin_deb, 0)) d, SUM(COALESCE(lin_hab, 0)) h FROM diario WHERE $where AND LEFT(lin_cta, 2) = '57'"
                 . " AND COALESCE(lin_tip, 0) NOT IN (9, 10, 11) AND COALESCE(lin_par, '') NOT LIKE '57%' GROUP BY mes", $p) as $r) {
            $k = (int)$r['mes']; if ($k < 1 || $k > 12) continue;
            $mov[$k] = ['d' => (float)$r['d'], 'h' => (float)$r['h']]; $hiHa = true;
        }
        // SALDO ANT.: assentament d'apertura (tipus 9) de les comptes 57
        $ap = q1("SELECT SUM(COALESCE(lin_deb, 0)) d, SUM(COALESCE(lin_hab, 0)) h FROM diario WHERE $where AND LEFT(lin_cta, 2) = '57' AND lin_tip = 9", $p);
        $mov[0] = ['d' => (float)($ap['d'] ?? 0), 'h' => (float)($ap['h'] ?? 0)];
        if ($mov[0]['d'] != 0 || $mov[0]['h'] != 0) $hiHa = true;
        $cols = '<colgroup><col><col style="width:28mm"><col style="width:28mm"><col style="width:28mm"><col style="width:30mm"></colgroup><thead><tr><th>' . h(t('Mes')) . '</th><th class="n">' . h(t('INGRESSOS')) . '</th><th class="n">' . h(mb_strtoupper(t('Pagaments'))) . '</th><th class="n">' . h(t('SALDO')) . '</th><th class="n">' . h(t('SALDO ACUM.')) . '</th></tr></thead>';
        $ncol = 5;
        if ($hiHa) {
            $acum = 0.0; $tD = $tH = 0.0;
            foreach ($mov as $k => $x) {
                $s = $x['d'] - $x['h']; $acum += $s; $tD += $x['d']; $tH += $x['h'];
                $files[] = '<tr><td>' . h($k === 0 ? t('SALDO ANT.') : $nomMes($k)) . '</td><td class="n">' . $e0($x['d']) . '</td><td class="n">' . $e0($x['h']) . '</td><td class="n">' . $e0($s) . '</td><td class="n">' . $en($acum) . '</td></tr>';
            }
            $files[] = '<tr class="ltot"><td>' . h(t('TOTAL')) . '</td><td class="n">' . $en($tD) . '</td><td class="n">' . $en($tH) . '</td><td class="n">' . $en($tD - $tH) . '</td><td class="n">' . $en($acum) . '</td></tr>';
        }
    } else {
        // ---- Informe Explotació ----
        $z = ['ing' => 0.0, 'com' => 0.0, 'per' => 0.0, 'des' => 0.0];
        $mov = array_fill(1, 12, $z);
        $hiHa = false;
        foreach (q("SELECT $mesSql mes, LEFT(lin_cta, 3) c3, SUM(COALESCE(lin_deb, 0)) d, SUM(COALESCE(lin_hab, 0)) h FROM diario WHERE $where"
                 . " AND LEFT(lin_cta, 1) IN ('6', '7') AND COALESCE(lin_tip, 0) <> 10 GROUP BY mes, c3", $p) as $r) {
            $k = (int)$r['mes']; if ($k < 1 || $k > 12) continue;
            $c3 = (string)$r['c3']; $s = (float)$r['d'] - (float)$r['h'];
            if ($c3[0] === '7') $col = 'ing';
            elseif ($c3 >= '600' && $c3 <= '612') $col = 'com';
            elseif ($c3 >= '640' && $c3 <= '649') $col = 'per';
            elseif (($c3 >= '620' && $c3 <= '639') || ($c3 >= '650' && $c3 <= '699')) $col = 'des';
            else continue;                                      // 613-619 no surten a FACWIN
            $mov[$k][$col] += $col === 'ing' ? -$s : $s; $hiHa = true;
        }
        $cols = '<colgroup><col><col style="width:25mm"><col style="width:25mm"><col style="width:25mm"><col style="width:25mm"><col style="width:27mm"></colgroup><thead><tr><th>' . h(t('Mes')) . '</th><th class="n">' . h(t('INGRESSOS')) . '</th><th class="n">COMPRA</th><th class="n">PERSONAL</th><th class="n">' . h(mb_strtoupper(t('Despesses'))) . '</th><th class="n">' . h(t('RESULTAT')) . '</th></tr></thead>';
        if ($hiHa) {
            $t = $z;
            foreach ($mov as $k => $x) {
                $res = $x['ing'] - $x['com'] - $x['per'] - $x['des'];
                foreach ($x as $c => $v) $t[$c] += $v;
                $files[] = '<tr><td>' . h($nomMes($k)) . '</td><td class="n">' . $e0($x['ing']) . '</td><td class="n">' . $e0($x['com']) . '</td><td class="n">' . $e0($x['per']) . '</td><td class="n">' . $e0($x['des']) . '</td><td class="n">' . $e0($res) . '</td></tr>';
            }
            $files[] = '<tr class="ltot"><td>' . h(t('TOTAL')) . '</td><td class="n">' . $en($t['ing']) . '</td><td class="n">' . $en($t['com']) . '</td><td class="n">' . $en($t['per']) . '</td><td class="n">' . $en($t['des']) . '</td><td class="n">' . $en($t['ing'] - $t['com'] - $t['per'] - $t['des']) . '</td></tr>';
        }
    }
} catch (Throwable $e) { error_log('erpweb informes: ' . $e->getMessage()); $err = motivo_bd($e); }

$cap = function (int $n) use ($titol, $sufix, $emp, $any, $cens, $cols) {
    return '<div class="lcap"><h1>' . h($titol . $sufix) . '</h1></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
         . '<div class="lsub">' . date('d/m/Y H:i') . ($cens ? ' · ' . h(t('Centre Cost')) . ' - ' . implode(' - ', $cens) : '') . '</div>'
         . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
};
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . $ncol . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 54);
llistat_sortida($pagines, $titol);
