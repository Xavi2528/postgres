<?php
// 2.562 (07/12/2026, l'usuari: «factura electrònica entrada i sortida»): ENTRADA. Llegeix la factura electrònica (XML) d'un proveïdor, sense IA i sense cost.
// Formats: Facturae 3.x (també signada, .xsig), UBL 2.1 (Invoice i CreditNote) i CII (Factur-X, ZUGFeRD). Torna les mateixes dades que la lectura amb IA
// (inc/ia.php) i la pantalla (assets/llegirpdf.js) hi busca el proveïdor i els articles. Aquest fitxer no toca la base de dades (proves/efactura.php).
// La signatura del fitxer NO es comprova: només es diu si en porta.
declare(strict_types=1);

const EFAC_MAX = 10485760;   // 10 MB

/** És un XML? (mira només el començament) */
function efac_es_xml(string $s): bool { return (bool)preg_match('/^(\xEF\xBB\xBF)?\s*<(\?xml|[A-Za-z_])/', substr($s, 0, 200)) && !preg_match('/^(\xEF\xBB\xBF)?\s*<(!doctype\s+)?html/i', substr($s, 0, 200)); }

/** Camí sense espais de noms: «a/b/@c» → *[local-name()='a']/*[local-name()='b']/@c */
function efac_cami(string $p): string {
    return implode('/', array_map(fn($x) => $x === '' || $x === '.' || $x[0] === '@' ? $x : "*[local-name()='$x']", explode('/', $p)));
}
/** @return DOMElement[] */
function efac_nodes(DOMNode $n, string $p): array {
    $x = new DOMXPath($n instanceof DOMDocument ? $n : $n->ownerDocument); $r = $x->query(efac_cami($p), $n);
    return $r ? iterator_to_array($r, false) : [];
}
/** Text del primer camí que en tingui (o ''). */
function efac_txt(DOMNode $n, string ...$ps): string {
    foreach ($ps as $p) foreach (efac_nodes($n, $p) as $e) { $v = trim((string)preg_replace('/\s+/u', ' ', $e->textContent)); if ($v !== '') return $v; }
    return '';
}
/** Número, o null si no hi és. Un text que no és un número és un fitxer dolent: val més dir-ho que posar-hi un zero. */
function efac_num(DOMNode $n, string ...$ps): ?float {
    $v = efac_txt($n, ...$ps); if ($v === '') return null;
    if (!is_numeric($v)) throw new RuntimeException('La factura electrònica té un import que no és un número.');
    return (float)$v;
}
function efac_suma(DOMNode $n, string $p): float { $s = 0.0; foreach (efac_nodes($n, $p) as $e) $s += (float)efac_num($e, '.'); return $s; }
function efac_data(string $s): string {
    if (preg_match('/^(\d{4})-?(\d{2})-?(\d{2})/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return "$m[1]-$m[2]-$m[3]";
    return '';
}
function efac_nif(string $s): string { return (string)preg_replace('/^ES(?=[A-Z0-9]{9}$)/', '', strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $s))); }

/** Quantitat, preu i % de descompte que donen l'import de la línia. Si no hi ha un % net (2 decimals) que hi quadri, preu net sense descompte. */
function efac_linia(?float $q, ?float $p, float $imp): array {
    if (!$q) return [1.0, $imp, 0.0];
    $brut = $q * (float)$p;
    if (abs($brut - $imp) < 0.011) return [$q, (float)$p, 0.0];
    if (abs($brut) > 0.0) foreach ([0 => 0.011, 1 => 0.011, 2 => 0.006] as $dec => $tol) { $d = round((1 - $imp / $brut) * 100, $dec);   // primer el % rodó (10 i no 9,99 per un cèntim)
        if ($d > 0 && $d < 100 && abs($brut * (1 - $d / 100) - $imp) < $tol) return [$q, (float)$p, $d]; }
    return [$q, round($imp / $q, 8), 0.0];
}

/** Llegeix l'XML. Llança RuntimeException amb un text per a l'usuari. */
function efac_llegir(string $xml): array {
    if (strlen($xml) > EFAC_MAX) throw new RuntimeException('El fitxer és massa gran (màxim 10 MB).');
    $dolent = 'Aquest fitxer no és una factura electrònica vàlida (XML).';
    if (!efac_es_xml($xml)) throw new RuntimeException($dolent);
    $abans = libxml_use_internal_errors(true);
    try { $d = new DOMDocument(); $ok = $d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT); } finally { libxml_clear_errors(); libxml_use_internal_errors($abans); }
    if (!$ok || !$d->documentElement || $d->doctype) throw new RuntimeException($dolent);   // amb DOCTYPE, mai: cap format de factura en porta
    $a = $d->documentElement;
    $r = match ($a->localName) {
        'Facturae' => efac_facturae($a),
        'Invoice', 'CreditNote' => str_contains((string)$a->namespaceURI, 'oasis') ? efac_ubl($a) : throw new RuntimeException('Aquest XML no és de cap format de factura conegut (Facturae, UBL o CII).'),
        'CrossIndustryInvoice' => efac_cii($a),
        default => throw new RuntimeException('Aquest XML no és de cap format de factura conegut (Facturae, UBL o CII).'),
    };
    $r['signada'] = (new DOMXPath($d))->query("//*[local-name()='Signature' and namespace-uri()='http://www.w3.org/2000/09/xmldsig#']")->length > 0;
    if ($r['moneda'] !== '' && $r['moneda'] !== 'EUR') $r['avisos'][] = 'La factura no és en euros.';
    if ($r['rectificativa']) $r['avisos'][] = 'És una factura rectificativa (abonament): comprova els signes i els imports.';
    if (abs($r['altres_impostos']) >= 0.005) $r['avisos'][] = 'Porta altres impostos que no són IVA: revisa el total.';
    if (!$r['linies']) $r['avisos'][] = 'La factura no porta línies.';
    return $r;
}
function efac_buida(string $format): array {
    return ['format' => $format, 'nif_proveidor' => '', 'nom_proveidor' => '', 'nif_client' => '', 'nom_client' => '', 'numero_factura' => '', 'data_factura' => '', 'moneda' => '', 'rectificativa' => false, 'rectifica' => '',
            'linies' => [], 'bases' => [], 'ajust' => false, 'recarrec' => 0.0, 'altres_impostos' => 0.0, 'irpf' => 0.0, 'total' => null, 'a_pagar' => null, 'venciments' => [], 'signada' => false, 'avisos' => []];
}
/** Suma una base d'IVA (poden venir repetides: una per línia o per motiu). */
function efac_base(array &$r, float $iva, float $base, float $quota, float $re = 0.0): void {
    foreach ($r['bases'] as &$b) if (abs($b['iva'] - $iva) < 0.001) { $b['base'] = round($b['base'] + $base, 2); $b['quota'] = round($b['quota'] + $quota, 2); $b['recarrec'] = round($b['recarrec'] + $re, 2); $r['recarrec'] = round($r['recarrec'] + $re, 2); return; }
    unset($b); $r['bases'][] = ['iva' => $iva, 'base' => round($base, 2), 'quota' => round($quota, 2), 'recarrec' => round($re, 2)]; $r['recarrec'] = round($r['recarrec'] + $re, 2);
}
/** Els abonaments d'UBL i CII porten els imports en positiu: aquí es passen a negatiu. */
function efac_negatiu(array &$r): void {
    if ((float)$r['total'] <= 0) return;
    foreach ($r['linies'] as &$l) { $l['quantitat'] = -$l['quantitat']; $l['import'] = -$l['import']; } unset($l);
    foreach ($r['bases'] as &$b) foreach (['base', 'quota', 'recarrec'] as $c) $b[$c] = -$b[$c]; unset($b);
    foreach ($r['venciments'] as &$v) if ($v['import'] !== null) $v['import'] = -$v['import']; unset($v);
    foreach (['recarrec', 'altres_impostos', 'irpf', 'total', 'a_pagar'] as $c) if ($r[$c] !== null) $r[$c] = -$r[$c];
}

// ---------- Facturae 3.x ----------
function efac_facturae(DOMElement $a): array {
    $r = efac_buida('Facturae ' . efac_txt($a, 'FileHeader/SchemaVersion'));
    $fs = efac_nodes($a, 'Invoices/Invoice');
    if (!$fs) throw new RuntimeException('Aquest fitxer no és una factura electrònica vàlida (XML).');
    if (count($fs) > 1) throw new RuntimeException('Aquest fitxer porta més d\'una factura: demana-les al proveïdor una per una.');
    $f = $fs[0];
    foreach (['proveidor' => 'SellerParty', 'client' => 'BuyerParty'] as $q => $n) {
        $p = efac_nodes($a, "Parties/$n")[0] ?? null; if (!$p) continue;
        $r["nif_$q"] = efac_nif(efac_txt($p, 'TaxIdentification/TaxIdentificationNumber'));
        $r["nom_$q"] = efac_txt($p, 'LegalEntity/CorporateName') ?: trim(efac_txt($p, 'Individual/Name') . ' ' . efac_txt($p, 'Individual/FirstSurname') . ' ' . efac_txt($p, 'Individual/SecondSurname'));
    }
    $r['numero_factura'] = efac_txt($f, 'InvoiceHeader/InvoiceSeriesCode') . efac_txt($f, 'InvoiceHeader/InvoiceNumber');
    $r['data_factura'] = efac_data(efac_txt($f, 'InvoiceIssueData/IssueDate'));
    $r['moneda'] = efac_txt($f, 'InvoiceIssueData/InvoiceCurrencyCode');
    $r['rectificativa'] = in_array(efac_txt($f, 'InvoiceHeader/InvoiceClass'), ['OR', 'CR'], true) || (bool)efac_nodes($f, 'InvoiceHeader/Corrective');
    $C = 'InvoiceHeader/Corrective'; $dc = efac_data(efac_txt($f, "$C/InvoiceIssueDate"));   // 2.564: quina factura corregeix i per què
    $r['rectifica'] = implode(' · ', array_filter([efac_txt($f, "$C/InvoiceSeriesCode") . efac_txt($f, "$C/InvoiceNumber"), $dc === '' ? '' : implode('/', array_reverse(explode('-', $dc))), efac_txt($f, "$C/AdditionalReasonDescription", "$C/ReasonDescription")], fn($x) => $x !== ''));
    $altres = 0.0;
    foreach (efac_nodes($f, 'TaxesOutputs/Tax') as $t) {
        $quota = (float)efac_num($t, 'TaxAmount/TotalAmount');
        if (efac_txt($t, 'TaxTypeCode') !== '01') { $altres += $quota; continue; }   // 01 = IVA
        efac_base($r, (float)efac_num($t, 'TaxRate'), (float)efac_num($t, 'TaxableBase/TotalAmount'), $quota, (float)efac_num($t, 'EquivalenceSurchargeAmount/TotalAmount'));
    }
    $r['altres_impostos'] = round($altres, 2);
    foreach (efac_nodes($f, 'Items/InvoiceLine') as $l) {
        $q = efac_num($l, 'Quantity'); $p = efac_num($l, 'UnitPriceWithoutTax', 'UnitPriceWithoutVAT'); $cost = efac_num($l, 'TotalCost');
        $imp = efac_num($l, 'GrossAmount') ?? (($cost ?? (float)$q * (float)$p) - efac_suma($l, 'DiscountsAndRebates/Discount/DiscountAmount') + efac_suma($l, 'Charges/Charge/ChargeAmount'));
        $iva = null; foreach (efac_nodes($l, 'TaxesOutputs/Tax') as $t) if (efac_txt($t, 'TaxTypeCode') === '01') { $iva = efac_num($t, 'TaxRate'); break; }
        [$q, $p, $dte] = efac_linia($q, $p, $imp);
        $r['linies'][] = ['referencia' => efac_txt($l, 'ArticleCode'), 'descripcio' => efac_txt($l, 'ItemDescription'), 'quantitat' => $q, 'per_caixa' => efac_txt($l, 'UnitOfMeasure') === '06', 'preu' => $p, 'dte' => $dte,
                          'import' => round($imp, 2), 'iva' => $iva ?? (count($r['bases']) === 1 ? $r['bases'][0]['iva'] : 0.0)];
    }
    $T = efac_nodes($f, 'InvoiceTotals')[0] ?? null;
    if ($T) {
        $r['irpf'] = round((float)efac_num($T, 'TotalTaxesWithheld'), 2);
        $tot = efac_num($T, 'InvoiceTotal'); $r['total'] = $tot === null ? null : round($tot + $r['irpf'], 2);   // InvoiceTotal ja té l'IRPF restat
        $r['a_pagar'] = efac_num($T, 'TotalExecutableAmount', 'TotalOutstandingAmount', 'InvoiceTotal');
        $r['ajust'] = (bool)(efac_nodes($T, 'GeneralDiscounts/Discount') || efac_nodes($T, 'GeneralSurcharges/Charge'));
    }
    foreach (efac_nodes($f, 'PaymentDetails/Installment') as $v)
        $r['venciments'][] = ['data' => efac_data(efac_txt($v, 'InstallmentDueDate')), 'import' => efac_num($v, 'InstallmentAmount'), 'iban' => efac_txt($v, 'AccountToBeCredited/IBAN')];
    return $r;
}

// ---------- UBL 2.1 (Invoice, CreditNote) ----------
function efac_ubl(DOMElement $a): array {
    $abo = $a->localName === 'CreditNote'; $r = efac_buida('UBL ' . $a->localName);
    foreach (['proveidor' => 'AccountingSupplierParty', 'client' => 'AccountingCustomerParty'] as $q => $n) {
        $p = efac_nodes($a, "$n/Party")[0] ?? null; if (!$p) continue;
        $r["nif_$q"] = efac_nif(efac_txt($p, 'PartyTaxScheme/CompanyID', 'PartyLegalEntity/CompanyID', 'PartyIdentification/ID'));
        $r["nom_$q"] = efac_txt($p, 'PartyLegalEntity/RegistrationName', 'PartyName/Name');
    }
    $r['numero_factura'] = efac_txt($a, 'ID'); $r['data_factura'] = efac_data(efac_txt($a, 'IssueDate')); $r['moneda'] = efac_txt($a, 'DocumentCurrencyCode');
    $r['rectificativa'] = $abo || in_array(efac_txt($a, 'InvoiceTypeCode'), ['381', '384'], true);
    $RE = [5.2, 1.4, 0.5, 0.62, 1.75];   // tipus de recàrrec d'equivalència: en UBL venen com un impost més
    foreach (efac_nodes($a, 'TaxTotal/TaxSubtotal') as $t) {
        $p = (float)efac_num($t, 'TaxCategory/Percent', 'Percent'); $q = (float)efac_num($t, 'TaxAmount'); $mon = efac_txt($t, 'TaxAmount/@currencyID');
        if ($mon !== '' && $r['moneda'] !== '' && $mon !== $r['moneda']) continue;   // el mateix total en una altra moneda
        if (in_array($p, $RE, true)) { $r['recarrec'] = round($r['recarrec'] + $q, 2); continue; }
        if (!in_array(efac_txt($t, 'TaxCategory/TaxScheme/ID'), ['VAT', 'IVA', ''], true)) { $r['altres_impostos'] = round($r['altres_impostos'] + $q, 2); continue; }
        efac_base($r, $p, (float)efac_num($t, 'TaxableAmount'), $q);
    }
    foreach (efac_nodes($a, $abo ? 'CreditNoteLine' : 'InvoiceLine') as $l) {
        $q = efac_num($l, $abo ? 'CreditedQuantity' : 'InvoicedQuantity'); $bq = efac_num($l, 'Price/BaseQuantity') ?: 1.0; $p = (float)efac_num($l, 'Price/PriceAmount') / $bq;
        $imp = (float)efac_num($l, 'LineExtensionAmount'); $iva = null;
        foreach (efac_nodes($l, 'Item/ClassifiedTaxCategory') as $c) { $x = (float)efac_num($c, 'Percent'); if (!in_array($x, $RE, true)) { $iva = $x; break; } }
        [$q, $p, $dte] = efac_linia($q, $p, $imp);
        $u = efac_txt($l, $abo ? 'CreditedQuantity/@unitCode' : 'InvoicedQuantity/@unitCode');
        $r['linies'][] = ['referencia' => efac_txt($l, 'Item/SellersItemIdentification/ID', 'Item/StandardItemIdentification/ID'), 'descripcio' => efac_txt($l, 'Item/Name', 'Item/Description'), 'quantitat' => $q,
                          'per_caixa' => in_array($u, ['BX', 'XBX', 'CS', 'XCS', 'CT', 'XCT'], true), 'preu' => $p, 'dte' => $dte, 'import' => round($imp, 2), 'iva' => $iva ?? (count($r['bases']) === 1 ? $r['bases'][0]['iva'] : 0.0)];
    }
    $r['irpf'] = round(efac_suma($a, 'WithholdingTaxTotal/TaxAmount'), 2);
    $r['total'] = efac_num($a, 'LegalMonetaryTotal/TaxInclusiveAmount', 'LegalMonetaryTotal/PayableAmount'); $r['a_pagar'] = efac_num($a, 'LegalMonetaryTotal/PayableAmount');
    $r['ajust'] = (bool)efac_nodes($a, 'AllowanceCharge');
    $iban = efac_txt($a, 'PaymentMeans/PayeeFinancialAccount/ID'); $dv = efac_data(efac_txt($a, 'DueDate', 'PaymentMeans/PaymentDueDate'));
    if ($dv !== '' || $iban !== '') $r['venciments'][] = ['data' => $dv, 'import' => $r['a_pagar'], 'iban' => $iban];
    if ($abo) efac_negatiu($r);
    return $r;
}

// ---------- CII (Factur-X, ZUGFeRD) ----------
function efac_cii(DOMElement $a): array {
    $r = efac_buida('CII'); $S = 'SupplyChainTradeTransaction'; $H = "$S/ApplicableHeaderTradeSettlement"; $tip = efac_txt($a, 'ExchangedDocument/TypeCode');
    foreach (['proveidor' => 'SellerTradeParty', 'client' => 'BuyerTradeParty'] as $q => $n) {
        $p = efac_nodes($a, "$S/ApplicableHeaderTradeAgreement/$n")[0] ?? null; if (!$p) continue;
        $r["nif_$q"] = efac_nif(efac_txt($p, 'SpecifiedTaxRegistration/ID', 'SpecifiedLegalOrganization/ID')); $r["nom_$q"] = efac_txt($p, 'Name');
    }
    $r['numero_factura'] = efac_txt($a, 'ExchangedDocument/ID'); $r['data_factura'] = efac_data(efac_txt($a, 'ExchangedDocument/IssueDateTime/DateTimeString'));
    $r['moneda'] = efac_txt($a, "$H/InvoiceCurrencyCode"); $r['rectificativa'] = in_array($tip, ['381', '384'], true);
    foreach (efac_nodes($a, "$H/ApplicableTradeTax") as $t) efac_base($r, (float)efac_num($t, 'RateApplicablePercent'), (float)efac_num($t, 'BasisAmount'), (float)efac_num($t, 'CalculatedAmount'));
    foreach (efac_nodes($a, "$S/IncludedSupplyChainTradeLineItem") as $l) {
        $q = efac_num($l, 'SpecifiedLineTradeDelivery/BilledQuantity'); $P = 'SpecifiedLineTradeAgreement/NetPriceProductTradePrice';
        $p = (float)efac_num($l, "$P/ChargeAmount") / (efac_num($l, "$P/BasisQuantity") ?: 1.0);
        $imp = (float)efac_num($l, 'SpecifiedLineTradeSettlement/SpecifiedTradeSettlementLineMonetarySummation/LineTotalAmount');
        [$q, $p, $dte] = efac_linia($q, $p, $imp);
        $r['linies'][] = ['referencia' => efac_txt($l, 'SpecifiedTradeProduct/SellerAssignedID', 'SpecifiedTradeProduct/GlobalID'), 'descripcio' => efac_txt($l, 'SpecifiedTradeProduct/Name', 'SpecifiedTradeProduct/Description'), 'quantitat' => $q,
                          'per_caixa' => in_array(efac_txt($l, 'SpecifiedLineTradeDelivery/BilledQuantity/@unitCode'), ['BX', 'XBX', 'CS', 'XCS', 'CT', 'XCT'], true), 'preu' => $p, 'dte' => $dte, 'import' => round($imp, 2),
                          'iva' => (float)efac_num($l, 'SpecifiedLineTradeSettlement/ApplicableTradeTax/RateApplicablePercent')];
    }
    $M = "$H/SpecifiedTradeSettlementHeaderMonetarySummation";
    $r['total'] = efac_num($a, "$M/GrandTotalAmount"); $r['a_pagar'] = efac_num($a, "$M/DuePayableAmount", "$M/GrandTotalAmount"); $r['ajust'] = (bool)efac_nodes($a, "$H/SpecifiedTradeAllowanceCharge");
    $iban = efac_txt($a, "$H/SpecifiedTradeSettlementPaymentMeans/PayeePartyCreditorFinancialAccount/IBANID"); $dv = efac_data(efac_txt($a, "$H/SpecifiedTradePaymentTerms/DueDateDateTime/DateTimeString"));
    if ($dv !== '' || $iban !== '') $r['venciments'][] = ['data' => $dv, 'import' => $r['a_pagar'], 'iban' => $iban];
    if ($tip === '381') efac_negatiu($r);
    return $r;
}

/** La factura electrònica en una pàgina que es pot llegir (visor de documents, pdf.php). Tot el text surt escapat. $t = traductor. */
function efac_html(array $d, callable $t): string {
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); $n = fn($v, $dec = 2) => $v === null ? '' : number_format((float)$v, $dec, ',', '.');
    $q = fn($v) => ($x = rtrim(rtrim(number_format((float)$v, 6, ',', '.'), '0'), ',')) === '' ? '0' : $x;
    $dt = fn($s) => $s === '' ? '' : implode('/', array_reverse(explode('-', $s)));
    $o = '<div class="efac"><div class="efc"><div><small>' . $h($t('Proveïdor')) . '</small><b>' . $h($d['nom_proveidor']) . '</b><br>NIF ' . $h($d['nif_proveidor']) . '</div><div><small>' . $h($t('Client')) . '</small><b>' . $h($d['nom_client']) . '</b><br>NIF ' . $h($d['nif_client'])
       . '</div><div><small>' . $h($t('Factura')) . '</small><b>' . $h($d['numero_factura']) . '</b><br>' . $h($dt($d['data_factura'])) . '</div></div>';
    if ($d['rectificativa']) $o .= '<p><b>' . $h($t('Factura rectificativa')) . '</b>' . ($d['rectifica'] !== '' ? ' · ' . $h($t('corregeix la factura') . ' ' . $d['rectifica']) : '') . '</p>';
    foreach ($d['avisos'] as $x) $o .= '<p class="efav">⚠ ' . $h($t($x)) . '</p>';
    $o .= '<div class="eft"><table><thead><tr><th>' . $h($t('Codi')) . '</th><th>' . $h($t('Descripció')) . '</th>';
    foreach (['Quantitat', 'Preu', 'Dte', 'Import', 'Iva'] as $c) $o .= '<th class="n">' . $h($t($c)) . '</th>';
    $o .= '</tr></thead><tbody>';
    foreach ($d['linies'] as $l) $o .= '<tr><td>' . $h($l['referencia']) . '</td><td>' . $h($l['descripcio']) . '</td><td class="n">' . $q($l['quantitat']) . '</td><td class="n">' . $q($l['preu']) . '</td><td class="n">' . ($l['dte'] ? $q($l['dte']) . ' %' : '')
                                      . '</td><td class="n">' . $n($l['import']) . '</td><td class="n">' . $q($l['iva']) . ' %</td></tr>';
    $o .= '</tbody></table></div><table class="eftot"><tbody>';
    foreach ($d['bases'] as $b) $o .= '<tr><td>' . $h($t('Base Imp.')) . ' ' . $n($b['base']) . ' · ' . $h($t('I.V.A.')) . ' ' . $q($b['iva']) . ' %</td><td class="n">' . $n($b['quota']) . '</td></tr>';
    if ($d['recarrec']) $o .= '<tr><td>' . $h($t('R. Equiv.')) . '</td><td class="n">' . $n($d['recarrec']) . '</td></tr>';
    if ($d['altres_impostos']) $o .= '<tr><td>' . $h($t('Altres impostos')) . '</td><td class="n">' . $n($d['altres_impostos']) . '</td></tr>';
    $o .= '<tr class="g"><td>' . $h($t('Total')) . '</td><td class="n">' . $n($d['total']) . ' ' . $h($d['moneda'] === 'EUR' || $d['moneda'] === '' ? '€' : $d['moneda']) . '</td></tr>';
    if ($d['irpf']) $o .= '<tr><td>' . $h($t('IRPF')) . '</td><td class="n">-' . $n($d['irpf']) . '</td></tr>';
    if ($d['a_pagar'] !== null && $d['a_pagar'] != $d['total']) $o .= '<tr class="g"><td>' . $h($t('Total a pagar')) . '</td><td class="n">' . $n($d['a_pagar']) . '</td></tr>';
    $o .= '</tbody></table>';
    foreach ($d['venciments'] as $v) $o .= '<p>' . $h($t('Venciment')) . ' ' . $h($dt($v['data'])) . ' · ' . $n($v['import']) . ($v['iban'] !== '' ? ' · IBAN ' . $h($v['iban']) : '') . '</p>';
    return $o . '<p class="mut">' . $h($d['format']) . ' · ' . $h($t($d['signada'] ? 'Porta signatura electrònica (no comprovada)' : 'Sense signatura electrònica')) . '</p></div>';
}
