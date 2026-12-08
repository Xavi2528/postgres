<?php
// 2.628 (08/12/2026, l'usuari: «toda la materia prima debe entrar con lote y caducidad»): ETIQUETES DELS SACS d'un albarà de compra.
// Una etiqueta per sac (65 × 45 mm, com la de pes); totes les de la mateixa línia són iguals: nom, lot, caducitat i el codi «A123.2.26»
// (albarà.línia.any), que es llegeix en obrir el sac (Obrador › Magatzem o Fabricació).
//   ?y=any&k=albarà  → es tria quantes de cada línia (es proposen els sacs que han entrat) · &n[línia]=còpies → les etiquetes · &imprimir=1
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/obrador.php';
require_once __DIR__ . '/inc/lots.php';
require_once __DIR__ . '/inc/etiq_pes.php';
require_login();
$y = (int)($_GET['y'] ?? any_actual()); $k = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['k'] ?? '')));
$obr = !empty($_SESSION['obr']) || !empty($_SESSION['botiga']);   // des de l'Obrador (o la Caixa), a la impressora d'etiquetes de l'Obrador
$ls = []; $err = '';
try {
    lot_taules(); $mp = array_flip(lot_materies()); $vist = [];
    foreach (q(LOT_SQL_LINIA . ' WHERE l.`any` = ? AND l.lin_clave = ? AND l.lin_can > 0 AND l.lin_art IS NOT NULL ORDER BY l.lin_num', [$y, $k]) as $l)
        if (!isset($vist[$l['n']])) { $vist[$l['n']] = 1; $l = lot_arregla($l); $l['mp'] = isset($mp[(int)$l['a']]); $ls[] = $l; }
    if (!$ls) $err = t('Aquest albarà no té cap línia de mercaderia.');
} catch (Throwable $e) { error_log('erpweb lot_etiq: ' . $e->getMessage()); $err = motivo_bd($e); }
$cop = is_array($_GET['n'] ?? null) ? array_map(fn($v) => max(0, min(500, (int)$v)), $_GET['n']) : null;
$cap = '<!doctype html><html lang="' . idioma() . '" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h(t('Etiquetes dels sacs') . ' ' . $k) . '</title>';
if ($err !== '' || $cop === null) {   // ---- quantes etiquetes de cada línia ----
    echo $cap . '<style>body{font:17px system-ui,Arial,sans-serif;margin:14px;color:#000;background:#fffdf7}h1{font-size:21px;margin:0 0 10px}table{border-collapse:collapse;width:100%;max-width:1000px}th,td{padding:7px 8px;border-bottom:1px solid #d8cfb8;text-align:left}'
       . 'td input{font:700 20px system-ui;width:5ch;text-align:right;padding:6px}.fa{color:#b3261e;font-weight:700}button{font:700 18px system-ui;color:#000;padding:12px 22px;border:2px solid #8a5a1f;border-radius:8px;background:#fff6e6;cursor:pointer;margin:14px 10px 0 0}button.v{background:#c8e6c9;border-color:#2e7d32}</style></head><body><h1>🏷️ '
       . h(t('Etiquetes dels sacs') . ' · ' . t('Albarà') . ' ' . $k . ($ls ? ' · ' . trim((string)$ls[0]['pd']) : '')) . '</h1>';
    if ($err !== '') echo '<p class="fa">' . h($err) . '</p>';
    else {
        echo '<form method="get"><input type="hidden" name="y" value="' . $y . '"><input type="hidden" name="k" value="' . h($k) . '"><table><thead><tr><th>' . h(t('Article')) . '</th><th>' . h(t('Lot')) . '</th><th>' . h(t('Caducitat')) . '</th><th>' . h(t('Quantitat')) . '</th><th>' . h(t('Etiquetes')) . '</th></tr></thead><tbody>';
        foreach ($ls as $l) echo '<tr><td>' . h(trim((string)$l['d'])) . '</td><td' . ($l['lot'] ? '>' . h((string)$l['lot']) : ' class="fa">' . h(t('SENSE LOT'))) . '</td><td>' . h(lot_dma($l['cad'])) . '</td><td>' . h(lot_q3($l['can']) . ($l['sacs'] > 1 ? ' = ' . $l['sacs'] . ' × ' . lot_q3($l['cont']) : ''))
            . '</td><td><input name="n[' . (int)$l['n'] . ']" inputmode="numeric" value="' . ($l['lot'] || $l['mp'] ? min(500, $l['sacs']) : 0) . '" onfocus="this.select()"></td></tr>';   // el que no és matèria ni té lot: 0
        echo '</tbody></table><button class="v" name="imprimir" value="1">🖨️ ' . h(t('Imprimir')) . '</button><button>🖥️ ' . h(t('Veure-les')) . '</button></form>';
    }
    echo '</body></html>'; exit;
}
// ---- les etiquetes ----
$css = '@page{size:' . ETP_AMPLE . 'mm ' . ETP_ALT . 'mm;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}body{background:#525659;color:#000;font-family:Arial,sans-serif}'
     . '.pag{position:relative;width:' . ETP_AMPLE . 'mm;height:' . ETP_ALT . 'mm;overflow:hidden;background:#fff;margin:10px auto;page-break-after:always;break-after:page}.pag:last-of-type{page-break-after:auto;break-after:auto}'
     . '.pag div{position:absolute;left:2mm;width:61mm;white-space:nowrap;overflow:hidden}.nom{top:1.5mm;height:6mm;font:700 13pt/6mm Arial}.lot{top:8mm;height:6mm;font:700 12pt/6mm Arial}.cad{top:14.2mm;height:7mm;font:700 15pt/7mm Arial}'
     . '.inf{top:21.6mm;height:3.4mm;font:7.5pt/3.4mm Arial}.codi{top:38.4mm;height:5.4mm;font:700 12pt/5.4mm Arial;text-align:center;letter-spacing:.4mm}'
     . '.eines{text-align:center;padding:6px;background:#3c3f43}.eines button{font:14px Arial;padding:6px 18px;color:#000}@media print{body{background:#fff}.pag{margin:0}.eines{display:none}}';
$out = ''; $tot = 0;
foreach ($ls as $l) {
    $n = $cop[(int)$l['n']] ?? 0; if (!$n) continue; $tot += $n;
    // cada barra, un nombre sencer de punts de la impressora (203 ppp = 0,125 mm)
    $mods = etp_128b_moduls($l['codi']); $w = $mods * max(1, min(3, (int)floor(63 / $mods / 0.125))) * 0.125; $lot = (string)$l['lot'];
    $out .= str_repeat('<div class="pag"><div class="nom"' . (mb_strlen(trim((string)$l['d'])) > 22 ? ' style="font-size:10pt"' : '') . '>' . h(trim((string)$l['d'])) . '</div><div class="lot"' . (mb_strlen($lot) > 18 ? ' style="font-size:8.5pt"' : '') . '>' . h(t('Lot') . ': ' . ($lot !== '' ? $lot : '—')) . '</div>'
        . '<div class="cad">' . h(t('Cad.') . ': ' . ($l['cad'] ? date('d/m/Y', (int)strtotime((string)$l['cad'])) : '—')) . '</div><div class="inf">' . h(t('Entrada') . ' ' . lot_dma((string)$l['f']) . ' · ' . lot_q3($l['cont']) . ' · ' . trim((string)$l['pd'])) . '</div>'
        . '<div style="left:' . round((ETP_AMPLE - $w) / 2, 3) . 'mm;top:25.8mm;width:' . $w . 'mm;height:12mm">' . etp_128b_svg($l['codi']) . '</div><div class="codi">' . h($l['codi']) . '</div></div>', $n);
}
if (!$tot) $out = '<p style="background:#fff;margin:20px;padding:20px">' . h(t('No hi ha cap etiqueta per imprimir.')) . '</p>';
else registre('lot_etiquetes', "$k: $tot");
echo $cap . '<style>' . $css . '</style>' . imp_script() . '</head><body><div class="eines"><button type="button" onclick="window.print()">' . h(t('Imprimir')) . '</button></div>' . $out
   . '<script>window.__f360doc = "' . ($obr ? 'obr_etiqueta' : 'ofi_etiqueta') . '";' . (!empty($_GET['imprimir']) && $tot ? 'addEventListener("load", function () { setTimeout(function () { window.print(); }, 250); });' : '') . '</script></body></html>';
