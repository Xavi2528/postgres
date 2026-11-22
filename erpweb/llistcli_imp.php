<?php
// Llistat Clients (com FACWIN ListaCli + RepCli1 / RepCli3 / RepCliTel):
//   gen: codi, raó social, CIF, domicili, C.P., població  / a sota: nom, contacte, província, telèfon
//   fac: codi, raó social (o nom), subcompta, Inc, Eq, Dte, Tarifa, Pagament, Rebut, Grup facturació, Centre de cost
//   tel: codi, raó social, nom, contacte, tel.1, tel.2   / a sota: e-mail, web, tel.3
// condi: agrupat (i ordenat) per grup de facturació / pagament / ruta / representant, amb salt de pàgina opcional.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$g = $_GET;
$tip = in_array($g['tipus'] ?? '', ['gen', 'fac', 'tel'], true) ? $g['tipus'] : 'gen';
$ord = ['codi' => 'c.cli_cod', 'raz' => 'c.cli_raz, c.cli_cod', 'nom' => 'c.cli_nom, c.cli_cod'][$g['ord'] ?? 'codi'] ?? 'c.cli_cod';
$CONDI = ['gru' => ['cli_gru', 'gfact', 'G.Facturació'], 'for' => ['cli_for', 'fpago', 'Pagament'], 'rut' => ['cli_rut', 'gruta', 'Ruta'], 'rep' => ['cli_rep', 'repres', 'Representant']];
$condi = $CONDI[$g['condi'] ?? ''] ?? null;
$titol = t('Llistat Clients');
$w = []; $p = [];
foreach (['cli_i' => 'c.cli_cod >= ?', 'cli_f' => 'c.cli_cod <= ?'] as $k => $c) if (ctype_digit(trim((string)($g[$k] ?? '')))) { $w[] = $c; $p[] = (int)$g[$k]; }
foreach (['gru' => 'c.cli_gru', 'for' => 'c.cli_for', 'rep' => 'c.cli_rep', 'rut' => 'c.cli_rut', 'ven' => 'c.cli_ven'] as $k => $c) if (trim((string)($g[$k] ?? '')) !== '') { $w[] = "$c = ?"; $p[] = trim((string)$g[$k]); }
$re = '/^\d{4}-\d{2}-\d{2}$/';
if (preg_match($re, (string)($g['des'] ?? ''))) { $w[] = 'c.cli_al >= ?'; $p[] = $g['des']; }
if (preg_match($re, (string)($g['fin'] ?? ''))) { $w[] = 'c.cli_al <= ?'; $p[] = $g['fin']; }
$alta = !empty($g['alta']); $baixa = !empty($g['baixa']);
if ($alta && !$baixa) $w[] = 'c.cli_baj IS NULL'; elseif ($baixa && !$alta) $w[] = 'c.cli_baj IS NOT NULL';
$err = ''; $rs = [];
try {
    $sqlG = $condi ? ", c.{$condi[0]} grp, gg.g_des grpn" : '';
    $join = $condi ? " LEFT JOIN `{$condi[1]}` gg ON gg.g_cod = c.{$condi[0]}" : '';
    $rs = q("SELECT c.*$sqlG FROM clients c$join" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ' . ($condi ? "c.{$condi[0]}, " : '') . $ord, $p);
} catch (Throwable $e) { error_log('erpweb llistcli: ' . $e->getMessage()); $err = motivo_bd($e); }
$v = fn($r, $c) => h(trim((string)($r[$c] ?? '')));
$n2 = fn($x) => ($x === null || $x === '' || (float)$x == 0) ? '' : number_format((float)$x, 2, '.', '');
$sn = fn($x) => !empty($x) && $x !== 'N' ? 'S' : '';
if ($tip === 'gen') {
    $cols = '<colgroup><col style="width:12mm"><col style="width:58mm"><col style="width:20mm"><col><col style="width:13mm"><col style="width:36mm"></colgroup><thead><tr><th>' . h(t('Cli.')) . '</th><th>' . h(t('Raó Social') . ' / ' . t('Nom')) . '</th><th>' . h(t('CIF')) . '</th><th>' . h(t('Domicili') . ' / ' . t('Contacte')) . '</th><th>' . h(t('C.P.')) . '</th><th>' . h(t('Població') . ' / ' . t('Telèfon')) . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['cli_cod'] . '</td><td>' . $v($r, 'cli_raz') . '</td><td>' . $v($r, 'cli_dni') . '</td><td>' . $v($r, 'cli_dom') . '</td><td>' . $v($r, 'cli_cpo') . '</td><td>' . $v($r, 'cli_pob') . '</td></tr>'
        . '<tr class="l2"><td></td><td>' . $v($r, 'cli_nom') . '</td><td colspan="2">' . $v($r, 'cli_per') . '</td><td colspan="2">' . trim($v($r, 'cli_pro') . ' &nbsp; ' . $v($r, 'cli_te1')) . '</td></tr>';
    $nc = 6; $perPag = 26;
} elseif ($tip === 'fac') {
    $cols = '<colgroup><col style="width:12mm"><col><col style="width:22mm"><col style="width:9mm"><col style="width:9mm"><col style="width:13mm"><col style="width:10mm"><col style="width:12mm"><col style="width:12mm"><col style="width:12mm"><col style="width:12mm"></colgroup><thead><tr><th>' . h(t('Cli.')) . '</th><th>' . h(t(($g['ord'] ?? '') === 'nom' ? 'Nom' : 'Raó Social')) . '</th><th>' . h(t('Subcompta')) . '</th><th>' . h(t('Inc')) . '</th><th>' . h(t('Eq')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Tar')) . '</th><th class="n">' . h(t('Pag.')) . '</th><th class="n">' . h(t('Reb.')) . '</th><th class="n">' . h(t('Fact.')) . '</th><th class="n">' . h(t('C.Cost')) . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['cli_cod'] . '</td><td>' . $v($r, ($g['ord'] ?? '') === 'nom' ? 'cli_nom' : 'cli_raz') . '</td><td>' . $v($r, 'cli_con') . '</td><td>' . $sn($r['cli_inc'] ?? '') . '</td><td>' . $sn($r['cli_req'] ?? '') . '</td><td class="n">' . $n2($r['cli_dto'] ?? '') . '</td>'
        . '<td class="n">' . $v($r, 'cli_tar') . '</td><td class="n">' . $v($r, 'cli_for') . '</td><td class="n">' . $v($r, 'cli_reb') . '</td><td class="n">' . $v($r, 'cli_gru') . '</td><td class="n">' . $v($r, 'cli_cen') . '</td></tr>';
    $nc = 11; $perPag = 52;
} else {
    $cols = '<colgroup><col style="width:12mm"><col style="width:55mm"><col style="width:45mm"><col><col style="width:24mm"><col style="width:24mm"></colgroup><thead><tr><th>' . h(t('Cli.')) . '</th><th>' . h(t('Raó Social') . ' / ' . t('E-Mail')) . '</th><th>' . h(t('Nom') . ' / Web') . '</th><th>' . h(t('Contacte')) . '</th><th>' . h(t('Tel.') . ' 1') . '</th><th>' . h(t('Tel.') . ' 2') . '</th></tr></thead>';
    $fila = fn($r) => '<tr><td>' . (int)$r['cli_cod'] . '</td><td>' . $v($r, 'cli_raz') . '</td><td>' . $v($r, 'cli_nom') . '</td><td>' . $v($r, 'cli_per') . '</td><td>' . $v($r, 'cli_te1') . '</td><td>' . $v($r, 'cli_te2') . '</td></tr>'
        . (trim(($r['cli_mail'] ?? '') . ($r['cli_web'] ?? '') . ($r['cli_te3'] ?? '')) !== '' ? '<tr class="l2"><td></td><td>' . $v($r, 'cli_mail') . '</td><td>' . $v($r, 'cli_web') . '</td><td></td><td>' . $v($r, 'cli_te3') . '</td><td></td></tr>' : '');
    $nc = 6; $perPag = 30;
}
$cap = fn(int $n) => '<div class="lcap"><h1>' . h($titol) . '</h1></div><div class="lemp"><b>' . h((string)(ficha_empresa()['em_nom'] ?? '')) . '</b>' . ($condi ? '<span>' . h(t('Per') . ' ' . t($condi[2])) . '</span>' : '') . '</div>'
    . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll">' . $cols . '<tbody>';
$blocs = [[]]; $ant = null; $primer = true;
foreach ($rs as $r) {
    if ($condi && ($primer || (string)$r['grp'] !== (string)$ant)) {
        if (!$primer && !empty($g['salt'])) $blocs[] = [];
        $blocs[count($blocs) - 1][] = '<tr class="lgrup"><td colspan="' . $nc . '">' . h(trim((string)$r['grp']) . '  -  ' . trim((string)($r['grpn'] ?? ''))) . '</td></tr>';
        $ant = $r['grp'];
    }
    $primer = false;
    $blocs[count($blocs) - 1][] = $fila($r);
}
$pagines = [];
foreach ($blocs as $b) foreach (llistat_pagines(fn($k) => $cap(count($pagines) + $k), $b, $perPag) as $pg) $pagines[] = $pg;
if ($err) $pagines = ['<div class="lfull"><p>' . h($err) . '</p></div>'];
elseif (!$rs) $pagines = ['<div class="lfull">' . $cap(1) . '<tr><td colspan="' . $nc . '">' . h(t('No hi ha Dades entre aquests valors')) . '</td></tr></tbody></table></div>'];
llistat_sortida($pagines, $titol, '.ll tr.l2 td{color:#333;padding-bottom:1mm;border-bottom:.1mm dotted #bbb}');
