<?php
// Llistat / Resum Costos (com FACWIN, RepCoste): Can., %, Dev., %, % Ind., Imp.Dev, C.Neta, %, Imp.T., Coste, T.coste, Ben.
//   Import: el de la línia amb el dte de l'albarà; als albarans de preus sense IVA (tipus F) se li suma l'IVA, com al Resum Vendes.
//   Cost: el cost de venda de l'article (art_cos) × quantitat servida. Benefici = Imp.T. - T.coste.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $res = ($g['m'] ?? '') === 'res'; $titol = t($res ? 'Resum Costos' : 'Llistat Costos');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
[$tc, $tl] = ($g['doc'] ?? 'alb') === 'fac' ? ['faccabc', 'faclin'] : ['albcab', 'alblin'];
$w = ['c.`any` BETWEEN ? AND ?', 'c.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'c.alb_serie', $w, $p);   // (2.25) una o vàries sèries
foreach (['cli' => 'c.alb_cli', 'art' => 'l.lin_art', 'via' => 'CAST(c.alb_via AS UNSIGNED)'] as $k => $c) {
    if ((int)($g[$k . '_i'] ?? 0)) { $w[] = "$c >= ?"; $p[] = (int)$g[$k . '_i']; } if ((int)($g[$k . '_f'] ?? 0)) { $w[] = "$c <= ?"; $p[] = (int)$g[$k . '_f']; }
}
foreach (['prod' => 'l.lin_gru1 = ?', 'ruta' => 'COALESCE(c.alb_ruta, cl.cli_rut) = ?', 'gven' => 'cl.cli_ven = ?'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = $c; $p[] = (int)$g[$k]; }
if (($g['veh'] ?? '') !== '') { $w[] = 'cl.cli_veh = ?'; $p[] = (string)$g['veh']; }
if ((int)($g['gart'] ?? 0)) { $w[] = 'a.art_gru = ?'; $p[] = (int)$g['gart']; }   // 2.571
filtre_grup_cam($g, 'cl.cli_gcli', "COALESCE(NULLIF(c.alb_veh, ''), cl.cli_veh)", $w, $p);   // 2.571
$perGrup = !empty($g['grup']); $perCli = $res || ((int)($g['cli_i'] ?? 0) || (int)($g['cli_f'] ?? 0));
$fIva = "(CASE WHEN c.alb_tip = 'F' THEN 1 + COALESCE(l.lin_iva, 0) / 100 ELSE 1 END) * (1 - COALESCE(c.alb_dto, 0) / 100)";
$base = "COALESCE(l.lin_pre, 0) * (1 - COALESCE(l.lin_dto, 0) / 100) * $fIva";
// clau de la fila: Llistat = article (o grup) [+ client]; Resum = client (o grup d'article)
$clau = $res ? ($perGrup ? 'a.art_gru' : 'c.alb_cli') : ($perGrup ? 'a.art_gru' : 'l.lin_art');
$err = ''; $rs = [];
try {
    $rs = q("SELECT " . ($perCli && !$res ? 'c.alb_cli cli, MAX(cl.cli_raz) raz, ' : '') . "$clau k,
                    MAX(" . ($res ? ($perGrup ? 'ga.g_des' : 'cl.cli_raz') : ($perGrup ? 'ga.g_des' : 'COALESCE(a.art_des, l.lin_des)')) . ") des,
                    SUM(COALESCE(l.lin_can, 0)) can, SUM(COALESCE(l.lin_dev, 0)) dev,
                    SUM(COALESCE(l.lin_dev, 0) * $base) impdev, SUM((COALESCE(l.lin_can, 0) - COALESCE(l.lin_dev, 0)) * $base) imp,
                    SUM(COALESCE(l.lin_can, 0) * COALESCE(a.art_cos, 0)) cost, MAX(COALESCE(a.art_cos, 0)) cu
             FROM `$tl` l JOIN `$tc` c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
             LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli LEFT JOIN articles a ON a.art_cod = l.lin_art LEFT JOIN gart ga ON ga.g_cod = a.art_gru
             WHERE " . implode(' AND ', $w) . " AND l.lin_art IS NOT NULL
             GROUP BY " . ($perCli && !$res ? 'c.alb_cli, ' : '') . "$clau", $p);
} catch (Throwable $e) { error_log('erpweb costos: ' . $e->getMessage()); $err = motivo_bd($e); }
// ordre (dins de cada client al Llistat per client)
$ord = $g['ord'] ?? 'codi';
usort($rs, function ($a, $b) use ($ord, $perCli, $res) {
    if ($perCli && !$res && $a['cli'] != $b['cli']) return (int)$a['cli'] <=> (int)$b['cli'];
    return match ($ord) { 'alfa' => strcmp((string)$a['des'], (string)$b['des']), 'quant' => (float)$b['can'] <=> (float)$a['can'], 'imp' => (float)$b['imp'] <=> (float)$a['imp'], default => (int)$a['k'] <=> (int)$b['k'] };
});
$emp = ficha_empresa();
$en0 = fn($x) => (float)$x == 0 ? '' : number_format((float)$x, 0, '.', ','); $en2 = fn($x) => number_format((float)$x, 2, '.', ','); $pc = fn($a, $b) => $b != 0 ? number_format($a * 100 / $b, 1, '.', '') : '';
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
    . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
    . '<table class="ll cost"><colgroup><col style="width:11mm"><col><col style="width:13mm"><col style="width:9mm"><col style="width:11mm"><col style="width:9mm"><col style="width:9mm"><col style="width:14mm"><col style="width:13mm"><col style="width:9mm"><col style="width:17mm"><col style="width:11mm"><col style="width:15mm"><col style="width:15mm"></colgroup>'
    . '<thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Can.')) . '</th><th class="n">%</th><th class="n">' . h(t('Dev.')) . '</th><th class="n">%</th><th class="n">' . h(t('% Ind.')) . '</th>'
    . '<th class="n">' . h(t('Imp.Dev')) . '</th><th class="n">' . h(t('C.Neta')) . '</th><th class="n">%</th><th class="n">' . h(t('Imp.T.')) . '</th><th class="n">' . h(t('Coste')) . '</th><th class="n">' . h(t('T.coste')) . '</th><th class="n">' . h(t('Ben.')) . '</th></tr></thead><tbody>';
$fila = function (array $r, array $tot, string $cls = '', ?string $etq = null) use ($en0, $en2, $pc, $res) {
    $can = (float)$r['can']; $dev = (float)$r['dev']; $net = $can - $dev; $imp = (float)$r['imp']; $cost = (float)$r['cost'];
    return '<tr' . ($cls ? ' class="' . $cls . '"' : '') . '><td>' . ($etq === null ? h((string)$r['k']) : '') . '</td><td>' . h($etq ?? (string)$r['des']) . '</td><td class="n">' . $en0($can) . '</td><td class="n">' . $pc($can, $tot['can']) . '</td>'
         . '<td class="n">' . $en0($dev) . '</td><td class="n">' . ($dev ? $pc($dev, $can) : '') . '</td><td class="n">' . ($dev ? $pc($dev, $tot['dev']) : '') . '</td><td class="n">' . ((float)$r['impdev'] ? $en2($r['impdev']) : '') . '</td>'
         . '<td class="n">' . $en0($net) . '</td><td class="n">' . $pc($net, $tot['can'] - $tot['dev']) . '</td><td class="n">' . $en2($imp) . '</td><td class="n">' . ($etq === null && !$res ? $en2($r['cu']) : '') . '</td>'
         . '<td class="n">' . $en2($cost) . '</td><td class="n">' . $en2($imp - $cost) . '</td></tr>';
};
$suma = fn(array $rs) => ['can' => array_sum(array_column($rs, 'can')), 'dev' => array_sum(array_column($rs, 'dev')), 'impdev' => array_sum(array_column($rs, 'impdev')), 'imp' => array_sum(array_column($rs, 'imp')), 'cost' => array_sum(array_column($rs, 'cost'))];
$files = []; $tot = $suma($rs);
if ($perCli && !$res) {
    $per = []; foreach ($rs as $r) $per[(int)$r['cli']][] = $r;
    $n = 0;
    foreach ($per as $cli => $rr) {
        if ($n++ && !empty($g['salt'])) $files[] = '__SALT__';
        $tc2 = $suma($rr);
        $files[] = '<tr class="lgrup"><td colspan="14">' . h($cli . ' - ' . $rr[0]['raz']) . '</td></tr>';
        foreach ($rr as $r) $files[] = $fila($r, $tc2);
        $files[] = $fila($tc2 + ['k' => '', 'des' => ''], $tc2, 'lsub', t('Total client'));
    }
} else foreach ($rs as $r) $files[] = $fila($r, $tot);
if ($rs) $files[] = $fila($tot + ['k' => '', 'des' => ''], $tot, 'ltot', t('TOTAL'));
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, 52) as $pg) $pagines[] = $pg;
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="14">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.lfull{inset:12mm 8mm 12mm 12mm;font-size:7.6pt}.ll.cost td,.ll.cost th{padding:.35mm .6mm}');
