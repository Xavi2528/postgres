<?php
// Ordre d'Entrega (com FACWIN): cada albarà amb el format d'Ordre d'Entrega del client (taula d'impresos, cli_impe) o,
// si no s'ha pujat el format, en una fulla senzilla. Amb "Repartiment Viatges": una fulla per client amb cada article per viatge.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/imprimir.php';
require_login();
$g = $_GET; $any = any_actual();
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
// 2.872 (l'usuari, captura del FACWIN): Setmana = de dilluns a diumenge de la setmana de la data inicial
if (!empty($g['setm'])) { $des = date('Y-m-d', strtotime($des . ' -' . ((int)date('N', strtotime($des)) - 1) . ' days')); $fin = date('Y-m-d', strtotime($des . ' +6 days')); }
$w = ['a.`any` BETWEEN ? AND ?', 'a.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'a.alb_serie', $w, $p);   // (2.25) una o vàries sèries
foreach (['num' => 'a.alb_num', 'cli' => 'a.alb_cli', 'via' => 'CAST(a.alb_via AS UNSIGNED)', 'ruta' => 'a.alb_ruta', 'rep' => 'a.alb_rep'] as $k => $c) {   // 2.872: Repartidor
    if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; }
}
if (($g['gven'] ?? '') !== '') { $w[] = 'c.cli_ven = ?'; $p[] = (int)$g['gven']; }
filtre_grup_cam($g, 'c.cli_gcli', "COALESCE(NULLIF(a.alb_veh, ''), c.cli_veh)", $w, $p);   // 2.571
$rep = !empty($g['rep']); $zero = !empty($g['zero']); $gart = (string)($g['gart'] ?? ''); $gprod = (string)($g['gprod'] ?? ''); $cfab = (string)($g['cfab'] ?? '');   // 2.872
$err = ''; $cabs = []; $gruArt = [];
try {
    $cabs = q('SELECT a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_cli, a.alb_via, a.alb_pts, c.cli_raz FROM albcab a LEFT JOIN clients c ON c.cli_cod = a.alb_cli WHERE ' . implode(' AND ', $w)
            . ' ORDER BY ' . ($rep ? 'a.alb_cli, a.alb_via' : 'a.alb_via, a.alb_ruta, a.alb_serie, a.alb_num'), $p);
    if ($gart !== '') foreach (q('SELECT art_cod, art_gru FROM articles') as $x) $gruArt[(int)$x['art_cod']] = (string)$x['art_gru'];
} catch (Throwable $e) { error_log('erpweb ordre: ' . $e->getMessage()); $err = motivo_bd($e); }
// línies que surten: no les de 0 (si no es demana), i del grup d'article / de producció triat
$filtre = function (array $l) use ($zero, $gart, $gprod, $gruArt, $cfab): bool {
    if ($cfab !== '' && (string)(int)($l['lin_cfab'] ?? 0) !== (string)(int)$cfab) return false;   // 2.872: Centre Fabricació de la línia
    if (!$zero && (float)($l['lin_can'] ?? 0) == 0 && (float)($l['lin_dev'] ?? 0) == 0) return false;
    if ($gart !== '' && (!(int)($l['lin_art'] ?? 0) || ($gruArt[(int)$l['lin_art']] ?? '') !== $gart)) return false;
    if ($gprod !== '' && (string)($l['lin_gru1'] ?? '') !== $gprod) return false;
    return true;
};
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$q3 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ','), '0'), '.');
$emp = ficha_empresa();
$pagines = []; $ample = 210; $alt = 297;

if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$cabs) $pagines = ['<div class="lfull"><p>' . h(t('No hi ha Dades entre aquests valors')) . '</p></div>'];
elseif ($rep) {
    // ---- Repartiment Viatges: una fulla per client ----
    $perCli = []; foreach ($cabs as $c) $perCli[(int)$c['alb_cli']][] = $c;
    foreach ($perCli as $cli => $cs) {
        $arts = []; $total = 0.0;
        foreach ($cs as $c) {
            $total += (float)$c['alb_pts']; $via = max(1, min(9, (int)$c['alb_via']));
            foreach (q('SELECT * FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [(int)substr((string)$c['alb_fec'], 0, 4), $c['alb_clave']]) as $l) {
                if (!$filtre($l)) continue;
                $a = (int)$l['lin_art'];
                $arts[$a] ??= ['des' => $l['lin_des'], 'doc' => (int)$l['lin_num'], 'v' => array_fill(1, 9, 0.0), 'dev' => 0.0];
                $arts[$a]['v'][$via] += (float)$l['lin_can']; $arts[$a]['dev'] += (float)$l['lin_dev'];
            }
        }
        if (!$arts) continue;
        if (($g['ord'] ?? 'codi') === 'doc') uasort($arts, fn($x, $y) => $x['doc'] <=> $y['doc']); else ksort($arts);
        $vies = []; foreach ($arts as $a) foreach ($a['v'] as $k => $v) if ($v != 0) $vies[$k] = true; ksort($vies); $vies = array_keys($vies) ?: [1];
        $cap = function (int $n) use ($emp, $cs, $des, $fin, $dia, $vies) {
            $h = '<div class="lcap"><h1>' . h(mb_strtoupper(t('Repartiment Viatges'))) . '</h1><span class="rang">' . h(mb_strtoupper(t('Data')) . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
               . '<div class="lemp"><b>' . h($cs[0]['alb_cli'] . ' - ' . $cs[0]['cli_raz']) . '</b><span>' . h((string)($emp['em_nom'] ?? '')) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
               . '<table class="ll"><colgroup><col style="width:16mm"><col>' . str_repeat('<col style="width:15mm">', count($vies)) . '<col style="width:15mm"><col style="width:17mm"></colgroup><thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(mb_strtoupper(t('Descripció'))) . '</th>';
            foreach ($vies as $v) $h .= '<th class="n">' . h(t('V.')) . ' ' . $v . '</th>';
            return $h . '<th class="n">' . h(t('Devol.')) . '</th><th class="n">' . h(t('Total')) . '</th></tr></thead><tbody>';
        };
        $files = [];
        foreach ($arts as $a => $x) {
            $f = '<tr><td>' . ($a ?: '') . '</td><td>' . h((string)$x['des']) . '</td>'; foreach ($vies as $v) $f .= '<td class="n">' . $q3($x['v'][$v]) . '</td>';
            $files[] = $f . '<td class="n">' . $q3($x['dev']) . '</td><td class="n"><b>' . $q3(array_sum($x['v']) - $x['dev']) . '</b></td></tr>';
        }
        if (!empty($g['val'])) $files[] = '<tr class="ltot"><td></td><td>' . h(mb_strtoupper(t('Import')) . ' TOTAL:') . '</td><td colspan="' . (count($vies) + 2) . '" class="n">' . number_format($total, 2, '.', ',') . '</td></tr>';
        $pagines = array_merge($pagines, llistat_pagines($cap, $files, 52));
    }
    if (!$pagines) $pagines = ['<div class="lfull"><p>' . h(t('No hi ha Dades entre aquests valors')) . '</p></div>'];
} else {
    // ---- Ordre d'Entrega de cada albarà: amb el format del client, i si no n'hi ha, fulla senzilla ----
    $r = imp_albarans($any, array_map(fn($c) => substr((string)$c['alb_fec'], 0, 4) . '.' . $c['alb_clave'], $cabs), null, 'ent', $filtre);
    if ($r && $r['pagines']) { $pagines = $r['pagines']; $ample = $r['ample']; $alt = $r['alt']; }
    $ambFormat = $r && $r['pagines'];
    if (!$ambFormat) foreach ($cabs as $c) {
        $ls = array_values(array_filter(q('SELECT * FROM alblin WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [(int)substr((string)$c['alb_fec'], 0, 4), $c['alb_clave']]), $filtre));
        if (!$ls) continue;
        $cap = fn(int $n) => '<div class="lcap"><h1>' . h(mb_strtoupper(t("Ordre d'Entrega"))) . '</h1><span class="rang">' . h(t('Albarà') . ' ' . $c['alb_serie'] . '-' . $c['alb_num'] . ' · ' . $dia((string)$c['alb_fec']) . ' · ' . t('Viatge') . ' ' . $c['alb_via']) . '</span></div>'
            . '<div class="lemp"><b>' . h($c['alb_cli'] . ' - ' . $c['cli_raz']) . '</b><span>' . h((string)($emp['em_nom'] ?? '')) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
            . '<table class="ll"><colgroup><col style="width:18mm"><col><col style="width:24mm"><col style="width:22mm"></colgroup><thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">' . h(t('Devol.')) . '</th></tr></thead><tbody>';
        $files = array_map(fn($l) => '<tr><td>' . h((string)$l['lin_art']) . '</td><td>' . h((string)$l['lin_des']) . '</td><td class="n">' . $q3($l['lin_can']) . '</td><td class="n">' . $q3($l['lin_dev']) . '</td></tr>', $ls);
        $pagines = array_merge($pagines, llistat_pagines($cap, $files, 52));
    }
    if (!$pagines) $pagines = ['<div class="lfull"><p>' . h(t('No hi ha Dades entre aquests valors')) . '</p></div>'];
}
llistat_sortida($pagines, t("Ordre d'Entrega"), '', $ample, $alt);
