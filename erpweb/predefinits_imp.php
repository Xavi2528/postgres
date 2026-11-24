<?php
// Llistat Predefinits. Fet el 25/11/2026 a petició de l'usuari, com FACWIN «List.Prede» (LisP1Click de General.pas, informe QRepArtCompra):
//   ord = codi | des (per descripció) · tipus = det (detallat: capçalera "codi - descripció" i a sota les línies: subcompta, concepte,
//   fórmula, contrapartida, D/H; aquí també el centre i l'IVA) | tot (només els predefinits) · ini / fin = predefinit inicial i final.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$tot = ($g['tipus'] ?? 'det') === 'tot';
$perDes = ($g['ord'] ?? 'codi') === 'des';
$titol = t('Llistat Predefinits');
$w = []; $p = [];
foreach (['ini' => 'p.g_cod >= ?', 'fin' => 'p.g_cod <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $w[] = $c; $p[] = (int)$g[$k]; }
$err = ''; $rs = []; $lin = [];
try {
    $rs = q('SELECT p.g_cod, p.g_des, p.g_tip, b.g_des tipus FROM prede p LEFT JOIN bdiario b ON b.g_cod = p.g_tip' . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
          . ' ORDER BY ' . ($perDes ? 'p.g_des, p.g_cod' : 'p.g_cod'), $p);
    foreach (q('SELECT * FROM predelin ORDER BY lin_clave, lin_num') as $l) $lin[(string)$l['lin_clave']][] = $l;
} catch (Throwable $e) { error_log('erpweb predefinits_imp: ' . $e->getMessage()); $err = motivo_bd($e); }
$v = fn($r, $c) => h(trim((string)($r[$c] ?? '')));
$files = [];
if ($tot) {
    $cols = '<colgroup><col style="width:16mm"><col><col style="width:45mm"><col style="width:18mm"></colgroup><thead><tr><th class="n">' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th><th>'
          . h(t('Tipus Apunt')) . '</th><th class="n">' . h(t('Línies')) . '</th></tr></thead>';
    foreach ($rs as $r) $files[] = '<tr><td class="n">' . (int)$r['g_cod'] . '</td><td>' . $v($r, 'g_des') . '</td><td>' . $v($r, 'tipus') . '</td><td class="n">' . count($lin[(string)$r['g_cod']] ?? []) . '</td></tr>';
    $nc = 4; $perPag = 58;
} else {
    $cols = '<colgroup><col style="width:22mm"><col><col style="width:24mm"><col style="width:22mm"><col style="width:9mm"><col style="width:12mm"><col style="width:22mm"></colgroup><thead><tr><th>'
          . h(t('Subcompta')) . '</th><th>' . h(t('Concepte')) . '</th><th>' . h(t('Fórmula')) . '</th><th>' . h(t('Contrapartida')) . '</th><th>D/H</th><th class="n">' . h(t('Centre')) . '</th><th>' . h(t('IVA')) . '</th></tr></thead>';
    foreach ($rs as $r) {
        $ls = $lin[(string)$r['g_cod']] ?? [];
        $files[] = '<tr class="lgrup"><td colspan="7">' . (int)$r['g_cod'] . ' - ' . $v($r, 'g_des') . ((string)($r['tipus'] ?? '') !== '' ? ' &nbsp; <span style="font-weight:normal">(' . $v($r, 'tipus') . ')</span>' : '') . '</td></tr>';
        foreach ($ls as $l) {
            $iva = trim((string)($l['lin_iva'] ?? '')); $iva = $iva !== '' && is_numeric($iva) ? (string)(int)$iva : $iva;
            $ser = trim((string)($l['lin_serf'] ?? '')); $tras = trim((string)($l['lin_tras'] ?? ''));
            $txtIva = preg_match('/^47[27]/', (string)$l['lin_cta']) && $iva !== '' ? trim($iva . ($ser !== '' && $ser !== '0' ? ' ' . $ser : '') . ($tras !== '' && $tras !== '0' ? ' ' . $tras : '')) : '';
            $files[] = '<tr><td>' . $v($l, 'lin_cta') . '</td><td>' . $v($l, 'lin_des') . '</td><td>' . $v($l, 'lin_for') . '</td><td>' . $v($l, 'lin_par') . '</td><td>' . $v($l, 'lin_ser') . '</td><td class="n">'
                     . $v($l, 'lin_cen') . '</td><td>' . h($txtIva) . '</td></tr>';
        }
    }
    $nc = 7; $perPag = 56;
}
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h(t($perDes ? 'Per Descripció' : 'Per Codi')) . ' · ' . h(t($tot ? 'Total' : 'Detallat')) . '</span></div>'
    . '<div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b></div><div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$pagines = llistat_pagines($cap, $files, $perPag);
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . $nc . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol);
