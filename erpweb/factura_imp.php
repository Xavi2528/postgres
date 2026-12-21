<?php
// Impressió de factures (?k=A5 o ?ks=A5,A6): amb el format de factura de cada client (cli_impf, .QR2) si s'ha pujat;
// si no, una factura senzilla en A4. Pantalla, Impressora (?imprimir=1) o E-mail (?email=) com els llistats.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/llistat.php';
require __DIR__ . '/inc/imprimir.php';
require __DIR__ . '/inc/factura.php';
require_login();
$any = any_actual();
$claus = array_values(array_filter(array_map(fn($x) => preg_replace('/[^A-Za-z0-9.]/', '', $x), explode(',', (string)($_GET['ks'] ?? $_GET['k'] ?? '')))));   // 2.152: «2025.A5» = d'un altre exercici
$anyTreball = $any;
$emp = ficha_empresa() ?? []; $baix = fn(array $r) => array_change_key_case($r, CASE_LOWER);
$m = fn($x) => number_format((float)$x, 2, ',', '.'); $q3 = fn($x) => rtrim(rtrim(number_format((float)$x, 3, ',', '.'), '0'), ',');
$pagines = []; $ample = 210; $alt = 297; $cache = [];
foreach ($claus as $k) {
    [$any, $k] = imp_any_clau($anyTreball, $k);
    $cab = q1('SELECT * FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$any, $k]); if (!$cab) continue;
    $lin = fac_linies($any, $k); $cli = q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$cab['alb_cli']]) ?? []; $mails[(int)$cab['alb_cli']] = trim((string)($cli['cli_mail'] ?? ''));   // 2.876
    $pago = $cab['alb_pago'] ? (q1('SELECT * FROM fpago WHERE g_cod = ?', [(int)$cab['alb_pago']]) ?? []) : [];
    $vfQr = VF_DISPONIBLE ? vf_qr_html(vf_de(db(), '', vf_origen_fac((int)$any, $k))) : '';   // 2.546: VeriFactu (apagat). Registrada: factura senzilla (els formats QR2 encara no porten el QR)
    $rec = fac_rect((int)$any, $k);   // 2.547: rectificativa (si no ho és, null)
    // 1) amb el format del client
    $f = imp_format_client((int)$cab['alb_cli'], 'fac'); $fitxer = $f['g'] ? (string)$f['g']['g_dbf'] : null;
    if ($vfQr === '' && !$rec && $fitxer && qr2_format($fitxer) !== null) {   // format guardat a la base (formats_qr2)
        try {
            $cache[$fitxer] ??= qr2_llegir((string)qr2_format($fitxer));
            $c = $baix($cab);
            $doc = ['ds' => ['faccabc' => $c, 'factura' => $c, 'albcab' => $c, 'albaran' => $c, 'clients' => $baix($cli), 'clientes' => $baix($cli), 'empresa' => $baix($emp), 'fpago' => $baix($pago)],
                    'linies' => array_map($baix, $lin), 'cli' => (int)$cab['alb_cli']];
            $r = qr2_html($cache[$fitxer], [$doc], $f['copies']);
            $pagines = array_merge($pagines, $r['pagines']); $ample = $r['ample']; $alt = $r['alt']; continue;
        } catch (Throwable $e) { error_log('erpweb factura_imp: ' . $e->getMessage()); }
    }
    // 2) factura senzilla
    $cap = function (int $n) use ($cab, $cli, $emp, $vfQr, $rec) {
        return '<div class="fcap">' . ($n === 1 && $vfQr !== '' ? '<div>' . $vfQr . '</div>' : '') . '<div><b>' . h((string)($emp['em_nom'] ?? '')) . '</b><br>' . h((string)($emp['em_dir'] ?? '')) . '<br>' . h((string)($emp['em_pob'] ?? '')) . '<br>NIF ' . h((string)($emp['em_dni'] ?? '')) . '</div>'
             . '<div class="fcli"><b>' . h((string)($cli['cli_raz'] ?? '')) . '</b><br>' . h((string)($cli['cli_dom'] ?? '')) . '<br>' . h(trim(($cli['cli_cpo'] ?? '') . ' ' . ($cli['cli_pob'] ?? ''))) . '<br>NIF ' . h((string)($cli['cli_dni'] ?? '')) . '</div></div>'
             . '<div class="lcap"><h1>' . h(mb_strtoupper(t($rec ? 'Factura rectificativa' : 'Factura'))) . ' ' . h($cab['alb_serie'] . '-' . $cab['alb_num']) . '</h1><span class="rang">' . h(t('Data')) . ' ' . h(date('d/m/Y', strtotime((string)$cab['alb_fec']))) . ' · ' . h((string)$cab['alb_ref']) . '</span></div>'
             . ($rec ? '<div class="lsub">' . h(t('Rectifica la factura') . ' ' . $rec['o_num'] . ' · ' . date('d/m/Y', strtotime((string)$rec['o_fec'])) . ' · ' . t('Motiu') . ': ' . $rec['motiu']) . '</div>' : '')
             . '<div class="lpag">' . h(t('Pag.')) . ' ' . $n . '</div><table class="ll"><colgroup><col style="width:15mm"><col><col style="width:18mm"><col style="width:16mm"><col style="width:16mm"><col style="width:10mm"><col style="width:12mm"><col style="width:20mm"></colgroup>'
             . '<thead><tr><th>' . h(t('Codi')) . '</th><th>' . h(t('Descripció')) . '</th><th class="n">' . h(t('Quantitat')) . '</th><th class="n">' . h(t('Devol.')) . '</th><th class="n">' . h(t('Preu')) . '</th><th class="n">' . h(t('Iva')) . '</th><th class="n">' . h(t('Dte')) . '</th><th class="n">' . h(t('Import')) . '</th></tr></thead><tbody>';
    };
    $files = array_map(fn($l) => '<tr><td>' . h((string)$l['lin_art']) . '</td><td>' . h((string)$l['lin_des']) . '</td><td class="n">' . $q3($l['lin_can']) . '</td><td class="n">' . ((float)$l['lin_dev'] ? $q3($l['lin_dev']) : '') . '</td><td class="n">' . $m($l['lin_pre']) . '</td><td class="n">' . h((string)(float)$l['lin_iva']) . '%</td><td class="n">' . ((float)$l['lin_dto'] ? $m($l['lin_dto']) : '') . '</td><td class="n">' . $m($l['lin_imp']) . '</td></tr>', $lin);
    $t = '<tr><td colspan="8" style="height:4mm"></td></tr><tr class="lsub"><td colspan="5"></td><td colspan="2">' . h(t('Total Brut')) . '</td><td class="n">' . $m((float)$cab['alb_bru1'] + (float)$cab['alb_bru2'] + (float)$cab['alb_bru3']) . '</td></tr>';
    if ((float)$cab['alb_des']) $t .= '<tr><td colspan="5"></td><td colspan="2">' . h(t('Descompte')) . ' ' . h((string)(float)$cab['alb_dto']) . '%</td><td class="n">' . $m(-(float)$cab['alb_des']) . '</td></tr>';
    for ($j = 1; $j <= 3; $j++) if ((float)$cab["alb_bim$j"]) $t .= '<tr><td colspan="3"></td><td colspan="3">' . h(t('Base Imp.')) . ' ' . (float)$cab["alb_tiva$j"] . '% · ' . h(t('IVA')) . '</td><td class="n" colspan="2">' . $m($cab["alb_bim$j"]) . ' · ' . $m($cab["alb_iva$j"]) . '</td></tr>';
    $t .= '<tr class="ltot"><td colspan="5"></td><td colspan="2">' . h(t('TOTAL')) . '</td><td class="n">' . $m($cab['alb_pts']) . ' €</td></tr>';
    if (!empty($pago['g_des'])) $t .= '<tr><td colspan="8">' . h(t('Forma de pagament')) . ': ' . h((string)$pago['g_des']) . '</td></tr>';
    $files[] = $t;
    $pagines = array_merge($pagines, llistat_pagines($cap, $files, $vfQr !== '' ? 32 : 40));
}
if (!$pagines) $pagines = ['<div class="lfull"><p>' . h(t('Aquesta factura no existeix.')) . '</p></div>'];
// 2.666 (l'usuari: «si es una factura marcada como XML ha de enviar la oficial» → «enviar solo la firmada»): si el client té «Factura
// electrònica (XML)», el botó E-mail no envia la impresa: envia la signada (.xsig) i la factura queda bloquejada, com a Factura › XML.
require_once __DIR__ . '/inc/efactura_env.php';
$efac = [];
foreach ($claus as $kk) { [$a2, $k2] = imp_any_clau($anyTreball, $kk); $c2 = q1('SELECT alb_cli FROM faccabc WHERE `any` = ? AND alb_clave = ?', [$a2, $k2]); if ($c2 && cli_efac((int)$c2['alb_cli'])) $efac[] = [(int)$a2, $k2]; }
$enviaMail = !$efac ? null : function (string $a) use ($efac, $claus): array {
    if (count($claus) > 1) return [false, t('Hi ha factures de clients amb factura electrònica (XML): envia-les d\'una en una.')];
    return efac_envia_signada($efac[0][0], $efac[0][1], $a);
};
$mails = array_unique($mails ?? []); if (count($mails) === 1 && filter_var(reset($mails), FILTER_VALIDATE_EMAIL)) $GLOBALS['LLISTAT_MAIL'] = reset($mails);   // 2.876: correu del client
llistat_sortida($pagines, t('Factura') . ' ' . implode(', ', $claus), '.fcap{display:flex;justify-content:space-between;margin-bottom:6mm}.fcli{border:.3mm solid #000;padding:2mm 4mm;min-width:80mm}', $ample, $alt, $enviaMail);
