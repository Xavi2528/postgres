<?php
// 25/11/2026 (l'usuari): Llistat Plantilles (vegeu llistplan.php). Les plantilles es guarden com FACWIN: un albarà-plantilla
// (albplanc + albplanl) per client + viatge + dia, i el MES de la seva data és el dia de la setmana (1 = Dilluns ... 7 = Diumenge).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$titol = t('Llistat Plantilles');
$q3 = fn($x) => $x ? rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',') : '';
$emp = ficha_empresa(); $err = ''; $files = [];
$dies = [1 => 'Dl', 2 => 'Dt', 3 => 'Dc', 4 => 'Dj', 5 => 'Dv', 6 => 'Ds', 7 => 'Dg'];
if (idioma() === 'es') $dies = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];
try {
    $w = ['1 = 1']; $p = [];
    if ((int)($g['cli_i'] ?? 0)) { $w[] = 'c.alb_cli >= ?'; $p[] = (int)$g['cli_i']; }
    if ((int)($g['cli_f'] ?? 0)) { $w[] = 'c.alb_cli <= ?'; $p[] = (int)$g['cli_f']; }
    if ((int)($g['via'] ?? 0)) { $w[] = 'c.alb_via = ?'; $p[] = (string)(int)$g['via']; }
    filtre_grup_cam($g, 'cl.cli_gcli', '', $w, $p);   // 2.571
    $rs = q('SELECT c.alb_cli cli, cl.cli_raz raz, c.alb_via via, MONTH(c.alb_fec) dia, l.lin_art art, l.lin_des des, l.lin_can can, l.lin_num num
             FROM albplanc c JOIN albplanl l ON l.lin_clave = c.alb_clave LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli
             WHERE ' . implode(' AND ', $w) . ' AND l.lin_art > 0 ORDER BY c.alb_cli, CAST(c.alb_via AS UNSIGNED), l.lin_num', $p);
    $pl = [];   // "cli|via" => [cli, raz, via, arts => [art => [des, q => [dia => can]]]]
    foreach ($rs as $r) {
        $k = $r['cli'] . '|' . (int)$r['via']; $d = (int)$r['dia']; if ($d < 1 || $d > 7) continue;
        $pl[$k] ??= ['cli' => (int)$r['cli'], 'raz' => (string)$r['raz'], 'via' => (int)$r['via'], 'arts' => []];
        $pl[$k]['arts'][(int)$r['art']] ??= ['des' => (string)$r['des'], 'q' => []];
        $pl[$k]['arts'][(int)$r['art']]['q'][$d] = ($pl[$k]['arts'][(int)$r['art']]['q'][$d] ?? 0) + (float)$r['can'];
    }
    foreach ($pl as $x) {
        $files[] = '<tr class="lgrup"><td colspan="10">' . h($x['cli'] . ' - ' . $x['raz'] . ' · ' . t('Viatge') . ' ' . $x['via']) . '</td></tr>';
        $tot = array_fill(1, 7, 0.0);
        foreach ($x['arts'] as $a => $l) {
            $f = '<tr><td class="n">' . $a . '</td><td>' . h($l['des']) . '</td>'; $ta = 0.0;
            foreach ($dies as $d => $_) { $v = (float)($l['q'][$d] ?? 0); $tot[$d] += $v; $ta += $v; $f .= '<td class="n">' . $q3($v) . '</td>'; }
            $files[] = $f . '<td class="n"><b>' . $q3($ta) . '</b></td></tr>';
        }
        $f = '<tr class="lsub"><td></td><td>' . h(t('Total')) . '</td>'; foreach ($dies as $d => $_) $f .= '<td class="n">' . $q3($tot[$d]) . '</td>';
        $files[] = $f . '<td class="n">' . $q3(array_sum($tot)) . '</td></tr>';
    }
} catch (Throwable $e) { error_log('erpweb llistplan: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:14mm"><col>' . str_repeat('<col style="width:14mm">', 7) . '<col style="width:17mm"></colgroup><thead><tr><th class="n">' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th>';
foreach ($dies as $dn) $cols .= '<th class="n">' . $dn . '</th>';
$cols .= '<th class="n">' . h(t('Total')) . '</th></tr></thead>';
$rang = ((int)($g['via'] ?? 0) ? t('Viatge') . ' ' . (int)$g['via'] : t('Tots els viatges'));
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="10">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 55);
llistat_sortida($pagines, $titol);
