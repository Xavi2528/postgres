<?php
// 2.563 (07/12/2026, l'usuari: «Sí, la salida»): factura electrònica de SORTIDA. Passa una factura de venda (faccabc + faclin) a Facturae 3.2.2, SENSE signar:
// el certificat no surt mai de l'ordinador de l'usuari (es signa amb Autofirma). No toca la base de dades (proves/efactura_crear.php).
// Els totals són sempre els de la factura desada; les línies, que poden portar l'IVA dins del preu, s'hi fan quadrar al cèntim.
declare(strict_types=1);
require_once __DIR__ . '/verifactu.php';   // vf_nif
require_once __DIR__ . '/fiscal.php';      // 2.565: nom fiscal complet i IBAN (Empresa › Impostos)

const EFAC_PROVINCIES = ['01' => 'Araba/Álava', '02' => 'Albacete', '03' => 'Alicante', '04' => 'Almería', '05' => 'Ávila', '06' => 'Badajoz', '07' => 'Illes Balears', '08' => 'Barcelona', '09' => 'Burgos', '10' => 'Cáceres', '11' => 'Cádiz', '12' => 'Castellón',
    '13' => 'Ciudad Real', '14' => 'Córdoba', '15' => 'A Coruña', '16' => 'Cuenca', '17' => 'Girona', '18' => 'Granada', '19' => 'Guadalajara', '20' => 'Gipuzkoa', '21' => 'Huelva', '22' => 'Huesca', '23' => 'Jaén', '24' => 'León', '25' => 'Lleida', '26' => 'La Rioja', '27' => 'Lugo',
    '28' => 'Madrid', '29' => 'Málaga', '30' => 'Murcia', '31' => 'Navarra', '32' => 'Ourense', '33' => 'Asturias', '34' => 'Palencia', '35' => 'Las Palmas', '36' => 'Pontevedra', '37' => 'Salamanca', '38' => 'S.C. Tenerife', '39' => 'Cantabria', '40' => 'Segovia', '41' => 'Sevilla',
    '42' => 'Soria', '43' => 'Tarragona', '44' => 'Teruel', '45' => 'Toledo', '46' => 'Valencia', '47' => 'Valladolid', '48' => 'Bizkaia', '49' => 'Zamora', '50' => 'Zaragoza', '51' => 'Ceuta', '52' => 'Melilla'];

/** Motius de rectificació de Facturae que fem servir: el text ha de ser exactament aquest. */
const EFAC_MOTIUS = ['10' => 'Detalle Operación', '16' => 'Base imponible', '83' => 'Base imponible modificada por descuentos y bonificaciones'];

/** Falten dades o la factura no es pot fer electrònica: tots els motius de cop. */
class EfacFalta extends RuntimeException { public function __construct(public array $motius) { parent::__construct(implode(' ', array_column($motius, 1))); } }

function efac_e(string $n, string $v): string { return "<$n>" . htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</$n>"; }
function efac_i(float $v, int $d = 2): string { $s = number_format($v, $d, '.', ''); if ($d > 2) $s = (string)preg_replace('/(\.\d{2}\d*?)0+$/', '$1', $s); return (float)$s == 0.0 ? '0.00' : $s; }
function efac_net(mixed $s, int $max): string { return trim(mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F\s]+/u', ' ', (string)$s)), 0, $max)); }

/** Emissor o client: ['nom','nif','adr','cp','pob','pro','tel','mail']. $qui = 'empresa' o 'client' (per als avisos). */
function efac_part(array $p, string $qui, array &$falta): string {
    $E = $qui === 'empresa'; $nif = '';
    try { $nif = vf_nif((string)$p['nif']); } catch (InvalidArgumentException $e) { $falta[] = [$qui, $E ? 'El NIF de l\'empresa falta o no és correcte.' : 'El NIF del client falta o no és correcte.']; }
    $nom = efac_net($p['nom'], 80); $adr = efac_net($p['adr'], 80); $cp = trim((string)$p['cp']); $pob = efac_net($p['pob'], 50);
    if ($nom === '') $falta[] = [$qui, $E ? 'Falta el titular de l\'empresa.' : 'Falta el nom fiscal del client.'];
    if ($adr === '') $falta[] = [$qui, $E ? 'Falta l\'adreça de l\'empresa.' : 'Falta l\'adreça del client.'];
    if ($pob === '') $falta[] = [$qui, $E ? 'Falta la població de l\'empresa.' : 'Falta la població del client.'];
    if (!preg_match('/^\d{5}$/', $cp) || !isset(EFAC_PROVINCIES[substr($cp, 0, 2)])) $falta[] = [$qui, $E ? 'El codi postal de l\'empresa falta o no és correcte.' : 'El codi postal del client falta o no és correcte.'];
    $pro = efac_net($p['pro'], 20) ?: (EFAC_PROVINCIES[substr($cp, 0, 2)] ?? '');
    $fis = (bool)preg_match('/^[0-9XYZKLM]/', $nif);
    $dir = '<AddressInSpain>' . efac_e('Address', $adr) . efac_e('PostCode', $cp) . efac_e('Town', $pob) . efac_e('Province', $pro) . efac_e('CountryCode', 'ESP') . '</AddressInSpain>';
    $tel = (string)preg_replace('/[^\d+]/', '', (string)($p['tel'] ?? '')); $mail = trim((string)($p['mail'] ?? '')); $mail = filter_var($mail, FILTER_VALIDATE_EMAIL) && strlen($mail) <= 60 ? $mail : '';
    if ($tel !== '' || $mail !== '') $dir .= '<ContactDetails>' . ($tel !== '' ? efac_e('Telephone', substr($tel, 0, 15)) : '') . ($mail !== '' ? efac_e('ElectronicMail', $mail) : '') . '</ContactDetails>';
    $x = '<TaxIdentification>' . efac_e('PersonTypeCode', $fis ? 'F' : 'J') . efac_e('ResidenceTypeCode', 'R') . efac_e('TaxIdentificationNumber', $nif) . '</TaxIdentification>';
    if (!$fis) return $x . '<LegalEntity>' . efac_e('CorporateName', $nom) . $dir . '</LegalEntity>';
    // persona física: nom i cognoms per separat. «COGNOMS, NOM» o «NOM COGNOMS»
    if (str_contains($nom, ',')) [$cog, $n1] = array_map('trim', explode(',', $nom, 2)); else [$n1, $cog] = array_pad(explode(' ', $nom, 2), 2, '');
    if ($nom !== '' && ($n1 === '' || $cog === '')) $falta[] = [$qui, $E ? 'El titular de l\'empresa ha de portar nom i cognoms.' : 'El client és una persona: el nom fiscal ha de portar nom i cognoms.'];
    return $x . '<Individual>' . efac_e('Name', efac_net($n1, 40)) . efac_e('FirstSurname', efac_net($cog, 40)) . $dir . '</Individual>';
}

/** Com es paga, pel nom de la forma de pagament (codis de Facturae). '' = no se sap: no es posa. */
function efac_pagament(string $des): string {
    $d = mb_strtoupper($des);
    foreach (['04' => 'TRANSF', '02' => 'DOMICIL|REBUT|RECIBO|GIR', '19' => 'TARGET|TARJET', '11' => 'XEC|TAL[OÓ]|CHEQUE', '01' => 'COMPTAT|CONTAD|EFECTI|MET[AÀÁ]L'] as $c => $re) if (preg_match("/$re/u", $d)) return (string)$c;
    return '';
}

/**
 * L'XML Facturae d'una factura. $cab = faccabc · $lin = fac_linies() · $cli = clients · $emp = empresa · $venc = files de facrec · $pago = fpago ·
 * $nAlb = quants albarans té (cada un arrodoneix pel seu compte) · $rect = rectificativa per diferències: num i data de la factura que corregeix, codi (EFAC_MOTIUS) i motiu. Llança EfacFalta amb tot el que falta.
 * @return array{xml: string, avisos: string[]}
 */
function efac_crear(array $cab, array $lin, array $cli, array $emp, array $venc = [], array $pago = [], int $nAlb = 0, string $idioma = 'es', ?array $rect = null): array {
    $falta = []; $avisos = []; $num = trim((string)$cab['alb_serie']) . '-' . (int)$cab['alb_num']; $pts = round((float)$cab['alb_pts'], 2);
    $emi = efac_part(['nom' => fiscal_nom($emp), 'nif' => $emp['em_dni'] ?? '', 'adr' => $emp['em_dir'] ?? '', 'cp' => $emp['em_pos'] ?? '', 'pob' => $emp['em_pob'] ?? '', 'pro' => $emp['em_pro'] ?? '', 'tel' => $emp['em_te1'] ?? '', 'mail' => $emp['em_mail'] ?? ''], 'empresa', $falta);
    $rec = efac_part(['nom' => ($cli['cli_raz'] ?? '') ?: ($cli['cli_nom'] ?? ''), 'nif' => $cli['cli_dni'] ?? '', 'adr' => $cli['cli_dom'] ?? '', 'cp' => $cli['cli_cpo'] ?? '', 'pob' => $cli['cli_pob'] ?? '', 'pro' => $cli['cli_pro'] ?? '', 'tel' => $cli['cli_te1'] ?? '', 'mail' => $cli['cli_mail'] ?? ''], 'client', $falta);
    if (preg_match('/^[PQS]/i', trim((string)($cli['cli_dni'] ?? '')))) $avisos[] = 'El client és una administració pública: per entrar la factura a FACe calen els codis DIR3, que aquest XML encara no porta.';
    if ($pts < 0 && !$rect) $falta[] = ['factura', 'La factura surt negativa: s\'ha de fer amb el botó «Rectificar», des de la factura que es corregeix.'];

    // bases de la factura desada, per tipus d'IVA
    $B = [];
    for ($j = 1; $j <= 3; $j++) if ((float)($cab["alb_bim$j"] ?? 0) != 0 || (float)($cab["alb_iva$j"] ?? 0) != 0)
        $B[(string)(float)$cab["alb_tiva$j"]] = ['iva' => (float)$cab["alb_tiva$j"], 'base' => round((float)$cab["alb_bim$j"], 2), 'quota' => round((float)$cab["alb_iva$j"], 2), 'treq' => (float)($cab["alb_treq$j"] ?? 0), 'req' => round((float)($cab["alb_req$j"] ?? 0), 2), 'l' => []];
    if (isset($B['0'])) $avisos[] = 'Hi ha línies sense IVA: la factura hauria de dir per quin motiu (exempta, no subjecta...).';

    // línies sense IVA i amb tots els descomptes
    $inc = strtoupper((string)(($cab['alb_tip'] ?? '') ?: 'T')) !== 'F'; $dG = (float)($cab['alb_dto'] ?? 0); $L = []; $orfe = false;
    foreach ($lin as $l) {
        $q = round((float)$l['lin_can'] - (float)($l['lin_dev'] ?? 0), 4); $imp = (float)$l['lin_imp']; if (abs($imp) < 0.005) continue;
        $iv = (string)(float)$l['lin_iva']; if (!isset($B[$iv])) { $orfe = true; continue; }
        $k = $inc ? 1 + (float)$iv / 100 : 1.0; $dl = (float)($l['lin_dto'] ?? 0); $ex = $imp * (1 - $dG / 100) / $k;
        $B[$iv]['l'][] = count($L);
        $L[] = ['des' => efac_net($l['lin_des'], 2500) ?: 'Article ' . (int)$l['lin_art'], 'art' => (int)$l['lin_art'], 'q' => $q ?: 1.0, 'p' => $q ? (float)$l['lin_pre'] / $k : $ex, 'dte' => array_filter([$dl, $dG]), 'brut' => round($ex, 2), 'iv' => $iv];
    }
    if (!$L) $falta[] = ['factura', 'La factura no té cap línia amb import.'];
    foreach ($B as $b) {   // els cèntims d'arrodonir, a la línia més gran de cada IVA
        $dif = round($b['base'] - array_sum(array_map(fn($i) => $L[$i]['brut'], $b['l'])), 2); if (abs($dif) < 0.005) continue;
        if (!$b['l'] || abs($dif) > 0.02 + 0.01 * (count($b['l']) + $nAlb)) { $orfe = true; continue; }
        $g = $b['l'][0]; foreach ($b['l'] as $i) if (abs($L[$i]['brut']) > abs($L[$g]['brut'])) $g = $i;
        $L[$g]['brut'] = round($L[$g]['brut'] + $dif, 2);
    }
    $base = round(array_sum(array_column($B, 'base')), 2); $imps = round(array_sum(array_column($B, 'quota')) + array_sum(array_column($B, 'req')), 2);
    if ($L && ($orfe || abs($base + $imps - $pts) > 0.004)) $falta[] = ['factura', 'Les línies no quadren amb els totals de la factura: obre-la, desa-la i torna-ho a provar.'];
    if ($falta) throw new EfacFalta($falta);

    $T = fn(string $n, float $v) => "<$n>" . efac_e('TotalAmount', efac_i($v)) . "</$n>";
    $tax = fn(array $b, float $bs, float $qt, float $rq) => '<Tax>' . efac_e('TaxTypeCode', '01') . efac_e('TaxRate', efac_i($b['iva'])) . $T('TaxableBase', $bs) . $T('TaxAmount', $qt)
        . ($b['req'] != 0.0 ? efac_e('EquivalenceSurcharge', efac_i($b['treq'])) . $T('EquivalenceSurchargeAmount', $rq) : '') . '</Tax>';
    $items = '';
    foreach ($L as $l) {
        $b = $B[$l['iv']]; $p = round($l['p'], 6); $cost = round($l['q'] * $p, 2); $dte = round($cost - $l['brut'], 2);
        if (!$l['dte'] || $dte * $cost <= 0) { if (abs($dte) > 0.004) $p = round($l['brut'] / $l['q'], 8); $cost = $l['brut']; $dte = 0.0; }   // sense descompte: el preu que dona l'import
        $items .= '<InvoiceLine>' . efac_e('ItemDescription', $l['des']) . efac_e('Quantity', efac_i($l['q'], 4)) . efac_e('UnitPriceWithoutTax', efac_i($p, 8)) . efac_e('TotalCost', efac_i($cost))
            . ($dte != 0.0 ? '<DiscountsAndRebates><Discount>' . efac_e('DiscountReason', ($idioma === 'ca' ? 'Descompte ' : 'Descuento ') . implode(' + ', array_map(fn($d) => rtrim(rtrim(number_format($d, 2, ',', ''), '0'), ',') . '%', $l['dte']))) . efac_e('DiscountAmount', efac_i($dte)) . '</Discount></DiscountsAndRebates>' : '')
            . efac_e('GrossAmount', efac_i($l['brut'])) . '<TaxesOutputs>' . $tax($b, $l['brut'], round($l['brut'] * $b['iva'] / 100, 2), round($l['brut'] * $b['treq'] / 100, 2)) . '</TaxesOutputs>' . ($l['art'] ? efac_e('ArticleCode', (string)$l['art']) : '') . '</InvoiceLine>';
    }
    $iban = trim((string)($emp['em_iban'] ?? '')); $pag = ''; $mitja = efac_pagament((string)($pago['g_des'] ?? ''));
    if ($venc && $pts > 0 && $mitja !== '' && abs(array_sum(array_map(fn($v) => (float)$v['alb_pts'], $venc)) - $pts) < 0.005)
        $pag = '<PaymentDetails>' . implode('', array_map(fn($v) => '<Installment>' . efac_e('InstallmentDueDate', substr((string)$v['alb_fec'], 0, 10)) . efac_e('InstallmentAmount', efac_i((float)$v['alb_pts'])) . efac_e('PaymentMeans', $mitja) . ($mitja === '04' && $iban !== '' ? '<AccountToBeCredited>' . efac_e('IBAN', $iban) . '</AccountToBeCredited>' : '') . '</Installment>', $venc)) . '</PaymentDetails>';

    $cor = '';
    if ($rect) { $d = substr((string)$rect['data'], 0, 10); $cod = (string)$rect['codi'];   // 02 = per diferències; el període, el mes de la factura corregida
        $cor = '<Corrective>' . efac_e('InvoiceNumber', (string)$rect['num']) . efac_e('ReasonCode', $cod) . efac_e('ReasonDescription', EFAC_MOTIUS[$cod]) . '<TaxPeriod>' . efac_e('StartDate', substr($d, 0, 8) . '01') . efac_e('EndDate', date('Y-m-t', (int)strtotime($d))) . '</TaxPeriod>'
            . efac_e('CorrectionMethod', '02') . efac_e('CorrectionMethodDescription', 'Rectificación por diferencias') . efac_e('AdditionalReasonDescription', efac_net($rect['motiu'], 2500)) . efac_e('InvoiceIssueDate', $d) . '</Corrective>'; }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<fe:Facturae xmlns:fe="http://www.facturae.gob.es/formato/Versiones/Facturaev3_2_2.xml" xmlns:ds="http://www.w3.org/2000/09/xmldsig#"><FileHeader>' . efac_e('SchemaVersion', '3.2.2') . efac_e('Modality', 'I') . efac_e('InvoiceIssuerType', 'EM')
        . '<Batch>' . efac_e('BatchIdentifier', vf_nif((string)$emp['em_dni']) . $num . '-' . substr((string)$cab['alb_fec'], 0, 4)) . efac_e('InvoicesCount', '1') . $T('TotalInvoicesAmount', $pts) . $T('TotalOutstandingAmount', $pts) . $T('TotalExecutableAmount', $pts) . efac_e('InvoiceCurrencyCode', 'EUR') . '</Batch></FileHeader>'
        . "<Parties><SellerParty>$emi</SellerParty><BuyerParty>$rec</BuyerParty></Parties><Invoices><Invoice>"
        . '<InvoiceHeader>' . efac_e('InvoiceNumber', $num) . efac_e('InvoiceDocumentType', 'FC') . efac_e('InvoiceClass', $rect ? 'OR' : 'OO') . $cor . '</InvoiceHeader>'
        . '<InvoiceIssueData>' . efac_e('IssueDate', substr((string)$cab['alb_fec'], 0, 10)) . efac_e('InvoiceCurrencyCode', 'EUR') . efac_e('TaxCurrencyCode', 'EUR') . efac_e('LanguageName', $idioma === 'ca' ? 'ca' : 'es') . '</InvoiceIssueData>'
        . '<TaxesOutputs>' . implode('', array_map(fn($b) => $tax($b, $b['base'], $b['quota'], $b['req']), $B)) . '</TaxesOutputs>'
        . '<InvoiceTotals>' . efac_e('TotalGrossAmount', efac_i($base)) . efac_e('TotalGrossAmountBeforeTaxes', efac_i($base)) . efac_e('TotalTaxOutputs', efac_i($imps)) . efac_e('TotalTaxesWithheld', '0.00') . efac_e('InvoiceTotal', efac_i($pts)) . efac_e('TotalOutstandingAmount', efac_i($pts)) . efac_e('TotalExecutableAmount', efac_i($pts)) . '</InvoiceTotals>'
        . "<Items>$items</Items>$pag</Invoice></Invoices></fe:Facturae>\n";
    return ['xml' => $xml, 'avisos' => $avisos];
}
