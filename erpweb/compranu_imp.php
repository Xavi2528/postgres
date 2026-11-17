<?php
// Estadística Compra Anual: per proveïdor (total dels documents) o per article (import o quantitat de les línies), gener-desembre + total.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual();
$art = ($g['per'] ?? '') === 'art'; $fac = ($g['doc'] ?? '') === 'fac'; $can = $art && ($g['val'] ?? '') === 'can'; $pc = !empty($g['pc']);
[$tc, $tl] = $fac ? ['facmc', 'facml'] : ['albmc', 'albml'];
$titol = t('Estadística Compra Anual') . ' ' . $any . ' - ' . t($art ? 'Article' : 'Proveïdor') . ($can ? ' (' . t('Quantitat') . ')' : '');
$emp = ficha_empresa(); $err = ''; $files = []; $dades = [];
try {
    $w = ['c.`any` = ?']; $p = [$any];
    if ((int)($g['cli_i'] ?? 0)) { $w[] = 'c.alb_cli >= ?'; $p[] = (int)$g['cli_i']; }
    if ((int)($g['cli_f'] ?? 0)) { $w[] = 'c.alb_cli <= ?'; $p[] = (int)$g['cli_f']; }
    if ($art) {
        if ((int)($g['gru'] ?? 0)) { $w[] = 'a.art_gru = ?'; $p[] = (int)$g['gru']; }
        $rs = q("SELECT l.lin_art k, MAX(COALESCE(a.art_des, l.lin_des)) nom, MONTH(c.alb_fec) mes, SUM(" . ($can ? 'COALESCE(l.lin_can, 0)' : 'COALESCE(l.lin_imp, 0)') . ") v
                 FROM `$tl` l JOIN `$tc` c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave LEFT JOIN articles a ON a.art_cod = l.lin_art
                 WHERE l.lin_art IS NOT NULL AND " . implode(' AND ', $w) . ' GROUP BY l.lin_art, MONTH(c.alb_fec) ORDER BY l.lin_art', $p);
    } else {
        $rs = q("SELECT c.alb_cli k, MAX(v.g_des) nom, MONTH(c.alb_fec) mes, SUM(COALESCE(c.alb_pts, 0)) v FROM `$tc` c LEFT JOIN proveed v ON v.g_cod = c.alb_cli
                 WHERE " . implode(' AND ', $w) . ' GROUP BY c.alb_cli, MONTH(c.alb_fec) ORDER BY c.alb_cli', $p);
    }
    foreach ($rs as $r) { $k = (string)$r['k']; $dades[$k] ??= ['nom' => (string)$r['nom'], 'm' => array_fill(1, 12, 0.0)]; $dades[$k]['m'][(int)$r['mes']] += (float)$r['v']; }
} catch (Throwable $e) { error_log('erpweb compranu: ' . $e->getMessage()); $err = motivo_bd($e); }
$fmt = fn($x) => abs($x) < 0.005 ? '' : number_format($x, $can ? 1 : 0, ',', '.');
$tm = array_fill(1, 12, 0.0); foreach ($dades as $d) for ($i = 1; $i <= 12; $i++) $tm[$i] += $d['m'][$i];
$tg = array_sum($tm);
foreach ($dades as $k => $d) {
    $t = array_sum($d['m']); $c = '';
    for ($i = 1; $i <= 12; $i++) $c .= '<td class="n">' . ($pc ? ($tm[$i] ? ($d['m'][$i] ? number_format($d['m'][$i] * 100 / $tm[$i], 1, ',', '.') : '') : '') : $fmt($d['m'][$i])) . '</td>';
    $files[] = '<tr><td class="n">' . h($k) . '</td><td>' . h($d['nom']) . '</td>' . $c . '<td class="n"><b>' . ($pc ? ($tg ? number_format($t * 100 / $tg, 1, ',', '.') : '') : $fmt($t)) . '</b></td></tr>';
}
if ($dades) { $c = ''; for ($i = 1; $i <= 12; $i++) $c .= '<td class="n">' . $fmt($tm[$i]) . '</td>'; $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td>' . $c . '<td class="n">' . $fmt($tg) . '</td></tr>'; }
$mesos = ['Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];
$cols = '<colgroup><col style="width:14mm"><col>' . str_repeat('<col style="width:17mm">', 12) . '<col style="width:21mm"></colgroup><thead><tr><th class="n">' . h(t('Codi')) . '</th><th>' . h(t($art ? 'Descripció' : 'Raó Social')) . '</th>';
foreach ($mesos as $ms) $cols .= '<th class="n">' . h(t($ms)) . '</th>';
$cols .= '<th class="n">' . h(t('Total')) . '</th></tr></thead>';
$rang = t($fac ? 'Factures Rebudes' : 'Albarans de Compra') . ($pc ? ' · %' : '');
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="15">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 34);
llistat_sortida($pagines, $titol, '.ll td,.ll th{font-size:7.6pt}', 297, 210);
