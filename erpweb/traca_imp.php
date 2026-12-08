<?php
// 2.628 (08/12/2026, l'usuari: traçabilitat en els dos sentits). Full d'un lot:
//   - LOT de matèria (el del proveïdor, l'etiqueta del sac A123.2.26 o el codi GS1) → l'entrada, i TOTES les fabricacions on ha anat amb els lots dels productes;
//   - FABRICACIÓ (F480) o lot de producte (F480.1.231126.21.41) → els productes i TOTS els lots de matèria que porta, també el que va sortir SENSE LOT.
//   ?q= · o bé ?art=&des=&fin= (per article i dates). Cada obrador només veu les seves fabricacions (com a Fabricació).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/obrador.php';
require_once __DIR__ . '/inc/lots.php';
require_login();
$g = $_GET; $any = (int)($g['y'] ?? 0) ?: any_actual(); $c = trim((string)($g['q'] ?? '')); $art = (int)($g['art'] ?? 0);
$des = lot_data($g['des'] ?? '') ?? date('Y-m-d', strtotime('-60 days')); $fin = lot_data($g['fin'] ?? '') ?? date('Y-m-d');
$titol = t('Traçabilitat d\'un lot'); $emp = ficha_empresa(); $err = ''; $files = []; $obr = (int)($_SESSION['obr'] ?? 0);
const TR_MAX = 150;
$fabOk = $obr ? ' AND c.alb_cli = ' . $obr : '';
$fila = fn(string $cl, array $v) => '<tr' . ($cl ? ' class="' . $cl . '"' : '') . '><td>' . h($v[0]) . '</td><td>' . h($v[1]) . '</td><td>' . h($v[2]) . '</td><td class="n">' . h($v[3]) . '</td><td>' . h($v[4]) . '</td><td>' . h($v[5]) . '</td><td>' . h($v[6]) . '</td></tr>';
$tit = fn(string $t) => '<tr class="lgrup"><td colspan="7">' . h($t) . '</td></tr>';
$buit = fn(string $t) => '<tr class="fa"><td></td><td colspan="6">' . h($t) . '</td></tr>';
/** Els lots de PRODUCTE d'una fabricació. */
$productes = fn(int $y, string $k) => q('SELECT e.art, e.lot, COALESCE(l.lin_des, a.art_des) d, l.lin_can can, w.g_des treb FROM fab_envas e LEFT JOIN albml l ON l.`any` = e.`any` AND l.lin_clave = e.fab_clave AND l.lin_num = e.lin
    LEFT JOIN articles a ON a.art_cod = e.art LEFT JOIN trabajo w ON w.g_cod = e.treb WHERE e.`any` = ? AND e.fab_clave = ? ORDER BY e.lin', [$y, $k]);
try {
    lot_taules(); $ent = []; $fab = [];   // entrades [any, clau, línia] i fabricacions [any, clau] trobades
    $afE = function ($y, $k, $n) use (&$ent) { $ent["$y|$k|$n"] = [(int)$y, (string)$k, (int)$n]; };
    $afF = function ($y, $k) use (&$fab) { $fab["$y|$k"] = [(int)$y, (string)$k]; };
    if ($c !== '') {
        $C = strtoupper($c);
        if (preg_match('/^([A-Z]+\d+)\.\d+\.\d{4}(\d{2})\.\d{2}\.\d{2}$/', $C, $m)) $afF(q1('SELECT 1 x FROM fabricacio WHERE `any` = ? AND fab_clave = ?', [2000 + (int)$m[2], $m[1]]) ? 2000 + (int)$m[2] : $any, $m[1]);   // lot de producte
        elseif (preg_match('/^([A-Z0-9]+)\.(\d{1,5})(?:\.(\d{2}))?$/', $C, $m)) { foreach (isset($m[3]) ? [2000 + (int)$m[3]] : [$any, $any - 1] as $y) if (lot_linia($y, $m[1], (int)$m[2])) { $afE($y, $m[1], (int)$m[2]); break; } }
        elseif (preg_match('/^F\d+$/', $C) && ($x = q1('SELECT fab_clave FROM fabricacio WHERE `any` = ? AND (fab_clave = ? OR cons_clave = ?)', [$any, $C, $C]))) $afF($any, $x['fab_clave']);
        if (!$ent && !$fab) {                                                                     // el lot del proveïdor (escrit, o dins del codi GS1)
            $gs = lot_gs1($c); $arts = $gs && $gs['gtin'] !== '' ? lot_articles_codi($gs['gtin']) : []; $lot = $gs ? $gs['lot'] : lot_net($c);
            if ($lot !== '') {
                $w = $arts ? ' AND lin_art IN (' . implode(',', $arts) . ')' : ''; $p = [$gs ? $lot : '%' . addcslashes($lot, '%_\\') . '%'];
                foreach (q("SELECT lin_any, lin_clave, lin_nl, lin_art FROM lotes WHERE lin_lot LIKE ?$w ORDER BY lin_any DESC, lin_clave DESC LIMIT " . TR_MAX, $p) as $r) {
                    $n = (int)$r['lin_nl'] ?: (int)(q1('SELECT lin_num FROM albml WHERE `any` = ? AND lin_clave = ? AND lin_art = ? LIMIT 1', [(int)$r['lin_any'], $r['lin_clave'], (int)$r['lin_art']])['lin_num'] ?? 0);
                    if ($n) $afE($r['lin_any'], $r['lin_clave'], $n); }
                if (!$gs) foreach (q('SELECT DISTINCT `any` y, fab_clave FROM fab_envas WHERE lot LIKE ? LIMIT 50', $p) as $r) $afF($r['y'], $r['fab_clave']);
            }
        }
    } elseif ($art) {
        foreach (q("SELECT l.`any` y, l.lin_clave k, l.lin_num n FROM albml l JOIN albmc c ON c.`any` = l.`any` AND c.alb_clave = l.lin_clave WHERE l.lin_art = ? AND l.lin_can > 0 AND c.alb_fec BETWEEN ? AND ?
                    AND NOT EXISTS (SELECT 1 FROM fabricacio x WHERE x.`any` = c.`any` AND x.fab_clave = c.alb_clave) ORDER BY c.alb_fec DESC LIMIT " . TR_MAX, [$art, $des, $fin]) as $r) $afE($r['y'], $r['k'], $r['n']);
        foreach (q('SELECT DISTINCT e.`any` y, e.fab_clave k, c.alb_fec FROM fab_envas e JOIN albmc c ON c.`any` = e.`any` AND c.alb_clave = e.fab_clave WHERE e.art = ? AND c.alb_fec BETWEEN ? AND ? ORDER BY c.alb_fec DESC LIMIT ' . TR_MAX, [$art, $des, $fin]) as $r) $afF($r['y'], $r['k']);
    } else $err = t('Escriu el lot, l\'etiqueta o la fabricació (o un article).');

    // ---- LOT DE MATÈRIA → FABRICACIONS ----
    foreach ($ent as [$y, $k, $n]) {
        $l = lot_linia($y, $k, $n); if (!$l) continue;
        $files[] = $tit(t('ENTRADA') . ' · ' . trim((string)$l['d']) . ' · ' . ($l['lot'] ? t('Lot') . ' ' . $l['lot'] : t('SENSE LOT')));
        $files[] = $fila('', [lot_dma((string)$l['f']), $l['codi'], trim((string)$l['d']), lot_q3($l['can']), (string)$l['lot'], lot_dma($l['cad']), trim((string)$l['pd'])]);
        $s = q1('SELECT COUNT(*) n, SUM(actiu) a, SUM(merma) m FROM materia WHERE alb_any = ? AND alb_clave = ? AND lin_num = ?', [$y, $k, $n]);
        $files[] = $fila('lsec', ['', '', sprintf(t('Sacs oberts: %d de %d'), (int)$s['n'], $l['sacs']) . ((int)$s['a'] ? ' (' . t('en ús') . ': ' . (int)$s['a'] . ')' : '') . ((float)$s['m'] > 0.0005 ? ' · ' . t('merma') . ' ' . lot_q3($s['m']) : ''), '', '', '', '']);
        $us = q("SELECT f.`any` y, f.fab_clave k, SUM(f.can) can, MAX(c.alb_fec) fec, MAX(x.for_des) fd, MAX(v.g_des) ob FROM fab_lot f JOIN albmc c ON c.`any` = f.`any` AND c.alb_clave = f.fab_clave LEFT JOIN fabricacio x ON x.`any` = f.`any` AND x.fab_clave = f.fab_clave
                 LEFT JOIN proveed v ON v.g_cod = c.alb_cli WHERE f.alb_any = ? AND f.alb_clave = ? AND f.alb_lin = ?$fabOk GROUP BY f.`any`, f.fab_clave ORDER BY fec, k", [$y, $k, $n]);
        foreach ($us as $u) {
            $files[] = $fila('lfab', [lot_dma((string)$u['fec']), $u['k'], '→ ' . trim((string)$u['fd']), lot_q3($u['can']), '', '', trim((string)$u['ob'])]);
            foreach ($productes((int)$u['y'], (string)$u['k']) as $r) $files[] = $fila('', ['', '', '     ' . trim((string)$r['d']), lot_q3($r['can']), (string)$r['lot'], '', trim((string)$r['treb'])]);
        }
        if (!$us) $files[] = $buit(t('Encara no s\'ha fabricat res amb aquest lot.'));
    }
    // ---- FABRICACIÓ → LOTS DE MATÈRIA ----
    foreach ($fab as [$y, $k]) {
        $x = q1("SELECT x.*, c.alb_fec, v.g_des ob, w.g_des tn FROM fabricacio x JOIN albmc c ON c.`any` = x.`any` AND c.alb_clave = x.fab_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli LEFT JOIN trabajo w ON w.g_cod = x.treb WHERE x.`any` = ? AND x.fab_clave = ?$fabOk", [$y, $k]);
        if (!$x) continue;
        $files[] = $tit(t('FABRICACIÓ') . ' ' . $k . ' · ' . trim((string)$x['for_des']) . ' · ' . lot_dma((string)$x['alb_fec']) . ' ' . $x['hora'] . ' · ' . trim((string)$x['ob']) . ($x['tn'] ? ' · ' . trim((string)$x['tn']) : ''));
        foreach ($productes($y, $k) as $r) $files[] = $fila('lfab', ['', (string)$r['art'], trim((string)$r['d']), lot_q3($r['can']), (string)$r['lot'], '', trim((string)$r['treb'])]);
        $per = []; foreach (q('SELECT f.*, c.alb_fec, v.g_des pd FROM fab_lot f LEFT JOIN albmc c ON c.`any` = f.alb_any AND c.alb_clave = f.alb_clave LEFT JOIN proveed v ON v.g_cod = c.alb_cli WHERE f.`any` = ? AND f.fab_clave = ? ORDER BY f.lin, f.id', [$y, $k]) as $r) $per[(int)$r['lin']][] = $r;
        $pes = []; foreach (q('SELECT lin, pes FROM fab_pesada WHERE `any` = ? AND fab_clave = ?', [$y, $k]) as $r) $pes[(int)$r['lin']] = (int)$r['pes'];
        foreach (q('SELECT lin_num, lin_art, lin_des, -lin_can can FROM albml WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num', [$y, (string)$x['cons_clave']]) as $l) {
            $nl = (int)$l['lin_num']; $d = trim((string)$l['lin_des']); $cal = lot_cal($y, (int)$l['lin_art']);   // l'aigua (no es compra) no ha de portar lot
            if (empty($per[$nl])) { $files[] = $fila($cal ? 'fa' : '', ['', (string)$l['lin_art'], $d, lot_q3($l['can']), isset($pes[$nl]) && !$pes[$nl] ? t('sense pesar') : ($cal ? t('SENSE LOT') : '—'), '', '']); continue; }
            foreach ($per[$nl] as $r) $files[] = $r['materia'] ? $fila($r['lot'] ? '' : 'fa', [lot_dma($r['alb_fec']), lot_codi((int)$r['alb_any'], (string)$r['alb_clave'], (int)$r['alb_lin']), $d, lot_q3($r['can']), $r['lot'] ?: t('SENSE LOT'), lot_dma($r['cad']), trim((string)$r['pd'])])
                                                               : $fila($cal ? 'fa' : '', ['', (string)$l['lin_art'], $d, lot_q3($r['can']), $cal ? t('SENSE LOT') : '—', '', '']);
        }
    }
} catch (Throwable $e) { error_log('erpweb traca: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:16mm"><col style="width:25mm"><col><col style="width:17mm"><col style="width:40mm"><col style="width:16mm"><col style="width:30mm"></colgroup><thead><tr><th>' . h(t('Data')) . '</th><th>' . h(t('Document')) . '</th><th>' . h(t('Nom')) . '</th><th class="n">' . h(t('Quantitat'))
      . '</th><th>' . h(t('Lot')) . '</th><th>' . h(t('Caducitat')) . '</th><th>' . h(t('Proveïdor') . ' / ' . t('Obrador')) . '</th></tr></thead>';
$rang = $c !== '' ? $c : ($art ? t('Article') . " $art · " . lot_dma($des) . ' - ' . lot_dma($fin) : '');
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang"><b>' . h($rang) . '</b></span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(date('d/m/Y H:i')) . '</span></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err !== '') $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="7">' . h(t('No trobo aquest lot ni aquesta fabricació.')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 46);
llistat_sortida($pagines, $titol, '.ll tr.fa td{color:#b3261e;font-weight:700}.ll tr.lfab td{font-weight:700}.ll tr.lsec td{color:#444}.ll tr.lgrup td{border-top:.2mm solid #888;background:#f3ead9}');
