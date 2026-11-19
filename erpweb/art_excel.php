<?php
// Excel per modificar articles: totes les columnes de la taula articles, una fila per article.
// Les columnes que es poden modificar (CAMPS_ART, les mateixes que desa la fitxa) van en negre; la resta, en vermell (no es tornaran a entrar).
// La fila 1 porta el nom del camp: no s'ha de canviar, perquè serveix per tornar a entrar el fitxer. Filtres: els del Llistat Articles.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/articles_camps.php';
require_login();
$g = $_GET;
$w = []; $p = [];
if ((int)($g['art_i'] ?? 0)) { $w[] = 'art_cod >= ?'; $p[] = (int)$g['art_i']; }
if ((int)($g['art_f'] ?? 0)) { $w[] = 'art_cod <= ?'; $p[] = (int)$g['art_f']; }
foreach (['gart' => 'art_gru', 'gprod' => 'art_prod', 'gcai' => 'art_tpv', 'tip' => 'art_mod', 'cfab' => 'art_cfab'] as $k => $c) if (($g[$k] ?? '') !== '') { $w[] = "$c = ?"; $p[] = (int)$g[$k]; }
if (($g['fab'] ?? 'tots') === 'si') $w[] = 'art_fab = 1'; elseif (($g['fab'] ?? 'tots') === 'no') $w[] = 'COALESCE(art_fab, 0) = 0';
$alta = !empty($g['alta']); $baixa = !empty($g['baixa']);
if ($alta && !$baixa) $w[] = 'art_baj IS NULL'; elseif ($baixa && !$alta) $w[] = 'art_baj IS NOT NULL';
$ord = ['alfa' => 'art_des, art_cod', 'gart' => 'art_gru, art_cod', 'gprod' => 'art_prod, art_cod'][$g['ord'] ?? ''] ?? 'art_cod';
try {
    $cols = []; foreach (q('SHOW COLUMNS FROM articles') as $c) $cols[$c['Field']] = strtolower((string)$c['Type']);
    // art_cod primer (identifica l'article), art_des segon; la resta en l'ordre de la taula
    $cols = ['art_cod' => $cols['art_cod']] + (isset($cols['art_des']) ? ['art_des' => $cols['art_des']] : []) + $cols;
    $rs = q('SELECT * FROM articles' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY $ord", $p);
} catch (Throwable $e) { error_log('erpweb art_excel: ' . $e->getMessage()); http_response_code(500); echo h(motivo_bd($e)); exit; }
if (!class_exists('ZipArchive')) { http_response_code(500); echo h(t('El servidor no pot crear fitxers Excel (falta ZipArchive).')); exit; }

$x = fn(string $t) => htmlspecialchars($t, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$ref = function (int $c, int $r): string { $l = ''; for ($c++; $c > 0; $c = intdiv($c - 1, 26)) $l = chr(65 + ($c - 1) % 26) . $l; return $l . $r; };
$numeric = fn(string $tipus) => (bool)preg_match('/^(tinyint|smallint|mediumint|int|bigint|decimal|float|double)/', $tipus);
// estils: 0 normal · 1 capçalera modificable (negreta) · 2 capçalera no modificable (negreta vermella, fons rosat) · 3 cel·la no modificable (vermella, fons rosat)
$fil = []; $r = 1; $cs = ''; $i = 0; $amples = [];
foreach ($cols as $c => $tipus) { $mod = isset(CAMPS_ART[$c]); $cs .= '<c r="' . $ref($i, 1) . '" t="inlineStr" s="' . ($mod ? 1 : 2) . '"><is><t>' . $x($c) . '</t></is></c>'; $amples[$i] = max(8, strlen($c) + 2); $i++; }
$fil[] = '<row r="1">' . $cs . '</row>';
foreach ($rs as $a) {
    $r++; $cs = ''; $i = 0;
    foreach ($cols as $c => $tipus) {
        $v = $a[$c]; $s = isset(CAMPS_ART[$c]) ? '' : ' s="3"';
        if ($v === null || $v === '') { if ($s) $cs .= '<c r="' . $ref($i, $r) . '"' . $s . '/>'; }
        elseif ($numeric($tipus) && is_numeric($v)) $cs .= '<c r="' . $ref($i, $r) . '"' . $s . '><v>' . ($v + 0) . '</v></c>';
        else {
            if (str_starts_with($tipus, 'date') && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string)$v, $m)) $v = "$m[3]/$m[2]/$m[1]";
            $cs .= '<c r="' . $ref($i, $r) . '" t="inlineStr"' . $s . '><is><t xml:space="preserve">' . $x((string)$v) . '</t></is></c>';
            $amples[$i] = min(45, max($amples[$i], mb_strlen((string)$v) + 2));
        }
        $i++;
    }
    $fil[] = '<row r="' . $r . '">' . $cs . '</row>';
}
$colsXml = ''; foreach ($amples as $i => $wd) $colsXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $wd . '" customWidth="1"/>';
$ult = $ref(count($cols) - 1, max(1, $r));
$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane xSplit="2" ySplit="1" topLeftCell="C2" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>'
       . '<cols>' . $colsXml . '</cols><sheetData>' . implode('', $fil) . '</sheetData><autoFilter ref="A1:' . $ult . '"/></worksheet>';
$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><color rgb="FFC00000"/><name val="Arial"/></font><font><sz val="10"/><color rgb="FFC00000"/><name val="Arial"/></font></fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFE0E0"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8E8E8"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
        . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
$tmp = tempnam(sys_get_temp_dir(), 'xlsx'); @unlink($tmp); $z = new ZipArchive();
if ($z->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { http_response_code(500); echo h(t('No s\'ha pogut crear el fitxer Excel.')); exit; }
$z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
$z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
$z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Articles" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Articles!$A$1:$' . preg_replace('/\d+$/', '', $ult) . '$' . max(1, $r) . '</definedName></definedNames></workbook>');
$z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
$z->addFromString('xl/worksheets/sheet1.xml', $sheet);
$z->addFromString('xl/styles.xml', $styles);
$z->close();
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="Articles per modificar ' . date('Y-m-d') . '.xlsx"'); header('Content-Length: ' . filesize($tmp));
readfile($tmp); @unlink($tmp);
