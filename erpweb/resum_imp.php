<?php
// Llistat del Resum Vendes (com el de FACWIN): per article, quantitat, devolució, import i percentatges; per grup d'article si es demana.
// S'obre al visor amb els filtres de resum.php (GET).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
$fac = ($g['doc'] ?? 'alb') === 'fac';
[$tc, $tl] = $fac ? ['faccabc', 'faclin'] : ['albcab', 'alblin'];
$imp = !empty($g['noiva']) ? 'l.lin_imp' : "CASE WHEN c.alb_tip = 'F' THEN l.lin_imp * (1 + COALESCE(l.lin_iva, 0) / 100) ELSE l.lin_imp END";
$w = ['c.`any` BETWEEN ? AND ?', 'c.alb_fec BETWEEN ? AND ?']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
series_filtre($g, 'c.alb_serie', $w, $p);   // (2.25) una o vàries sèries
$num = fn($k) => (int)($g[$k] ?? 0);
foreach (['prod' => 'a.art_prod = ?', 'gfac' => 'cl.cli_gru = ?', 'tip' => 'a.art_mod = ?', 'ruta' => 'COALESCE(c.alb_ruta, cl.cli_rut) = ?'] as $k => $cond) if (($g[$k] ?? '') !== '') { $w[] = $cond; $p[] = $num($k); }
if (($g['veh'] ?? '') !== '') { $w[] = 'cl.cli_veh = ?'; $p[] = (string)$g['veh']; }
if ($num('art_i')) { $w[] = 'l.lin_art >= ?'; $p[] = $num('art_i'); } if ($num('art_f')) { $w[] = 'l.lin_art <= ?'; $p[] = $num('art_f'); }
if ($num('cli_i')) { $w[] = 'c.alb_cli >= ?'; $p[] = $num('cli_i'); } if ($num('cli_f')) { $w[] = 'c.alb_cli <= ?'; $p[] = $num('cli_f'); }
$vies = array_values(array_filter(array_map('intval', (array)($g['via'] ?? [])), fn($v) => $v >= 1 && $v <= 9));
if ($vies) { $w[] = 'c.alb_via IN (' . implode(',', array_fill(0, count($vies), '?')) . ')'; $p = array_merge($p, array_map('strval', $vies)); }
$gcli = array_values(array_filter(array_map('intval', (array)($g['gcli'] ?? []))));
if ($gcli) { $w[] = 'cl.cli_gcli IN (' . implode(',', array_fill(0, count($gcli), '?')) . ')'; $p = array_merge($p, $gcli); }
foreach (array_slice(array_filter(array_map('intval', (array)($g['gart'] ?? []))), 0, 1) as $ga) { $w[] = 'a.art_gru = ?'; $p[] = $ga; }   // 2.571
filtre_grup_cam($g, '', "COALESCE(NULLIF(c.alb_veh, ''), cl.cli_veh)", $w, $p);   // 2.571
$val = !empty($g['val']); $perGrup = !empty($g['grup']);
$ord = ['alfa' => 'des, art', 'quant' => 'q DESC, art', 'imp' => 'i DESC, art'][$g['ord'] ?? ''] ?? 'art';
$err = ''; $files = [];
$tiq = ($g['doc'] ?? '') === 'tiq';   // (2.107, l'usuari) Tiquets de les botigues: t21lin, preu amb IVA; devolució = línies en negatiu
$tdas = array_values(array_unique(array_filter(array_map('intval', (array)($g['tda'] ?? [])), fn($x) => $x > 0)));   // (2.108) una o vàries botigues; cap = totes
try {
    if ($tiq) {
        $w = ['l.`any` BETWEEN ? AND ?', 'l.tpv_fec BETWEEN ? AND ?', 'l.tienda > 0']; $p = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
        if ($tdas) { $w[] = 'l.tienda IN (' . implode(',', array_fill(0, count($tdas), '?')) . ')'; $p = array_merge($p, $tdas); }
        foreach (['prod' => 'a.art_prod = ?', 'tip' => 'a.art_mod = ?'] as $k => $cond) if (($g[$k] ?? '') !== '') { $w[] = $cond; $p[] = $num($k); }
        if ($num('art_i')) { $w[] = 'l.tpv_art >= ?'; $p[] = $num('art_i'); } if ($num('art_f')) { $w[] = 'l.tpv_art <= ?'; $p[] = $num('art_f'); }
        $sqlT = fn(string $cost, string $join) => "SELECT l.tpv_art art, MAX(COALESCE(a.art_des, l.tpv_des)) des, MAX(a.art_gru) gru,
                           SUM(CASE WHEN COALESCE(l.tpv_can, 0) > 0 THEN l.tpv_can ELSE 0 END) q, SUM(CASE WHEN COALESCE(l.tpv_can, 0) < 0 THEN -l.tpv_can ELSE 0 END) d,
                           SUM(COALESCE(l.tpv_imp, 0)) i, SUM($cost) cost
                    FROM t21lin l LEFT JOIN articles a ON a.art_cod = l.tpv_art$join
                    WHERE " . implode(' AND ', $w) . " GROUP BY l.tpv_art ORDER BY " . ($perGrup ? 'gru, ' : '') . $ord;
        // 2.124: COMPOST (l'usuari: «als llistats de cost, el cost de l'article de venda és la suma dels articles que el componen; quan un
        // article tingui compost no mirarem el cost, hauria de ser zero»): l'article amb Compost Caixa va a cost 0; els seus articles surten
        // al tiquet (a 0 €) amb el seu cost, i així el cost de l'oferta és la suma del que la compon, sense comptar-lo dos cops.
        $files = q($sqlT('CASE WHEN EXISTS (SELECT 1 FROM cen_t11artm m WHERE m.art_cod = l.tpv_art) THEN 0 ELSE COALESCE(l.tpv_can, 0) * COALESCE(a.art_cos, 0) END', ''), $p);
    } else
    $files = q("SELECT l.lin_art art, MAX(COALESCE(a.art_des, l.lin_des)) des, MAX(a.art_gru) gru, SUM(COALESCE(l.lin_can, 0)) q, SUM(COALESCE(l.lin_dev, 0)) d, SUM($imp) i,
                       SUM((COALESCE(l.lin_can, 0) - COALESCE(l.lin_dev, 0)) * COALESCE(a.art_cos, 0)) cost
                FROM `$tl` l JOIN `$tc` c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave
                LEFT JOIN clients cl ON cl.cli_cod = c.alb_cli LEFT JOIN articles a ON a.art_cod = l.lin_art
                WHERE " . implode(' AND ', $w) . " GROUP BY l.lin_art ORDER BY " . ($perGrup ? 'gru, ' : '') . $ord, $p);
} catch (Throwable $e) { error_log('erpweb resum: ' . $e->getMessage()); $err = motivo_bd($e); }
$grups = $perGrup ? f_grups() : [];
function f_grups(): array { $r = []; try { foreach (q('SELECT g_cod, g_des FROM gart') as $x) $r[(string)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {} return $r; }
$tQ = array_sum(array_column($files, 'q')) ?: 1; $tI = array_sum(array_column($files, 'i')) ?: 1;

// ---- pàgines A4 com el llistat de FACWIN ----
$en = fn($x, $d = 0) => number_format((float)$x, $d, '.', ',');      // com la vista prèvia de FACWIN: 1,229 · 6,837.11
$pc = fn($x) => number_format((float)$x, 1, '.', '');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$emp = ficha_empresa();
$cap = function (int $pag) use ($des, $fin, $dia, $emp, $vies, $val, $tiq, $tdas) {
    $sub = $tiq ? t('TIQUETS') . ' · ' . ($tdas ? (count($tdas) > 1 ? t('Botigues') : t('Botiga')) . ' ' . implode(',', $tdas) : t('Totes les botigues')) : t('VIATGE') . ' ' . implode(',', $vies);
    return '<div class="lcap"><h1>' . h(t('Resum Vendes')) . '</h1><span class="rang">' . h($dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
         . '<div class="lsub">' . date('d/m/Y') . '<br>' . date('H:i') . '</div>'
         . '<div class="lemp"><b>' . h(mb_substr((string)($emp['em_nom'] ?? ''), 0, 22)) . '</b><span>' . h($sub) . '</span></div>'
         . '<div class="lpag">' . h(t('Pag.')) . ' ' . $pag . '</div>'
         . '<table class="ll"><colgroup><col style="width:16mm"><col><col style="width:20mm"><col style="width:11mm"><col style="width:18mm"><col style="width:11mm"><col style="width:22mm"><col style="width:11mm">'
         . ($val ? '<col style="width:20mm"><col style="width:20mm">' : '') . '</colgroup><thead><tr><th>' . h(t('Art.')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quant.')) . '</th><th class="n">%</th>'
         . '<th class="n">' . h(t('Devol.')) . '</th><th class="n">%</th><th class="n">' . h(t('Import')) . '</th><th class="n">%</th>' . ($val ? '<th class="n">' . h(t('Cost')) . '</th><th class="n">' . h(t('Marge')) . '</th>' : '') . '</tr></thead><tbody>';
};
$fila = function (array $f) use ($en, $pc, $tQ, $tI, $val) {
    $q = (float)$f['q']; $d = (float)$f['d']; $i = (float)$f['i'];
    return '<tr><td>' . h((string)$f['art']) . '</td><td>' . h((string)$f['des']) . '</td><td class="n">' . ($q ? $en($q) : '') . '</td><td class="n">' . $pc($q / $tQ * 100) . '</td>'
         . '<td class="n">' . ($d ? $en($d) : '') . '</td><td class="n">' . ($d && $q ? $pc($d / $q * 100) : '') . '</td><td class="n">' . $en($i, 2) . '</td><td class="n">' . $pc($i / $tI * 100) . '</td>'
         . ($val ? '<td class="n">' . $en($f['cost'], 2) . '</td><td class="n">' . $en($i - (float)$f['cost'], 2) . '</td>' : '') . '</tr>';
};
$total = function (string $etq, array $fs, string $cls) use ($en, $pc, $tQ, $tI, $val) {
    $q = array_sum(array_column($fs, 'q')); $d = array_sum(array_column($fs, 'd')); $i = array_sum(array_column($fs, 'i')); $c = array_sum(array_column($fs, 'cost'));
    return '<tr class="' . $cls . '"><td></td><td>' . h($etq) . '</td><td class="n">' . $en($q) . '</td><td class="n">' . $pc($q / $tQ * 100) . '</td><td class="n">' . $en($d) . '</td><td class="n">' . ($q ? $pc($d / $q * 100) : '') . '</td>'
         . '<td class="n">' . $en($i, 2) . '</td><td class="n">' . $pc($i / $tI * 100) . '</td>' . ($val ? '<td class="n">' . $en($c, 2) . '</td><td class="n">' . $en($i - $c, 2) . '</td>' : '') . '</tr>';
};
// files del llistat (amb capçaleres i subtotals de grup) i repartiment en pàgines
$items = [];
if ($perGrup) {
    $per = []; foreach ($files as $f) $per[(string)$f['gru']][] = $f;
    foreach ($per as $gk => $fs) { $items[] = '<tr class="lgrup"><td colspan="' . ($val ? 10 : 8) . '">' . h($gk . ' - ' . ($grups[$gk] ?? '')) . '</td></tr>'; foreach ($fs as $f) $items[] = $fila($f); $items[] = $total(t('Total grup'), $fs, 'lsub'); }
} else foreach ($files as $f) $items[] = $fila($f);
$items[] = $total(t('TOTAL'), $files, 'ltot');
$pagines = llistat_pagines($cap, $items, 50);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="8">' . h(t('No hi ha vendes amb aquests filtres.')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, t('Resum Vendes'), '.lcap{gap:30mm}.lpag{margin-right:40mm}');
