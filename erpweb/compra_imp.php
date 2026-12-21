<?php
// 2.151: impressió dels documents de compra (?t=alb Albarans de Compra · com Comandes · fac Factures Rebudes; ?ks=A1,A2...):
// un full A4 per document amb el proveïdor, les línies i els totals per IVA. Pantalla o Impressora (?imprimir=1), com els llistats.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require_login();
$any = any_actual();
$t = in_array($_GET['t'] ?? '', ['alb', 'com', 'fac'], true) ? $_GET['t'] : 'alb';
[$tc, $tl, $nomDoc] = ['alb' => ['albmc', 'albml', 'Albarà de compra'], 'com' => ['albmped', 'albmlp', 'Comanda'], 'fac' => ['facmc', 'facml', 'Factura rebuda']][$t];
$claus = array_values(array_filter(array_map(fn($x) => preg_replace('/[^A-Za-z0-9.]/', '', $x), explode(',', (string)($_GET['ks'] ?? $_GET['k'] ?? '')))));
$anyTreball = $any;
$emp = ficha_empresa() ?? [];
$m = fn($x) => number_format((float)$x, 2, ',', '.'); $q3 = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$pagines = [];
foreach ($claus as $k) {
    [$any, $k] = preg_match('/^(\d{4})\.([A-Za-z0-9]+)$/', $k, $mk) ? [(int)$mk[1], $mk[2]] : [$anyTreball, $k];   // «2025.A123» = d'un altre exercici
    $cab = q1("SELECT * FROM `$tc` WHERE `any` = ? AND alb_clave = ?", [$any, $k]); if (!$cab) continue;
    if (strtoupper((string)$cab['alb_serie']) === SERIE_PRIVADA && !veu_serie()) continue;
    $lin = q("SELECT * FROM `$tl` WHERE `any` = ? AND lin_clave = ? ORDER BY lin_num", [$any, $k]);
    $pr = q1('SELECT * FROM proveed WHERE g_cod = ?', [(int)$cab['alb_cli']]) ?? [];
    $mails[(int)$cab['alb_cli']] = trim((string)($pr['g_mail'] ?? ''));   // 2.876 (l'usuari: «al hacer e-mail ya tendría de escribir el e-mail del cliente o del proveedor»)
    $cap = function (int $n) use ($cab, $pr, $emp, $nomDoc, $t) {
        $adr = array_filter([(string)($pr['g_dir'] ?? $pr['g_dom'] ?? ''), trim((string)($pr['g_cpo'] ?? '') . ' ' . (string)($pr['g_pob'] ?? '')), !empty($pr['g_dni']) ? 'NIF ' . $pr['g_dni'] : '']);
        return '<div class="fcap"><div><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><br>' . h((string)($emp['em_dir'] ?? '')) . '<br>' . h((string)($emp['em_pob'] ?? '')) . '<br>NIF ' . h((string)($emp['em_dni'] ?? '')) . '</div>'
             . '<div class="fcli"><small>' . h(t('Proveïdor')) . ' ' . h((string)$cab['alb_cli']) . '</small><br><b>' . h((string)($pr['g_des'] ?? '')) . '</b>' . ($adr ? '<br>' . implode('<br>', array_map('h', $adr)) : '') . '</div></div>'
             . '<div class="lcap"><h1>' . h(mb_strtoupper(t($nomDoc))) . ' ' . h($cab['alb_serie'] . '-' . $cab['alb_num']) . '</h1><span class="rang">' . h(t('Data')) . ' ' . h(date('d/m/Y', strtotime((string)$cab['alb_fec'])))
             . (!empty($cab['alb_ref']) ? ' · ' . h(t('Document del proveïdor')) . ' ' . h((string)$cab['alb_ref']) : '') . '</span></div>'
             . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll"><colgroup><col style="width:15mm"><col><col style="width:18mm"><col style="width:18mm"><col style="width:12mm"><col style="width:12mm"><col style="width:22mm"></colgroup>'
             . '<thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Iva')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead><tbody>';
    };
    $files = array_map(fn($l) => '<tr><td>' . h((string)$l['lin_art']) . '</td><td>' . h((string)$l['lin_des']) . '</td><td class="n">' . $q3($l['lin_can']) . '</td><td class="n">' . $m($l['lin_pre']) . '</td>'
        . '<td class="n">' . ((float)$l['lin_dto'] ? $m($l['lin_dto']) : '') . '</td><td class="n">' . h((string)(float)$l['lin_iva']) . '%</td><td class="n">' . $m($l['lin_imp']) . '</td></tr>', $lin);
    $tt = '<tr><td colspan="7" style="height:4mm"></td></tr>';
    if ((float)($cab['alb_des'] ?? 0)) $tt .= '<tr><td colspan="4"></td><td colspan="2">' . h(t('Descompte')) . ' ' . h((string)(float)$cab['alb_dto']) . '%</td><td class="n">-' . $m($cab['alb_des']) . '</td></tr>';
    for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bim$j"] ?? 0)) $tt .= '<tr><td colspan="4"></td><td colspan="2">' . h(t('Base Imp.')) . ' ' . (float)$cab["alb_tiva$j"] . '% · ' . h(t('IVA')) . '</td><td class="n">' . $m($cab["alb_bim$j"]) . ' · ' . $m($cab["alb_iva$j"]) . '</td></tr>';
    $tt .= '<tr class="ltot"><td colspan="4"></td><td colspan="2">' . h(t('TOTAL')) . '</td><td class="n">' . $m($cab['alb_pts']) . ' €</td></tr>';
    $files[] = $tt;
    $pagines = array_merge($pagines, llistat_pagines($cap, $files, 40));
}
$mails = array_unique($mails ?? []); if (count($mails) === 1 && filter_var(reset($mails), FILTER_VALIDATE_EMAIL)) $GLOBALS['LLISTAT_MAIL'] = reset($mails);   // 2.876: un sol proveïdor amb correu
if (!$pagines) $pagines = ['<div class="lfull"><p>' . h(t('Aquest document no existeix.')) . '</p></div>'];
llistat_sortida($pagines, t($nomDoc) . ' ' . implode(', ', $claus), '.fcap{display:flex;justify-content:space-between;margin-bottom:6mm}.fcli{border:.3mm solid #000;padding:2mm 4mm;min-width:80mm}');
