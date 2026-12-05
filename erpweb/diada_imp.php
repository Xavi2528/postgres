<?php
// LLISTAT ARTICLES DE LA DIADA per fabricar (ERP 2.430, 05/12/2026; formulari diada_llistat.php). L'usuari: «falta fer un llistat d'articles
// de la diada, per poder fabricar i sumar els productes que posem als articles del grup».
// ?art= article mare (Control de quantitat Diada / Oferta) · des/fin = dia de recollida · bot[] (cap = totes) · per = dia / tot
// · alb = 1 suma els albarans de venda de clients (sense els d'encàrrec ni els de les botigues, com el màxim) · pen = 1 només encàrrecs no recollits.
// Files: els articles del grup (Compost Caixa); columnes: cada botiga (encàrrecs), Albarans, Total; a sota, el total del grup
// (quantitat × «quant compta» de cada article, el mateix que el màxim de la diada).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/encarrecs.php';   // botigues_enc()
require_login();
$g = $_GET;
$art = (int)($g['art'] ?? 0);
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? (string)$g['des'] : date('Y-m-d');
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? (string)$g['fin'] : $des;
if ($fin < $des) [$des, $fin] = [$fin, $des];
$totes = botigues_enc();
$bots = array_values(array_filter(array_map('intval', (array)($g['bot'] ?? [])), fn($b) => isset($totes[$b])));
if (!$bots) $bots = array_keys($totes);
$perDia = ($g['per'] ?? 'dia') !== 'tot'; $ambAlb = !empty($g['alb']); $nomesPen = !empty($g['pen']);
$err = ''; $nom = ''; $fills = []; $q = [];   // $q[dia][art][botiga | 'alb'] = quantitat
try {
    $nom = trim((string)(q1('SELECT art_des FROM articles WHERE art_cod = ?', [$art])['art_des'] ?? ''));
    foreach (q('SELECT m.art_codm art, m.art_can, COALESCE(a.art_des, m.art_des) des FROM cen_t11artm m LEFT JOIN articles a ON a.art_cod = m.art_codm WHERE m.art_cod = ? ORDER BY m.id', [$art]) as $r)
        $fills[(int)$r['art']] = ['des' => trim((string)$r['des']), 'm' => (float)$r['art_can'] > 0 ? (float)$r['art_can'] : 1.0];
    if (!$fills) $err = t('Aquest article no té articles al Compost Caixa.');
    elseif ($bots) {
        $inA = implode(',', array_fill(0, count($fills), '?')); $inB = implode(',', array_fill(0, count($bots), '?'));
        foreach (q("SELECT e.tienda, e.tpv_fec f, l.tpv_art art, SUM(l.tpv_can) n FROM t71encl l JOIN t71enc e ON e.tienda = l.tienda AND e.`any` = l.`any` AND e.tpv_doc = l.tpv_doc
                    WHERE e.tpv_fec BETWEEN ? AND ? AND e.tienda IN ($inB) AND l.tpv_art IN ($inA)" . ($nomesPen ? " AND COALESCE(e.tpv_tic, '') = ''" : '') . ' GROUP BY e.tienda, e.tpv_fec, l.tpv_art',
                   array_merge([$des, $fin], $bots, array_keys($fills))) as $r) {
            $d = $perDia ? (string)$r['f'] : 'tot';
            $q[$d][(int)$r['art']][(int)$r['tienda']] = ($q[$d][(int)$r['art']][(int)$r['tienda']] ?? 0) + (float)$r['n'];
        }
        if ($ambAlb)
            foreach (q("SELECT l.lin_fec f, l.lin_art art, SUM(l.lin_can) n FROM alblin l WHERE l.`any` BETWEEN ? AND ? AND l.lin_fec BETWEEN ? AND ? AND l.lin_art IN ($inA)
                        AND COALESCE(l.lin_enc, '') <> 'S' AND NOT EXISTS (SELECT 1 FROM t49ten t WHERE t.em_cli = l.lin_cli) GROUP BY l.lin_fec, l.lin_art",
                       array_merge([(int)substr($des, 0, 4), (int)substr($fin, 0, 4), $des, $fin], array_keys($fills))) as $r) {
                $d = $perDia ? (string)$r['f'] : 'tot';
                $q[$d][(int)$r['art']]['alb'] = ($q[$d][(int)$r['art']]['alb'] ?? 0) + (float)$r['n'];
            }
        ksort($q);
    }
} catch (Throwable $e) { error_log('erpweb diada_imp: ' . $e->getMessage()); $err = motivo_bd($e); }

$emp = ficha_empresa();
$n0 = fn($x) => (float)$x == 0 ? '' : rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$dia = fn($d) => date('d/m/Y', strtotime($d)) . ' ' . t(['Diumenge', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte'][(int)date('w', strtotime($d))]);
$cols = array_merge($bots, $ambAlb ? ['alb'] : []);
$titol = t('Llistat Articles Diada') . ($nom !== '' ? ' - ' . $nom : '');
$cond = t('Botigues') . ': ' . (count($bots) === count($totes) ? t('Totes') : implode(', ', array_map(fn($b) => $b . ' ' . $totes[$b], $bots)))
      . ($ambAlb ? ' · ' . t('amb albarans de clients') : '') . ($nomesPen ? ' · ' . t('només no recollits') : '');
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t('Recollida') . ' ' . $dia($des) . ' ' . t('a') . ' ' . $dia($fin)) . '</span></div>'
    . '<div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b></div><div class="lsub">' . h($cond) . '</div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div>'
    . '<table class="ll"><thead><tr><th class="n" style="width:14mm">' . h(t('Codi')) . '</th><th>' . h(t('Article')) . '</th>'
    . implode('', array_map(fn($c) => '<th class="n" style="width:20mm">' . h($c === 'alb' ? t('Albarans') : mb_substr($totes[$c] ?? (string)$c, 0, 12)) . '</th>', $cols))
    . '<th class="n" style="width:20mm">' . h(t('TOTAL')) . '</th></tr></thead><tbody>';
$files = []; $gran = []; $granG = 0.0;
foreach ($q as $d => $arts) {
    if ($perDia) $files[] = '<tr class="lgrup"><td colspan="' . (count($cols) + 3) . '">📅 ' . h($dia($d)) . '</td></tr>';
    $sC = []; $sT = 0.0; $grup = 0.0;
    foreach ($fills as $a => $f) {
        $x = $arts[$a] ?? []; $t = array_sum($x); if ($t == 0) continue;
        $files[] = '<tr><td class="n">' . $a . '</td><td>' . h($f['des']) . '</td>' . implode('', array_map(fn($c) => '<td class="n">' . $n0($x[$c] ?? 0) . '</td>', $cols)) . '<td class="n"><b>' . $n0($t) . '</b></td></tr>';
        foreach ($cols as $c) $sC[$c] = ($sC[$c] ?? 0) + ($x[$c] ?? 0);
        $sT += $t; $grup += $t * $f['m'];
        $gran[$a] = ($gran[$a] ?? 0) + $t;
    }
    $granG += $grup;
    $files[] = '<tr class="lsub"><td></td><td>' . h(t('Total') . ($perDia ? ' ' . t('dia') : '')) . '</td>' . implode('', array_map(fn($c) => '<td class="n">' . $n0($sC[$c] ?? 0) . '</td>', $cols)) . '<td class="n">' . $n0($sT) . '</td></tr>';
    $files[] = '<tr class="lsub"><td></td><td colspan="' . (count($cols) + 1) . '">Σ ' . h(mb_strtoupper($nom !== '' ? $nom : t('Grup'))) . ' (' . h(t('el que compta per al màxim')) . ')</td><td class="n">' . $n0($grup) . '</td></tr>';
}
// amb diversos dies: resum de tots els dies (el que s'ha de fabricar en total)
if ($perDia && count($q) > 1) {
    $files[] = '<tr class="lgrup"><td colspan="' . (count($cols) + 3) . '">Σ ' . h(t('TOTS ELS DIES')) . '</td></tr>';
    foreach ($fills as $a => $f) if (!empty($gran[$a])) $files[] = '<tr><td class="n">' . $a . '</td><td>' . h($f['des']) . '</td><td colspan="' . count($cols) . '"></td><td class="n"><b>' . $n0($gran[$a]) . '</b></td></tr>';
    $files[] = '<tr class="ltot"><td></td><td colspan="' . (count($cols) + 1) . '">Σ ' . h(mb_strtoupper($nom !== '' ? $nom : t('Grup'))) . '</td><td class="n">' . $n0($granG) . '</td></tr>';
}
$pagines = llistat_pagines($cap, $files, 36);
if ($err) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . (count($cols) + 3) . '">' . h($err) . '</td></tr></tbody></table></div>'];
elseif (!$q) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . (count($cols) + 3) . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '', count($cols) > 5 ? 297 : 210, count($cols) > 5 ? 210 : 297);
