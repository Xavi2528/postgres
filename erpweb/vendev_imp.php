<?php
// Informe Venda-Devolucions (com FACWIN InformeZ opció 7 + RepFacl), per botiga i article:
//   ALB FACWIN = albarans de l'Oficina al client de la botiga (t49ten.em_cli; sense les línies d'encàrrec lin_enc = 'S')
//   PREV. / REAL = full de comanda de la botiga (t72ped lin_can / lin_ser)
//   ENTRADA / SORTIDA = albarans de magatzem de la botiga (t73albl, quantitat + / −) · DEVOL. = els de devolució (tpv_cli = -1)
//   VENDA = tiquets (t21lin; sense «Total a 0», només les línies amb import)
//   DIF. = REAL + ENTRADA − VENDA − SORTIDA − DEVOL. (com FACWIN: l'albarà de l'Oficina no hi entra)
// Una botiga amb «suma a» (t49ten.em_ten1) marcada surt dins d'aquella, com FACWIN.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$re = '/^\d{4}-\d{2}-\d{2}$/';
$des = preg_match($re, (string)($g['des'] ?? '')) ? $g['des'] : date('Y-m-d');
$fin = preg_match($re, (string)($g['fin'] ?? '')) ? $g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
$titol = t('Informe Venda-Devolucions');
$err = ''; $dades = []; $noms = [];
try {
    $tens = []; foreach (q('SELECT em_cod, em_nom, em_cli, em_ten1 FROM t49ten') as $r) { $tens[(int)$r['em_cod']] = $r; $noms[(int)$r['em_cod']] = trim((string)$r['em_nom']); }
    $tdas = array_values(array_filter(array_map('intval', (array)($g['tda'] ?? [])), fn($x) => $x > 0));
    if (!$tdas) $tdas = array_map('intval', array_column(q('SELECT DISTINCT tienda FROM t21cab WHERE tienda > 0 AND tpv_fec BETWEEN ? AND ? ORDER BY 1', [$des, $fin]), 'tienda'));
    // filtre d'articles (codi, grup, grup de caixa, tipus): la llista dels que valen, o null = tots
    $aw = []; $ap = [];
    foreach (['art_i' => 'art_cod >= ?', 'art_f' => 'art_cod <= ?'] as $k => $c) if (trim((string)($g[$k] ?? '')) !== '' && ctype_digit(trim((string)$g[$k]))) { $aw[] = $c; $ap[] = (int)$g[$k]; }
    foreach (['gru' => 'art_gru', 'cai' => 'art_tpv', 'tip' => 'art_mod'] as $k => $c) if (trim((string)($g[$k] ?? '')) !== '') { $aw[] = "$c = ?"; $ap[] = trim((string)$g[$k]); }
    $valen = $aw ? array_flip(array_map('strval', array_column(q('SELECT art_cod FROM articles WHERE ' . implode(' AND ', $aw), $ap), 'art_cod'))) : null;
    $artNom = []; foreach (q('SELECT art_cod, art_des FROM articles') as $r) $artNom[(string)$r['art_cod']] = (string)$r['art_des'];
    $y1 = (int)substr($des, 0, 4); $y2 = (int)substr($fin, 0, 4);
    $posa = function (int $grp, $art, $des, string $col, float $q) use (&$dades, $valen) {
        $art = trim((string)$art); if ($art === '' || ($valen !== null && !isset($valen[$art]))) return;
        $d = &$dades[$grp][$art]; $d ??= ['des' => '', 'alb' => 0.0, 'pre' => 0.0, 'rea' => 0.0, 'ent' => 0.0, 'ven' => 0.0, 'sor' => 0.0, 'dev' => 0.0];
        if ($d['des'] === '' && trim((string)$des) !== '') $d['des'] = trim((string)$des);
        $d[$col] += $q;
    };
    foreach ($tdas as $t) {
        $grp = $t; $s = (int)($tens[$t]['em_ten1'] ?? 0);
        if ($s && $s !== $t && in_array($s, $tdas, true)) $grp = $s;            // suma a una altra botiga marcada
        $cli = (int)($tens[$t]['em_cli'] ?? 0);
        if ($cli) foreach (q("SELECT lin_art a, MAX(lin_des) d, SUM(COALESCE(lin_can,0)) q FROM alblin WHERE `any` BETWEEN ? AND ? AND lin_fec BETWEEN ? AND ? AND lin_cli = ? AND COALESCE(lin_enc,'') <> 'S' AND COALESCE(lin_serie,'') <> 'G' GROUP BY lin_art", [$y1, $y2, $des, $fin, $cli]) as $r) $posa($grp, $r['a'], $r['d'], 'alb', (float)$r['q']);
        foreach (q('SELECT lin_art a, MAX(lin_des) d, SUM(COALESCE(lin_can,0)) p, SUM(COALESCE(lin_ser,0)) s FROM t72ped WHERE tienda = ? AND lin_fec BETWEEN ? AND ? GROUP BY lin_art', [$t, $des, $fin]) as $r) { $posa($grp, $r['a'], $r['d'], 'pre', (float)$r['p']); $posa($grp, $r['a'], $r['d'], 'rea', (float)$r['s']); }
        foreach (q('SELECT tpv_art a, MAX(tpv_des) d, SUM(COALESCE(tpv_can,0)) q FROM t21lin WHERE tienda = ? AND tpv_fec BETWEEN ? AND ?' . (empty($g['zero']) ? ' AND COALESCE(tpv_imp,0) <> 0' : '') . ' GROUP BY tpv_art', [$t, $des, $fin]) as $r) $posa($grp, $r['a'], $r['d'], 'ven', (float)$r['q']);
        foreach (q('SELECT tpv_art a, MAX(tpv_des) d, SUM(CASE WHEN tpv_cli = -1 THEN tpv_can ELSE 0 END) dv, SUM(CASE WHEN COALESCE(tpv_cli,0) <> -1 AND tpv_can > 0 THEN tpv_can ELSE 0 END) en,
                    SUM(CASE WHEN COALESCE(tpv_cli,0) <> -1 AND tpv_can < 0 THEN -tpv_can ELSE 0 END) so FROM t73albl WHERE tienda = ? AND tpv_fec BETWEEN ? AND ? GROUP BY tpv_art', [$t, $des, $fin]) as $r) {
            $posa($grp, $r['a'], $r['d'], 'dev', (float)$r['dv']); $posa($grp, $r['a'], $r['d'], 'ent', (float)$r['en']); $posa($grp, $r['a'], $r['d'], 'sor', (float)$r['so']);
        }
    }
    ksort($dades);
} catch (Throwable $e) { error_log('erpweb vendev: ' . $e->getMessage()); $err = motivo_bd($e); }

$n4 = fn($x) => abs((float)$x) < 0.0005 ? '----' : number_format((float)$x, 2, '.', '');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$hd = ['ART.' => 14, 'DESCRIPCIÓ' => 0, 'ALB FACWIN' => 19, 'PREV.' => 15, 'REAL' => 15, 'ENTRADA' => 16, 'VENDA' => 16, 'SORTIDA' => 16, 'DEVOL.' => 16, 'DIF.' => 18];
$cols = '<colgroup>' . implode('', array_map(fn($w) => $w ? '<col style="width:' . $w . 'mm">' : '<col>', $hd)) . '</colgroup><thead><tr>'
      . implode('', array_map(fn($x, $i) => '<th' . ($i >= 2 ? ' class="n"' : '') . '>' . h(t($x)) . '</th>', array_keys($hd), array_keys(array_keys($hd)))) . '</tr></thead>';
$ara = date('d/m/Y') . '   ' . date('H:i');
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><span>' . h($ara) . '</span><span>' . h(t('Del') . ' ' . $dia($des) . ' ' . t('al') . ' ' . $dia($fin)) . '</span></div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$files = [];
foreach ($dades as $grp => $arts) {
    $files[] = '<tr class="lgrup"><td></td><td colspan="9">' . h($grp . ' - ' . ($noms[$grp] ?? t('Botiga') . ' ' . $grp)) . '</td></tr>';
    uksort($arts, fn($a, $b) => (int)$a <=> (int)$b ?: strcmp($a, $b));
    foreach ($arts as $art => $d) {
        $dif = $d['rea'] + $d['ent'] - $d['ven'] - $d['sor'] - $d['dev'];
        $files[] = '<tr><td>' . h($art) . '</td><td>' . h($d['des'] !== '' ? $d['des'] : ($artNom[$art] ?? '')) . '</td><td class="n">' . $n4($d['alb']) . '</td><td class="n">' . $n4($d['pre']) . '</td><td class="n">' . $n4($d['rea']) . '</td>'
            . '<td class="n">' . $n4($d['ent']) . '</td><td class="n">' . $n4($d['ven']) . '</td><td class="n">' . $n4($d['sor']) . '</td><td class="n">' . $n4($d['dev']) . '</td><td class="n">' . $n4($dif) . '</td></tr>';
    }
}
$pagines = llistat_pagines($cap, $files, 54);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="10">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll td,.ll th{font-size:8pt}');
