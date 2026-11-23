<?php
// Llistat Stock Actual (artst: stock per article, magatzem i lot) i Llistat Moviments Magatzem (com FACWIN, ListAlm 50 / 51):
//   entrades = línies d'albarans de compra (albml) · sortides = línies d'albarans de venda (alblin), d'articles amb Control Stock.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/estoc.php';   // 2.31: estoc per inventari (Iniciar Stock)
require __DIR__ . '/inc/envas.php';   // 1.97: l'estoc també en ENVASOS (amb l'envàs per defecte de l'article): «725 = 12 × Safata 3×20 + 5»
require_login();
try { env_taules(); } catch (Throwable $e) {}
$envCache = [];
$enEnv = function (int $art, float $q) use (&$envCache): string {   // text en envasos (o '' si l'article no en té)
    if (!array_key_exists($art, $envCache)) { try { $envCache[$art] = art_envas_defecte($art); } catch (Throwable $e) { $envCache[$art] = null; } }
    $t = env_text($q, $envCache[$art]); return $t !== '' ? '<br><small style="color:#2e7d32">📦 ' . h($t) . '</small>' : '';
};
$g = $_GET; $any = any_actual();
$m = ($g['m'] ?? '') === 'mov' ? 'mov' : 'stock';
$titol = t($m === 'mov' ? 'Llistat Moviments Magatzem' : 'Llistat Stock Actual');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-01');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : date('Y-m-d');
$q3 = fn($x) => rtrim(rtrim(number_format((float)$x, 3, '.', ','), '0'), '.');
$dd = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$emp = ficha_empresa(); $err = ''; $files = []; $rang = ''; $cols = '';
// filtres comuns sobre l'article
$wa = []; $pa = [];
if ((int)($g['art_i'] ?? 0)) { $wa[] = 'a.art_cod >= ?'; $pa[] = (int)$g['art_i']; }
if ((int)($g['art_f'] ?? 0)) { $wa[] = 'a.art_cod <= ?'; $pa[] = (int)$g['art_f']; }
if ((int)($g['gru'] ?? 0)) { $wa[] = 'a.art_gru = ?'; $pa[] = (int)$g['gru']; }
$alm = (int)($g['alm'] ?? 0); $ord = in_array($g['ord'] ?? '', ['alm', 'art', 'data'], true) ? $g['ord'] : ($m === 'mov' ? 'art' : 'alm');
try {
    if ($m === 'stock') {
        $w = $wa; $p = $pa;
        if ($alm) { $w[] = 's.art_alm = ?'; $p[] = $alm; }
        if (!empty($g['zero'])) $w[] = 'COALESCE(s.art_st, 0) <> 0';
        if (!empty($g['min'])) $w[] = 'COALESCE(a.art_min, 0) > (SELECT COALESCE(SUM(x.art_st), 0) FROM artst x WHERE x.art_cod = s.art_cod)';
        $rs = q('SELECT s.art_alm, mg.g_des alm_des, s.art_cod, a.art_des, s.art_lot, s.art_cad, s.art_st, a.art_min FROM artst s JOIN articles a ON a.art_cod = s.art_cod LEFT JOIN almacen mg ON mg.g_cod = s.art_alm'
              . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ' . ($ord === 'alm' ? 's.art_alm, s.art_cod, s.art_lot' : 's.art_cod, s.art_alm, s.art_lot'), $p);
        // (2.31) els magatzems amb INVENTARI: estoc = darrer inventari + entrades − sortides (al dia d'avui); la resta, l'estoc de FACWIN (artst)
        try { inv_taules(); $mInv = inv_magatzems(); } catch (Throwable $e) { $mInv = []; }
        if ($alm) $mInv = array_values(array_intersect($mInv, [$alm]));
        if ($mInv) {
            $rs = array_values(array_filter($rs, fn($r) => !in_array((int)$r['art_alm'], $mInv, true)));
            foreach ($mInv as $mg) {
                $st = estoc_magatzem($mg, date('Y-m-d')); if (!$st) continue;
                $wa2 = $wa; $pa2 = $pa; $wa2[] = 'a.art_cod IN (' . implode(',', array_map('intval', array_keys($st))) . ')';
                $md = (string)(q1('SELECT g_des FROM almacen WHERE g_cod = ?', [$mg])['g_des'] ?? '');
                foreach (q('SELECT a.art_cod, a.art_des, a.art_min FROM articles a WHERE ' . implode(' AND ', $wa2), $pa2) as $a) {
                    $q = $st[(int)$a['art_cod']] ?? 0.0;
                    if (!empty($g['zero']) && abs($q) < 0.00005) continue;
                    $rs[] = ['art_alm' => $mg, 'alm_des' => $md, 'art_cod' => (int)$a['art_cod'], 'art_des' => $a['art_des'], 'art_lot' => '', 'art_cad' => null, 'art_st' => $q, 'art_min' => $a['art_min']];
                }
            }
            if (!empty($g['min'])) { $tot = []; foreach ($rs as $r) $tot[(int)$r['art_cod']] = ($tot[(int)$r['art_cod']] ?? 0) + (float)$r['art_st']; $rs = array_values(array_filter($rs, fn($r) => (float)$r['art_min'] > ($tot[(int)$r['art_cod']] ?? 0))); }
            usort($rs, fn($x, $y) => $ord === 'alm' ? [(int)$x['art_alm'], (int)$x['art_cod']] <=> [(int)$y['art_alm'], (int)$y['art_cod']] : [(int)$x['art_cod'], (int)$x['art_alm']] <=> [(int)$y['art_cod'], (int)$y['art_alm']]);
        }
        $cols = '<colgroup><col style="width:34mm"><col style="width:18mm"><col><col style="width:28mm"><col style="width:20mm"><col style="width:20mm"><col style="width:18mm"></colgroup><thead><tr><th>' . h(t('Magatzem')) . '</th><th class="n">' . h(t('Article')) . '</th><th>' . h(t('Descripció')) . '</th><th>' . h(t('Lot')) . '</th><th>' . h(t('Caducitat')) . '</th><th class="n">' . h(t('Stock')) . '</th><th class="n">' . h(t('Mínim')) . '</th></tr></thead>';
        $rang = t('Data') . ' ' . date('d/m/Y');
        $ant = null; $sub = 0.0; $tot = 0.0;
        foreach ($rs as $r) {
            $k = $ord === 'alm' ? (string)$r['art_alm'] : (string)$r['art_cod'];
            if ($ord === 'alm' && $k !== $ant) { if ($ant !== null) $files[] = '<tr class="lsub"><td colspan="5">' . h(t('Total magatzem')) . '</td><td class="n">' . $q3($sub) . '</td><td></td></tr>'; $files[] = '<tr class="lgrup"><td colspan="7">' . h($r['art_alm'] . ' - ' . $r['alm_des']) . '</td></tr>'; $ant = $k; $sub = 0.0; }
            $sota = (float)$r['art_min'] > 0 && (float)$r['art_st'] < (float)$r['art_min'];
            $files[] = '<tr' . ($sota ? ' style="color:#b3261e"' : '') . '><td>' . ($ord === 'alm' ? '' : h($r['art_alm'] . ' ' . $r['alm_des'])) . '</td><td class="n">' . h((string)$r['art_cod']) . '</td><td>' . h((string)$r['art_des']) . $enEnv((int)$r['art_cod'], (float)$r['art_st']) . '</td><td>' . h((string)$r['art_lot']) . '</td><td>' . h($dd($r['art_cad'])) . '</td>'
                     . '<td class="n">' . $q3($r['art_st']) . '</td><td class="n">' . ((float)$r['art_min'] ? $q3($r['art_min']) : '') . '</td></tr>';
            $sub += (float)$r['art_st']; $tot += (float)$r['art_st'];
        }
        if ($rs && $ord === 'alm') $files[] = '<tr class="lsub"><td colspan="5">' . h(t('Total magatzem')) . '</td><td class="n">' . $q3($sub) . '</td><td></td></tr>';
        if ($rs) $files[] = '<tr class="ltot"><td colspan="5">' . h(t('TOTAL')) . ' (' . count($rs) . ')</td><td class="n">' . $q3($tot) . '</td><td></td></tr>';
    } else {
        // Moviments: entrades (compra) i sortides (venda) de les línies amb magatzem, d'articles amb Control Stock
        $w = array_merge($wa, ['a.art_st = 1', 'l.lin_alm IS NOT NULL', 'l.lin_alm <> 0', 'COALESCE(l.lin_can, 0) <> 0', 'c.alb_fec BETWEEN ? AND ?']); $p = array_merge($pa, [$des, $fin]);
        if ($alm) { $w[] = 'l.lin_alm = ?'; $p[] = $alm; }
        $sql = fn($tc, $tl, $tp, $tk, $tr, $tipus) => "SELECT '$tipus' tip, c.alb_fec fec, c.alb_serie, c.alb_num, c.alb_cli cli, t.$tr raz, l.lin_art art, COALESCE(a.art_des, l.lin_des) des, l.lin_alm alm, mg.g_des alm_des, l.lin_can can
             FROM `$tl` l JOIN `$tc` c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave JOIN articles a ON a.art_cod = l.lin_art LEFT JOIN `$tp` t ON t.$tk = c.alb_cli LEFT JOIN almacen mg ON mg.g_cod = l.lin_alm
             WHERE " . implode(' AND ', $w);
        $rs = q('SELECT * FROM (' . $sql('albmc', 'albml', 'proveed', 'g_cod', 'g_des', 'E') . ' UNION ALL ' . $sql('albcab', 'alblin', 'clients', 'cli_cod', 'cli_raz', 'S') . ') x ORDER BY '
              . ['art' => 'art, alm, fec', 'alm' => 'alm, art, fec', 'data' => 'fec, art'][$ord], array_merge($p, $p));
        $rang = t('Des de') . ' ' . $dd($des) . ' ' . t('a') . ' ' . $dd($fin);
        if (($g['tip'] ?? 'det') === 'tot') {
            $ag = [];
            foreach ($rs as $r) { $k = $r['art'] . '|' . $r['alm']; $ag[$k] ??= ['art' => $r['art'], 'des' => $r['des'], 'alm' => $r['alm'] . ' ' . $r['alm_des'], 'e' => 0.0, 's' => 0.0]; $ag[$k][$r['tip'] === 'E' ? 'e' : 's'] += (float)$r['can']; }
            $cols = '<colgroup><col style="width:18mm"><col><col style="width:36mm"><col style="width:22mm"><col style="width:22mm"><col style="width:22mm"></colgroup><thead><tr><th class="n">' . h(t('Article')) . '</th><th>' . h(t('Descripció')) . '</th><th>' . h(t('Magatzem')) . '</th><th class="n">' . h(t('Entrades')) . '</th><th class="n">' . h(t('Sortides')) . '</th><th class="n">' . h(t('Diferència')) . '</th></tr></thead>';
            $te = $ts = 0.0;
            foreach ($ag as $x) { $files[] = '<tr><td class="n">' . h((string)$x['art']) . '</td><td>' . h((string)$x['des']) . $enEnv((int)$x['art'], (float)$x['e'] - (float)$x['s']) . '</td><td>' . h($x['alm']) . '</td><td class="n">' . $q3($x['e']) . '</td><td class="n">' . $q3($x['s']) . '</td><td class="n">' . $q3($x['e'] - $x['s']) . '</td></tr>'; $te += $x['e']; $ts += $x['s']; }
            if ($ag) $files[] = '<tr class="ltot"><td colspan="3">' . h(t('TOTAL')) . '</td><td class="n">' . $q3($te) . '</td><td class="n">' . $q3($ts) . '</td><td class="n">' . $q3($te - $ts) . '</td></tr>';
        } else {
            $cols = '<colgroup><col style="width:18mm"><col style="width:18mm"><col style="width:13mm"><col><col style="width:16mm"><col style="width:40mm"><col style="width:12mm"><col style="width:18mm"><col style="width:18mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Document')) . '</th><th class="n">' . h(t('Codi')) . '</th><th>' . h(t('Client / Proveïdor')) . '</th><th class="n">' . h(t('Article')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Mag.')) . '</th><th class="n">' . h(t('Entrada')) . '</th><th class="n">' . h(t('Sortida')) . '</th></tr></thead>';
            $te = $ts = 0.0;
            foreach ($rs as $r) { $e = $r['tip'] === 'E';
                $files[] = '<tr><td>' . h($dd($r['fec'])) . '</td><td>' . h(($e ? 'C ' : '') . $r['alb_serie'] . '-' . $r['alb_num']) . '</td><td class="n">' . h((string)$r['cli']) . '</td><td>' . h((string)$r['raz']) . '</td><td class="n">' . h((string)$r['art']) . '</td><td>' . h((string)$r['des']) . '</td><td class="n">' . h((string)$r['alm']) . '</td>'
                         . '<td class="n">' . ($e ? $q3($r['can']) : '') . '</td><td class="n">' . ($e ? '' : $q3($r['can'])) . '</td></tr>';
                if ($e) $te += (float)$r['can']; else $ts += (float)$r['can']; }
            if ($rs) $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . ' (' . h(t('Diferència')) . ' ' . $q3($te - $ts) . ')</td><td class="n">' . $q3($te) . '</td><td class="n">' . $q3($ts) . '</td></tr>';
        }
    }
} catch (Throwable $e) { error_log('erpweb estoc: ' . $e->getMessage()); $err = motivo_bd($e); }
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="9">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 52);
llistat_sortida($pagines, $titol);
