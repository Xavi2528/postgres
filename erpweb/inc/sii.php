<?php
// 2.565 (07/12/2026, l'usuari: «y preparar el SII, para enviar si lo tienes»): SII, els llibres d'IVA per a Hisenda (AEAT, versió 1.1).
//   Emeses (E): factures de l'Oficina (F1), rectificatives (R1, R4) i tiquets de caixa: un resum per botiga, Z i dia (F4) i, a part, cada tiquet negatiu (R5).
//   Rebudes (R): factures de compra (F1; les negatives, R1 per diferències), per la data de registre (alb_fec).
// Hi entren TOTES les sèries: cap document en queda fora. El que no es pot preparar no s'envia i surt a la llista amb el motiu.
// NOMÉS l'entorn de PROVES de l'AEAT mentre SII_REAL sigui false. Falta: baixes de documents esborrats, intracomunitàries, inversió del subjecte passiu, operacions exemptes.
declare(strict_types=1);
require_once __DIR__ . '/verifactu.php';
require_once __DIR__ . '/vf_docs.php';
require_once __DIR__ . '/fiscal.php';

const SII_REAL = false;
const SII_NS = 'https://www2.agenciatributaria.gob.es/static_files/common/internet/dep/aplicaciones/es/aeat/ssii/fact/ws/';
const SII_URL = ['P' => ['E' => 'https://prewww1.aeat.es/wlpl/SSII-FACT/ws/fe/SiiFactFEV1SOAP', 'R' => 'https://prewww1.aeat.es/wlpl/SSII-FACT/ws/fr/SiiFactFRV1SOAP'],
                 'R' => ['E' => 'https://www1.agenciatributaria.gob.es/wlpl/SSII-FACT/ws/fe/SiiFactFEV1SOAP', 'R' => 'https://www1.agenciatributaria.gob.es/wlpl/SSII-FACT/ws/fr/SiiFactFRV1SOAP']];
const SII_MAX = 1000;   // registres per enviament (el màxim de l'AEAT és 10000)

function sii_entorn(): string { return SII_REAL ? 'R' : 'P'; }
function sii_el(string $n, $v): string { return "<sii:$n>" . htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</sii:$n>"; }
function sii_nif(string $n, string $err): string { try { return vf_nif($n); } catch (InvalidArgumentException $e) { throw new RuntimeException($err); } }
function sii_nom(string $n, string $err): string { $n = trim((string)preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', $n)); if ($n === '') throw new RuntimeException($err); return mb_substr($n, 0, 120); }

/** Bases d'una factura (alb_bim1..3...): [['tipus','base','quota','treq','req'], ...]. Han de sumar el total. */
function sii_bases(array $c): array {
    $d = []; $s = 0.0;
    for ($j = 1; $j <= 3; $j++) if ((float)($c["alb_bim$j"] ?? 0) != 0 || (float)($c["alb_iva$j"] ?? 0) != 0) {
        $x = ['tipus' => (float)$c["alb_tiva$j"], 'base' => round((float)$c["alb_bim$j"], 2), 'quota' => round((float)$c["alb_iva$j"], 2), 'treq' => (float)($c["alb_treq$j"] ?? 0), 'req' => round((float)($c["alb_req$j"] ?? 0), 2)];
        $s += $x['base'] + $x['quota'] + $x['req']; $d[] = $x;
    }
    if (!$d) throw new RuntimeException('No té cap import.');
    if (abs($s - (float)$c['alb_pts']) > 0.05) throw new RuntimeException('Les bases i l\'IVA no sumen el total.');
    return $d;
}
/** Factura emesa → registre. $rect = fila de fac_rect o null. */
function sii_emesa(string $nif, array $c, array $cli, ?array $rect): array {
    $num = trim((string)$c['alb_serie']) . '-' . (int)$c['alb_num']; $tot = round((float)$c['alb_pts'], 2);
    if ($tot < 0 && !$rect) throw new RuntimeException('Surt negativa: s\'ha de fer amb el botó «Rectificar».');
    $d = sii_bases($c); foreach ($d as $x) if ($x['tipus'] == 0.0) throw new RuntimeException('Té línies sense IVA: falta el motiu, i encara no es pot posar.');
    return ['nif' => $nif, 'num' => $num, 'data' => substr((string)$c['alb_fec'], 0, 10), 'tipus' => $rect ? (string)$rect['tipus'] : 'F1', 'rectifica' => $rect ? ['num' => $rect['o_num'], 'data' => substr((string)$rect['o_fec'], 0, 10)] : null,
            'client' => ['nom' => sii_nom((string)(($cli['cli_raz'] ?? '') ?: ($cli['cli_nom'] ?? '')), 'Falta el nom fiscal del client.'), 'nif' => sii_nif((string)($cli['cli_dni'] ?? ''), 'El NIF del client falta o no és correcte.')],
            'bases' => $d, 'total' => $tot, 'des' => $rect ? 'Rectificación de la factura ' . $rect['o_num'] : 'Venta de productos de panadería y pastelería'];
}
/** Factura rebuda → registre. */
function sii_rebuda(array $c, array $prov): array {
    $nif = sii_nif((string)($prov['g_dni'] ?? ''), 'El NIF del proveïdor falta o no és espanyol.'); $num = trim((string)($c['alb_veh'] ?? '')); if ($num === '') throw new RuntimeException('Falta el número de factura del proveïdor.');
    $reg = substr((string)$c['alb_fec'], 0, 10); $exp = substr((string)($c['alb_fecf'] ?? ''), 0, 10); if (!preg_match('/^[12]\d{3}-/', $exp)) $exp = $reg;
    if ($exp > $reg) throw new RuntimeException('La data de la factura és posterior a la de registre.');
    $d = sii_bases($c); foreach ($d as $x) if ($x['req'] != 0.0) throw new RuntimeException('Porta recàrrec d\'equivalència: encara no es pot preparar.');
    return ['nif' => $nif, 'num' => $num, 'data' => $exp, 'reg' => $reg, 'tipus' => (float)$c['alb_pts'] < 0 ? 'R1' : 'F1', 'rectifica' => null, 'client' => ['nom' => sii_nom((string)(($prov['g_des'] ?? '') ?: ($prov['g_nom'] ?? '')), 'Falta el nom fiscal del proveïdor.'), 'nif' => $nif],
            'bases' => $d, 'total' => round((float)$c['alb_pts'], 2), 'des' => 'Compras y gastos de la actividad'];
}
/** Tiquets d'una botiga, Z i dia. $per = [% d'IVA => import amb IVA]. $fi = últim número (resum F4) o null (tiquet negatiu, R5). */
function sii_tiquets(string $nif, int $tie, int $any, int $z, int $doc, ?int $fi, string $data, array $per, float $total): array {
    if (abs(array_sum($per) - $total) > 0.05) throw new RuntimeException('Les línies dels tiquets no sumen el total.');
    $d = array_map(fn($x) => $x + ['treq' => 0.0, 'req' => 0.0], vf_desglos_inclos(array_filter($per, fn($v) => abs((float)$v) >= 0.005)));
    foreach ($d as $x) if ($x['tipus'] == 0.0) throw new RuntimeException('Hi ha articles sense IVA.');
    return ['nif' => $nif, 'num' => vf_num_tic($tie, $any, $z, $doc), 'fi' => $fi === null ? null : vf_num_tic($tie, $any, $z, $fi), 'data' => $data, 'tipus' => $fi === null ? 'R5' : 'F4', 'rectifica' => null, 'client' => null, 'bases' => $d, 'total' => round($total, 2), 'des' => 'Venta de productos de panadería y pastelería'];
}

// ---------- XML ----------
function sii_xml_registre(string $llibre, array $r): string {
    $E = $llibre === 'E'; $per = $E ? $r['data'] : $r['reg']; $R = $r['tipus'][0] === 'R';
    $x = '<sii:PeriodoLiquidacion>' . sii_el('Ejercicio', substr($per, 0, 4)) . sii_el('Periodo', substr($per, 5, 2)) . '</sii:PeriodoLiquidacion><siiLR:IDFactura><sii:IDEmisorFactura>' . sii_el('NIF', $r['nif']) . '</sii:IDEmisorFactura>' . sii_el('NumSerieFacturaEmisor', $r['num'])
       . (!empty($r['fi']) ? sii_el('NumSerieFacturaEmisorResumenFin', $r['fi']) : '') . sii_el('FechaExpedicionFacturaEmisor', vf_data($r['data'])) . '</siiLR:IDFactura>';
    $f = sii_el('TipoFactura', $r['tipus']) . ($R ? sii_el('TipoRectificativa', 'I') : '')
       . ($r['rectifica'] ? '<sii:FacturasRectificadas><sii:IDFacturaRectificada>' . sii_el('NumSerieFacturaEmisor', $r['rectifica']['num']) . sii_el('FechaExpedicionFacturaEmisor', vf_data($r['rectifica']['data'])) . '</sii:IDFacturaRectificada></sii:FacturasRectificadas>' : '')
       . sii_el('ClaveRegimenEspecialOTrascendencia', '01') . sii_el('ImporteTotal', vf_imp($r['total'])) . sii_el('DescripcionOperacion', $r['des']);
    $cp = $r['client'] ? '<sii:Contraparte>' . sii_el('NombreRazon', $r['client']['nom']) . sii_el('NIF', $r['client']['nif']) . '</sii:Contraparte>' : '';
    $iva = ''; $quota = 0.0;
    foreach ($r['bases'] as $b) { $quota += $b['quota']; $iva .= '<sii:DetalleIVA>' . sii_el('TipoImpositivo', vf_imp($b['tipus'])) . sii_el('BaseImponible', vf_imp($b['base'])) . sii_el($E ? 'CuotaRepercutida' : 'CuotaSoportada', vf_imp($b['quota']))
        . ($b['req'] != 0.0 ? sii_el('TipoRecargoEquivalencia', vf_imp($b['treq'])) . sii_el('CuotaRecargoEquivalencia', vf_imp($b['req'])) : '') . '</sii:DetalleIVA>'; }
    if ($E) return "<siiLR:RegistroLRFacturasEmitidas>$x<siiLR:FacturaExpedida>$f$cp<sii:TipoDesglose><sii:DesgloseFactura><sii:Sujeta><sii:NoExenta>" . sii_el('TipoNoExenta', 'S1') . "<sii:DesgloseIVA>$iva</sii:DesgloseIVA></sii:NoExenta></sii:Sujeta></sii:DesgloseFactura></sii:TipoDesglose></siiLR:FacturaExpedida></siiLR:RegistroLRFacturasEmitidas>";
    return "<siiLR:RegistroLRFacturasRecibidas>$x<siiLR:FacturaRecibida>$f<sii:DesgloseFactura><sii:DesgloseIVA>$iva</sii:DesgloseIVA></sii:DesgloseFactura>$cp" . sii_el('FechaRegContable', vf_data($r['reg'])) . sii_el('CuotaDeducible', vf_imp($quota)) . '</siiLR:FacturaRecibida></siiLR:RegistroLRFacturasRecibidas>';
}
/** Un enviament. $com: A0 = alta, A1 = modificació d'uns registres ja acceptats. */
function sii_xml(string $llibre, string $nom, string $nif, array $regs, string $com = 'A0'): string {
    $t = $llibre === 'E' ? 'SuministroLRFacturasEmitidas' : 'SuministroLRFacturasRecibidas';
    return "<siiLR:$t xmlns:siiLR=\"" . SII_NS . 'SuministroLR.xsd" xmlns:sii="' . SII_NS . 'SuministroInformacion.xsd"><sii:Cabecera>' . sii_el('IDVersionSii', '1.1') . '<sii:Titular>' . sii_el('NombreRazon', mb_substr($nom, 0, 120)) . sii_el('NIF', $nif) . '</sii:Titular>' . sii_el('TipoComunicacion', $com) . '</sii:Cabecera>'
         . implode('', array_map(fn($r) => sii_xml_registre($llibre, $r), $regs)) . "</siiLR:$t>";
}
function sii_sobre(string $cos): string { return '<?xml version="1.0" encoding="UTF-8"?><soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"><soapenv:Header/><soapenv:Body>' . $cos . '</soapenv:Body></soapenv:Envelope>'; }
function sii_clau(string $nif, string $num, string $dmy): string { return "$nif|$num|$dmy"; }
/** La resposta de l'AEAT: ['estat', 'csv', 'linies' => [clau => ['estat' => C|A|I, 'error']]]. */
function sii_resposta(string $xml): array {
    $mal = 'La resposta d\'Hisenda no s\'entén: no s\'ha marcat res com a enviat.'; $ab = libxml_use_internal_errors(true);
    try { $d = new DOMDocument(); $ok = $xml !== '' && $d->loadXML($xml, LIBXML_NONET) && !$d->doctype; } finally { libxml_clear_errors(); libxml_use_internal_errors($ab); }
    if (!$ok) throw new RuntimeException($mal);
    $x = new DOMXPath($d); $t = fn($p, $n = null) => trim((string)$x->evaluate('string(' . $p . ')', $n)); $L = fn($n) => "*[local-name()='$n']";
    if ($x->query('//' . $L('Fault'))->length) throw new RuntimeException(sprintf(t('Hisenda ha rebutjat l\'enviament: %s'), mb_substr($t('//' . $L('faultstring')), 0, 400)));
    $o = ['estat' => $t('//' . $L('EstadoEnvio')), 'csv' => $t('//' . $L('CSV')), 'linies' => []]; if (!in_array($o['estat'], ['Correcto', 'ParcialmenteCorrecto', 'Incorrecto'], true)) throw new RuntimeException($mal);
    foreach ($x->query('//' . $L('RespuestaLinea')) as $l) { $id = './' . $L('IDFactura') . '/';
        $e = ['Correcto' => 'C', 'AceptadoConErrores' => 'A', 'Incorrecto' => 'I'][$t('./' . $L('EstadoRegistro'), $l)] ?? 'I'; $c = $t('./' . $L('CodigoErrorRegistro'), $l);
        $o['linies'][sii_clau($t($id . $L('IDEmisorFactura') . '/' . $L('NIF'), $l), $t($id . $L('NumSerieFacturaEmisor'), $l), $t($id . $L('FechaExpedicionFacturaEmisor'), $l))] = ['estat' => $e, 'error' => $c === '' ? '' : mb_substr($c . ' ' . $t('./' . $L('DescripcionErrorRegistro'), $l), 0, 480)]; }
    return $o;
}
/** Envia amb el certificat de l'empresa. */
function sii_post(string $url, string $xml, array $cert): string {
    $c = curl_init($url); $p12 = (bool)preg_match('/\.(p12|pfx)$/i', $cert['fitxer']);
    curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $xml, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=UTF-8', 'SOAPAction: ""'],
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSLCERT => $cert['fitxer'], CURLOPT_SSLCERTTYPE => $p12 ? 'P12' : 'PEM', CURLOPT_KEYPASSWD => $cert['clau']]);
    $r = curl_exec($c); if ($r === false) { error_log('erpweb sii: ' . curl_error($c)); throw new RuntimeException('No s\'ha pogut connectar amb Hisenda (o el certificat no val). No s\'ha marcat res com a enviat.'); }
    return (string)$r;
}

// ---------- base de dades ----------
/** FORA de cap transacció. */
function sii_taula(): void {
    ex('CREATE TABLE IF NOT EXISTS sii_reg (entorn CHAR(1) NOT NULL, llibre CHAR(1) NOT NULL, origen VARCHAR(60) NOT NULL, hash CHAR(64) NOT NULL, estat CHAR(1) NOT NULL, csv VARCHAR(40) NULL, error VARCHAR(500) NULL, enviat DATETIME NOT NULL, PRIMARY KEY (entorn, llibre, origen))');
}
/** Tots els documents d'un llibre entre dues dates: [['origen','doc','nom','data','total','reg' => registre o null,'err','hash','estat','error'], ...].
 *  estat: '' per enviar · C acceptat · A acceptat amb errors · I rebutjat · M acceptat i canviat després. */
function sii_llista(string $llibre, string $nif, string $des, string $fins): array {
    $o = []; $posa = function (string $origen, string $doc, string $nom, string $data, float $total, callable $f, string $url = '') use (&$o) {
        $r = null; $e = ''; try { $r = $f(); } catch (InvalidArgumentException | RuntimeException $x) { if ($x instanceof PDOException) throw $x; $e = $x->getMessage(); }
        $o[] = ['origen' => $origen, 'doc' => $doc, 'nom' => $nom, 'data' => $data, 'total' => $total, 'reg' => $r, 'err' => $e, 'hash' => $r ? hash('sha256', sii_xml_registre($GLOBALS['_sii_ll'], $r)) : '', 'estat' => '', 'error' => '', 'url' => $url]; };
    $GLOBALS['_sii_ll'] = $llibre;
    if ($llibre === 'R') {
        foreach (q('SELECT * FROM facmc WHERE alb_fec BETWEEN ? AND ? ORDER BY alb_fec, alb_clave', [$des, $fins]) as $c) { $p = q1('SELECT * FROM proveed WHERE g_cod = ?', [(int)$c['alb_cli']]) ?? [];
            $posa('C|' . $c['any'] . '|' . $c['alb_clave'], $c['alb_clave'] . ' · ' . trim((string)$c['alb_veh']), (string)($p['g_des'] ?? ''), substr((string)$c['alb_fec'], 0, 10), (float)$c['alb_pts'], fn() => sii_rebuda($c, $p)); }
    } else {
        foreach (q('SELECT * FROM faccabc WHERE alb_fec BETWEEN ? AND ? ORDER BY alb_fec, alb_serie, alb_num', [$des, $fins]) as $c) { $p = q1('SELECT * FROM clients WHERE cli_cod = ?', [(int)$c['alb_cli']]) ?? [];
            $posa(vf_origen_fac((int)$c['any'], (string)$c['alb_clave']), $c['alb_serie'] . '-' . $c['alb_num'], (string)(($p['cli_raz'] ?? '') ?: ($p['cli_nom'] ?? '')), substr((string)$c['alb_fec'], 0, 10), (float)$c['alb_pts'], fn() => sii_emesa($nif, $c, $p, fac_rect((int)$c['any'], (string)$c['alb_clave']))); }
        // tiquets: els de total 0 (invitacions) no hi van encara que tinguin línies amb preu; l'IVA és el de la fitxa de l'article
        $tot = 'COALESCE(c.tpv_tot, c.tpv_tot1, 0)';   /* 2.739: només tpv_tot (tpv_tot1 = sèrie B de FACWIN, ja dins) */ $K = 'c.tienda, c.`any`, c.tpv_z'; $iva = []; $on = 'l.tienda = c.tienda AND l.`any` = c.`any` AND l.tpv_z = c.tpv_z AND l.tpv_doc = c.tpv_doc'; $w = 'c.tienda > 0 AND c.tpv_fec BETWEEN ? AND ?';
        $neg = "CASE WHEN $tot < 0 THEN c.tpv_doc ELSE -1 END";
        foreach (q("SELECT c.tienda b, c.`any` a, c.tpv_z z, c.tpv_fec f, $neg n, iv.tpci p, SUM(COALESCE(l.tpv_imp, 0)) i FROM t21cab c JOIN t21lin l ON $on LEFT JOIN articles ar ON ar.art_cod = l.tpv_art LEFT JOIN tiva iv ON iv.g_cod = ar.art_iva
                    WHERE $w AND ABS($tot) >= 0.005 GROUP BY $K, c.tpv_fec, $neg, iv.tpci", [$des, $fins]) as $r) $iva[$r['b'] . '|' . $r['a'] . '|' . $r['z'] . '|' . substr((string)$r['f'], 0, 10) . '|' . (int)$r['n']][(string)(float)($r['p'] ?? 0)] = round((float)$r['i'], 2) + ($iva[$r['b'] . '|' . $r['a'] . '|' . $r['z'] . '|' . substr((string)$r['f'], 0, 10) . '|' . (int)$r['n']][(string)(float)($r['p'] ?? 0)] ?? 0);
        foreach (q("SELECT c.tienda b, c.`any` a, c.tpv_z z, c.tpv_fec f, $neg n, MIN(c.tpv_doc) d1, MAX(c.tpv_doc) d2, COUNT(*) q, SUM($tot) t FROM t21cab c WHERE $w AND ABS($tot) >= 0.005 GROUP BY $K, c.tpv_fec, $neg ORDER BY c.tpv_fec, c.tienda, c.tpv_z", [$des, $fins]) as $r) {
            $f = substr((string)$r['f'], 0, 10); $n = (int)$r['n']; $k = $r['b'] . '|' . $r['a'] . '|' . $r['z'] . '|' . $f . '|' . $n;
            $posa('T|' . $k, vf_num_tic((int)$r['b'], (int)$r['a'], (int)$r['z'], (int)$r['d1']) . ($n < 0 ? ' … ' . (int)$r['d2'] : ''), $n < 0 ? (int)$r['q'] . ' ' . t('tiquets') : t('Devolució'), $f, (float)$r['t'],
                fn() => sii_tiquets($nif, (int)$r['b'], (int)$r['a'], (int)$r['z'], (int)$r['d1'], $n < 0 ? (int)$r['d2'] : null, $f, $iva[$k] ?? [], (float)$r['t']));
        }
    }
    $vist = []; foreach ($o as &$x) if ($x['reg']) { $c = sii_clau($x['reg']['nif'], $x['reg']['num'], $x['reg']['data']); if (isset($vist[$c])) { $x['reg'] = null; $x['err'] = 'Aquesta factura està repetida.'; } $vist[$c] = 1; } unset($x);
    $est = []; foreach (q('SELECT origen, hash, estat, error FROM sii_reg WHERE entorn = ? AND llibre = ?', [sii_entorn(), $llibre]) as $r) $est[$r['origen']] = $r;
    foreach ($o as &$x) if ($e = $est[$x['origen']] ?? null) { $x['estat'] = in_array($e['estat'], ['C', 'A'], true) && $x['hash'] !== $e['hash'] ? 'M' : $e['estat']; $x['error'] = (string)$e['error']; } unset($x);
    return $o;
}
/** Envia el que falta d'un llibre (altes i, a part, modificacions). Torna ['C' => n, 'A' => n, 'I' => n]. $post = per a les proves. */
function sii_envia(string $llibre, string $nom, string $nif, array $llista, callable $post): array {
    $n = ['C' => 0, 'A' => 0, 'I' => 0];
    foreach (['A0' => ['', 'I'], 'A1' => ['M']] as $com => $ests)
        foreach (array_chunk(array_values(array_filter($llista, fn($x) => $x['reg'] && in_array($x['estat'], $ests, true))), SII_MAX) as $lot) {
            $r = sii_resposta($post(SII_URL[sii_entorn()][$llibre], sii_sobre(sii_xml($llibre, $nom, $nif, array_column($lot, 'reg'), $com))));
            foreach ($lot as $x) { $l = $r['linies'][sii_clau($x['reg']['nif'], $x['reg']['num'], vf_data($x['reg']['data']))] ?? null; if (!$l) continue;   // sense resposta: es queda per enviar
                $n[$l['estat']]++; if ($com === 'A1' && $l['estat'] === 'I') { ex('UPDATE sii_reg SET error = ? WHERE entorn = ? AND llibre = ? AND origen = ?', [$l['error'], sii_entorn(), $llibre, $x['origen']]); continue; }   // Hisenda hi té encara l'anterior
                ex('REPLACE INTO sii_reg (entorn, llibre, origen, hash, estat, csv, error, enviat) VALUES (?,?,?,?,?,?,?,?)', [sii_entorn(), $llibre, $x['origen'], $x['hash'], $l['estat'], $r['csv'] ?: null, $l['error'] ?: null, date('Y-m-d H:i:s')]); }
        }
    return $n;
}
