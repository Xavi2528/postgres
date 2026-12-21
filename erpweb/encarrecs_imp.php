<?php
// LLISTAT D'ENCÀRRECS amb condicions (ERP 2.405, 05/12/2026). L'usuari: «en els encàrrecs ha d'haver-hi un llistat amb les condicions
// entre dates, per botigues i si són normal, plantilla o web, no recollits».
// ?des=&fin= (dia d'entrega) · bot[]= botigues (cap = totes) · tip[]= n (normal, fets a mà) / p (plantilla) / w (web) / a (obsequis dels Amics, 2.816) (cap = tots)
// · est = pen (no recollits, per defecte) / ser (recollits) / tots. Agrupat per botiga i dia, amb el total, el pagat a compte i el que falta.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require_once __DIR__ . '/inc/form.php';    // 2.880: f_opciones (noms dels grups)
require_login();
$g = $_GET;
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? (string)$g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? (string)$g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
// 2.835 (19/12/2026): ?cal=aaaa-mm → el calendari del mes de la pantalla (encarrecs_llistat.php): quants n'hi ha cada dia de cada tipus, amb les mateixes condicions que el llistat
$cal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)($g['cal'] ?? '')) ? (string)$g['cal'] : ''; if ($cal !== '') { $des = "$cal-01"; $fin = date('Y-m-t', strtotime($des)); }
$totes = botigues_enc();
$bots = array_values(array_filter(array_map('intval', (array)($g['bot'] ?? [])), fn($b) => isset($totes[$b])));
if (!$bots) $bots = array_keys($totes);
$tips = array_values(array_intersect(['n', 'p', 'w', 'a'], (array)($g['tip'] ?? []))); if (!$tips) $tips = ['n', 'p', 'w', 'a'];
$est = in_array($g['est'] ?? '', ['pen', 'ser', 'tots'], true) ? (string)$g['est'] : 'pen';
const ENCI_TIP = "(CASE WHEN e.tpv_win = 'WEB' THEN 'w' WHEN e.tpv_win = 'OBS' THEN 'a' WHEN e.tpv_dia = 'SI' THEN 'p' ELSE 'n' END)";
$fmt = in_array($g['fmt'] ?? '', ['art', 'cap', 'res', 'q4'], true) ? (string)$g['fmt'] : '';
if ($fmt === 'q4' && (!empty($g['excel']) || !empty($g['csv']))) $fmt = '';   // l'Excel, com sempre: una fila per línia
$err = ''; $rs = []; $lins = []; $notes = []; $arts = []; $extra = [];
if ($bots) {
    $w = ['e.tpv_fec BETWEEN ? AND ?', 'e.tienda IN (' . implode(',', array_fill(0, count($bots), '?')) . ')', ENCI_TIP . ' IN (' . implode(',', array_fill(0, count($tips), '?')) . ')'];
    $pp = array_merge([$des, $fin], $bots, $tips);
    if ($est === 'pen') $w[] = "COALESCE(e.tpv_tic, '') = ''"; elseif ($est === 'ser') $w[] = "COALESCE(e.tpv_tic, '') <> ''";
    // 2.834 (19/12/2026, l'usuari, amb la foto de la pantalla de FACWIN): client o treballador, codis, números, hores, observacions, article, grup i tipus
    $num = fn(string $k): ?int => ctype_digit(trim((string)($g[$k] ?? ''))) ? (int)$g[$k] : null; $rang = function (string $nom, string $a, string $b) use (&$extra) { if ($a !== '' || $b !== '') $extra[] = t($nom) . ': ' . $a . ' - ' . $b; };
    if (($g['qui'] ?? '') === 'c') { $w[] = "COALESCE(e.tpv_tra, '') = ''"; $extra[] = t('Clients'); } elseif (($g['qui'] ?? '') === 't') { $w[] = "COALESCE(e.tpv_tra, '') <> ''"; $extra[] = t('Treballadors'); }
    foreach (['cli_i' => 'e.tpv_cli >= ?', 'cli_f' => 'e.tpv_cli <= ?', 'doc_i' => 'e.tpv_doc >= ?', 'doc_f' => 'e.tpv_doc <= ?'] as $k => $c) if ($num($k) !== null) { $w[] = $c; $pp[] = $num($k); }
    $hv = fn(string $k): string => preg_match('/^\d{2}:\d{2}$/', (string)($g[$k] ?? '')) ? (string)$g[$k] : '';
    foreach (['h_i' => '>=', 'h_f' => '<='] as $k => $c) if ($hv($k) !== '') { $w[] = "COALESCE(e.tpv_hor, '') <> '' AND RIGHT(CONCAT('0', e.tpv_hor), 5) $c ?"; $pp[] = $hv($k); }
    if (!empty($g['obs'])) { $w[] = '(' . implode(' OR ', array_map(fn($i) => "COALESCE(e.tpv_des$i, '') <> ''", range(1, 12))) . ')'; $extra[] = t('Només amb observacions'); }
    $lw = ''; $lp = []; foreach (['art_i' => 'l.tpv_art >= ?', 'art_f' => 'l.tpv_art <= ?'] as $k => $c) if ($num($k) !== null) { $lw .= " AND $c"; $lp[] = $num($k); }
    // 2.880 (l'usuari: «el grupo de artículos para seleccionar varios»): gru[] = un o més grups (cap marcat = tots)
    $grus = array_values(array_filter(array_map(fn($x) => trim((string)$x), (array)($g['gru'] ?? [])), fn($x) => $x !== ''));
    if ($grus) { $lw .= ' AND a.art_gru IN (' . implode(',', array_fill(0, count($grus), '?')) . ')'; $lp = array_merge($lp, $grus);
        $gn = f_opciones('gart'); $extra[] = t('Grup Article') . ' ' . implode(', ', array_map(fn($x) => $x . (isset($gn[$x]) ? ' ' . $gn[$x] : ''), $grus)); }
    foreach (['tipa' => 'a.art_mod'] as $k => $c) if (trim((string)($g[$k] ?? '')) !== '') { $lw .= " AND $c = ?"; $lp[] = trim((string)$g[$k]); $extra[] = t($k === 'gru' ? 'Grup Article' : 'Tipus Article') . ' ' . trim((string)$g[$k]); }
    $s = fn(string $k) => trim((string)($g[$k] ?? '')); $rang('Codi', $s('cli_i'), $s('cli_f')); $rang('Article', $s('art_i'), $s('art_f')); $rang('Núm.', $s('doc_i'), $s('doc_f')); $rang('Hora', $hv('h_i'), $hv('h_f'));
    if ($lw !== '') { $w[] = 'EXISTS (SELECT 1 FROM t71encl l LEFT JOIN articles a ON a.art_cod = l.tpv_art WHERE l.tienda = e.tienda AND l.`any` = e.`any` AND l.tpv_doc = e.tpv_doc' . $lw . ')'; $pp = array_merge($pp, $lp); }
    if ($cal !== '') {
        try { $d = []; foreach (q('SELECT e.tpv_fec f, ' . ENCI_TIP . ' tip, COUNT(*) n FROM t71enc e WHERE ' . implode(' AND ', $w) . ' GROUP BY e.tpv_fec, ' . ENCI_TIP, $pp) as $r) $d[substr((string)$r['f'], 0, 10)][(string)$r['tip']] = (int)$r['n']; json_out(['ok' => 1, 'd' => (object)$d]); }
        catch (Throwable $e) { error_log('erpweb encarrecs_imp cal: ' . $e->getMessage()); json_out(['error' => motivo_bd($e)]); }
    }
    try {
        $rs = q('SELECT e.tienda, e.`any` y, e.tpv_fec, e.tpv_hor, e.tpv_doc, e.tpv_nomc, e.tpv_tel, COALESCE(e.tpv_tot, 0) tot, COALESCE(e.tpv_efe, 0) efe, ' . ENCI_TIP . " tip,
                        (CASE WHEN COALESCE(e.tpv_tic, '') <> '' THEN 1 ELSE 0 END) ser, e.tpv_des1, e.tpv_fecc, e.tpv_horc, TRIM(CONCAT_WS(' / ', NULLIF(e.tpv_des1,''), NULLIF(e.tpv_des2,''), NULLIF(e.tpv_des3,''), NULLIF(e.tpv_des4,''), NULLIF(e.tpv_des5,''), NULLIF(e.tpv_des6,''), NULLIF(e.tpv_des7,''), NULLIF(e.tpv_des8,''), NULLIF(e.tpv_des9,''), NULLIF(e.tpv_des10,''), NULLIF(e.tpv_des11,''), NULLIF(e.tpv_des12,''))) obs
                 FROM t71enc e WHERE " . implode(' AND ', $w) . ' ORDER BY e.tienda, e.tpv_fec, e.tpv_hor IS NULL, e.tpv_hor, e.tpv_nomc, e.tpv_doc', $pp);
        // 2.408 (l'usuari: «al llistat d'encàrrecs ha de sortir cada encàrrec amb el que demanen»): les línies (i la nota de cada línia)
        if ($fmt === 'art') foreach (q('SELECT e.tienda, l.tpv_art art, MAX(l.tpv_des) des, SUM(COALESCE(l.tpv_can, 0)) can, SUM(COALESCE(l.tpv_imp, 0)) imp, COUNT(DISTINCT l.tpv_doc) n
                        FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc LEFT JOIN articles a ON a.art_cod = l.tpv_art
                        WHERE ' . implode(' AND ', $w) . $lw . ' GROUP BY e.tienda, l.tpv_art ORDER BY e.tienda, l.tpv_art', array_merge($pp, $lp)) as $l) $arts[(int)$l['tienda']][] = $l;
        elseif ($rs && ($fmt === '' || $fmt === 'q4')) {
            foreach (q('SELECT l.tienda, l.`any` y, l.tpv_doc, l.tpv_num, l.tpv_des, l.tpv_can, l.tpv_pre, l.tpv_imp FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc LEFT JOIN articles a ON a.art_cod = l.tpv_art
                        WHERE ' . implode(' AND ', $w) . $lw . ' ORDER BY l.tienda, l.`any`, l.tpv_doc, l.tpv_num', array_merge($pp, $lp)) as $l) $lins[$l['tienda'] . '-' . $l['y'] . '-' . $l['tpv_doc']][] = $l;
            try { foreach (q('SELECT tienda, `any` y, tpv_doc, tpv_num, nota FROM ' . taula_notes() . ' WHERE tienda IN (' . implode(',', array_fill(0, count($bots), '?')) . ')', $bots) as $n) $notes[$n['tienda'] . '-' . $n['y'] . '-' . $n['tpv_doc']][(int)$n['tpv_num']] = (string)$n['nota']; } catch (Throwable $x) {}   // sense taula de notes: res
        }
    } catch (Throwable $e) { error_log('erpweb encarrecs_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
}
if ($cal !== '') json_out(['ok' => 1, 'd' => (object)[]]);   // cap botiga
$emp = ficha_empresa(); $en = fn($x) => number_format((float)$x, 2, ',', '.');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$lle = ['n' => 'M', 'p' => 'P', 'w' => 'W', 'a' => 'A'];   // 2.817 (l'usuari: «ha de tenir una lletra davant»)
$nomTip = ['n' => t('Manual'), 'p' => t('Plantilla'), 'w' => 'WEB', 'a' => 'Amics'];
$titol = t('Llistat Encàrrecs') . ($est === 'pen' ? ' - ' . t('No recollits') : ($est === 'ser' ? ' - ' . t('Recollits') : ''));
$cond = t('Botigues') . ': ' . (count($bots) === count($totes) ? t('Totes') : implode(', ', array_map(fn($b) => $b . ' ' . $totes[$b], $bots)))
      . ' · ' . t('Tipus') . ': ' . (count($tips) === 4 ? t('Tots') : implode(', ', array_map(fn($x) => $nomTip[$x], $tips))) . ($extra ? ' · ' . implode(' · ', $extra) : '');
// 2.406 (l'usuari: «als encàrrecs s'ha de posar quan s'han fet i per quan són»): columnes «Fet el» i «Per al» (full apaïsat)
$cols = '<colgroup><col style="width:25mm"><col style="width:25mm"><col style="width:24mm"><col style="width:17mm"><col><col style="width:24mm"><col style="width:20mm"><col style="width:20mm"><col style="width:20mm"><col style="width:18mm"></colgroup>'
      . '<thead><tr><th>' . h(t('Fet el')) . '</th><th>' . h(t('Per al')) . '</th><th class="n">' . h(t('Núm.')) . '</th><th>' . h(t('Tipus')) . '</th><th>' . h(t('Client')) . '</th><th>' . h(t('Telèfon')) . '</th>'
      . '<th class="n">' . h(t('Total')) . '</th><th class="n">' . h(t('A compte')) . '</th><th class="n">' . h(t('Falta')) . '</th><th>' . h(t('Estat')) . '</th></tr>'
      // 2.408 (l'usuari: «cada encàrrec amb el que demanen, com si fos un tiquet de la botiga, però amb llistat»): a sota, les línies
      . ($fmt !== '' ? '</thead>' : '<tr class="thl"><th></th><th></th><th class="n">' . h(t('Quant.')) . '</th><th colspan="2">' . h(t('Article')) . '</th><th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Import')) . '</th><th></th><th></th><th></th></tr></thead>');
if ($fmt === 'art') $cols = '<colgroup><col style="width:25mm"><col><col style="width:30mm"><col style="width:34mm"><col style="width:34mm"></colgroup><thead><tr><th class="n">' . h(t('Codi')) . '</th><th>' . h(t('Article')) . '</th><th class="n">' . h(t('Encàrrecs')) . '</th><th class="n">' . h(t('Quant.')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead>';
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Des de') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
      . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lsub">' . h($cond) . '</div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$files = []; $aB = null; $aD = null; $sB = [0, 0.0, 0.0]; $sD = [0, 0.0, 0.0]; $sT = [0, 0.0, 0.0];
$subt = function (string $nom, array $s) use ($en): string { return '<tr class="lsub"><td colspan="6">' . h($nom . ' (' . $s[0] . ')') . '</td><td class="n">' . $en($s[1]) . '</td><td class="n">' . $en($s[2]) . '</td><td class="n">' . $en($s[1] - $s[2]) . '</td><td></td></tr>'; };
if ($fmt === 'art') {   // 2.834: per articles: el total de cada article per botiga i, si n'hi ha més d'una, de totes juntes
    $q3 = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ','); $tots = []; $gran = 0.0;
    $bloc = function (string $nom, array $ls) use (&$files, $en, $q3) { $files[] = '<tr class="lgrup"><td colspan="5">🏪 ' . h($nom) . '</td></tr>'; $i = 0.0;
        foreach ($ls as $l) { $i += (float)$l['imp']; $files[] = '<tr><td class="n">' . h((string)$l['art']) . '</td><td>' . h((string)$l['des']) . '</td><td class="n">' . (int)$l['n'] . '</td><td class="n"><b>' . $q3($l['can']) . '</b></td><td class="n">' . $en($l['imp']) . '</td></tr>'; }
        $files[] = '<tr class="lsub"><td></td><td colspan="3">' . h(t('Total')) . '</td><td class="n">' . $en($i) . '</td></tr>'; };
    foreach ($arts as $b => $ls) { if ($files && !empty($g['salt'])) $files[] = '__SALT__'; $bloc($b . ' · ' . ($totes[$b] ?? ''), $ls);
        foreach ($ls as $l) { $k = (string)$l['art']; $tots[$k] ??= ['art' => $k, 'des' => $l['des'], 'n' => 0, 'can' => 0.0, 'imp' => 0.0]; $tots[$k]['n'] += (int)$l['n']; $tots[$k]['can'] += (float)$l['can']; $tots[$k]['imp'] += (float)$l['imp']; } }
    if (count($arts) > 1) { if (!empty($g['salt'])) $files[] = '__SALT__'; ksort($tots); $bloc(t('Totes les botigues juntes'), array_values($tots)); }
} else foreach ($rs as $r) {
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
    if ($fmt !== 'res') $files[] = '<tr class="t' . h($r['tip']) . '"><td>' . h(trim($fet)) . '</td><td><b>' . h($per) . '</b></td><td class="n">' . ($lle[$r['tip']] ?? '') . ' ' . (int)$r['y'] . '-' . (int)$r['tpv_doc'] . '</td><td>' . h($nomTip[$r['tip']] ?? '') . '</td><td>' . h((string)$r['tpv_nomc']) . '</td><td>' . h((string)($r['tpv_tel'] ?? '')) . '</td>'
             . '<td class="n">' . $en($t) . '</td><td class="n">' . ($c > 0 ? $en($c) : '') . '</td><td class="n">' . ($t - $c > 0.004 ? $en($t - $c) : '') . '</td><td>' . h((int)$r['ser'] ? t('Recollit') : t('Pendent')) . '</td></tr>';
    $k = $r['tienda'] . '-' . $r['y'] . '-' . $r['tpv_doc'];
    foreach ($lins[$k] ?? [] as $i => $l) {
        $can = rtrim(rtrim(number_format((float)$l['tpv_can'], 3, ',', ''), '0'), ',');
        $nt = $notes[$k][(int)$l['tpv_num']] ?? $notes[$k][$i + 1] ?? '';
        $files[] = '<tr class="llin"><td></td><td></td><td class="n">' . h($can) . '</td><td colspan="2">' . h((string)$l['tpv_des']) . ($nt !== '' ? ' <i>✎ ' . h($nt) . '</i>' : '') . '</td><td class="n">' . $en($l['tpv_pre']) . '</td><td class="n">' . $en($l['tpv_imp']) . '</td><td colspan="3"></td></tr>';
    }
    if ($fmt !== 'res' && trim((string)$r['obs']) !== '') $files[] = '<tr class="lobs"><td></td><td></td><td></td><td colspan="7">✏️ ' . h((string)$r['obs']) . '</td></tr>';
    if ($fmt !== 'res') $files[] = '<tr class="lfi"><td colspan="10"></td></tr>';   // com un tiquet: ratlla de punts entre encàrrecs
    foreach ([&$sB, &$sD, &$sT] as &$s) { $s[0]++; $s[1] += $t; $s[2] += $c; } unset($s);
}
if ($aD !== null) { $files[] = $subt(t('Total dia'), $sD); $files[] = $subt(t('Total botiga'), $sB); }
if ($rs && $fmt !== 'art') $files[] = str_replace('lsub', 'ltot', $subt(t('TOTAL'), $sT));
$blocs = [[]]; foreach ($files as $f) { if ($f === '__SALT__') { $blocs[] = []; continue; } $blocs[count($blocs) - 1][] = $f; }
$pagines = []; foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, 34) as $pg) $pagines[] = $pg;
$ample = 297; $alt = 210; $cssQ = '';
// 2.835 (19/12/2026, l'usuari: «es podria posar en la impressió quatre encàrrecs per pàgina si és A4 a l'Oficina»): cada encàrrec al seu quart de full, amb ratlla
// per tallar. Si no hi cap sencer, continua al quadre següent (1/2, 2/2): mai no es talla res. «Salt de pàgina»: cada botiga comença full
if ($fmt === 'q4' && $rs && !$err) {
    $ample = 210; $alt = 297; $fac = max(0.7, llistat_lletra() / LLETRA_LLISTAT); $perQ = max(6, (int)floor(19 / $fac)); $quad = [[]]; $bA = null;
    $parteix = function (string $tx, int $n): array { $o = ['']; foreach (preg_split('/\s+/u', trim($tx)) as $p) { while (mb_strlen($p) > $n) { if ($o[count($o) - 1] !== '') $o[] = ''; $o[count($o) - 1] = mb_substr($p, 0, $n); $p = mb_substr($p, $n); $o[] = ''; } $k = count($o) - 1; if ($o[$k] !== '' && mb_strlen($o[$k] . ' ' . $p) > $n) $o[++$k] = ''; $o[$k] .= ($o[$k] !== '' ? ' ' : '') . $p; } return array_values(array_filter($o, fn($x) => $x !== '')); };
    foreach ($rs as $r) {
        $b = (int)$r['tienda']; $k = $r['tienda'] . '-' . $r['y'] . '-' . $r['tpv_doc']; $t = (float)$r['tot']; $c = min($t, (float)$r['efe']);
        if ($r['tip'] === 'w' && str_starts_with((string)$r['tpv_des1'], 'WEB · PAGAT')) $c = $t;
        if ($bA !== null && $b !== $bA && !empty($g['salt'])) $quad[] = []; $bA = $b; $f = [];
        foreach ($lins[$k] ?? [] as $i => $l) {
            $can = rtrim(rtrim(number_format((float)$l['tpv_can'], 3, ',', ''), '0'), ','); $nt = $notes[$k][(int)$l['tpv_num']] ?? $notes[$k][$i + 1] ?? '';
            $f[] = '<tr><td class="qn"><b>' . h($can) . '</b></td><td>' . h((string)$l['tpv_des']) . '</td><td class="qn">' . $en($l['tpv_imp']) . '</td></tr>';
            foreach ($nt !== '' ? $parteix('✎ ' . $nt, (int)floor(40 / $fac)) : [] as $x) $f[] = '<tr><td></td><td colspan="2"><i>' . h($x) . '</i></td></tr>';
        }
        foreach (trim((string)$r['obs']) !== '' ? $parteix('✏️ ' . $r['obs'], (int)floor(44 / $fac)) : [] as $x) $f[] = '<tr><td colspan="3"><b>' . h($x) . '</b></td></tr>';
        $tros = array_chunk($f, $perQ) ?: [[]]; $nT = count($tros);
        foreach ($tros as $i => $ls) $quad[count($quad) - 1][] = '<div class="qcap"><span>🏪 ' . h($b . ' · ' . ($totes[$b] ?? '')) . '</span><span><b>' . ($lle[$r['tip']] ?? '') . ' ' . (int)$r['y'] . '-' . (int)$r['tpv_doc'] . '</b>' . ($nT > 1 ? ' (' . ($i + 1) . '/' . $nT . ')' : '') . '</span></div>'
            . '<div class="qnom">' . h((string)$r['tpv_nomc']) . '</div><div class="qdia">' . h($dia($r['tpv_fec'])) . ($r['tpv_hor'] ? ' · ' . h((string)$r['tpv_hor']) : '') . '</div><div class="qtel">' . (trim((string)($r['tpv_tel'] ?? '')) !== '' ? '☎ ' . h((string)$r['tpv_tel']) : '&nbsp;') . ((int)$r['ser'] ? ' · ' . h(t('Recollit')) : '') . '</div>'
            . '<table class="qt"><colgroup><col style="width:13mm"><col><col style="width:17mm"></colgroup><tbody>' . implode('', $ls) . '</tbody></table>'
            . '<div class="qpeu">' . ($i + 1 < $nT ? '<b>' . h(t('Continua al quadre següent')) . ' →</b>' : '<span>' . h(t('Total')) . ' <b>' . $en($t) . '</b></span>' . ($c > 0 ? '<span>' . h(t('A compte')) . ' <b>' . $en($c) . '</b></span>' : '') . ($t - $c > 0.004 ? '<span>' . h(t('Falta')) . ' <b>' . $en($t - $c) . '</b></span>' : '<span><b>' . h(t('PAGAT')) . '</b></span>')) . '</div>';
    }
    $pagines = []; foreach ($quad as $qs) foreach (array_chunk($qs, 4) as $q4) $pagines[] = '<div class="q4">' . implode('', array_map(fn($x) => '<div class="qq">' . $x . '</div>', $q4)) . '</div>';
    $mida = fn(float $p) => number_format($p * $fac, 1, '.', '') . 'pt';
    $cssQ = '.q4{position:absolute;inset:0;display:grid;grid-template-columns:105mm 105mm;grid-template-rows:148.5mm 148.5mm;font:' . $mida(9.5) . ' Tahoma,Verdana,Arial,sans-serif;color:#000}.q4::before,.q4::after{content:"";position:absolute}.q4::before{left:105mm;top:0;bottom:0;border-left:.2mm dashed #888}.q4::after{top:148.5mm;left:0;right:0;border-top:.2mm dashed #888}'
        . '.qq{box-sizing:border-box;padding:8mm 8mm 7mm;display:flex;flex-direction:column;overflow:hidden}.qcap{display:flex;justify-content:space-between;gap:3mm;font-size:' . $mida(8.5) . '}.qnom{font-size:' . $mida(14) . ';font-weight:700;margin-top:1mm;white-space:nowrap;overflow:hidden}.qdia{font-size:' . $mida(11.5) . ';font-weight:700}.qtel{border-bottom:.3mm solid #000;padding-bottom:1mm;margin-bottom:1mm}'
        . '.qt{width:100%;border-collapse:collapse;table-layout:fixed;flex:0 0 auto}.qt td{padding:.3mm 1mm;white-space:nowrap;overflow:hidden;height:4.2mm}.qt .qn{text-align:right}.qpeu{margin-top:auto;border-top:.3mm solid #000;padding-top:1.5mm;display:flex;justify-content:space-between;font-size:' . $mida(10.5) . '}';
}
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="10">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll tr.tw td:nth-child(4){font-weight:700;color:#0057b8}.ll tr.tp td:nth-child(4){color:#7b1fa2}.ll tr.t' . 'n td,.ll tr.tp td,.ll tr.ta td,.ll tr.tw td{border-top:.2mm solid #999;font-weight:700}.ll tr.llin td{font-size:8pt;height:3.9mm}.ll tr.lfi td{height:1.2mm;padding:0;border-bottom:.2mm dashed #777}.ll tr.thl th{font-weight:400;font-style:italic;border-bottom:.2mm solid #999;font-size:7.8pt}'
  . '.ll tr.tn td,.ll tr.tp td,.ll tr.ta td,.ll tr.tw td{border-top:0}.ll tr.lobs td{font-size:7.8pt;font-style:italic;color:#444;white-space:normal}' . $cssQ, $ample, $alt);
