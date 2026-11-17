<?php
// Llibre Registre Factures (com FACWIN, LisImpos 71/76). Surt dels apunts de factura del diari (lin_serf / lin_fra informats):
//   Emeses: lÃ­nies de la 477 (IVA repercutit; quota = haver - deure) Â· Rebudes: 472 (IVA suportat; quota = deure - haver)
//   i 631 (factures sense IVA: base = total factura, una vegada per assentament).
//   Una lÃ­nia per tipus d'IVA; les dades de la factura nomÃ©s a la primera. Al final, el resum per tipus d'IVA.
//   Criteri de caixa: hi afegeix la data de cobrament/pagament (GestiÃ³ Cobrament-Pagament).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET; $any = any_actual();
$reb = ($g['qui'] ?? 'em') === 'reb'; $caixa = !empty($g['caixa']);
$titol = t('Llibre Registre Factures') . ' - ' . t($reb ? 'Rebudes' : 'Emeses');
$des = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['des'] ?? '')) ? $g['des'] : "$any-01-01";
$fin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fin'] ?? '')) ? $g['fin'] : "$any-12-31";
$en = fn($x) => number_format((float)$x, 2, '.', ','); $e0 = fn($x) => abs((float)$x) < 0.005 ? '' : number_format((float)$x, 2, '.', ',');
$dd = fn($d) => $d ? date('d/m/Y', strtotime((string)$d)) : '';
$emp = ficha_empresa(); $err = ''; $files = []; $resum = [];
try {
    $w = "d.`any` = ? AND d.lin_fec BETWEEN ? AND ? AND COALESCE(d.lin_par, '') <> '' AND COALESCE(d.lin_serf, '') <> ''"; $p = [$any, $des, $fin];
    $w .= $reb ? " AND (LEFT(d.lin_cta, 3) IN ('472', '631'))" : " AND LEFT(d.lin_cta, 3) = '477'";
    if (($c = trim((string)($g['cta_i'] ?? ''))) !== '') { $w .= ' AND d.lin_par >= ?'; $p[] = $c; }
    if (($c = trim((string)($g['cta_f'] ?? ''))) !== '') { $w .= ' AND d.lin_par <= ?'; $p[] = $c; }
    $rs = q("SELECT d.*, s.g_des, s.g_dni FROM diario d LEFT JOIN subcta s ON s.`any` = d.`any` AND s.g_cod = d.lin_par WHERE $w ORDER BY d.lin_fec, d.lin_serf, d.lin_fra, d.lin_par, d.lin_clave, d.lin_iva, d.lin_num", $p);
    // Criteri de caixa: data de cobrament/pagament dels venciments de la factura
    $cobr = [];
    if ($caixa) foreach (q('SELECT alb_serie, alb_fact, MAX(CASE WHEN COALESCE(alb_cta, \'\') <> \'\' THEN alb_fec END) pagat, SUM(CASE WHEN COALESCE(alb_cta, \'\') = \'\' THEN 1 ELSE 0 END) pend FROM ' . ($reb ? 'facrem' : 'facrec') . ' WHERE alb_any = ? GROUP BY alb_serie, alb_fact', [$any]) as $x)
        $cobr[$x['alb_serie'] . '|' . (int)$x['alb_fact']] = (int)$x['pend'] ? t('Pendent') : $dd($x['pagat']);
    $ant = null; $vist631 = [];
    foreach ($rs as $r) {
        $es631 = substr((string)$r['lin_cta'], 0, 3) === '631';
        if ($es631) { if (isset($vist631[$r['lin_clave']])) continue; $vist631[$r['lin_clave']] = 1; }
        $base = $es631 ? (float)$r['lin_totf'] : (float)$r['lin_imp'];
        $quota = $es631 ? 0.0 : ($reb ? (float)$r['lin_deb'] - (float)$r['lin_hab'] : (float)$r['lin_hab'] - (float)$r['lin_deb']);
        $req = $es631 ? 0.0 : (float)$r['lin_totr'];
        $piva = $es631 ? t('Exempt') : rtrim(rtrim(number_format((float)$r['lin_iva'], 2, '.', ''), '0'), '.');
        $kr = $es631 ? 'E' : (string)(float)$r['lin_iva'];
        $resum[$kr] ??= ['iva' => $piva, 'base' => 0.0, 'quota' => 0.0, 'req' => 0.0]; $resum[$kr]['base'] += $base; $resum[$kr]['quota'] += $quota; $resum[$kr]['req'] += $req;
        $nova = $r['lin_clave'] !== $ant; $ant = $r['lin_clave'];
        $fra = $r['lin_serf'] . '/' . $r['lin_fra'];
        $files[] = '<tr><td>' . ($nova ? h($dd($r['lin_fec'])) : '') . '</td><td class="n">' . ($nova ? h((string)$r['lin_clave']) : '') . '</td><td>' . ($nova ? h($fra) : '') . '</td><td>' . ($nova ? h($dd($r['lin_fecf'] ?: $r['lin_fec'])) : '') . '</td>'
                 . '<td>' . ($nova ? h((string)$r['lin_par']) : '') . '</td><td>' . ($nova ? h((string)$r['g_des']) : '') . '</td><td>' . ($nova ? h((string)$r['g_dni']) : '') . '</td>'
                 . '<td class="n">' . $en($base) . '</td><td class="n">' . h($piva) . '</td><td class="n">' . $e0($quota) . '</td><td class="n">' . ((float)$r['lin_req'] ? h(rtrim(rtrim(number_format((float)$r['lin_req'], 2, '.', ''), '0'), '.')) : '') . '</td><td class="n">' . $e0($req) . '</td>'
                 . '<td class="n">' . ($nova ? $en($r['lin_totf']) : '') . '</td>' . ($caixa ? '<td>' . ($nova ? h($cobr[$r['lin_serf'] . '|' . (int)$r['lin_fra']] ?? '') : '') . '</td>' : '') . '</tr>';
    }
    if ($files) {
        uksort($resum, fn($a, $b) => $a === 'E' ? -1 : ($b === 'E' ? 1 : (float)$a <=> (float)$b));
        $files[] = '<tr class="lgrup"><td colspan="7">' . h(t('Resum per tipus d\'IVA')) . '</td><td class="n">' . h(t('Base')) . '</td><td class="n">% ' . h(t('IVA')) . '</td><td class="n">' . h(t('Quota')) . '</td><td></td><td class="n">' . h(t('Rec.')) . '</td><td class="n">' . h(t('Total')) . '</td>' . ($caixa ? '<td></td>' : '') . '</tr>';
        $tb = $tq = $tr = 0.0;
        foreach ($resum as $x) { $tb += $x['base']; $tq += $x['quota']; $tr += $x['req'];
            $files[] = '<tr><td colspan="7"></td><td class="n">' . $en($x['base']) . '</td><td class="n">' . h($x['iva']) . '</td><td class="n">' . $en($x['quota']) . '</td><td></td><td class="n">' . $e0($x['req']) . '</td><td class="n">' . $en($x['base'] + $x['quota'] + $x['req']) . '</td>' . ($caixa ? '<td></td>' : '') . '</tr>'; }
        $files[] = '<tr class="ltot"><td colspan="7">' . h(t('TOTAL')) . '</td><td class="n">' . $en($tb) . '</td><td></td><td class="n">' . $en($tq) . '</td><td></td><td class="n">' . $e0($tr) . '</td><td class="n">' . $en($tb + $tq + $tr) . '</td>' . ($caixa ? '<td></td>' : '') . '</tr>';
    }
} catch (Throwable $e) { error_log('erpweb llibreiva: ' . $e->getMessage()); $err = motivo_bd($e); }
$cols = '<colgroup><col style="width:17mm"><col style="width:13mm"><col style="width:16mm"><col style="width:17mm"><col style="width:19mm"><col><col style="width:22mm"><col style="width:21mm"><col style="width:11mm"><col style="width:19mm"><col style="width:9mm"><col style="width:15mm"><col style="width:21mm">' . ($caixa ? '<col style="width:19mm">' : '') . '</colgroup>'
      . '<thead><tr><th>' . h(t('Data')) . '</th><th class="n">' . h(t('Assent.')) . '</th><th>' . h(t('Factura')) . '</th><th>' . h(t('Data Fra')) . '</th><th>' . h(t('Subcompta')) . '</th><th>' . h(t('RaÃ³ Social')) . '</th><th>' . h(t('NIF')) . '</th>'
      . '<th class="n">' . h(t('Base')) . '</th><th class="n">% ' . h(t('IVA')) . '</th><th class="n">' . h(t('Quota')) . '</th><th class="n">% ' . h(t('Rec.')) . '</th><th class="n">' . h(t('Rec.')) . '</th><th class="n">' . h(t('Total Fra.')) . '</th>' . ($caixa ? '<th>' . h(t($reb ? 'Pagament' : 'Cobrament')) . '</th>' : '') . '</tr></thead>';
$rang = t('Del') . ' ' . $dd($des) . ' ' . t('al') . ' ' . $dd($fin);
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1><span class="rang">' . h($rang) . '</span></div><div class="lemp"><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><span>' . h(t('NIF')) . ' ' . h((string)($emp['em_dni'] ?? '')) . '</span><span>' . h(t('Exercici')) . ' ' . $any . '</span></div>'
                   . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$files) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="13">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
else $pagines = llistat_pagines($cap, $files, 34);
llistat_sortida($pagines, $titol, '', 297, 210);
