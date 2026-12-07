<?php
// Proves del SII (erpweb/inc/sii.php). Només des de la línia d'ordres: php erpweb/proves/sii.php [xsd]
// Base SQLite en memòria i dades inventades: no toca res ni envia res. Amb «xsd», valida l'XML amb l'esquema publicat per l'AEAT (cal internet).
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Europe/Madrid');
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
function st(string $s, array $p): PDOStatement { global $db; $x = $db->prepare($s); $x->execute($p); return $x; }
function q(string $s, array $p = []): array { return st($s, $p)->fetchAll(); } function q1(string $s, array $p = []): ?array { return q($s, $p)[0] ?? null; } function ex(string $s, array $p = []): int { return st($s, $p)->rowCount(); }
function t(string $s): string { return $s; } function cfg(string $k) { return null; }
function fac_rect(int $any, string $k): ?array { return $k === 'R1' ? ['tipus' => 'R1', 'o_num' => 'A-5', 'o_fec' => '2026-11-02'] : null; }
require __DIR__ . '/../inc/sii.php';
$mal = 0; function prova(string $q, bool $ok): void { global $mal; if (!$ok) $mal++; echo($ok ? 'OK    ' : 'MALAMENT  ') . $q . "\n"; }

$n = 'alb_bim1 REAL, alb_iva1 REAL, alb_tiva1 REAL, alb_req1 REAL, alb_treq1 REAL, alb_bim2 REAL, alb_iva2 REAL, alb_tiva2 REAL, alb_req2 REAL, alb_treq2 REAL, alb_pts REAL';
ex("CREATE TABLE faccabc (`any` INT, alb_clave TEXT, alb_serie TEXT, alb_num INT, alb_cli INT, alb_fec TEXT, $n)"); ex("CREATE TABLE facmc (`any` INT, alb_clave TEXT, alb_cli INT, alb_veh TEXT, alb_fec TEXT, alb_fecf TEXT, $n)");
ex('CREATE TABLE clients (cli_cod INT, cli_raz TEXT, cli_nom TEXT, cli_dni TEXT)'); ex("INSERT INTO clients VALUES (1, 'Bar \"Prova\" & Fills, S.L.', '', 'A58818501'), (2, 'Sense NIF', '', '')");
ex('CREATE TABLE proveed (g_cod INT, g_des TEXT, g_nom TEXT, g_dni TEXT)'); ex("INSERT INTO proveed VALUES (1, 'Farines de prova', '', 'A58818501'), (2, 'Estranger', '', 'FR123')");
ex('CREATE TABLE t21cab (tienda INT, `any` INT, tpv_z INT, tpv_doc INT, tpv_fec TEXT, tpv_tot REAL, tpv_tot1 REAL)'); ex('CREATE TABLE t21lin (tienda INT, `any` INT, tpv_z INT, tpv_doc INT, tpv_art INT, tpv_imp REAL)');
ex('CREATE TABLE articles (art_cod INT, art_iva INT)'); ex('INSERT INTO articles VALUES (1, 1), (2, 2), (3, NULL)'); ex('CREATE TABLE tiva (g_cod INT, tpci REAL)'); ex('INSERT INTO tiva VALUES (1, 4), (2, 10)');
$f = fn($k, $s, $num, $cli, $b, $i, $t, $tot, $r = 0, $tr = 0) => ex('INSERT INTO faccabc (`any`, alb_clave, alb_serie, alb_num, alb_cli, alb_fec, alb_bim1, alb_iva1, alb_tiva1, alb_req1, alb_treq1, alb_pts) VALUES (2026,?,?,?,?,?,?,?,?,?,?,?)', [$k, $s, $num, $cli, '2026-12-01', $b, $i, $t, $r, $tr, $tot]);
$f('A6', 'A', 6, 1, 100, 4, 4, 104); $f('A7', 'A', 7, 1, 100, 4, 4, 104.5, 0.5, 0.5); $f('R1', 'R', 1, 1, -10, -0.4, 4, -10.4); $f('B1', 'B', 1, 1, 50, 5, 10, 55);
$f('A8', 'A', 8, 2, 100, 4, 4, 104); $f('A9', 'A', 9, 1, -10, -1, 10, -11); $f('A10', 'A', 10, 1, 10, 0, 0, 10); $f('A11', 'A', 11, 1, 100, 4, 4, 120);
$m = fn($k, $p, $v, $fecf, $b, $i, $t, $tot) => ex('INSERT INTO facmc (`any`, alb_clave, alb_cli, alb_veh, alb_fec, alb_fecf, alb_bim1, alb_iva1, alb_tiva1, alb_pts) VALUES (2026,?,?,?,?,?,?,?,?,?)', [$k, $p, $v, '2026-12-02', $fecf, $b, $i, $t, $tot]);
$m('A1', 1, 'F26/001', '2026-11-28', 200, 42, 21, 242); $m('A2', 1, 'AB-2', null, -20, -4.2, 21, -24.2); $m('A3', 1, '', null, 1, 0.21, 21, 1.21); $m('A4', 2, 'X1', null, 1, 0.21, 21, 1.21); $m('A5', 1, 'F26/001', '2026-11-28', 200, 42, 21, 242); $m('A6', 1, 'EX1', null, 30, 0, 0, 30);
$tk = function ($b, $z, $d, $fec, $tot, $ls) { ex('INSERT INTO t21cab VALUES (?,2026,?,?,?,?,0)', [$b, $z, $d, $fec, $tot]); foreach ($ls as [$a, $i]) ex('INSERT INTO t21lin VALUES (?,2026,?,?,?,?)', [$b, $z, $d, $a, $i]); };
$tk(1, 5, 1, '2026-12-01', 3.35, [[1, 2.00], [2, 1.35]]); $tk(1, 5, 2, '2026-12-01', 4.80, [[1, 4.80]]); $tk(1, 5, 3, '2026-12-01', 0, [[1, 9.99]]); $tk(1, 5, 4, '2026-12-01', -1.2, [[1, -1.2]]); $tk(1, 5, 5, '2026-12-02', 1.0, [[1, 1.0]]); $tk(2, 1, 1, '2026-12-01', 2.0, [[3, 2.0]]);
sii_taula(); $N = '89890001K'; $E = sii_llista('E', $N, '2026-12-01', '2026-12-31'); $R = sii_llista('R', $N, '2026-12-01', '2026-12-31');
$de = function (array $l, string $o): array { foreach ($l as $x) if ($x['origen'] === $o) return $x; return ['reg' => null, 'err' => 'NO HI ÉS', 'estat' => '?']; };
prova('Factura, recàrrec i rectificativa', $de($E, 'F|2026|A6')['reg']['tipus'] === 'F1' && $de($E, 'F|2026|A7')['reg']['bases'][0]['req'] === 0.5 && $de($E, 'F|2026|R1')['reg']['rectifica']['num'] === 'A-5');
prova('Cap sèrie en queda fora', $de($E, 'F|2026|B1')['reg'] !== null);
foreach (['A8' => 'client sense NIF', 'A9' => 'negativa', 'A10' => 'sense IVA', 'A11' => 'no quadra'] as $k => $q) { $x = $de($E, "F|2026|$k"); prova("No s'envia ($q): " . $x['err'], $x['reg'] === null && $x['err'] !== 'NO HI ÉS'); }
$z = $de($E, 'T|1|2026|5|2026-12-01|-1'); prova('Tiquets: resum per botiga, Z i dia, sense la invitació', $z['reg'] && $z['reg']['tipus'] === 'F4' && $z['reg']['num'] === 'T1-2026-5/1' && $z['reg']['fi'] === 'T1-2026-5/2' && $z['reg']['total'] === 8.15 && count($z['reg']['bases']) === 2);
prova('Tiquet negatiu a part', $de($E, 'T|1|2026|5|2026-12-01|4')['reg']['tipus'] === 'R5'); prova('El mateix Z, un altre dia', $de($E, 'T|1|2026|5|2026-12-02|-1')['reg']['total'] === 1.0); prova('Article sense IVA: ' . $de($E, 'T|2|2026|1|2026-12-01|-1')['err'], $de($E, 'T|2|2026|1|2026-12-01|-1')['reg'] === null);
prova('Rebuda amb la data del proveïdor i la de registre', $de($R, 'C|2026|A1')['reg']['data'] === '2026-11-28' && $de($R, 'C|2026|A1')['reg']['reg'] === '2026-12-02' && $de($R, 'C|2026|A2')['reg']['tipus'] === 'R1');
foreach (['A3' => 'sense número', 'A4' => 'NIF estranger', 'A5' => 'repetida'] as $k => $q) { $x = $de($R, "C|2026|$k"); prova("Rebuda que no s'envia ($q): " . $x['err'], $x['reg'] === null); }

// enviament amb una Hisenda de mentida
$xmls = []; $dolenta = 'A-7'; $hisenda = function (string $u, string $x) use (&$xmls, &$dolenta): string {
    $d = new DOMDocument(); $d->loadXML($x); $xmls[] = $x; $o = ''; foreach ($d->getElementsByTagNameNS(SII_NS . 'SuministroLR.xsd', 'IDFactura') as $i) { $num = $i->getElementsByTagNameNS('*', 'NumSerieFacturaEmisor')->item(0)->textContent;
        $o .= '<r:RespuestaLinea><r:IDFactura><s:IDEmisorFactura><s:NIF>' . $i->getElementsByTagNameNS('*', 'NIF')->item(0)->textContent . "</s:NIF></s:IDEmisorFactura><s:NumSerieFacturaEmisor>$num</s:NumSerieFacturaEmisor><s:FechaExpedicionFacturaEmisor>" . $i->getElementsByTagNameNS('*', 'FechaExpedicionFacturaEmisor')->item(0)->textContent . '</s:FechaExpedicionFacturaEmisor></r:IDFactura>'
            . ($num === $dolenta ? '<r:EstadoRegistro>Incorrecto</r:EstadoRegistro><r:CodigoErrorRegistro>1100</r:CodigoErrorRegistro><r:DescripcionErrorRegistro>Prova</r:DescripcionErrorRegistro>' : '<r:EstadoRegistro>Correcto</r:EstadoRegistro>') . '</r:RespuestaLinea>'; }
    return '<e:Envelope xmlns:e="http://schemas.xmlsoap.org/soap/envelope/"><e:Body><r:Resp xmlns:r="r" xmlns:s="s"><r:CSV>CSV1</r:CSV><r:EstadoEnvio>ParcialmenteCorrecto</r:EstadoEnvio>' . $o . '</r:Resp></e:Body></e:Envelope>'; };
$bons = count(array_filter($E, fn($x) => $x['reg'])); $r = sii_envia('E', 'Forn de prova', $N, $E, $hisenda); $E = sii_llista('E', $N, '2026-12-01', '2026-12-31');
prova('Acceptats i rebutjat', $r['C'] === $bons - 1 && $r['I'] === 1 && $de($E, 'F|2026|A6')['estat'] === 'C' && $de($E, 'F|2026|A7')['estat'] === 'I' && $de($E, 'F|2026|A7')['error'] === '1100 Prova');
$dolenta = ''; ex("UPDATE faccabc SET alb_bim1 = 200, alb_iva1 = 8, alb_pts = 208 WHERE alb_clave = 'A6'"); $E = sii_llista('E', $N, '2026-12-01', '2026-12-31'); prova('Canviada després d\'enviar-la', $de($E, 'F|2026|A6')['estat'] === 'M');
$a = count($xmls); $r = sii_envia('E', 'Forn de prova', $N, $E, $hisenda); prova('Només es torna a enviar el que cal: alta i modificació a part', $r['C'] === 2 && count($xmls) === $a + 2 && str_contains($xmls[$a + 1], '>A1<'));
$E = sii_llista('E', $N, '2026-12-01', '2026-12-31'); sii_envia('E', 'x', $N, $E, $hisenda); prova('Tot enviat: no s\'envia res més', count($xmls) === $a + 2); sii_envia('R', 'Forn de prova', $N, $R, $hisenda);
foreach (['Fault' => '<e:Envelope xmlns:e="x"><e:Body><e:Fault><faultstring>Certificat</faultstring></e:Fault></e:Body></e:Envelope>', 'HTML' => '<html><body>Error</body></html>', 'buida' => ''] as $q => $x) try { sii_resposta($x); prova("Resposta dolenta ($q)", false); } catch (RuntimeException $e) { prova("Resposta dolenta ($q): " . $e->getMessage(), true); }
prova('Només l\'entorn de proves', sii_entorn() === 'P' && str_contains(SII_URL['P']['E'], 'prewww1.aeat.es') && str_contains(SII_URL['P']['R'], 'prewww1.aeat.es'));

if (($argv[1] ?? '') === 'xsd') {
    $u = 'https://www2.agenciatributaria.gob.es/static_files/common/internet/dep/aplicaciones/es/aeat/ssii_1_1_bis/fact/ws/'; $mem = [];
    libxml_set_external_entity_loader(function ($p, $s) use ($u, &$mem) { $b = basename((string)$s); if (!isset($mem[$b])) { $c = curl_init($u . $b); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_USERAGENT => 'Mozilla/5.0', CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]); $mem[$b] = (string)curl_exec($c); } $f = fopen('php://memory', 'r+'); fwrite($f, $mem[$b]); rewind($f); return $f; });
    libxml_use_internal_errors(true); $val = function (string $x) use ($u): bool { $d = new DOMDocument(); $d->loadXML($x); $c = new DOMDocument(); $c->appendChild($c->importNode($d->getElementsByTagNameNS('http://schemas.xmlsoap.org/soap/envelope/', 'Body')->item(0)->firstChild, true)); $c->loadXML($c->saveXML()); return $c->schemaValidate($u . 'SuministroLR.xsd'); };
    foreach ($xmls as $i => $x) { prova('Enviament ' . ($i + 1) . ' vàlid amb l\'esquema de l\'AEAT', $val($x)); foreach (array_slice(libxml_get_errors(), 0, 4) as $e) echo '   ' . trim($e->message) . "\n"; libxml_clear_errors(); }
    prova('L\'esquema detecta un XML dolent', !$val(str_replace('>F1<', '>F9<', $xmls[0])));
}
echo $mal ? "\n$mal MALAMENT\n" : "\nTot bé\n"; exit($mal ? 1 : 0);
