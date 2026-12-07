<?php
// Proves de la factura electrònica de sortida (erpweb/inc/efactura_crear.php). Només des de la línia d'ordres: php erpweb/proves/efactura_crear.php [xsd]
// Factures inventades; no toca cap base de dades. Amb «xsd», valida l'XML amb l'esquema oficial de Facturae 3.2.2 (cal internet).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/efactura.php'; require __DIR__ . '/../inc/efactura_crear.php'; require __DIR__ . '/../inc/albara.php';
$mal = 0; $xmls = [];
function prova(string $que, bool $ok): void { global $mal; if (!$ok) $mal++; echo($ok ? 'OK    ' : 'MALAMENT  ') . $que . "\n"; }
$emp = ['em_tit' => 'Forn "Prova" & Fills, S.L.', 'em_dni' => 'A58818501', 'em_dir' => 'C/ Major, 1', 'em_pos' => '08001', 'em_pob' => 'Barcelona', 'em_pro' => '', 'em_te1' => '93 000 00 00', 'em_mail' => 'prova@example.com'];
$cli = ['cli_raz' => 'PROVA GARCIA, MARIA', 'cli_dni' => '89890001-K', 'cli_dom' => 'Plaça 2', 'cli_cpo' => '17001', 'cli_pob' => 'Girona'];
$fac = function (string $tip, float $dto, array $ls, float $treq = 0.0): array {
    $lin = array_map(fn($l) => ['lin_art' => $l[0], 'lin_des' => $l[1], 'lin_can' => $l[2], 'lin_dev' => $l[3], 'lin_pre' => $l[4], 'lin_dto' => $l[5], 'lin_iva' => $l[6], 'lin_imp' => alb_import_linia($l[2], $l[3], $l[4], $l[5])], $ls);
    $c = alb_totals($lin, $tip, $dto); if ($treq) { $c['alb_treq1'] = $treq; $c['alb_req1'] = round($c['alb_bim1'] * $treq / 100, 2); $c['alb_pts'] = round($c['alb_pts'] + $c['alb_req1'], 2); }
    return [['alb_serie' => 'A', 'alb_num' => 5, 'alb_fec' => '2026-12-07', 'alb_tip' => $tip, 'alb_dto' => $dto] + $c, $lin];
};
/** El que hi ha escrit ha de quadrar: cada línia, les bases i el total. Es torna a llegir amb el lector de l'entrada. */
function quadra(string $que, array $cab, string $xml, int $nAvisos = 0): array {
    $d = efac_llegir($xml); $ok = abs($d['total'] - $cab['alb_pts']) < 0.001 && count($d['avisos']) === $nAvisos;
    foreach ($d['bases'] as $b) { $s = 0.0; foreach ($d['linies'] as $l) if ($l['iva'] === $b['iva']) $s += $l['import']; $ok = $ok && abs($s - $b['base']) < 0.001; }
    foreach (efac_nodes((function ($x) { $o = new DOMDocument(); $o->loadXML($x); return $o->documentElement; })($xml), 'Invoices/Invoice/Items/InvoiceLine') as $l)
        $ok = $ok && abs((float)efac_num($l, 'Quantity') * (float)efac_num($l, 'UnitPriceWithoutTax') - (float)efac_num($l, 'TotalCost')) < 0.0051 && abs((float)efac_num($l, 'TotalCost') - efac_suma($l, 'DiscountsAndRebates/Discount/DiscountAmount') - (float)efac_num($l, 'GrossAmount')) < 0.001;
    prova($que . ' (' . number_format($cab['alb_pts'], 2) . ')', $ok); return $d;
}
[$c, $l] = $fac('T', 0, [[10, 'Pa de pagès', 33, 1, 1.35, 0, 4], [11, 'Croissant <mantega>', 17, 0, 1.15, 0, 10], [12, 'Coca', 3, 0, 9.99, 0, 10], [0, 'Text sense import', 0, 0, 0, 0, 10]]);
$pago = ['g_des' => 'TRANSFERENCIA 30 DIES']; $v = [['alb_fec' => '2027-01-06', 'alb_pts' => $c['alb_pts']]];
$x = efac_crear($c, $l, $cli, $emp, $v, $pago); $xmls[] = $x['xml']; $d = quadra('Preus amb IVA inclòs', $c, $x['xml']);
prova('Número, parts i venciment', $d['numero_factura'] === 'A-5' && $d['nif_proveidor'] === 'A58818501' && $d['nom_proveidor'] === $emp['em_tit'] && $d['nif_client'] === '89890001K' && $d['nom_client'] === 'MARIA PROVA GARCIA' && count($d['linies']) === 3 && $d['venciments'][0]['data'] === '2027-01-06');
$x = efac_crear($c, $l, $cli, ['em_iban' => 'ES9121000418450200051332', 'em_raz' => 'Forn de Prova amb un nom fiscal molt llarg, S.L.'] + $emp, $v, $pago); $xmls[] = $x['xml']; $d = efac_llegir($x['xml']);
prova('IBAN i nom fiscal complet', $d['venciments'][0]['iban'] === 'ES9121000418450200051332' && $d['nom_proveidor'] === 'Forn de Prova amb un nom fiscal molt llarg, S.L.' && fiscal_iban('es91 2100 0418 4502 0005 1332') === 'ES9121000418450200051332');
try { fiscal_iban('ES9121000418450200051333'); prova('IBAN dolent', false); } catch (InvalidArgumentException $e) { prova('IBAN dolent', true); }
[$c, $l] = $fac('F', 5, [[10, 'Pa', 100, 0, 0.4321, 10, 4], [11, 'Brioix', 7, 0, 3.333, 0, 10], [12, 'Devolució', 0, 2, 1.5, 0, 10]]);
$x = efac_crear($c, $l, $cli, $emp); $xmls[] = $x['xml']; quadra('Preus sense IVA, dte de línia i dte general', $c, $x['xml']);
[$c, $l] = $fac('F', 0, [[10, 'Pa', 100, 0, 1.0, 0, 4]], 0.5); $x = efac_crear($c, $l, $cli, $emp); $xmls[] = $x['xml'];
prova('Recàrrec d\'equivalència', quadra('Amb recàrrec', $c, $x['xml'])['recarrec'] === 0.5);
// 2.564: rectificatives, per diferències i en negatiu
$rc = ['num' => 'A-5', 'data' => '2026-02-10', 'codi' => '16', 'motiu' => 'Gènere tornat & trencat'];
$rectif = function (string $que, array $c, array $l, array $rc) use ($cli, $emp, &$xmls): array {
    $x = efac_crear(['alb_serie' => 'R', 'alb_num' => 1] + $c, $l, $cli, $emp, [['alb_fec' => '2027-01-06', 'alb_pts' => $c['alb_pts']]], ['g_des' => 'TRANSFERENCIA'], 0, 'es', $rc); $xmls[] = $x['xml'];
    $d = quadra($que, $c, $x['xml'], 1); prova("$que: diu què corregeix", $d['rectificativa'] && $d['total'] < 0 && !$d['venciments'] && $d['rectifica'] === 'A-5 · 10/02/2026 · ' . $rc['motiu'] && str_contains($x['xml'], '<EndDate>2026-02-28</EndDate>')); return $d;
};
[$c, $l] = $fac('T', 0, [[10, 'Pa de pagès', -33, 0, 1.35, 0, 4], [11, 'Croissant', -17, 0, 1.15, 0, 10]]); $rectif('Rectificativa amb IVA inclòs', $c, $l, $rc);
[$c, $l] = $fac('F', 5, [[10, 'Pa', -100, 0, 0.4321, 10, 4], [11, 'Brioix', -7, 0, 3.333, 0, 10]]);
foreach (array_keys(EFAC_MOTIUS) as $cod) $d = $rectif("Rectificativa amb descomptes, motiu $cod", $c, $l, ['codi' => (string)$cod] + $rc);
prova('Rectificativa: el descompte es llegeix bé', $d['linies'][0]['quantitat'] === -100.0 && $d['linies'][0]['dte'] > 14 && $d['linies'][0]['dte'] < 15);
mt_srand(7); $tot = true; ob_start(); $abans = $mal;
for ($i = 0; $i < 3000; $i++) {
    $ls = []; for ($n = mt_rand(1, 40); $n > 0; $n--) $ls[] = [$n, "Art $n", mt_rand(1, 90000) / (mt_rand(0, 1) ? 1000 : 100), 0, mt_rand(1, 250000) / 10000, mt_rand(0, 3) ? 0 : mt_rand(1, 50), [4, 10, 21][mt_rand(0, 2)]];
    [$c, $l] = $fac(mt_rand(0, 1) ? 'T' : 'F', mt_rand(0, 2) ? 0 : mt_rand(1, 20), $ls); $x = efac_crear($c, $l, $cli, $emp); quadra('x', $c, $x['xml']);
        $cn = $c; foreach ($cn as $kk => $v) if (preg_match('/^alb_(pts|des|bru|bim|iva)/', $kk)) $cn[$kk] = -$v; $x2 = efac_crear($cn, array_map(fn($z) => ['lin_can' => -$z['lin_can'], 'lin_dev' => -$z['lin_dev'], 'lin_imp' => -$z['lin_imp']] + $z, $l), $cli, $emp, [], [], 0, 'es', $rc); quadra('x', $cn, $x2['xml'], 1);   // i la seva rectificativa sencera
        if ($i < 15) $xmls[] = $x['xml'];
}
ob_end_clean(); prova('3000 factures a l\'atzar quadren al cèntim (' . ($mal - $abans) . ' dolentes)', $mal === $abans);
$f = function (string $que, int $n, callable $g) { try { $g(); prova($que, false); } catch (EfacFalta $e) { prova("$que → " . $e->getMessage(), count($e->motius) === $n); } };
[$c, $l] = $fac('T', 0, [[10, 'Pa', 10, 0, 1.0, 0, 4]]);
$f('Client sense dades', 5, fn() => efac_crear($c, $l, [], $emp)); $f('NIF equivocat', 1, fn() => efac_crear($c, $l, ['cli_dni' => '12345678A', 'cli_raz' => 'X Y'] + $cli, $emp));
$f('Totals que no quadren', 1, fn() => efac_crear(['alb_bim1' => 12.0] + $c, $l, $cli, $emp)); [$n, $nl] = $fac('T', 0, [[10, 'Pa', -10, 0, 1.0, 0, 4]]); $f('Negativa', 1, fn() => efac_crear($n, $nl, $cli, $emp));
prova('Administració: avís de DIR3', count(efac_crear($c, $l, ['cli_dni' => 'P0801900B', 'cli_raz' => 'Ajuntament'] + $cli, $emp)['avisos']) === 1);

if (($argv[1] ?? '') === 'xsd') {
    $c = curl_init('https://www.facturae.gob.es/content/dam/facturae/formato/versiones/Facturaev3_2_2.xml');
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'Mozilla/5.0', CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]); $s = (string)curl_exec($c);
    if (!str_contains($s, 'schema')) prova('No s\'ha pogut llegir l\'esquema oficial', false);
    else {   // la signatura no es valida aquí: n'hi ha prou amb un element que ho accepti tot
        $stub = 'data:text/xml;base64,' . base64_encode('<xs:schema xmlns:xs="http://www.w3.org/2001/XMLSchema" targetNamespace="http://www.w3.org/2000/09/xmldsig#"><xs:element name="Signature"/></xs:schema>');
        $s = (string)preg_replace('/(<xs:import[^>]*schemaLocation=")[^"]*"/', '$1' . $stub . '"', $s); libxml_use_internal_errors(true); $ok = true;
        foreach ($xmls as $x) { $o = new DOMDocument(); $o->loadXML($x); if (!$o->schemaValidateSource($s)) { $ok = false; foreach (array_slice(libxml_get_errors(), 0, 4) as $e) echo '   ' . trim($e->message) . "\n"; libxml_clear_errors(); break; } }
        prova(count($xmls) . ' factures vàlides amb l\'esquema oficial', $ok);
        $o = new DOMDocument(); $o->loadXML(str_replace('<Modality>I<', '<Modality>Z<', $xmls[0])); prova('L\'esquema detecta un XML dolent', !$o->schemaValidateSource($s));
    }
}
echo $mal ? "\n$mal MALAMENT\n" : "\nTot bé\n"; exit($mal ? 1 : 0);
