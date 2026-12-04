<?php
// Llistat Proveïdors:
//   gen: codi, raó social, CIF, domicili, C.P., població / a sota: nom, contacte, província, telèfon
//   cpt (com FACWIN RepLProv): codi, subcompta, raó social, contrapartida i el seu nom (subcta), centre de cost
//   tel: codi, raó social, nom, contacte, tel.1, tel.2 / a sota: e-mail, web, fax
require_once __DIR__ . '/inc/app.php';
require_once __DIR__ . '/inc/llistat.php';
require_login();
if (($_GET['tipus'] ?? '') === 'art') { require __DIR__ . '/prov_arts_imp.php'; exit; }   // 2.380: articles de cada proveïdor (preu i última compra)
$g = $_GET;
$tip = in_array($g['tipus'] ?? '', ['gen', 'cpt', 'tel'], true) ? $g['tipus'] : 'gen';
$ord = ['codi' => 'p.g_cod', 'raz' => 'p.g_des, p.g_cod', 'par' => 'p.g_par, p.g_cod'][$g['ord'] ?? 'codi'] ?? 'p.g_cod';
$titol = t('Llistat Proveïdors');
$w = []; $p = [];
foreach (['prov_i' => 'p.g_cod >= ?', 'prov_f' => 'p.g_cod <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $w[] = $c; $p[] = (int)$g[$k]; }
$re = '/^\d{4}-\d{2}-\d{2}$/';
if (preg_match($re, (string)($g['des'] ?? ''))) { $w[] = 'p.g_al >= ?'; $p[] = $g['des']; }
if (preg_match($re, (string)($g['fin'] ?? ''))) { $w[] = 'p.g_al <= ?'; $p[] = $g['fin']; }
$alta = !empty($g['alta']); $baixa = !empty($g['baixa']);
if ($alta && !$baixa) $w[] = 'p.g_baj IS NULL'; elseif ($baixa && !$alta) $w[] = 'p.g_baj IS NOT NULL';
$err = ''; $rs = []; $sub = [];
try {
    $rs = q('SELECT p.* FROM proveed p' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ' . $ord, $p);
    if ($tip === 'cpt') try { foreach (q('SELECT g_cod, g_des FROM subcta WHERE `any` = ?', [any_actual()]) as $x) $sub[(string)$x['g_cod']] = (string)$x['g_des']; } catch (Throwable $e) {}
} catch (Throwable $e) { error_log('erpweb llistprov: ' . $e->getMessage()); $err = motivo_bd($e); }
$v = fn($r, $c) => h(trim((string)($r[$c] ?? '')));
if ($tip === 'gen') {
    $cols = '<colgroup><col style="width:12mm"><col style="width:58mm"><col style="width:20mm"><col><col style="width:13mm"><col style="width:36mm"></colgroup><thead><tr><th>' . h(t('Prov.')) . '</th><th>' . h(t('Raó Social') . ' / ' . t('Nom')) . '</th><th>' . h(t('CIF')) . '</th><th>' . h(t('Domicili') . ' / ' . t('Contacte')) . '</th><th>' . h(t('C.P.')) . '</th><th>' . h(t('Població') . ' / ' . t('Telèfon')) . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['g_cod'] . '</td><td>' . $v($r, 'g_des') . '</td><td>' . $v($r, 'g_dni') . '</td><td>' . $v($r, 'g_dom') . '</td><td>' . $v($r, 'g_cpo') . '</td><td>' . $v($r, 'g_pob') . '</td></tr>'
        . '<tr class="l2"><td></td><td>' . $v($r, 'g_nom') . '</td><td colspan="2">' . $v($r, 'g_per') . '</td><td colspan="2">' . trim($v($r, 'g_pro') . ' &nbsp; ' . $v($r, 'g_te1')) . '</td></tr>';
    $nc = 6; $perPag = 26;
} elseif ($tip === 'cpt') {
    $cols = '<colgroup><col style="width:14mm"><col style="width:22mm"><col><col style="width:22mm"><col style="width:55mm"><col style="width:16mm"></colgroup><thead><tr><th>' . h(t('Prov.')) . '</th><th>' . h(t('Subcompta')) . '</th><th>' . h(t('Raó Social')) . '</th><th>' . h(t('Contrapartida')) . '</th><th></th><th>' . h(t('Centre')) . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['g_cod'] . '</td><td>' . $v($r, 'cli_con') . '</td><td>' . $v($r, 'g_des') . '</td><td>' . $v($r, 'g_par') . '</td><td>' . h($sub[trim((string)($r['g_par'] ?? ''))] ?? '') . '</td><td>' . $v($r, 'cli_cen') . '</td></tr>';
    $nc = 6; $perPag = 52;
} else {
    $cols = '<colgroup><col style="width:12mm"><col style="width:55mm"><col style="width:45mm"><col><col style="width:24mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Prov.')) . '</th><th>' . h(t('Raó Social') . ' / ' . t('E-Mail')) . '</th><th>' . h(t('Nom') . ' / Web') . '</th><th>' . h(t('Contacte')) . '</th><th>' . h(t('Tel.') . ' 1') . '</th><th>' . h(t('Tel.') . ' 2 / Fax') . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['g_cod'] . '</td><td>' . $v($r, 'g_des') . '</td><td>' . $v($r, 'g_nom') . '</td><td>' . $v($r, 'g_per') . '</td><td>' . $v($r, 'g_te1') . '</td><td>' . $v($r, 'g_te2') . '</td></tr>'
        . (trim(($r['g_mail'] ?? '') . ($r['cli_web'] ?? '') . ($r['g_te3'] ?? '')) !== '' ? '<tr class="l2"><td></td><td>' . $v($r, 'g_mail') . '</td><td>' . $v($r, 'cli_web') . '</td><td></td><td></td><td>' . $v($r, 'g_te3') . '</td></tr>' : '');
    $nc = 6; $perPag = 30;
}
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = llistat_pagines($cap, array_map($fila, $rs), $perPag);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . $nc . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll tr.l2 td{color:#333;padding-bottom:1mm;border-bottom:.1mm dotted #bbb}');
