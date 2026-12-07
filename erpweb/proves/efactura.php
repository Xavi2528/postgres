<?php
// Proves del lector de factures electròniques rebudes (erpweb/inc/efactura.php). Només des de la línia d'ordres: php erpweb/proves/efactura.php
// Factures inventades; no toca cap base de dades. «php proves/efactura.php facturae» (o ubl, abonament, cii) escriu l'XML d'exemple.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/efactura.php';

$mal = 0;
function prova(string $que, bool $ok): void { global $mal; if (!$ok) $mal++; echo($ok ? 'OK    ' : 'MALAMENT  ') . $que . "\n"; }
function falla(string $que, string $xml): void { try { efac_llegir($xml); prova($que, false); } catch (RuntimeException $e) { prova($que . ' → ' . $e->getMessage(), true); } }

$imp = fn(string $e, string $v) => "<$e><TotalAmount>$v</TotalAmount></$e>";
$tax = fn(string $p, string $b, string $q, string $re = '') => "<Tax><TaxTypeCode>01</TaxTypeCode><TaxRate>$p</TaxRate>{$imp('TaxableBase', $b)}{$imp('TaxAmount', $q)}$re</Tax>";
// Farina: 100 × 0,543217 = 54,32 (preu de 6 decimals) · Mantega: 4 caixes × 50 − 10 % = 180 · dte general de 4,32 a l'IVA del 4 %
$M['facturae'] = '<?xml version="1.0" encoding="UTF-8"?><fe:Facturae xmlns:fe="http://www.facturae.gob.es/formato/Versiones/Facturaev3_2_2.xml" xmlns:ds="http://www.w3.org/2000/09/xmldsig#"><FileHeader><SchemaVersion>3.2.2</SchemaVersion><Modality>I</Modality></FileHeader>
<Parties><SellerParty><TaxIdentification><PersonTypeCode>J</PersonTypeCode><ResidenceTypeCode>R</ResidenceTypeCode><TaxIdentificationNumber>ESA58818501</TaxIdentificationNumber></TaxIdentification><LegalEntity><CorporateName>Farines &amp; Prova, S.A.</CorporateName></LegalEntity></SellerParty>
<BuyerParty><TaxIdentification><PersonTypeCode>F</PersonTypeCode><ResidenceTypeCode>R</ResidenceTypeCode><TaxIdentificationNumber>89890001K</TaxIdentificationNumber></TaxIdentification><Individual><Name>Forn</Name><FirstSurname>De</FirstSurname><SecondSurname>Prova</SecondSurname></Individual></BuyerParty></Parties>
<Invoices><Invoice><InvoiceHeader><InvoiceNumber>123</InvoiceNumber><InvoiceSeriesCode>FV26-</InvoiceSeriesCode><InvoiceDocumentType>FC</InvoiceDocumentType><InvoiceClass>OO</InvoiceClass></InvoiceHeader>
<InvoiceIssueData><IssueDate>2026-12-01</IssueDate><InvoiceCurrencyCode>EUR</InvoiceCurrencyCode></InvoiceIssueData>
<TaxesOutputs>' . $tax('4.00', '50.00', '2.00') . $tax('10.00', '180.00', '18.00') . '</TaxesOutputs>
<InvoiceTotals><TotalGrossAmount>234.32</TotalGrossAmount><GeneralDiscounts><Discount><DiscountReason>Ràpel</DiscountReason><DiscountAmount>4.32</DiscountAmount></Discount></GeneralDiscounts><TotalGrossAmountBeforeTaxes>230.00</TotalGrossAmountBeforeTaxes><TotalTaxOutputs>20.00</TotalTaxOutputs><TotalTaxesWithheld>0.00</TotalTaxesWithheld><InvoiceTotal>250.00</InvoiceTotal><TotalOutstandingAmount>250.00</TotalOutstandingAmount><TotalExecutableAmount>250.00</TotalExecutableAmount></InvoiceTotals>
<Items><InvoiceLine><ItemDescription>Farina panificable</ItemDescription><Quantity>100.0</Quantity><UnitOfMeasure>03</UnitOfMeasure><UnitPriceWithoutTax>0.543217</UnitPriceWithoutTax><TotalCost>54.32</TotalCost><GrossAmount>54.32</GrossAmount><TaxesOutputs>' . $tax('4.00', '54.32', '2.17') . '</TaxesOutputs><ArticleCode>70002</ArticleCode></InvoiceLine>
<InvoiceLine><ItemDescription>Mantega &lt;script&gt;alert(1)&lt;/script&gt;</ItemDescription><Quantity>4</Quantity><UnitOfMeasure>06</UnitOfMeasure><UnitPriceWithoutTax>50.00</UnitPriceWithoutTax><TotalCost>200.00</TotalCost><DiscountsAndRebates><Discount><DiscountReason>Dte</DiscountReason><DiscountRate>10.00</DiscountRate><DiscountAmount>20.00</DiscountAmount></Discount></DiscountsAndRebates><GrossAmount>180.00</GrossAmount><TaxesOutputs>' . $tax('10.00', '180.00', '18.00') . '</TaxesOutputs><ArticleCode>M10</ArticleCode></InvoiceLine></Items>
<PaymentDetails><Installment><InstallmentDueDate>2026-12-31</InstallmentDueDate><InstallmentAmount>250.00</InstallmentAmount><PaymentMeans>04</PaymentMeans><AccountToBeCredited><IBAN>ES0000000000000000000000</IBAN></AccountToBeCredited></Installment></PaymentDetails></Invoice></Invoices><ds:Signature Id="S"><ds:SignedInfo/></ds:Signature></fe:Facturae>';

$ubl = function (string $arrel, string $lin, string $qt): string { return '<?xml version="1.0" encoding="UTF-8"?><' . $arrel . ' xmlns="urn:oasis:names:specification:ubl:schema:xsd:' . $arrel . '-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
<cbc:ID>U-77</cbc:ID><cbc:IssueDate>2026-12-02</cbc:IssueDate><cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>
<cac:AccountingSupplierParty><cac:Party><cac:PartyTaxScheme><cbc:CompanyID>ESA58818501</cbc:CompanyID><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:PartyTaxScheme><cac:PartyLegalEntity><cbc:RegistrationName>Begudes Prova</cbc:RegistrationName></cac:PartyLegalEntity></cac:Party></cac:AccountingSupplierParty>
<cac:TaxTotal><cbc:TaxAmount currencyID="EUR">21.00</cbc:TaxAmount><cac:TaxSubtotal><cbc:TaxableAmount currencyID="EUR">100.00</cbc:TaxableAmount><cbc:TaxAmount currencyID="EUR">21.00</cbc:TaxAmount><cac:TaxCategory><cbc:ID>S</cbc:ID><cbc:Percent>21</cbc:Percent><cac:TaxScheme><cbc:ID>VAT</cbc:ID></cac:TaxScheme></cac:TaxCategory></cac:TaxSubtotal></cac:TaxTotal>
<cac:LegalMonetaryTotal><cbc:TaxInclusiveAmount currencyID="EUR">121.00</cbc:TaxInclusiveAmount><cbc:PayableAmount currencyID="EUR">121.00</cbc:PayableAmount></cac:LegalMonetaryTotal>
<cac:' . $lin . '><cbc:ID>1</cbc:ID><cbc:' . $qt . ' unitCode="C62">50</cbc:' . $qt . '><cbc:LineExtensionAmount currencyID="EUR">100.00</cbc:LineExtensionAmount><cac:Item><cbc:Name>Aigua</cbc:Name><cac:SellersItemIdentification><cbc:ID>AG1</cbc:ID></cac:SellersItemIdentification><cac:ClassifiedTaxCategory><cbc:ID>S</cbc:ID><cbc:Percent>21</cbc:Percent></cac:ClassifiedTaxCategory></cac:Item><cac:Price><cbc:PriceAmount currencyID="EUR">20.00</cbc:PriceAmount><cbc:BaseQuantity>10</cbc:BaseQuantity></cac:Price></cac:' . $lin . '></' . $arrel . '>'; };
$M['ubl'] = $ubl('Invoice', 'InvoiceLine', 'InvoicedQuantity'); $M['abonament'] = $ubl('CreditNote', 'CreditNoteLine', 'CreditedQuantity');

$M['cii'] = '<?xml version="1.0" encoding="UTF-8"?><rsm:CrossIndustryInvoice xmlns:rsm="urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100" xmlns:ram="urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100" xmlns:udt="urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100">
<rsm:ExchangedDocument><ram:ID>C-9</ram:ID><ram:TypeCode>380</ram:TypeCode><ram:IssueDateTime><udt:DateTimeString format="102">20261203</udt:DateTimeString></ram:IssueDateTime></rsm:ExchangedDocument><rsm:SupplyChainTradeTransaction>
<ram:IncludedSupplyChainTradeLineItem><ram:SpecifiedTradeProduct><ram:SellerAssignedID>S5</ram:SellerAssignedID><ram:Name>Sal</ram:Name></ram:SpecifiedTradeProduct><ram:SpecifiedLineTradeAgreement><ram:NetPriceProductTradePrice><ram:ChargeAmount>2.50</ram:ChargeAmount></ram:NetPriceProductTradePrice></ram:SpecifiedLineTradeAgreement><ram:SpecifiedLineTradeDelivery><ram:BilledQuantity unitCode="KGM">8</ram:BilledQuantity></ram:SpecifiedLineTradeDelivery><ram:SpecifiedLineTradeSettlement><ram:ApplicableTradeTax><ram:RateApplicablePercent>10</ram:RateApplicablePercent></ram:ApplicableTradeTax><ram:SpecifiedTradeSettlementLineMonetarySummation><ram:LineTotalAmount>20.00</ram:LineTotalAmount></ram:SpecifiedTradeSettlementLineMonetarySummation></ram:SpecifiedLineTradeSettlement></ram:IncludedSupplyChainTradeLineItem>
<ram:ApplicableHeaderTradeAgreement><ram:SellerTradeParty><ram:Name>Sal Prova</ram:Name><ram:SpecifiedTaxRegistration><ram:ID schemeID="VA">ESA58818501</ram:ID></ram:SpecifiedTaxRegistration></ram:SellerTradeParty></ram:ApplicableHeaderTradeAgreement>
<ram:ApplicableHeaderTradeSettlement><ram:InvoiceCurrencyCode>EUR</ram:InvoiceCurrencyCode><ram:ApplicableTradeTax><ram:CalculatedAmount>2.00</ram:CalculatedAmount><ram:BasisAmount>20.00</ram:BasisAmount><ram:RateApplicablePercent>10</ram:RateApplicablePercent></ram:ApplicableTradeTax><ram:SpecifiedTradeSettlementHeaderMonetarySummation><ram:GrandTotalAmount>22.00</ram:GrandTotalAmount><ram:DuePayableAmount>22.00</ram:DuePayableAmount></ram:SpecifiedTradeSettlementHeaderMonetarySummation></ram:ApplicableHeaderTradeSettlement></rsm:SupplyChainTradeTransaction></rsm:CrossIndustryInvoice>';

if (isset($M[$argv[1] ?? ''])) { echo $M[$argv[1]]; exit; }

$d = efac_llegir($M['facturae']); [$a, $b] = $d['linies'];
prova('Facturae: proveïdor, client, número i data', $d['nif_proveidor'] === 'A58818501' && $d['nom_proveidor'] === 'Farines & Prova, S.A.' && $d['nif_client'] === '89890001K' && $d['nom_client'] === 'Forn De Prova' && $d['numero_factura'] === 'FV26-123' && $d['data_factura'] === '2026-12-01');
prova('Facturae: preu de 6 decimals', $a['quantitat'] === 100.0 && $a['preu'] === 0.543217 && $a['dte'] === 0.0 && $a['import'] === 54.32 && $a['iva'] === 4.0 && $a['referencia'] === '70002' && !$a['per_caixa']);
prova('Facturae: descompte de línia i caixes', $b['preu'] === 50.0 && $b['dte'] === 10.0 && $b['import'] === 180.0 && $b['per_caixa']);
prova('Facturae: bases, ajust general, total, venciment i signatura', $d['bases'][0]['base'] === 50.0 && $d['bases'][1]['quota'] === 18.0 && $d['ajust'] && $d['total'] === 250.0 && $d['venciments'][0]['data'] === '2026-12-31' && $d['signada'] && !$d['avisos']);
$x = str_replace(['<TotalTaxesWithheld>0.00<', '<InvoiceTotal>250.00<'], ['<TotalTaxesWithheld>34.50<', '<InvoiceTotal>215.50<'], $M['facturae']); $e = efac_llegir($x);
prova('Facturae amb IRPF: el total és abans de la retenció', $e['irpf'] === 34.5 && $e['total'] === 250.0);
$e = efac_llegir(str_replace($imp('TaxAmount', '2.00'), $imp('TaxAmount', '2.00') . '<EquivalenceSurcharge>0.50</EquivalenceSurcharge>' . $imp('EquivalenceSurchargeAmount', '0.25'), $M['facturae']));
prova('Facturae amb recàrrec d\'equivalència', $e['recarrec'] === 0.25);
$h = efac_html($d, fn($s) => $s); prova('La pàgina no deixa passar codi', !str_contains($h, '<script') && str_contains($h, '&lt;script&gt;') && str_contains($h, '250,00'));

$u = efac_llegir($M['ubl']); $l = $u['linies'][0];
prova('UBL: preu per cada 10', $l['quantitat'] === 50.0 && $l['preu'] === 2.0 && $l['import'] === 100.0 && $l['iva'] === 21.0 && $u['total'] === 121.0 && $u['nif_proveidor'] === 'A58818501' && !$u['rectificativa']);
$c = efac_llegir($M['abonament']); $l = $c['linies'][0];
prova('UBL abonament: en negatiu', $l['quantitat'] === -50.0 && $l['preu'] === 2.0 && $l['import'] === -100.0 && $c['bases'][0]['base'] === -100.0 && $c['total'] === -121.0 && count($c['avisos']) === 1);
$i = efac_llegir($M['cii']); $l = $i['linies'][0];
prova('CII', $i['numero_factura'] === 'C-9' && $i['data_factura'] === '2026-12-03' && $l['quantitat'] === 8.0 && $l['preu'] === 2.5 && $l['iva'] === 10.0 && $i['total'] === 22.0 && $i['nif_proveidor'] === 'A58818501');
prova('Línia amb càrrec: preu net', efac_linia(3.0, 10.0, 31.5) === [3.0, 10.5, 0.0]);

falla('Un PDF', '%PDF-1.7'); falla('Una pàgina web', '<!DOCTYPE html><html></html>'); falla('XML tallat', substr($M['facturae'], 0, 900)); falla('XML d\'una altra cosa', '<?xml version="1.0"?><hola/>');
falla('Entitats externes', '<?xml version="1.0"?><!DOCTYPE f [<!ENTITY x SYSTEM "file:///etc/passwd">]><Facturae><a>&x;</a></Facturae>');
falla('Dues factures', preg_replace('#(<Invoice>.*</Invoice>)#s', '$1$1', $M['facturae'])); falla('Import que no és un número', str_replace('<GrossAmount>54.32<', '<GrossAmount>54,32<', $M['facturae']));
echo $mal ? "\n$mal MALAMENT\n" : "\nTot bé\n"; exit($mal ? 1 : 0);
