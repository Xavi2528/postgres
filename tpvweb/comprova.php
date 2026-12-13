<?php
// Caixa 4.88 (13/12/2026, l'usuari: «en TPV Funciones puedes poner un icono comprobar datos de C:\tpvwin\2026 con tu terminal: tickets, encargos,
// plantillas, movimientos, créditos» · «ponlo en Funciones Gestión» · «sacas en pantalla que lo pueda guardar en un Excel en A4»).
// COMPROVAR DADES DEL TPVWIN. El programa fleca360 d'aquest ordinador (1.30, api.tpvwin_fitxer) dona les taules de C:\tpvwin\<any>; la pàgina
// les envia aquí d'una en una, es llegeixen (Paradox, inc/recibir.php) i es comparen amb el que té l'Oficina d'aquesta botiga:
//   tiquets (T21CAB) i moviments (T42MOV) per Z: quants i quin import · crèdits (T44CRE) per client · encàrrecs (T71ENC) i plantilles (T72PED) fila a fila.
// Verd = igual, vermell = no quadra (i quins falten o sobren). Només ensenya: no canvia res. Botons: Imprimir A4 i Guardar Excel.
require __DIR__ . '/inc/app.php';
$ajax = isset($_GET['f']);
require_login($ajax);
if (!puede(27)) { if ($ajax) json_out(['error' => 'Sense permís.'], 403); header('Location: gestion.php?no=27'); exit; }
@set_time_limit(300); @ini_set('memory_limit', '512M');

const CP_TAULES = ['T21CAB' => 'Tiquets', 'T42MOV' => 'Moviments', 'T44CRE' => 'Crèdits', 'T71ENC' => 'Encàrrecs', 'T72PED' => 'Plantilles'];
/** 4.89: les columnes que el programa llegeix de cada taula del tpvwin */
const CP_COLS = ['T21CAB' => ['TPV_Z', 'TPV_DOC', 'TPV_FEC', 'TPV_TOT', 'TPV_TOT1'], 'T42MOV' => ['G_NUMZ', 'G_FEC', 'G_IMP', 'G_DOC', 'G_COD', 'G_DES'], 'T44CRE' => ['G_CLI', 'G_DOC', 'G_FEC', 'G_IMP', 'G_NOMC', 'G_PAG'],
                 'T71ENC' => ['TPV_DOC', 'TPV_FEC'], 'T72PED' => ['LIN_FEC', 'LIN_VIA', 'LIN_NUM']];

/** Un valor per comparar: dates Y-m-d, números arrodonits, text sense espais i en majúscules. */
function cp_norm($v): string {
    if ($v === null) return '';
    if (is_int($v) || is_float($v)) return rtrim(rtrim(number_format((float)$v, 4, '.', ''), '0'), '.');
    $s = trim((string)$v);
    if (preg_match('/^(\d{4}-\d{2}-\d{2})([ T]\d{2}:\d{2}(:\d{2})?)?$/', $s, $m)) return $m[1];
    if (is_numeric($s)) return rtrim(rtrim(number_format((float)$s, 4, '.', ''), '0'), '.');
    return mb_strtoupper($s);
}
/** Les files de l'Oficina d'aquesta botiga (les vistes ja filtren botiga i any), amb els noms de columna en majúscules. */
function cp_oficina(string $t): array {
    $taula = $t === 'T44CRE' ? tcre() : strtolower($t);
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); $out = [];
    foreach (q('SELECT * FROM ' . $taula) as $r) {
        $r = array_change_key_case($r, CASE_UPPER);
        if (isset($r['TIENDA']) && $tie > 0 && (int)$r['TIENDA'] !== $tie) continue;   // taula comuna de totes les botigues
        $out[] = $r;
    }
    return $out;
}
/** Agrupa per $kc: quantes files, suma de l'import, números de document i primera data. */
function cp_grups(array $rows, string $kc, callable $imp, ?string $dc, ?string $fc, ?string $nc = null): array {
    $g = [];
    foreach ($rows as $r) {
        $k = cp_norm($r[$kc] ?? null);
        $g[$k] ??= ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => ''];
        $g[$k]['n']++; $g[$k]['i'] += (float)$imp($r); $g[$k]['i0'] += (float)($r['TPV_TOT'] ?? $r['G_IMP'] ?? 0);   // 4.93: i0 = només tpv_tot (sense tpv_tot1)
        if ($dc !== null) $g[$k]['docs'][cp_norm($r[$dc] ?? null)] = (string)($r['ETQ'] ?? cp_norm($r[$dc] ?? null));   // 4.94: clau => el que s'ensenya
        if ($fc !== null) { $f = cp_norm($r[$fc] ?? null); if ($f !== '' && ($g[$k]['f'] === '' || $f < $g[$k]['f'])) $g[$k]['f'] = $f; }
        if ($nc !== null && $g[$k]['nom'] === '') $g[$k]['nom'] = trim((string)($r[$nc] ?? ''));
    }
    return $g;
}
function cp_comparar_grups(array $L, array $O, string $etq): array {
    $ks = array_unique(array_merge(array_keys($L), array_keys($O)));
    usort($ks, fn($a, $b) => is_numeric($a) && is_numeric($b) ? (float)$b <=> (float)$a : strcmp((string)$b, (string)$a));
    $out = [];
    foreach ($ks as $k) {
        $l = $L[$k] ?? ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => '']; $o = $O[$k] ?? ['n' => 0, 'i' => 0.0, 'i0' => 0.0, 'docs' => [], 'f' => '', 'nom' => ''];
        $falten = array_values(array_diff_key($l['docs'], $o['docs'])); $sobren = array_values(array_diff_key($o['docs'], $l['docs']));
        sort($falten, SORT_NATURAL); sort($sobren, SORT_NATURAL);
        $ok = $l['n'] === $o['n'] && abs($l['i'] - $o['i']) < 0.005 && !$falten && !$sobren;
        // 4.93 (l'usuari: «no puede ser que todas estén mal»): mateixos tiquets i mateix tpv_tot; la diferència és només el tpv_tot1 de l'Oficina
        $nomesB = !$ok && $l['n'] === $o['n'] && !$falten && !$sobren && abs($l['i0'] - $o['i0']) < 0.005;
        $out[] = ['k' => $etq . ' ' . $k . ($l['nom'] !== '' || $o['nom'] !== '' ? ' · ' . ($l['nom'] ?: $o['nom']) : ''), 'f' => $l['f'] ?: $o['f'],
                  'nL' => $l['n'], 'nO' => $o['n'], 'iL' => round($l['i'], 2), 'iO' => round($o['i'], 2),
                  'falten' => array_slice($falten, 0, 40), 'nfalten' => count($falten), 'sobren' => array_slice($sobren, 0, 40), 'nsobren' => count($sobren), 'ok' => $ok, 'b' => $nomesB, 'b1' => round($o['i'] - $o['i0'], 2)];
    }
    return $out;
}

if ($ajax && $_GET['f'] === 'comp' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $t = strtoupper((string)($_GET['t'] ?? ''));
    if (!isset(CP_TAULES[$t])) json_out(['error' => 'Taula no vàlida.'], 400);
    // 4.89 (l'usuari: «comprobar no hace nada»): el programa ja no passa el fitxer sencer; llegeix la taula i envia {cols, files} (només les columnes de CP_COLS)
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in) || !is_array($in['cols'] ?? null) || !is_array($in['files'] ?? null)) json_out(['error' => 'No han llegado los datos de ' . $t . '.DB.'], 400);
    $cn = array_map(fn($c) => strtoupper((string)$c), $in['cols']); $L = []; $colsL = $cn;
    foreach ($in['files'] as $f) if (is_array($f)) $L[] = array_combine($cn, array_pad(array_slice($f, 0, count($cn)), count($cn), null));
    unset($in);
    try { $O = cp_oficina($t); } catch (Throwable $e) { error_log('tpvweb comprova ' . $t . ': ' . $e->getMessage()); json_out(['error' => 'No es pot llegir ' . strtolower($t) . ' a l\'Oficina.'], 500); }
    // C:\tpvwin\<any> porta també els anys d'abans (tiquets des del 2020): només l'any de treball, a les dues bandes
    $dc = ['T21CAB' => 'TPV_FEC', 'T42MOV' => 'G_FEC', 'T44CRE' => 'G_FEC', 'T71ENC' => 'TPV_FEC', 'T72PED' => 'LIN_FEC'][$t] ?? null;   // 4.91 (l'usuari: «tiene de ver año 2026», «año en curso»): totes, l'any d'avui
    if ($dc !== null) { $y = (string)(int)date('Y'); $fy = fn($r) => substr((string)($r[$dc] ?? ''), 0, 4) === $y; $L = array_values(array_filter($L, $fy)); $O = array_values(array_filter($O, $fy)); }
    // 4.94 (l'usuari: «sigues comprobando para que esté bien»): moviments = tipus + tiquet + import (les retirades no tenen tiquet);
    // crèdits = només els PENDENTS: el tpvwin guarda els cobrats amb G_PAG = 'C' i l'Oficina només té els pendents
    $mk = function (array $rows): array { foreach ($rows as &$r) { $im = round((float)($r['G_IMP'] ?? 0), 2); $dd = cp_norm($r['G_DOC'] ?? null);
        $r['CLAU'] = cp_norm($r['G_COD'] ?? null) . '|' . $dd . '|' . $im; $r['ETQ'] = trim((string)($r['G_DES'] ?? '')) . ($dd !== '' ? ' tiq. ' . $dd : '') . ' ' . number_format($im, 2, ',', '.') . ' €'; } unset($r); return $rows; };
    if ($t === 'T42MOV') { $L = $mk($L); $O = $mk($O); }
    if ($t === 'T44CRE') { $pend = fn($r) => strtoupper(trim((string)($r['G_PAG'] ?? ''))) !== 'C'; $L = array_values(array_filter($L, $pend)); $O = array_values(array_filter($O, $pend)); }
    $res = ['colsL' => $colsL, 't' => $t, 'nom' => CP_TAULES[$t], 'nL' => count($L), 'nO' => count($O), 'grups' => [], 'mode' => 'grup'];
    $tot = fn($r) => (float)($r['TPV_TOT'] ?? $r['TPV_TOT1'] ?? 0);   // 4.95: el total del tiquet és només tpv_tot (com tic_tot de l'Oficina)
    switch ($t) {
        case 'T21CAB': $res['grups'] = cp_comparar_grups(cp_grups($L, 'TPV_Z', $tot, 'TPV_DOC', 'TPV_FEC'), cp_grups($O, 'TPV_Z', $tot, 'TPV_DOC', 'TPV_FEC'), 'Z'); $res['qui'] = 'tiquets'; break;
        case 'T42MOV': $imp = fn($r) => (float)($r['G_IMP'] ?? 0);
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'G_NUMZ', $imp, 'CLAU', 'G_FEC'), cp_grups($O, 'G_NUMZ', $imp, 'CLAU', 'G_FEC'), 'Z'); $res['qui'] = 'moviments'; break;
        case 'T44CRE': $imp = fn($r) => (float)($r['G_IMP'] ?? 0);
            $res['grups'] = cp_comparar_grups(cp_grups($L, 'G_CLI', $imp, 'G_DOC', 'G_FEC', 'G_NOMC'), cp_grups($O, 'G_CLI', $imp, 'G_DOC', 'G_FEC', 'G_NOMC'), 'Client'); $res['qui'] = 'crèdits'; break;
        default:   // encàrrecs i plantilles: fila a fila, per les dues primeres columnes
            $res['mode'] = 'files'; $cols = $t === 'T71ENC' ? ['TPV_DOC'] : ['LIN_FEC', 'LIN_VIA', 'LIN_NUM'];   // encàrrec = nº; plantilla = data + viatge + línia
            $clau = fn($r) => implode(' / ', array_map(fn($c) => cp_norm($r[$c] ?? null), $cols));
            $kL = []; foreach ($L as $r) $kL[$clau($r)] = 1; $kO = []; foreach ($O as $r) $kO[$clau($r)] = 1;
            $f = array_keys(array_diff_key($kL, $kO)); $s = array_keys(array_diff_key($kO, $kL));
            $res['cols'] = $cols; $res['falten'] = array_slice($f, 0, 200); $res['nfalten'] = count($f); $res['sobren'] = array_slice($s, 0, 200); $res['nsobren'] = count($s);
    }
    if ($t === 'T44CRE') $res['nom'] = 'Crèdits pendents de cobrar';
    $res['ok'] = $res['mode'] === 'grup' ? !array_filter($res['grups'], fn($g) => !$g['ok'] && empty($g['b'])) : ($res['nfalten'] === 0 && $res['nsobren'] === 0 && $res['nL'] === $res['nO']);
    registre_tpv('comprovar_dades', $t . ': tpvwin ' . $res['nL'] . ' · oficina ' . $res['nO'] . ($res['ok'] ? ' · quadra' : ' · NO quadra'));
    json_out(['ok' => 1, 'r' => $res]);
}

// Guardar Excel: el resultat que hi ha a la pantalla (la pàgina l'envia) → .xlsx, A4 apaïsat, ajustat a l'amplada
if ($ajax && $_GET['f'] === 'xls' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!class_exists('ZipArchive')) { http_response_code(500); exit('El servidor no pot crear fitxers Excel.'); }
    $rs = json_decode((string)($_POST['r'] ?? ''), true); if (!is_array($rs)) { http_response_code(400); exit('Res a guardar.'); }
    $x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $col = fn(int $i) => chr(65 + $i);
    $files = []; $n = 0;
    $fila = function (array $cel, int $st = 0) use (&$files, &$n, $x, $col) {
        $n++; $c = '';
        foreach ($cel as $i => $v) $c .= is_int($v) || is_float($v) ? '<c r="' . $col($i) . $n . '"' . ($st ? ' s="' . $st . '"' : '') . '><v>' . $v . '</v></c>'
                                                                     : '<c r="' . $col($i) . $n . '" t="inlineStr"' . ($st ? ' s="' . $st . '"' : '') . '><is><t xml:space="preserve">' . $x($v) . '</t></is></c>';
        $files[] = '<row r="' . $n . '">' . $c . '</row>';
    };
    $fila(['Comprovar dades TPVWIN · ' . (string)cfg('nombre') . ' · botiga ' . (int)($_SESSION['tienda_cod'] ?? 0) . ' · ' . date('d/m/Y H:i')], 1);
    foreach ($rs as $r) {
        if (!is_array($r) || !isset($r['nom'])) continue;
        $fila([]); $fila([$r['nom'] . ': TPVWIN ' . (int)$r['nL'] . ' · Oficina ' . (int)$r['nO'] . ' · ' . (!empty($r['ok']) ? 'QUADRA' : 'NO QUADRA')], 1);
        if (($r['mode'] ?? '') === 'grup') {
            $fila(['', 'Data', 'TPVWIN', 'Oficina', 'Import TPVWIN', 'Import Oficina', 'Estat'], 1);
            foreach ((array)$r['grups'] as $g) $fila([(string)$g['k'], $g['f'] ? date('d/m/Y', strtotime((string)$g['f'])) : '', (int)$g['nL'], (int)$g['nO'], (float)$g['iL'], (float)$g['iO'],
                $g['ok'] ? 'OK' : (trim(($g['nfalten'] ? 'falten a l\'Oficina: ' . implode(', ', (array)$g['falten']) . ($g['nfalten'] > count((array)$g['falten']) ? '…' : '') . '  ' : '') . ($g['nsobren'] ? 'només a l\'Oficina: ' . implode(', ', (array)$g['sobren']) : '')) ?: 'diferent')], $g['ok'] ? 0 : 2);
        } else {
            $fila(['Falten a l\'Oficina (' . (int)$r['nfalten'] . ')', 'Només a l\'Oficina (' . (int)$r['nsobren'] . ')'], 1);
            for ($i = 0; $i < max(count((array)$r['falten']), count((array)$r['sobren'])); $i++) $fila([(string)($r['falten'][$i] ?? ''), (string)($r['sobren'][$i] ?? '')], 2);
        }
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
           . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><cols><col min="1" max="1" width="34" customWidth="1"/><col min="2" max="6" width="14" customWidth="1"/><col min="7" max="7" width="60" customWidth="1"/></cols>'
           . '<sheetData>' . implode('', $files) . '</sheetData><pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
           . '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3"><font><sz val="10"/><name val="Arial"/></font><font><b/><sz val="10"/><name val="Arial"/></font><font><sz val="10"/><color rgb="FFC00000"/><name val="Arial"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    $tmp = tempnam(sys_get_temp_dir(), 'cpx'); @unlink($tmp); $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { http_response_code(500); exit('No s\'ha pogut crear l\'Excel.'); }
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Comprovar" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet); $z->addFromString('xl/styles.xml', $styles); $z->close();
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="comprovar_tpvwin_botiga' . (int)($_SESSION['tienda_cod'] ?? 0) . '_' . date('Y-m-d_H-i') . '.xlsx"');
    header('Content-Length: ' . filesize($tmp)); readfile($tmp); @unlink($tmp); exit;
}
if ($ajax) json_out(['error' => 'Petició no vàlida.'], 400);

head('Comprovar dades TPVWIN', 'gestion.php');
?>
<style>
.cd{max-width:1100px;margin:0 auto;font-size:17px;color:#000}.cd h1{margin:8px 0 4px;font-size:24px}
.cd .bt{display:flex;gap:10px;flex-wrap:wrap;margin:10px 0;align-items:center}
.cd .bt button,.cd .bt a{font:700 18px system-ui,sans-serif;padding:10px 18px;border:2px solid #8a5a1f;border-radius:10px;background:#f1e6d2;color:#000;text-decoration:none;cursor:pointer}
.cd .bt button.gran{background:#c8efc9;border-color:#2e9d3a}
.cd #msg{font-weight:700;min-height:1.4em}
.cd section{border:1px solid #bbb;border-radius:10px;background:#fff;margin:12px 0;overflow:hidden}
.cd section h2{margin:0;padding:8px 12px;font-size:19px;display:flex;gap:10px;align-items:center}
.cd section.v h2{background:#d7f2d9}.cd section.r h2{background:#ffd9d4}
.cd table{width:100%;border-collapse:collapse;font-size:15px}.cd th{background:#eee;text-align:left;padding:5px 8px}.cd td{padding:4px 8px;border-top:1px solid #eee;vertical-align:top}
.cd .n{text-align:right;font-variant-numeric:tabular-nums}.cd tr.r td{background:#fff0ee}.cd tr.r td.e{color:#b3261e;font-weight:700}.cd tr.v td.e{color:#1b5e20}
.cd .nomesd tr.v{display:none}
@media print{@page{size:A4 landscape;margin:10mm}body *{visibility:hidden}.cd,.cd *{visibility:visible}.cd{position:absolute;left:0;top:0;max-width:none;width:100%;font-size:11px}.cd .bt,.cd #msg{display:none}.cd table{font-size:10px}.cd section{break-inside:auto}}
</style>
<div class="cd" data-csrf="<?= h(csrf()) ?>">
 <h1>🔎 Comprovar dades del TPVWIN</h1>
 <p>Compara <b>C:\tpvwin\<?= (int)date('Y') ?></b> (només l'any <b><?= (int)date('Y') ?></b>) d'aquest ordinador amb el que té l'Oficina de la botiga <b><?= h((string)($_SESSION['tienda_cod'] ?? '')) ?></b>: tiquets, moviments, crèdits, encàrrecs i plantilles. Només mira: no canvia res.</p>
 <div class="bt">
  <button type="button" class="gran" id="bFer">▶ Comprovar</button>
  <label><input type="checkbox" id="nomesD" checked> Només el que no quadra</label>
  <button type="button" id="bImp" disabled>🖨 Imprimir A4</button>
  <button type="button" id="bXls" disabled>📊 Guardar Excel</button>
  <a href="gestion.php">🚪 Sortir</a>
 </div>
 <div id="msg"></div>
 <div id="res" class="nomesd"></div>
 <form id="fXls" method="post" action="comprova.php?f=xls" style="display:none"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="r" id="xlsR"></form>
</div>
<script>
(function () {
  var TAULES = <?= json_encode(array_keys(CP_TAULES)) ?>, COLS = <?= json_encode(CP_COLS) ?>, NOMS = <?= json_encode(CP_TAULES, JSON_UNESCAPED_UNICODE) ?>, ANY = <?= (int)date('Y') ?>;
  var CSRF = document.querySelector('.cd').dataset.csrf, RES = [];
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var eu = function (v) { return (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
  var top_ = function () { try { return window.top.pywebview && window.top.pywebview.api ? window.top.pywebview.api : null; } catch (e) { return null; } };   // 4.90: la Caixa va dins del marc de tpv.html: el programa és a dalt
  var api = function () { var a = top_(); return a && a.tpvwin_fitxer ? a : null; };
  $('nomesD').onchange = function () { $('res').classList.toggle('nomesd', this.checked); };
  function data(f) { return f ? f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4) : ''; }
  function pinta(r) {
    var s = document.createElement('section'); s.className = r.ok ? 'v' : 'r';
    var h = '<h2>' + (r.ok ? '✔' : '✖') + ' ' + esc(r.nom) + ' · TPVWIN ' + r.nL + ' · Oficina ' + r.nO + (r.ok ? ' · quadra' : ' · NO quadra') + '</h2>';
    if (r.mode === 'grup') {
      h += '<table><thead><tr><th></th><th>Data</th><th class="n">TPVWIN</th><th class="n">Oficina</th><th class="n">Import TPVWIN</th><th class="n">Import Oficina</th><th>Estat</th></tr></thead><tbody>';
      r.grups.forEach(function (g) {
        var e = g.ok ? '✔' : g.b ? '✔ Igual (la Oficina suma además TPV_TOT1: ' + eu(g.b1) + ' €)' : ((g.nfalten ? 'Falten a l\'Oficina: ' + g.falten.join(', ') + (g.nfalten > g.falten.length ? '… (' + g.nfalten + ')' : '') + ' ' : '') + (g.nsobren ? 'Només a l\'Oficina: ' + g.sobren.join(', ') + (g.nsobren > g.sobren.length ? '… (' + g.nsobren + ')' : '') : '') || 'Import diferent');
        h += '<tr class="' + (g.ok || g.b ? 'v' : 'r') + '"><td>' + esc(g.k) + '</td><td>' + data(g.f) + '</td><td class="n">' + g.nL + '</td><td class="n">' + g.nO + '</td><td class="n">' + eu(g.iL) + '</td><td class="n">' + eu(g.iO) + '</td><td class="e">' + esc(e) + '</td></tr>';
      });
      h += '</tbody></table>';
      if (r.ok) h += '<p style="margin:6px 12px">Totes les ' + r.grups.length + ' quadren.</p>';
    } else {
      h += '<p style="margin:6px 12px">Per ' + esc((r.cols || []).join(' + ')) + '.' + (r.ok ? ' Totes les files hi són.' : '') + '</p>';
      if (!r.ok) h += '<table><thead><tr><th>Falten a l\'Oficina (' + r.nfalten + ')</th><th>Només a l\'Oficina (' + r.nsobren + ')</th></tr></thead><tbody><tr class="r"><td class="e">' + r.falten.map(esc).join('<br>') + (r.nfalten > r.falten.length ? '<br>…' : '') + '</td><td class="e">' + r.sobren.map(esc).join('<br>') + (r.nsobren > r.sobren.length ? '<br>…' : '') + '</td></tr></tbody></table>';
    }
    if (r.colsL) h += '<p style="margin:6px 12px;font-size:14px">El archivo del TPVWIN trae: ' + esc(r.colsL.join(', ')) + '</p>';
    s.innerHTML = h; $('res').appendChild(s);
  }
  function b64aBytes(b) { var s = atob(b), u = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) u[i] = s.charCodeAt(i); return u; }
  async function fer() {
    for (var w = 0; !api() && w < 20; w++) await new Promise(function (r) { setTimeout(r, 300); });
    if (!api()) { $('msg').textContent = avisProg(); return; }
    $('bFer').disabled = true; $('bImp').disabled = $('bXls').disabled = true; $('res').innerHTML = ''; RES = [];
    for (var i = 0; i < TAULES.length; i++) {
      var t = TAULES[i]; $('msg').textContent = '⏳ ' + NOMS[t] + ' (' + t + '.DB)…';
      var f = await api().tpvwin_fitxer(t, ANY, COLS[t]);
      if (!f || f.error) { var s = document.createElement('section'); s.className = 'r'; s.innerHTML = '<h2>✖ ' + esc(NOMS[t]) + ': ' + esc((f && f.error) || 'no s\'ha pogut llegir') + '</h2>'; $('res').appendChild(s); continue; }
      var j = await fetch('comprova.php?f=comp&t=' + t, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({cols: f.cols, files: f.files})})
        .then(function (x) { return x.json(); }).catch(function () { return {error: 'Sense connexió amb el servidor.'}; });
      if (j.error) { var s2 = document.createElement('section'); s2.className = 'r'; s2.innerHTML = '<h2>✖ ' + esc(NOMS[t]) + ': ' + esc(j.error) + '</h2>'; $('res').appendChild(s2); continue; }
      RES.push(j.r); pinta(j.r);
    }
    var mal = RES.filter(function (r) { return !r.ok; }).length;
    $('msg').textContent = RES.length ? (mal ? '✖ ' + mal + ' de ' + RES.length + ' no quadren.' : '✔ Tot quadra.') : '';
    $('bFer').disabled = false; $('bImp').disabled = $('bXls').disabled = !RES.length;
  }
  $('bFer').onclick = fer;
  $('bImp').onclick = function () { window.print(); };
  $('bXls').onclick = function () { $('xlsR').value = JSON.stringify(RES); $('fXls').submit(); };
  function avisProg() { return top_() ? '⚠ El programa fleca360 de este ordenador es antiguo: hay que instalar el nuevo (1.32) con instalarcaixa.' : '⚠ Solo funciona dentro del programa fleca360 del ordenador que tiene el TPVWIN (C:\\tpvwin).'; }
  setTimeout(function () { if (!api()) $('msg').textContent = avisProg(); }, 6000);
})();
</script>
<?php foot();
