<?php
// LLISTAT D'ENCÀRRECS amb condicions (ERP 2.405, 05/12/2026). L'usuari: «en els encàrrecs ha d'haver-hi un llistat amb les condicions
// entre dates, per botigues i si són normal, plantilla o web, no recollits».
// ?des=&fin= (dia d'entrega) · bot[]= botigues (cap = totes) · tip[]= n (normal, fets a mà) / p (plantilla) / w (web) / a (obsequis dels Amics, 2.816) (cap = tots)
// · est = pen (no recollits, per defecte) / ser (recollits) / tots. Agrupat per botiga i dia, amb el total, el pagat a compte i el que falta.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? (string)$g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? (string)$g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
$totes = botigues_enc();
$bots = array_values(array_filter(array_map('intval', (array)($g['bot'] ?? [])), fn($b) => isset($totes[$b])));
if (!$bots) $bots = array_keys($totes);
$tips = array_values(array_intersect(['n', 'p', 'w', 'a'], (array)($g['tip'] ?? []))); if (!$tips) $tips = ['n', 'p', 'w', 'a'];
$est = in_array($g['est'] ?? '', ['pen', 'ser', 'tots'], true) ? (string)$g['est'] : 'pen';
const ENCI_TIP = "(CASE WHEN e.tpv_win = 'WEB' THEN 'w' WHEN e.tpv_win = 'OBS' THEN 'a' WHEN e.tpv_dia = 'SI' THEN 'p' ELSE 'n' END)";
$err = ''; $rs = []; $lins = []; $notes = [];
if ($bots) {
    $w = ['e.tpv_fec BETWEEN ? AND ?', 'e.tienda IN (' . implode(',', array_fill(0, count($bots), '?')) . ')', ENCI_TIP . ' IN (' . implode(',', array_fill(0, count($tips), '?')) . ')'];
    $pp = array_merge([$des, $fin], $bots, $tips);
    if ($est === 'pen') $w[] = "COALESCE(e.tpv_tic, '') = ''"; elseif ($est === 'ser') $w[] = "COALESCE(e.tpv_tic, '') <> ''";
    try {
        $rs = q('SELECT e.tienda, e.`any` y, e.tpv_fec, e.tpv_hor, e.tpv_doc, e.tpv_nomc, e.tpv_tel, COALESCE(e.tpv_tot, 0) tot, COALESCE(e.tpv_efe, 0) efe, ' . ENCI_TIP . " tip,
                        (CASE WHEN COALESCE(e.tpv_tic, '') <> '' THEN 1 ELSE 0 END) ser, e.tpv_des1, e.tpv_fecc, e.tpv_horc, TRIM(CONCAT_WS(' / ', NULLIF(e.tpv_des1,''), NULLIF(e.tpv_des2,''), NULLIF(e.tpv_des3,''), NULLIF(e.tpv_des4,''), NULLIF(e.tpv_des5,''), NULLIF(e.tpv_des6,''), NULLIF(e.tpv_des7,''), NULLIF(e.tpv_des8,''), NULLIF(e.tpv_des9,''), NULLIF(e.tpv_des10,''), NULLIF(e.tpv_des11,''), NULLIF(e.tpv_des12,''))) obs
                 FROM t71enc e WHERE " . implode(' AND ', $w) . ' ORDER BY e.tienda, e.tpv_fec, e.tpv_hor IS NULL, e.tpv_hor, e.tpv_nomc, e.tpv_doc', $pp);
        // 2.408 (l'usuari: «al llistat d'encàrrecs ha de sortir cada encàrrec amb el que demanen»): les línies (i la nota de cada línia)
        if ($rs) {
            foreach (q('SELECT l.tienda, l.`any` y, l.tpv_doc, l.tpv_num, l.tpv_des, l.tpv_can, l.tpv_pre, l.tpv_imp FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY l.tienda, l.`any`, l.tpv_doc, l.tpv_num', $pp) as $l) $lins[$l['tienda'] . '-' . $l['y'] . '-' . $l['tpv_doc']][] = $l;
            try { foreach (q('SELECT tienda, `any` y, tpv_doc, tpv_num, nota FROM ' . taula_notes() . ' WHERE tienda IN (' . implode(',', array_fill(0, count($bots), '?')) . ')', $bots) as $n) $notes[$n['tienda'] . '-' . $n['y'] . '-' . $n['tpv_doc']][(int)$n['tpv_num']] = (string)$n['nota']; } catch (Throwable $x) {}   // sense taula de notes: res
        }
    } catch (Throwable $e) { error_log('erpweb encarrecs_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
}
$emp = ficha_empresa(); $en = fn($x) => number_format((float)$x, 2, ',', '.');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$lle = ['n' => 'M', 'p' => 'P', 'w' => 'W', 'a' => 'A'];   // 2.817 (l'usuari: «ha de tenir una lletra davant»)
$nomTip = ['n' => t('Manual'), 'p' => t('Plantilla'), 'w' => 'WEB', 'a' => 'Amics'];
$titol = t('Llistat Encàrrecs') . ($est === 'pen' ? ' - ' . t('No recollits') : ($est === 'ser' ? ' - ' . t('Recollits') : ''));
$cond = t('Botigues') . ': ' . (count($bots) === count($totes) ? t('Totes') : implode(', ', array_map(fn($b) => $b . ' ' . $totes[$b], $bots)))
      . ' · ' . t('Tipus') . ': ' . (count($tips) === 4 ? t('Tots') : implode(', ', array_map(fn($x) => $nomTip[$x], $tips)));
// 2.406 (l'usuari: «als encàrrecs s'ha de posar quan s'han fet i per quan són»): columnes «Fet el» i «Per al» (full apaïsat)
$cols = '<colgroup><col style="width:25mm"><col style="width:25mm"><col style="width:24mm"><col style="width:17mm"><col><col style="width:24mm"><col style="width:20mm"><col style="width:20mm"><col style="width:20mm"><col style="width:18mm"></colgroup>'
      . '<thead><tr><th>' . h(t('Fet el')) . '</th><th>' . h(t('Per al')) . '</th><th class="n">' . h(t('Núm.')) . '</th><th>' . h(t('Tipus')) . '</th><th>' . h(t('Client')) . '</th><th>' . h(t('Telèfon')) . '</th>'
      . '<th class="n">' . h(t('Total')) . '</th><th class="n">' . h(t('A compte')) . '</th><th class="n">' . h(t('Falta')) . '</th><th>' . h(t('Estat')) . '</th></tr>'
      // 2.408 (l'usuari: «cada encàrrec amb el que demanen, com si fos un tiquet de la botiga, però amb llistat»): a sota, les línies
      . '<tr class="thl"><th></th><th></th><th class="n">' . h(t('Quant.')) . '</th><th colspan="2">' . h(t('Article')) . '</th><th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Import')) . '</th><th></th><th></th><th></th></tr></thead>';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
      . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lsub">' . h($cond) . '</div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$files = []; $aB = null; $aD = null; $sB = [0, 0.0, 0.0]; $sD = [0, 0.0, 0.0]; $sT = [0, 0.0, 0.0];
$subt = function (string $nom, array $s) use ($en): string { return '<tr class="lsub"><td colspan="6">' . h($nom . ' (' . $s[0] . ')') . '</td><td class="n">' . $en($s[1]) . '</td><td class="n">' . $en($s[2]) . '</td><td class="n">' . $en($s[1] - $s[2]) . '</td><td></td></tr>'; };
foreach ($rs as $r) {
    $b = (int)$r['tienda']; $d = (string)$r['tpv_fec'];
    if ($b !== $aB || $d !== $aD) {
        if ($aD !== null) $files[] = $subt(t('Total dia'), $sD);
        if ($b !== $aB) {
            if ($aB !== null) { $files[] = $subt(t('Total botiga'), $sB); if (!empty($g['salt'])) $files[] = '__SALT__'; }
            $files[] = '<tr class="lgrup"><td colspan="10">🏪 ' . h($b . ' · ' . ($totes[$b] ?? '')) . '</td></tr>'; $aB = $b; $sB = [0, 0.0, 0.0];
        }
        $files[] = '<tr class="lgrup"><td colspan="10">📅 ' . h($dia($d)) . '</td></tr>'; $aD = $d; $sD = [0, 0.0, 0.0];
    }
    $t = (float)$r['tot']; $c = min($t, (float)$r['efe']);
    if ($r['tip'] === 'w' && str_starts_with((string)$r['tpv_des1'], 'WEB · PAGAT')) $c = $t;   // Bizum rebut (Botiga web) o pagat en una altra botiga
    $fet = $r['tpv_fecc'] ? date('d/m/y', strtotime((string)$r['tpv_fecc'])) . ' ' . (string)($r['tpv_horc'] ?? '') : '';   // els d'abans de la caixa 4.05 no ho porten
    $per = date('d/m/y', strtotime($d)) . ($r['tpv_hor'] ? ' ' . (string)$r['tpv_hor'] : '');
    $files[] = '<tr class="t' . h($r['tip']) . '"><td>' . h(trim($fet)) . '</td><td><b>' . h($per) . '</b></td><td class="n">' . ($lle[$r['tip']] ?? '') . ' ' . (int)$r['y'] . '-' . (int)$r['tpv_doc'] . '</td><td>' . h($nomTip[$r['tip']] ?? '') . '</td><td>' . h((string)$r['tpv_nomc']) . '</td><td>' . h((string)($r['tpv_tel'] ?? '')) . '</td>'
             . '<td class="n">' . $en($t) . '</td><td class="n">' . ($c > 0 ? $en($c) : '') . '</td><td class="n">' . ($t - $c > 0.004 ? $en($t - $c) : '') . '</td><td>' . h((int)$r['ser'] ? t('Recollit') : t('Pendent')) . '</td></tr>';
    $k = $r['tienda'] . '-' . $r['y'] . '-' . $r['tpv_doc'];
    foreach ($lins[$k] ?? [] as $i => $l) {
        $can = rtrim(rtrim(number_format((float)$l['tpv_can'], 3, ',', ''), '0'), ',');
        $nt = $notes[$k][(int)$l['tpv_num']] ?? $notes[$k][$i + 1] ?? '';
        $files[] = '<tr class="llin"><td></td><td></td><td class="n">' . h($can) . '</td><td colspan="2">' . h((string)$l['tpv_des']) . ($nt !== '' ? ' <i>✎ ' . h($nt) . '</i>' : '') . '</td><td class="n">' . $en($l['tpv_pre']) . '</td><td class="n">' . $en($l['tpv_imp']) . '</td><td colspan="3"></td></tr>';
    }
    if (trim((string)$r['obs']) !== '') $files[] = '<tr class="lobs"><td></td><td></td><td></td><td colspan="7">✏️ ' . h((string)$r['obs']) . '</td></tr>';
    $files[] = '<tr class="lfi"><td colspan="10"></td></tr>';   // com un tiquet: ratlla de punts entre encàrrecs
    foreach ([&$sB, &$sD, &$sT] as &$s) { $s[0]++; $s[1] += $t; $s[2] += $c; } unset($s);
}
if ($aD !== null) { $files[] = $subt(t('Total dia'), $sD); $files[] = $subt(t('Total botiga'), $sB); }
if ($rs) $files[] = str_replace('lsub', 'ltot', $subt(t('TOTAL'), $sT));
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, 34) as $pg) $pagines[] = $pg;
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="10">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll tr.tw td:nth-child(4){font-weight:700;color:#0057b8}.ll tr.tp td:nth-child(4){color:#7b1fa2}.ll tr.t' . 'n td,.ll tr.tp td,.ll tr.ta td,.ll tr.tw td{border-top:.2mm solid #999;font-weight:700}.ll tr.llin td{font-size:8pt;height:3.9mm}.ll tr.lfi td{height:1.2mm;padding:0;border-bottom:.2mm dashed #777}.ll tr.thl th{font-weight:400;font-style:italic;border-bottom:.2mm solid #999;font-size:7.8pt}'
  . '.ll tr.tn td,.ll tr.tp td,.ll tr.ta td,.ll tr.tw td{border-top:0}.ll tr.lobs td{font-size:7.8pt;font-style:italic;color:#444;white-space:normal}', 297, 210);
