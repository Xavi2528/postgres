<?php
// Llistats del menú Formulació (2.514): for = fórmules (RepFor / RepBaseF de FACWIN), info = a quines fórmules surt cada article,
// est = fabricat per fórmula entre dates (càlcul de Fabricacio.pas: quilos = quantitat × art_pf; cada matèria = quilos × % de la fórmula).
// Els preus són els d'ara, com a Entrada Fórmula.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/formula.php';
require_login();
$g = $_GET; $m = in_array($g['m'] ?? '', ['for', 'info', 'est'], true) ? $g['m'] : 'for';
$base = $m === 'for' && ($g['tipus'] ?? '') === 'base';
$titol = t(['for' => $base ? 'Fórmula Base' : 'Fórmules', 'info' => 'Informació Article', 'est' => 'Estadística Fórmula'][$m]);
$N = fn($v) => (float)str_replace(',', '.', trim((string)$v));
$fc = fn($x) => rtrim(rtrim(number_format((float)$x, 2, '.', ''), '0'), '.');
$e2 = fn($x) => number_format((float)$x, 2, ',', '.'); $q0 = fn($x, int $d = 3) => abs((float)$x) < 0.0005 ? '' : rtrim(rtrim(number_format((float)$x, $d, ',', '.'), '0'), ',');
$emp = ficha_empresa(); $sub = '';
// ---- fórmules triades ----
$w = ['1 = 1']; $p = []; $fi = $N($g['for_i'] ?? ''); $ff = $N($g['for_f'] ?? ''); if ($fi && !$ff) $ff = $fi;   // només la inicial: aquella
if ($fi) { $w[] = 'c.for_cod >= ?'; $p[] = $fi; } if ($ff) { $w[] = 'c.for_cod <= ?'; $p[] = $ff; }
foreach (['gru' => 'c.for_gru', 'ob' => 'c.for_ob'] as $k => $c) if ((int)($g[$k] ?? 0)) { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
$wf = implode(' AND ', $w);
$cap = fn(int $n, string $cols, string $s = '') => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($sub) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h($s !== '' ? $s : date('d/m/Y')) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$cols = function (array $cs): string { $a = '<colgroup>'; $b = '</colgroup><thead><tr>'; foreach ($cs as [$x, $mm, $num]) { $a .= $mm ? '<col style="width:' . $mm . 'mm">' : '<col>'; $b .= '<th' . ($num ? ' class="n"' : '') . '>' . h(t($x)) . '</th>'; } return $a . $b . '</tr></thead>'; };
$CTA = "ROUND(CAST(REPLACE(TRIM(a.art_ctai), ',', '.') AS DECIMAL(15,2)), 2)";   // fórmula de l'article (text a la fitxa)
$pagines = []; $err = '';
function wordwrap_u(string $s, int $n): string { $o = ''; $l = ''; foreach (explode(' ', $s) as $p) { if ($l !== '' && mb_strlen($l . ' ' . $p) > $n) { $o .= $l . "\n"; $l = $p; } else $l = $l === '' ? $p : $l . ' ' . $p; } return $o . $l; }
try {
    for_memo_taula();
    if ($m === 'for') {
        $xs = []; for ($i = 1; $i <= 4; $i++) if (($x = $N($g["x$i"] ?? '')) > 0) $xs[] = $x; if (!$xs) $xs = [1.0];
        $cc = $base ? [['Codi', 16, 1], ['Descripció', 0, 0]] : [['Codi', 16, 1], ['Descripció', 0, 0], ['Preu', 18, 1], ['Quantitat', 20, 1], ['Mesura', 22, 0], ['Cost', 20, 1], ['% Quan', 16, 1], ['%', 12, 1]];
        if ($base) { foreach ($xs as $x) $cc[] = ['× ' . $q0($x), 24, 1]; $cc[] = ['Mesura', 24, 0]; }
        $ct = $cols($cc); $nc = count($cc); $files = [];
        $treu = function () use (&$files, &$pagines, $cap, $ct) { if (!$files) return; $ini = count($pagines); foreach (llistat_pagines(fn($n) => $cap($ini + $n, $ct), $files, 46) as $pg) $pagines[] = $pg; $files = []; };
        foreach (q("SELECT c.*, gr.g_des gnom, gf.g_des onom FROM forcab c LEFT JOIN gart gr ON gr.g_cod = c.for_gru LEFT JOIN gform gf ON gf.g_cod = c.for_ob WHERE $wf ORDER BY c.for_cod", $p) as $c) {
            [$ls, $tot] = for_calcula(for_linies((float)$c['for_cod']));
            $files[] = '<tr class="lgrup"><td colspan="' . $nc . '">' . h($fc($c['for_cod']) . ' - ' . $c['for_des']) . '</td></tr>';
            $inf = array_filter([$c['for_fec'] ? t('Data') . ': ' . date('d/m/Y', strtotime((string)$c['for_fec'])) : '', trim((string)$c['gnom']) !== '' ? t('Grup') . ': ' . $c['gnom'] : '', trim((string)$c['onom']) !== '' ? t('Obrador') . ': ' . $c['onom'] : '', (float)$c['for_canf'] ? t('Quantitat a Fabricar') . ': ' . $q0($c['for_canf']) : '']);
            if ($inf) $files[] = '<tr><td></td><td colspan="' . ($nc - 1) . '">' . h(implode(' · ', $inf)) . '</td></tr>';
            $nl = 0;
            foreach ($ls as $l) {
                $nl++; if ($base && $l['g']) continue;                                        // la Fórmula Base és per a l'obrador: sense despeses ni preus
                if (!$l['art']) {   // 2.825: el text del procés, sencer i amb el número de la línia
                    foreach (explode("\n", $l['des']) as $ix => $x) foreach (explode("\n", wordwrap_u(($ix ? '' : t('Línia') . ' ' . $nl . ': ') . $x, 90)) as $y) if (trim($y) !== '') $files[] = '<tr><td></td><td colspan="' . ($nc - 1) . '"><b>' . h($y) . '</b></td></tr>';
                    continue;
                }
                $r = '<tr><td class="n">' . (int)$l['art'] . '</td><td>' . h($l['des']) . '</td>';
                if ($base) { foreach ($xs as $x) $r .= '<td class="n">' . $q0($l['can'] * $x) . '</td>'; $r .= '<td>' . h($l['med']) . '</td>'; }
                else $r .= '<td class="n">' . ($l['g'] && $l['dto'] != 0 ? '' : $e2($l['pre'])) . '</td><td class="n">' . $q0($l['can']) . '</td><td>' . h($l['g'] ? t('Despesa') : $l['med']) . '</td><td class="n">' . $e2($l['imp']) . '</td><td class="n">' . $q0($l['can2'], 2) . '</td><td class="n">' . $q0($l['dto'], 2) . '</td>';
                $files[] = $r . '</tr>';
            }
            if ($base) { $r = '<tr class="ltot"><td></td><td>' . h(t('Quantitat Total')) . '</td>'; foreach ($xs as $x) $r .= '<td class="n">' . $q0($tot['for_tcan'] * $x) . '</td>'; $files[] = $r . '<td>kg</td></tr>'; }
            else {
                foreach ([['Base', 'for_tot1', 'for_por1'], ['Despeses Fixes', 'for_tot2', 'for_por2'], ['Despeses', 'for_tot3', 'for_por3']] as [$et, $k1, $k2]) $files[] = '<tr><td></td><td colspan="4" class="n">' . h(t($et)) . '</td><td class="n">' . $e2($tot[$k1]) . '</td><td class="n">' . $q0($tot[$k2] ?? 0, 2) . ($tot[$k2] !== null ? ' %' : '') . '</td><td></td></tr>';
                $files[] = '<tr class="ltot"><td></td><td colspan="2">' . h(t('Cost Fabricació')) . '</td><td class="n">' . $q0($tot['for_tcan']) . '</td><td>kg</td><td class="n">' . $e2($tot['for_pts']) . '</td><td colspan="2"></td></tr>';
            }
            // 2.825: el comentari és un camp memo; una fila per ratlla (i les molt llargues, partides) perquè la pàgina quadri
            foreach (explode("\n", for_memo($c)) as $x) foreach (explode("\n", wordwrap_u($x, 95)) as $y) if (trim($y) !== '') $files[] = '<tr><td></td><td colspan="' . ($nc - 1) . '">' . h($y) . '</td></tr>';
            if (!empty($g['salt'])) $treu(); else $files[] = '<tr><td colspan="' . $nc . '">&nbsp;</td></tr>';
        }
        $treu();
    } elseif ($m === 'info') {
        $ai = (int)($g['art_i'] ?? 0); $af = (int)($g['art_f'] ?? 0); if ($ai && !$af) $af = $ai; $pa = $p; $wa = $wf;
        if ($ai) { $wa .= ' AND l.lin_art >= ?'; $pa[] = $ai; } if ($af) { $wa .= ' AND l.lin_art <= ?'; $pa[] = $af; }
        $prod = []; if (!empty($g['prod'])) foreach (q("SELECT $CTA f, a.art_cod, a.art_des FROM articles a WHERE TRIM(COALESCE(a.art_ctai, '')) <> '' AND a.art_baj IS NULL ORDER BY a.art_des") as $x) $prod[$fc($x['f'])][] = $x['art_cod'] . ' ' . trim((string)$x['art_des']);
        $files = []; $ant = null; $calc = [];
        foreach (q("SELECT l.lin_art art, COALESCE(a.art_des, l.lin_des) des, l.lin_num num, c.for_cod cod, c.for_des fdes FROM forlin l JOIN forcab c ON c.for_cod = l.lin_for LEFT JOIN articles a ON a.art_cod = l.lin_art
                    WHERE COALESCE(l.lin_car, '') <> 'G' AND COALESCE(l.lin_art, 0) > 0 AND $wa ORDER BY l.lin_art, c.for_cod, l.lin_num", $pa) as $r) {
            $k = $fc($r['cod']);
            if (!isset($calc[$k])) { $nums = array_column(q('SELECT lin_num FROM forlin WHERE lin_for = ? ORDER BY lin_num', [$r['cod']]), 'lin_num'); [$ls, $tot] = for_calcula(for_linies((float)$r['cod'])); $calc[$k] = [array_combine($nums, $ls), $tot]; }
            $l = $calc[$k][0][$r['num']]; $pts = (float)$calc[$k][1]['for_pts'];
            if ($ant !== (int)$r['art']) { $ant = (int)$r['art']; $files[] = '<tr class="lgrup"><td colspan="8">' . h($ant . ' - ' . $r['des']) . '</td></tr>'; }
            $files[] = '<tr><td class="n">' . h($k) . '</td><td>' . h((string)$r['fdes']) . '</td><td class="n">' . $e2($l['pre']) . '</td><td class="n">' . $q0($l['can']) . '</td><td>' . h($l['med']) . '</td><td class="n">' . $q0($l['can2'], 2) . '</td><td class="n">' . $e2($l['imp']) . '</td><td class="n">' . ($pts ? $q0($l['imp'] * 100 / $pts, 2) : '') . '</td></tr>';
            if (!empty($prod[$k])) $files[] = '<tr><td></td><td colspan="7">→ ' . h(implode(' · ', $prod[$k])) . '</td></tr>';
        }
        $ct = $cols([['Fórmula', 18, 1], ['Nom', 0, 0], ['Preu', 18, 1], ['Quantitat', 20, 1], ['Mesura', 22, 0], ['% Quan', 16, 1], ['Cost', 20, 1], ['% Cost', 16, 1]]);
        if ($files) $pagines = llistat_pagines(fn($n) => $cap($n, $ct), $files, 46);
    } else {
        $D = fn($k, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g[$k] ?? '')) ? (string)$g[$k] : $d; $des = $D('des', date('Y-m-01')); $fin = $D('fin', $des);
        $sub = date('d/m/Y', strtotime($des)) . ' ' . t('a') . ' ' . date('d/m/Y', strtotime($fin)); $tip = in_array($g['tipus'] ?? '', ['art', 'mat'], true) ? $g['tipus'] : 'for';
        // mateixa producció que l'Estadística Producció: article de producció (lin_artp), sense càrrecs ni línies que vénen d'una comanda
        $wl = ['l.`any` BETWEEN ? AND ?', 'l.lin_fec BETWEEN ? AND ?', "COALESCE(l.lin_car, '') <> 'S'", 'COALESCE(l.lin_numc, 0) = 0', "TRIM(COALESCE(a.art_ctai, '')) <> ''"]; $pl = [(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin];
        series_filtre($g, 'l.lin_serie', $wl, $pl);
        $fs = []; foreach (q("SELECT c.* FROM forcab c WHERE $wf ORDER BY c.for_cod", $p) as $c) $fs[$fc($c['for_cod'])] = ['c' => $c, 'arts' => [], 'kg' => 0.0, 'q' => 0.0];
        foreach (q("SELECT a.art_cod, MAX(a.art_des) des, MAX($CTA) f, MAX(COALESCE(a.art_pf, 0)) pf, SUM(COALESCE(l.lin_can, 0)) q FROM alblin l JOIN articles a ON a.art_cod = COALESCE(l.lin_artp, l.lin_art) WHERE " . implode(' AND ', $wl) . ' GROUP BY a.art_cod ORDER BY a.art_cod', $pl) as $r) {
            $k = $fc($r['f']); if (!isset($fs[$k]) || (float)$r['q'] == 0) continue;
            $kg = (float)$r['q'] * (float)$r['pf']; $fs[$k]['arts'][] = $r + ['kg' => $kg]; $fs[$k]['kg'] += $kg; $fs[$k]['q'] += (float)$r['q'];
        }
        $fs = array_filter($fs, fn($x) => (bool)$x['arts']); $files = []; $mat = []; $T = ['q' => 0.0, 'kg' => 0.0, 'c' => 0.0]; $sense = 0;
        foreach ($fs as $k => $x) {
            [$ls, $tot] = for_calcula(for_linies((float)$x['c']['for_cod'])); $tc = (float)$tot['for_tcan']; $cq = $tc ? (float)$tot['for_pts'] / $tc : 0.0;   // cost d'un quilo de massa
            if ($tip === 'mat') foreach ($ls as $l) { if ($l['g'] || !$l['art'] || !$tc) continue; $n = $x['kg'] * for_kg($l, (float)$l['can']) / $tc; $a = (int)$l['art']; $mat[$a] ??= ['des' => $l['des'], 'med' => !empty($l['uni']) ? $l['med'] : 'kg', 'q' => 0.0, 'c' => 0.0, 'n' => 0]; $mat[$a]['q'] += $n; $mat[$a]['c'] += $n * (float)$l['pre']; $mat[$a]['n']++; }
            else {
                $fl = fn(string $cod, string $nom, float $q, float $kg, bool $b) => '<tr' . ($b ? ' style="font-weight:bold"' : '') . '><td class="n">' . h($cod) . '</td><td>' . ($b ? '' : '&nbsp;&nbsp;&nbsp;') . h($nom) . '</td><td class="n">' . $q0($q) . '</td><td class="n">' . $q0($kg) . '</td><td class="n">' . ($tc ? $q0($kg / $tc, 2) : '') . '</td><td class="n">' . $e2($kg * $cq) . '</td></tr>';
                $files[] = $fl($k, (string)$x['c']['for_des'], $x['q'], $x['kg'], $tip === 'art');
                if ($tip === 'art') foreach ($x['arts'] as $r) $files[] = $fl((string)$r['art_cod'], (string)$r['des'] . ((float)$r['pf'] == 0.0 ? ' (' . t('sense pes') . ')' : ''), (float)$r['q'], $r['kg'], false);
            }
            foreach ($x['arts'] as $r) if ((float)$r['pf'] == 0.0) $sense++;
            $T['q'] += $x['q']; $T['kg'] += $x['kg']; $T['c'] += $x['kg'] * $cq;
        }
        if ($tip === 'mat') {
            ksort($mat); $tm = 0.0; foreach ($mat as $a => $x) { $tm += $x['c']; $files[] = '<tr><td class="n">' . $a . '</td><td>' . h($x['des']) . '</td><td class="n">' . $q0($x['q']) . '</td><td>' . h($x['med']) . '</td><td class="n">' . $x['n'] . '</td><td class="n">' . $e2($x['c']) . '</td></tr>'; }
            if ($files) $files[] = '<tr class="ltot"><td></td><td colspan="4">' . h(t('TOTAL')) . '</td><td class="n">' . $e2($tm) . '</td></tr>';
            $ct = $cols([['Codi', 18, 1], ['Matèria', 0, 0], ['Quantitat', 26, 1], ['Mesura', 24, 0], ['Fórmules', 20, 1], ['Cost', 26, 1]]);
        } else {
            if ($files) $files[] = '<tr class="ltot"><td></td><td>' . h(t('TOTAL')) . '</td><td class="n">' . $q0($T['q']) . '</td><td class="n">' . $q0($T['kg']) . '</td><td></td><td class="n">' . $e2($T['c']) . '</td></tr>';
            $ct = $cols([['Codi', 18, 1], ['Fórmula', 0, 0], ['Quantitat', 24, 1], ['Quilos', 26, 1], ['Masses', 20, 1], ['Cost', 26, 1]]);
        }
        if ($sense && $files) $files[] = '<tr><td colspan="6">' . h(sprintf(t('%d articles no tenen «Pes art. fórmula» a la fitxa: no sumen quilos ni cost.'), $sense)) . '</td></tr>';
        if ($files) $pagines = llistat_pagines(fn($n) => $cap($n, $ct), $files, 48);
    }
    if (!$pagines) $pagines = ['<div class="lfull">' . $cap(1, '') . '<tr><td>' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
} catch (Throwable $e) { error_log('erpweb formula_imp: ' . $e->getMessage()); $pagines = ['<div class="lfull"><p>' . h(motivo_bd($e)) . '</p></div>']; }
llistat_sortida($pagines, $titol);
