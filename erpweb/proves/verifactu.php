<?php
// Proves del nucli de VeriFactu (erpweb/inc/verifactu.php). Només des de la línia d'ordres: php erpweb/proves/verifactu.php [xsd]
// Fa servir una base SQLite en memòria: no toca cap dada ni envia res. Amb «xsd», valida l'XML amb l'esquema publicat per l'AEAT (cal internet).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Europe/Madrid');
require __DIR__ . '/../inc/vf_docs.php';
require __DIR__ . '/../inc/qr.php';

$mal = 0; $n = 0;
function prova(string $que, bool $ok): void { global $mal, $n; $n++; if (!$ok) $mal++; echo($ok ? 'OK    ' : 'MALAMENT  ') . $que . "\n"; }
function falla(string $que, callable $f): void { try { $f(); prova($que, false); } catch (InvalidArgumentException | RuntimeException | LogicException $e) { prova($que . ' → ' . $e->getMessage(), !$e instanceof PDOException); } }

// 1) l'exemple oficial de l'AEAT (primer registre)
prova('Huella de l\'exemple oficial', vf_huella_alta('89890001K', '12345678/G33', '01-01-2024', 'F1', '12.35', '123.45', '', '2024-01-01T19:20:30+01:00') === '3C464DAF61ACB827C65FDA19F352A4E3BDC2C640E9E9FC4CC058073F38F12F60');
prova('Apagat encara que l\'empresa digui que sí', vf_actiu(1) === false && vf_actiu('1') === false);
prova('Imports', vf_imp(-0.001) === '0.00' && vf_imp(123.1) === '123.10' && vf_imp(-5) === '-5.00');
prova('NIF bons', vf_nif('89890001K') === '89890001K' && vf_nif('a-58818501') === 'A58818501' && vf_nif('X1234567L') === 'X1234567L');
falla('NIF dolent', fn() => vf_nif('12345678A'));
$d = vf_desglos_inclos(['4' => 10.00, '10' => 3.35, '21' => 1.99]);
prova('IVA inclòs: base + quota = total', abs(array_sum(array_column($d, 'base')) + array_sum(array_column($d, 'quota')) - 15.34) < 0.001 && $d[0]['base'] === 9.62);

// 2) una cadena sencera
$pd = new PDO('sqlite::memory:'); $pd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); vf_taules($pd); vf_taules($pd);
$sis = ['nom' => 'Productor de prova', 'nif' => '89890001K', 'programa' => 'fleca360', 'id' => 'F3', 'versio' => '2.545', 'inst' => 'PROVA-1'];
$E = '89890001K'; $base = ['nif' => $E, 'nom' => 'Forn "Prova" & Fills, S.L.', 'descripcio' => 'Venda de pa i pastisseria']; $t0 = new DateTimeImmutable('2026-12-06T10:00:00+01:00'); $i = 0;
$fes = function (string $fn, array $f, ?string $inst = null) use ($pd, $sis, $base, $t0, &$i) {
    $pd->beginTransaction();
    try { $r = $fn($pd, 'P', $inst ? ['inst' => $inst] + $sis : $sis, $f + $base, $t0->modify('+' . (++$i) . ' minutes')); $pd->commit(); return $r; } catch (Throwable $e) { $pd->rollBack(); throw $e; }
};
$tic = ['num' => 'T1-552/1', 'data' => '2026-12-06', 'tipus' => 'F2', 'desglos' => $d, 'total' => 15.34];
$r1 = $fes('vf_alta', $tic);
prova('Primer registre', $r1['seq'] === 1 && strlen($r1['huella']) === 64);
prova('Adreça del QR', $r1['qr'] === 'https://prewww2.aeat.es/wlpl/TIKE-CONT/ValidarQR?nif=89890001K&numserie=T1-552%2F1&fecha=06-12-2026&importe=15.34');
prova('El QR es pot dibuixar', str_starts_with(qr_svg($r1['qr']), '<svg'));
$r2 = $fes('vf_alta', ['num' => 'A1', 'data' => '2026-12-06', 'tipus' => 'F1', 'client' => ['nom' => 'Client de prova', 'nif' => 'A58818501'], 'desglos' => [['tipus' => 4, 'base' => 100, 'quota' => 4, 'treq' => 0.5, 'req' => 0.5]], 'total' => 104.5]);
$fes('vf_alta', ['num' => 'R1', 'data' => '2026-12-06', 'tipus' => 'R5', 'rectificativa' => 'I', 'rectificades' => [['num' => 'T1-552/1', 'data' => '2026-12-06']], 'desglos' => vf_desglos_inclos(['4' => -2.00]), 'total' => -2]);
$fes('vf_alta', ['num' => 'A2', 'data' => '2026-12-06', 'tipus' => 'F3', 'client' => ['nom' => 'Client de prova', 'nif' => 'A58818501'], 'substituides' => [['num' => 'T1-552/1', 'data' => '2026-12-06']], 'desglos' => $d, 'total' => 15.34]);
$fes('vf_alta', ['num' => 'R2', 'data' => '2026-12-06', 'tipus' => 'R1', 'rectificativa' => 'S', 'rectificades' => [['num' => 'A1', 'data' => '2026-12-06']], 'import_rectificat' => ['base' => 100, 'quota' => 4, 'req' => 0.5], 'client' => ['nom' => 'Client de prova', 'nif' => 'A58818501'], 'desglos' => [['tipus' => 4, 'base' => 90, 'quota' => 3.6]], 'total' => 93.6]);
$fes('vf_alta', ['esmena' => true, 'rebuig' => 'X'] + $tic);
$fes('vf_alta', ['num' => 'ERR1'] + $tic); $r8 = $fes('vf_anulacio', ['num' => 'ERR1', 'data' => '2026-12-06']);
prova('Vuit registres encadenats', $r8['seq'] === 8 && vf_comprova($pd, $E, 'PROVA-1', 'P') === []);
$rb = $fes('vf_alta', ['num' => 'T2-1/1'] + $tic, 'PROVA-2');
prova('Una altra botiga té la seva cadena', $rb['seq'] === 1 && vf_comprova($pd, $E, 'PROVA-2', 'P') === []);

// 3) el que no ha de deixar fer
falla('Mateix tiquet dues vegades', fn() => $fes('vf_alta', $tic));
falla('Anul·lar dues vegades', fn() => $fes('vf_anulacio', ['num' => 'ERR1', 'data' => '2026-12-06']));
falla('Anul·lar el que no hi és', fn() => $fes('vf_anulacio', ['num' => 'NO', 'data' => '2026-12-06']));
falla('Total que no quadra', fn() => $fes('vf_alta', ['num' => 'X1', 'total' => 20] + $tic));
falla('Factura sense client', fn() => $fes('vf_alta', ['num' => 'X2', 'tipus' => 'F1'] + $tic));
falla('Fora de transacció', fn() => vf_alta($pd, 'P', $sis, ['num' => 'X3'] + $tic + $base));
falla('Rellotge endarrerit', function () use ($pd, $sis, $tic, $base, $t0) { $pd->beginTransaction(); try { vf_alta($pd, 'P', $sis, ['num' => 'X4'] + $tic + $base, $t0); } finally { $pd->rollBack(); } });
prova('Els intents fallits no deixen forats', vf_comprova($pd, $E, 'PROVA-1', 'P') === []);

// 4) XML
$xml = vf_xml_lot($pd, $E, $base['nom'], 'PROVA-1', 'P', true);
$dom = new DOMDocument(); prova('XML ben format', $dom->loadXML((string)$xml));
prova('XML amb els vuit registres', $dom->getElementsByTagNameNS(VF_NS_LR, 'RegistroFactura')->length === 8);
prova('Sense pendents no hi ha enviament', vf_xml_lot($pd, $E, 'x', 'CAP', 'P') === null);
if (($argv[1] ?? '') === 'xsd') {
    // l'esquema de l'AEAT importa el de la firma (w3.org), que en aquest mode no es fa servir: se'n posa un de mínim en el seu lloc
    $u = 'https://prewww2.aeat.es/static_files/common/internet/dep/aplicaciones/es/aeat/tikeV1.0/cont/ws/';
    libxml_set_external_entity_loader(function ($pub, $sys) use ($u) {
        $txt = str_contains((string)$sys, 'xmldsig') ? '<schema xmlns="http://www.w3.org/2001/XMLSchema" targetNamespace="http://www.w3.org/2000/09/xmldsig#"><element name="Signature"/></schema>' : (string)file_get_contents($u . basename((string)$sys));
        $f = fopen('php://memory', 'r+'); fwrite($f, $txt); rewind($f); return $f;
    });
    libxml_use_internal_errors(true);
    $ok = $dom->schemaValidate($u . 'SuministroLR.xsd'); prova('XML vàlid amb l\'esquema de l\'AEAT', $ok);
    foreach (libxml_get_errors() as $e) echo '   ' . trim($e->message) . "\n";
    libxml_clear_errors(); $bad = new DOMDocument(); $bad->loadXML(str_replace('<sf:TipoHuella>01<', '<sf:TipoHuella>99<', (string)$xml)); prova('L\'esquema detecta un XML dolent', !$bad->schemaValidate($u . 'SuministroLR.xsd'));
}

// 5) si algú toca la base de dades, es nota
$pd->exec("UPDATE vf_reg SET total = 1 WHERE seq = 2 AND inst = 'PROVA-1'"); prova('Import canviat: es detecta', count(vf_comprova($pd, $E, 'PROVA-1', 'P')) === 1);
$pd->exec("UPDATE vf_reg SET total = 104.5 WHERE seq = 2 AND inst = 'PROVA-1'"); $pd->exec("DELETE FROM vf_reg WHERE seq = 8 AND inst = 'PROVA-1'"); prova('Últim registre esborrat: es detecta', vf_comprova($pd, $E, 'PROVA-1', 'P') !== []);
$pd->exec("DELETE FROM vf_reg WHERE seq = 3 AND inst = 'PROVA-1'"); prova('Registre del mig esborrat: es detecta', count(vf_comprova($pd, $E, 'PROVA-1', 'P')) >= 2);

// 6) dels documents del programa al registre (inc/vf_docs.php), amb el nom de la base al davant com a la caixa
$p2 = new PDO('sqlite::memory:'); $p2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
prova('Apagat: no mira la base de dades (no hi ha taules)', vf_ences($p2, '', '1', 'OFI', 'x') === null && vf_de($p2, '', 'F|2026|A5') === null && !vf_te_tiquets($p2, '', 1) && vf_treu_registrades($p2, 't21cab', [['tpv_z' => 1]]) === [['tpv_z' => 1]]);
vf_base('main'); vf_taules($p2);
$cf = ['prod_nom' => 'Productor de prova', 'prod_nif' => '89890001K', 'inst' => 'EMP1']; $em = ['em_nom' => 'Forn', 'em_tit' => 'Forn de prova, S.L.', 'em_dni' => '89890001K'];
$xo = vf_context($em, $cf, 'OFI', '2.546'); $xt = vf_context($em, $cf, 'T1', '4.19');
prova('Sense dir res, entorn de proves', $xo['entorn'] === 'P' && $xo['sistema']['inst'] === 'EMP1-OFI' && $xt['sistema']['inst'] === 'EMP1-T1');
falla('Sense les dades del productor', fn() => vf_context($em, ['inst' => 'EMP1'], 'OFI', '1'));
$dins = function (callable $f) use ($p2) { $p2->beginTransaction(); try { $r = $f(); $p2->commit(); return $r; } catch (Throwable $e) { $p2->rollBack(); throw $e; } };
$fc = ['alb_clave' => 'A5', 'alb_serie' => 'A', 'alb_num' => 5, 'alb_fec' => '2026-12-07', 'alb_bim1' => '100.00', 'alb_iva1' => '4.00', 'alb_tiva1' => '4', 'alb_bim2' => '50.00', 'alb_iva2' => '5.00', 'alb_tiva2' => '10', 'alb_bim3' => null, 'alb_iva3' => null, 'alb_tiva3' => null, 'alb_pts' => '159.00'];
$cl = ['cli_raz' => 'Client de prova', 'cli_dni' => 'A58818501'];
$dins(fn() => vf_registra_factura($p2, $xo, 2026, $fc, $cl, $t0)); $rf = vf_busca($p2, vf_origen_fac(2026, 'A5'));
prova('Factura registrada amb el seu número i total', $rf && $rf['num_serie'] === 'A-5' && $rf['tipus'] === 'F1' && (float)$rf['total'] === 159.0 && (float)$rf['quota'] === 9.0);
$dins(fn() => vf_registra_factura($p2, $xo, 2026, ['alb_clave' => 'B1', 'alb_serie' => 'B', 'alb_num' => 1] + $fc, $cl, $t0)); prova('Cap sèrie en queda fora', vf_busca($p2, vf_origen_fac(2026, 'B1')) !== null);
falla('Factura negativa', fn() => $dins(fn() => vf_registra_factura($p2, $xo, 2026, ['alb_num' => 6, 'alb_pts' => '-5'] + $fc, $cl, $t0)));
$dins(fn() => vf_registra_factura($p2, $xo, 2026, ['alb_clave' => 'R1', 'alb_serie' => 'R', 'alb_num' => 1, 'alb_bim1' => '-10.00', 'alb_iva1' => '-0.40', 'alb_bim2' => 0, 'alb_iva2' => 0, 'alb_pts' => '-10.40'] + $fc, $cl, $t0, ['tipus' => 'R1', 'num' => 'A-5', 'data' => '2026-12-07', 'motiu' => 'Devolució']));
$rr = vf_busca($p2, vf_origen_fac(2026, 'R1')); prova('Rectificativa per diferències', $rr['tipus'] === 'R1' && (float)$rr['total'] === -10.4 && json_decode($rr['dades'], true)['rectificades'] === [['num' => 'A-5', 'data' => '2026-12-07']]);
falla('Client sense NIF', fn() => $dins(fn() => vf_registra_factura($p2, $xo, 2026, ['alb_num' => 7] + $fc, ['cli_raz' => 'X'], $t0)));
$ls = [[101, 'Barra', 4.0, 4.80], [230, 'Croissant', 10.0, 1.35], [102, 'Pa', 4.0, 2.50]];
$dins(fn() => vf_registra_tiquet($p2, $xt, 1, 2026, 552, 37, '2026-12-07', $ls, 8.65, $t0)); $rt = vf_busca($p2, vf_origen_tic(1, 2026, 552, 37));
prova('Tiquet registrat, amb l\'IVA de cada article', $rt && $rt['num_serie'] === 'T1-2026-552/37' && $rt['tipus'] === 'F2' && count(json_decode($rt['dades'], true)['desglos']) === 2);
$dins(fn() => vf_registra_tiquet($p2, $xt, 1, 2026, 552, 38, '2026-12-07', [[101, 'Barra', 4.0, -1.20]], -1.20, $t0)); prova('Devolució: tiquet en negatiu', (float)vf_busca($p2, vf_origen_tic(1, 2026, 552, 38))['total'] === -1.2);
$dins(fn() => vf_registra_tiquet($p2, $xt, 1, 2026, 552, 39, '2026-12-07', $ls, 0.0, $t0)); prova('Tiquet a 0 (invitació)', (float)vf_busca($p2, vf_origen_tic(1, 2026, 552, 39))['total'] === 0.0);
falla('Article sense IVA', fn() => $dins(fn() => vf_registra_tiquet($p2, $xt, 1, 2026, 552, 40, '2026-12-07', [[9, 'Nou', null, 1.0]], 1.0, $t0)));
prova('Z i botiga amb tiquets registrats', vf_busca_tiquets($p2, 1, 2026, 552) && vf_busca_tiquets($p2, 1, null, null) && !vf_busca_tiquets($p2, 1, 2026, 55) && !vf_busca_tiquets($p2, 11, null, null));
prova('Les files de fora es lliguen amb el mateix document', vf_origen_fila('t21lin', ['tienda' => '1', 'any' => 2026, 'tpv_z' => '552', 'tpv_doc' => 37.0]) === $rt['origen'] && vf_origen_fila('faclin', ['any' => 2026, 'lin_clave' => 'A5']) === $rf['origen'] && vf_origen_fila('clients', []) === '');
prova('Les dues cadenes quadren', vf_comprova($p2, '89890001K', 'EMP1-OFI', 'P') === [] && vf_comprova($p2, '89890001K', 'EMP1-T1', 'P') === []);
$hq = vf_qr_html($rt); $nm = count(qr_matriu(vf_qr_url('P', '89890001K', $rt['num_serie'], '2026-12-07', 8.65))); $mm = 40 * $nm / ($nm + 8);
prova('QR imprès: ' . round($mm, 1) . ' mm (entre 30 i 40)', str_contains($hq, 'QR tributario:') && str_contains($hq, 'VERI*FACTU') && str_contains($hq, 'width:40mm') && $mm >= 30 && $mm <= 40);

echo "\n$n proves, $mal malament\n"; exit($mal ? 1 : 0);
