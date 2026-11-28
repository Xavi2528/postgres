<?php
// 2.186 (28/11/2026, l'usuari, captura de FACWIN «Imprimir Etiqueta», Producció › Imprimir Etiqueta): etiquetes dels articles
// del codi inicial al final, amb el format QR2 triat (o el de cada article: Etiqueta Venda art_eti / Etiqueta de Traçabilitat art_eti1),
// les còpies, la tarifa (PRECIO = artpreu), la data de fabricació, el lot i l'empresa. Una etiqueta = una pàgina de la mida del format.
// Com FACWIN, el programa omple els textos Reportlabel del format: 3-6 ingredients (art_des1..4), 7 empresa, 8 registre sanitari (art_reg),
// 9 data de fabricació, 10 consumir abans de (fabricació + art_cad dies), 11 lot; «Peso …» = pes (art_pesn); «… Ud» = unitats per envàs (art_cenv).
require __DIR__ . '/inc/app.php';
require_login();
require_once __DIR__ . '/inc/qr2.php';
$g = $_GET;
$tipus = ($g['tipus'] ?? 'V') === 'T' ? 'T' : 'V';
$ai = (int)($g['ai'] ?? 0); $af = (int)($g['af'] ?? 0) ?: $ai;
if ($af < $ai) [$ai, $af] = [$af, $ai];
$copies = max(1, min(500, (int)($g['cop'] ?? 1)));
$tar = (int)($g['tar'] ?? 0);
$fab = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($g['fab'] ?? '')) ? (string)$g['fab'] : date('Y-m-d');
$lot = mb_substr(trim((string)($g['lot'] ?? '')), 0, 40);
$empresa = mb_substr(trim((string)($g['emp'] ?? '')), 0, 60);
$fForcat = trim((string)($g['eti'] ?? ''));
$err = '';
try {
    if (!$tar) $tar = (int)(q1('SELECT g_cod FROM artnomt ORDER BY g_cod LIMIT 1')['g_cod'] ?? 1);
    // 2.187 (Obrador, fabricació acabada): ?items=art:còpies:lot,... = una llista d'articles, cadascun amb les seves còpies i el seu lot
    $tasques = [];
    if (trim((string)($g['items'] ?? '')) !== '') {
        foreach (explode(',', (string)$g['items']) as $it) {
            $p = explode(':', $it, 3); $ac = (int)($p[0] ?? 0); if (!$ac) continue;
            $a = q1('SELECT * FROM articles WHERE art_cod = ?', [$ac]); if (!$a) continue;
            $tasques[] = [$a, max(1, min(500, (int)($p[1] ?? 1))), mb_substr(trim(rawurldecode((string)($p[2] ?? ''))), 0, 40)];
        }
        if (!$tasques) throw new RuntimeException(t('No hi ha cap article per imprimir.'));
    } else {
        if (!$ai) throw new RuntimeException(t('Posa el codi de l\'article.'));
        foreach (q('SELECT * FROM articles WHERE art_cod BETWEEN ? AND ? ORDER BY art_cod', [$ai, $af]) as $a) $tasques[] = [$a, $copies, $lot];
        if (!$tasques) throw new RuntimeException(t('No hi ha cap article entre aquests codis.'));
    }
    if ($empresa === '') $empresa = (string)(ficha_empresa()['em_nom'] ?? '');
    $obr = ($g['doc'] ?? '') === 'obr';
    $fmtNom = function (array $a) use ($fForcat, $tipus, $obr): string {   // el fitxer .QR2: el triat o el de l'article (gimpres.g_dbf)
        // 2.188: des de l'Obrador, primer l'«Etiqueta Fabricació» de la fitxa (art_etif); si no en té, la de venda
        $cod = $fForcat !== '' ? (int)$fForcat : (($obr ? (int)($a['art_etif'] ?? 0) : 0) ?: (int)($a[$tipus === 'T' ? 'art_eti1' : 'art_eti'] ?? 0));
        if (!$cod && $fForcat === '') $cod = (int)($a[$tipus === 'T' ? 'art_eti' : 'art_eti1'] ?? 0);   // 2.187: si no en té d'aquest tipus, l'altra
        if (!$cod) return '';
        return (string)(q1('SELECT g_dbf FROM gimpres WHERE g_cod = ?', [$cod])['g_dbf'] ?? '');
    };
    $dm = fn(string $d) => substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4);
    $pagines = []; $ample = 0; $alt = 0; $sense = []; $cache = [];
    foreach ($tasques as [$a, $copies, $lot]) {
        $a = array_change_key_case($a, CASE_LOWER);
        $fitxer = $fmtNom($a);
        if ($fitxer === '' || qr2_format($fitxer) === null) { $sense[] = $a['art_cod'] . ($fitxer !== '' ? " ($fitxer)" : ''); continue; }
        $preu = array_change_key_case(q1('SELECT * FROM artpreu WHERE art_cod = ? AND art_tar = ?', [(int)$a['art_cod'], $tar]) ?? [], CASE_LOWER);
        $cad = (int)($a['art_cad'] ?? 0);
        $cons = $cad > 0 ? date('Y-m-d', strtotime($fab . " +$cad days")) : '';
        $v = ['des' => [(string)($a['art_des1'] ?? ''), (string)($a['art_des2'] ?? ''), (string)($a['art_des3'] ?? ''), (string)($a['art_des4'] ?? '')],
              'emp' => $empresa, 'reg' => (string)($a['art_reg'] ?? ''), 'fab' => $dm($fab), 'cons' => $cons !== '' ? $dm($cons) : '', 'lot' => $lot,
              'pes' => rtrim(rtrim(number_format((float)($a['art_pesn'] ?? 0), 3, '.', ''), '0'), '.'), 'ud' => (string)(int)($a['art_cenv'] ?? 0)];
        // omple els Reportlabel com FACWIN (pel nom del component; si el text del format ja és una etiqueta fixa, es deixa)
        $data = '/\s*\d{1,2}\/\d{1,2}\/\d{2,4}\s*$/';
        qr2_etiq(function (string $nom, string $txt) use ($v, $data): ?string {
            if (preg_match('/^\s*Peso\b/i', $txt)) return preg_replace('/^(\s*Peso).*$/i', '$1', $txt) . ' ' . $v['pes'];
            if (preg_match('/\bUd\s*$/', $txt)) return ($v['ud'] !== '0' ? $v['ud'] : '') . ' Ud';
            if (!preg_match('/^Reportlabel(\d+)$/i', $nom, $m)) return null;
            $n = (int)$m[1];
            if ($n >= 3 && $n <= 6) return $v['des'][$n - 3];
            if ($n === 7) return $v['emp'];
            if ($n === 8) return preg_match('/R\.?\s*S\.?\s*:?\s*$/i', $txt) ? null : $v['reg'];
            if ($n === 9) { $pre = trim((string)preg_replace($data, '', $txt)); return ($pre !== '' && !preg_match('/^\d/', $pre) ? rtrim($pre, ' :') . ' ' : '') . $v['fab']; }
            if ($n === 10) { $pre = (string)preg_replace($data, '', $txt); $pre = preg_match('/[a-z]/i', $pre) ? rtrim($pre) . ' ' : ''; return $v['cons'] === '' ? '' : $pre . $v['cons']; }
            if ($n === 11) {
                if (preg_match('/^\d{1,2}\/\d{2}$/', trim($txt))) return null;
                if ($v['lot'] === '') return '';
                return preg_match('/^\s*Lote?\b/i', $txt) ? preg_replace('/^(\s*Lote?).*$/i', '$1', $txt) . ' ' . $v['lot'] : $v['lot'];
            }
            return null;
        }, true);
        $doc = ['ds' => ['articles' => $a, 'articulos' => $a, 'artpreu' => $preu, 'precio' => $preu, 'precios' => $preu, 'empresa' => array_change_key_case(ficha_empresa() ?? [], CASE_LOWER)], 'linies' => []];
        $cache[$fitxer] ??= qr2_llegir((string)qr2_format($fitxer));
        $r = qr2_html($cache[$fitxer], [$doc], $copies);
        qr2_etiq(null, true);
        $pagines = array_merge($pagines, $r['pagines']); $ample = max($ample, $r['ample']); $alt = max($alt, $r['alt']);
    }
    if (!$pagines) throw new RuntimeException(t('Cap d\'aquests articles no té format d\'etiqueta') . ($sense ? ': ' . implode(', ', array_slice($sense, 0, 20)) : '') . '. ' . t('Tria l\'etiqueta a dalt o posa-la a la fitxa de l\'article.'));
    $html = qr2_pagina(['pagines' => $pagines, 'ample' => $ample, 'alt' => $alt], t('Etiquetes') . ($ai ? ' ' . $ai . ($af !== $ai ? '-' . $af : '') : ''));
    // 2.186: amb ?imprimir=1 (botó Imprimir de la pantalla) s'imprimeix tot sol (impressio.js l'envia a la impressora d'«Etiquetes d'articles»)
    // 2.187: des de l'Obrador (?doc=obr) va a la impressora de les etiquetes de l'Obrador
    $docImp = ($g['doc'] ?? '') === 'obr' ? 'obr_etiqueta' : 'ofi_etiqueta';
    if (!empty($g['imprimir'])) $html = str_replace('</body>', '<script>window.__f360doc = "' . $docImp . '"; addEventListener("load", function () { setTimeout(function () { window.print(); }, 300); });</script></body>', $html);
    else $html = str_replace('</body>', '<script>window.__f360doc = "' . $docImp . '";</script></body>', $html);
    echo $html;
} catch (Throwable $e) {
    error_log('erpweb etiquetes_imp: ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
    echo '<!doctype html><meta charset="utf-8"><title>' . h(t('Etiquetes')) . '</title><p style="font:16px Arial;padding:20px;color:#b3261e">' . h($e->getMessage()) . '</p>';
}
