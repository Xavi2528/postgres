<?php
// 2.380 (04/12/2026, l'usuari): Llistat Proveïdors › «Articles (preu i última compra)»: el que ens porta cada proveïdor (article/fila, nom i codi del
// proveïdor, env., preu, dte, punt verd, última compra, quantitat, cost), a Pantalla, Impressora, E-mail, Excel o CSV (les icones del llistat, com a Articles).
// Filtres de llistprov.php: prov_i / prov_f (un sol proveïdor: també les files on surt com a «Fabricant»), alta / baixa del proveïdor, data d'alta, ordre;
// anul=1 també les files d'articles donades de baixa. Un títol per proveïdor; dins, la compra més recent primer.
require_once __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $anul = !empty($g['anul']);
$pi = ctype_digit(trim((string)($g['prov_i'] ?? ''))) ? (int)$g['prov_i'] : (int)($g['c'] ?? 0);
$pf = ctype_digit(trim((string)($g['prov_f'] ?? ''))) ? (int)$g['prov_f'] : (isset($g['c']) ? (int)$g['c'] : 0);
$w = []; $p = [];
if ($pi > 0 && $pi === $pf) { $w[] = '(p.art_prov = ? OR p.art_pob = ?)'; $p[] = $pi; $p[] = $pi; }
else { if ($pi > 0) { $w[] = 'p.art_prov >= ?'; $p[] = $pi; } if ($pf > 0) { $w[] = 'p.art_prov <= ?'; $p[] = $pf; } }
$re = '/^\d{4}-\d{2}-\d{2}$/';
if (preg_match($re, (string)($g['des'] ?? ''))) { $w[] = 'v.g_al >= ?'; $p[] = $g['des']; }
if (preg_match($re, (string)($g['fin'] ?? ''))) { $w[] = 'v.g_al <= ?'; $p[] = $g['fin']; }
if (isset($g['tipus'])) { $alta = !empty($g['alta']); $baixa = !empty($g['baixa']);
    if ($alta && !$baixa) $w[] = 'v.g_baj IS NULL'; elseif ($baixa && !$alta) $w[] = 'v.g_baj IS NOT NULL'; }
if (!$anul) $w[] = '(p.art_baj IS NULL OR p.art_baj > CURDATE())';
$ord = ['codi' => 'v.g_cod', 'raz' => 'v.g_des, v.g_cod', 'par' => 'v.g_par, v.g_cod'][$g['ord'] ?? 'codi'] ?? 'v.g_cod';
// un sol proveïdor triat amb «Fabricant»: el títol és el seu, encara que la fila sigui d'un altre
$unic = $pi > 0 && $pi === $pf ? q1('SELECT g_cod, g_des FROM proveed WHERE g_cod = ?', [$pi]) : null;
$titol = t('Articles dels proveïdors') . ($unic ? ' · ' . (int)$unic['g_cod'] . ' ' . trim((string)$unic['g_des']) : '');
$err = ''; $rs = [];
try {
    $rs = q("SELECT " . ($unic ? (int)$unic['g_cod'] . ' pv, ' . db()->quote((string)$unic['g_des']) . ' pvn' : 'v.g_cod pv, v.g_des pvn') . ",
                    p.art_cod, p.art_num, a.art_des da, COALESCE(p.art_des, '') dp, COALESCE(p.art_cfab, '') cf, p.art_cenv env, p.art_en pre, p.art_dto dto, p.art_pp pp,
                    p.art_fec fec, p.art_can can, p.art_cos cos, COALESCE(p.art_mu, 0) mu, (p.art_baj IS NOT NULL AND p.art_baj <= CURDATE()) baixa
             FROM artprov p JOIN articles a ON a.art_cod = p.art_cod LEFT JOIN proveed v ON v.g_cod = p.art_prov
             " . ($w ? 'WHERE ' . implode(' AND ', $w) : '') . "
             ORDER BY " . ($unic ? '' : "$ord, ") . "p.art_fec IS NULL, p.art_fec DESC, a.art_des LIMIT 20000", $p);
} catch (Throwable $e) { error_log('erpweb prov_arts_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$n = fn($v, $d = 2) => $v === null || $v === '' || (float)$v == 0.0 ? '' : number_format((float)$v, $d, ',', '.');
$n5 = fn($v) => $v === null || (float)$v == 0.0 ? '' : rtrim(rtrim(number_format((float)$v, 5, ',', '.'), '0'), ',');
$cols = '<colgroup><col style="width:20mm"><col style="width:58mm"><col style="width:58mm"><col style="width:22mm"><col style="width:11mm"><col style="width:19mm"><col style="width:11mm"><col style="width:16mm"><col style="width:19mm"><col style="width:16mm"><col></colgroup>'
      . '<thead><tr><th>' . h(t('Article')) . '</th><th>' . h(t('Descripció')) . '</th><th>' . h(t('Nom del proveïdor')) . '</th><th>' . h(t('Codi prov.')) . '</th><th class="n">' . h(t('Env.')) . '</th>'
      . '<th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('P. Verd')) . '</th><th>' . h(t('Última compra')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">' . h(t('Cost unitat')) . '</th></tr></thead>';
$files = []; $ant = null;
foreach ($rs as $r) {
    if (!$unic && $r['pv'] !== $ant) { $ant = $r['pv']; $files[] = '<tr class="lprov"><td colspan="11">' . h(t('Proveïdor')) . ' ' . (int)$r['pv'] . ' · ' . h(trim((string)$r['pvn'])) . '</td></tr>'; }
    $bx = !empty($r['baixa']);
    $files[] = '<tr' . ($bx ? ' class="baixa"' : '') . '><td>' . (int)$r['art_cod'] . '/' . (int)$r['art_num'] . '</td><td>' . h((string)$r['da']) . ($bx ? ' (' . h(t('baixa')) . ')' : '') . '</td><td>' . h((string)$r['dp']) . '</td><td>' . h((string)$r['cf']) . '</td>'
        . '<td class="n">' . h($n($r['env'], 0)) . '</td><td class="n">' . h($n($r['pre'], 3)) . (!empty($r['mu']) ? ' /cx' : '') . '</td><td class="n">' . h($n($r['dto'])) . '</td><td class="n">' . h($n5($r['pp'])) . '</td>'
        . '<td>' . h($r['fec'] ? date('d/m/Y', strtotime((string)$r['fec'])) : '') . '</td><td class="n">' . h($n($r['can'], 3)) . '</td><td class="n">' . h($n($r['cos'], 4)) . '</td></tr>';
}
$cap = fn(int $pg) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $pg . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = llistat_pagines($cap, $files, 30);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="11">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll td.n,.ll th.n{text-align:right}.ll tr.baixa td{color:#777;text-decoration:line-through}.ll tr.lprov td{font-weight:700;background:#eef3fb;padding-top:1.5mm}', 297, 210);
