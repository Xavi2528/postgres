<?php
// ETIQUETA DE PES de l'Obrador (ERP 2.551, 07/12/2026; l'usuari: «una etiqueta de código de barras por cada artículo que pesemos, los pasteles»).
// Cada peça pesada té la seva etiqueta amb un QR de diverses línies (l'usuari: «del TPV solo cogeremos la primera línea y lo demás servirá
// para poner caducidad, alérgenos, de todo»):
//   1a línia = 18 xifres: ARTICLE (4) + DIA I MES ddmm (4) + COMPTADOR (5, puja d'un en un i cada mes torna a començar) + GRAMS (5).
//              És l'única que llegeix la Caixa (tpvweb/caja.php, etqLlegeix): si es canvia aquí, s'ha de canviar allà.
//   la resta = caducitat, al·lèrgens, nom, pes, lot, preu i ingredients (el que hi càpiga).
// GRAMS a 0 = QR de PROVA fet des de la fitxa Article («Crear QR»): la resta de línies són els preus; a la Caixa és com tocar l'article.
// Cada etiqueta queda a la taula etiq_pes (mes AAAAMM + comptador): es pot tornar a imprimir i se sap qui l'ha feta.
declare(strict_types=1);
require_once __DIR__ . '/qr.php';

const ETP_MAX_ART = 9999;      // 4 xifres
const ETP_MAX_NUM = 99999;     // 5 xifres
const ETP_MAX_G   = 99999;     // 5 xifres: fins a 99,999 kg
const ETP_QR_MAX  = 213;       // bytes que hi caben (inc/qr.php, versió 10 nivell M)
const ETP_AMPLE = 65; const ETP_ALT = 45;   // mm

function etp_taula(): void {
    static $fet = false; if ($fet) return;   // no a la sessió: en canviar d'empresa la base és una altra
    ex('CREATE TABLE IF NOT EXISTS etiq_pes (mes INT NOT NULL, num INT NOT NULL, art INT NOT NULL, des VARCHAR(120) NULL, grams INT NOT NULL, creat DATETIME NOT NULL, cad DATE NULL,
        preu DECIMAL(15,4) NULL, import DECIMAL(15,2) NULL, treb INT NULL, obr INT NULL, PRIMARY KEY (mes, num), KEY k_art (art, creat)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    $fet = true;
}
/** La 1a línia del QR: article (4) + ddmm + comptador (5) + grams (5). */
function etp_codi(int $art, string $data, int $num, int $grams): string {
    if ($art < 1 || $art > ETP_MAX_ART) throw new RuntimeException(t('El codi de l\'article ha de tenir com a màxim 4 xifres.'));
    if ($num < 1 || $num > ETP_MAX_NUM) throw new RuntimeException(t('S\'han acabat els números d\'etiqueta d\'aquest mes.'));
    if ($grams < 0 || $grams > ETP_MAX_G) throw new RuntimeException(t('El pes ha de ser entre 1 g i 99,999 kg.'));
    return sprintf('%04d%s%05d%05d', $art, substr($data, 8, 2) . substr($data, 5, 2), $num, $grams);
}
/** Preu del quilo que cobra la Caixa: tarifa 1 del període d'avui (com tpvweb articles_oficina). Només per imprimir-lo: la Caixa posa el seu. */
function etp_periode(): int {
    $per = 1; $avui = date('Y-m-d');
    try { $c = q1('SELECT * FROM artconf LIMIT 1') ?? [];
          for ($i = 1; $i <= 7; $i++) if (!empty($c["art_fec$i"]) && $c["art_fec$i"] <= $avui && (empty($c["art_fec{$i}f"]) || $c["art_fec{$i}f"] >= $avui)) $per = $i; } catch (Throwable $e) {}
    return $per;
}
/** Articles que es poden etiquetar: de pes, de la Caixa, sense baixa, amb codi de 4 xifres i sense preu lliure. $art = només aquest. */
function etp_articles(int $art = 0): array {
    $per = etp_periode(); $p = [ETP_MAX_ART]; if ($art) $p[] = $art;
    return q("SELECT a.art_cod c, a.art_des d, a.art_cad cad, p.pv$per pre FROM articles a LEFT JOIN artpreu p ON p.art_cod = a.art_cod AND p.art_tar = 1
              WHERE COALESCE(a.art_pes, 0) = 1 AND COALESCE(a.art_tie, 0) = 1 AND COALESCE(a.art_pts, 0) = 0 AND a.art_baj IS NULL AND a.art_cod BETWEEN 1 AND ?"
              . ($art ? ' AND a.art_cod = ?' : '') . ' ORDER BY a.art_des', $p);
}
/** Desa una etiqueta nova amb el número següent del mes. Torna la fila. */
function etp_nova(int $art, int $grams, ?string $ara = null): array {
    $ara ??= date('Y-m-d H:i:s');
    if ($grams < 1) throw new RuntimeException(t('El pes ha de ser entre 1 g i 99,999 kg.'));
    $a = etp_articles($art)[0] ?? null;
    if (!$a) throw new RuntimeException(t('Aquest article no es pot etiquetar: a la fitxa ha de ser de pes i de la Caixa, i el codi de 4 xifres.'));
    etp_codi($art, $ara, 1, $grams);   // comprova l'article i el pes abans de gastar un número
    $mes = (int)(substr($ara, 0, 4) . substr($ara, 5, 2)); $dies = (int)($a['cad'] ?? 0);
    $f = ['mes' => $mes, 'num' => 0, 'art' => $art, 'des' => trim((string)$a['d']), 'grams' => $grams, 'creat' => $ara,
          'cad' => $dies > 0 ? date('Y-m-d', strtotime(substr($ara, 0, 10) . " +$dies days")) : null,
          'preu' => (float)($a['pre'] ?? 0), 'import' => round((float)($a['pre'] ?? 0) * $grams / 1000, 2),
          'treb' => (int)($_SESSION['treb'] ?? 0) ?: null, 'obr' => (int)($_SESSION['obr'] ?? 0) ?: null];
    return etp_desa($f);
}
/** QR de prova d'un article (fitxa Article › Crear QR; l'usuari: «código del artículo, la fecha de hoy y un número seguido, por ejemplo los precios»). */
function etp_prova(int $art): array {
    $a = q1('SELECT art_cod, art_des FROM articles WHERE art_cod = ?', [$art]);
    if (!$a) throw new RuntimeException(t('Article no trobat.'));
    $ara = date('Y-m-d H:i:s'); etp_codi($art, $ara, 1, 0);
    return etp_desa(['mes' => (int)(substr($ara, 0, 4) . substr($ara, 5, 2)), 'num' => 0, 'art' => $art, 'des' => trim((string)$a['art_des']), 'grams' => 0, 'creat' => $ara, 'cad' => null, 'preu' => null, 'import' => null,
                     'treb' => (int)($_SESSION['treb'] ?? 0) ?: null, 'obr' => null]);
}
/** Els preus de l'article, una línia per tarifa: «BOTIGA: 12,50 €». */
function etp_preus(int $art): array {
    $per = etp_periode(); $o = [];
    foreach (q("SELECT p.art_tar, p.pv$per pre, n.g_des FROM artpreu p LEFT JOIN artnomt n ON n.g_cod = p.art_tar WHERE p.art_cod = ? ORDER BY p.art_tar", [$art]) as $r)
        if ((float)$r['pre'] > 0) $o[] = (trim((string)$r['g_des']) ?: t('Tarifa') . ' ' . (int)$r['art_tar']) . ': ' . number_format((float)$r['pre'], 2, ',', '') . ' €';
    return $o;
}
/** Desa la fila amb el número següent del mes. Dos aparells alhora: la clau (mes, num) no deixa repetir i es torna a provar. */
function etp_desa(array $f): array {
    for ($i = 0; ; $i++) {
        $f['num'] = (int)(q1('SELECT COALESCE(MAX(num), 0) + 1 n FROM etiq_pes WHERE mes = ?', [$f['mes']])['n'] ?? 1);
        etp_codi($f['art'], $f['creat'], $f['num'], $f['grams']);
        try { ex('INSERT INTO etiq_pes (mes, num, art, des, grams, creat, cad, preu, import, treb, obr) VALUES (?,?,?,?,?,?,?,?,?,?,?)', array_values($f)); return $f; }
        catch (PDOException $e) { if ((string)$e->getCode() !== '23000' || $i >= 20) throw $e; usleep(random_int(2000, 20000)); }
    }
}
function etp_fila(int $mes, int $num): ?array { return q1('SELECT * FROM etiq_pes WHERE mes = ? AND num = ?', [$mes, $num]); }

/** Al·lèrgens marcats a la fitxa de l'article (Articles › Alergènics): els noms. Si no es poden llegir, error: mai una etiqueta que els amagui. */
function etp_alergens(int $art): array {
    $o = [];
    foreach (q('SELECT d.*, x.art_ale n FROM cen_t11alerg x LEFT JOIN cen_t52alerg d ON d.em_cod = x.art_ale WHERE x.art_cod = ? ORDER BY x.art_ale', [$art]) as $r) {
        // el títol curt en l'idioma de l'empresa (tit1 català, tit2 castellà, com al tpvwin); si no n'hi ha, la primera línia del text
        [$a, $b] = idioma() === 'es' ? ['2', '1'] : ['1', '2'];
        $n = ''; foreach (["tit$a", "tit$b"] as $k) if ($n === '') $n = trim((string)($r[$k] ?? ''));
        if ($n === '') $n = trim((string)strtok(trim((string)($r['des1'] ?? '')), "\r\n"));
        $n = (string)preg_replace('/^(CONTE|CONTÉ|CONTIENE)\s+/iu', '', $n);
        $o[] = $n !== '' ? mb_strtoupper(mb_substr($n, 0, 1)) . mb_strtolower(mb_substr($n, 1)) : t('Al·lergen') . ' ' . (int)$r['n'];
    }
    return array_values(array_unique($o));
}
function etp_ingredients(int $art): string {
    $a = q1('SELECT * FROM articles WHERE art_cod = ?', [$art]) ?? [];
    $x = trim((string)($a['art_ing'] ?? '')); if ($x === '') $x = implode(' ', array_map(fn($i) => trim((string)($a["art_des$i"] ?? '')), [1, 2, 3, 4]));
    return trim((string)preg_replace('/\s+/u', ' ', $x));
}
function etp_dma(?string $d): string { return $d ? substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4) : ''; }
function etp_kg(int $g): string { return number_format($g / 1000, 3, ',', '') . ' kg'; }
function etp_lot(array $f): string { return substr((string)$f['creat'], 8, 2) . substr((string)$f['creat'], 5, 2) . '-' . sprintf('%05d', (int)$f['num']); }

/** Text del QR. La 1a línia hi és sempre; la resta, per ordre d'importància i només SENCERES: una línia que no hi cap no es talla, no hi surt
 *  (els ingredients sí que es poden tallar, amb «…»). Si no hi caben els al·lèrgens, ho diu (a l'etiqueta impresa hi són sempre). */
function etp_text_qr(array $f, array $ale, string $ing): string {
    $NL = "\r\n";   // el lector envia un Intro en acabar la 1a línia
    $txt = etp_codi((int)$f['art'], (string)$f['creat'], (int)$f['num'], (int)$f['grams']);
    $posa = function (string $l) use (&$txt, $NL): bool { if (strlen($txt . $NL . $l) > ETP_QR_MAX) return false; $txt .= $NL . $l; return true; };
    if (!(int)$f['grams']) { $posa((string)$f['des']); foreach (etp_preus((int)$f['art']) as $l) $posa($l); return $txt; }   // QR de prova
    if ($f['cad']) $posa(t('Consumir abans de') . ': ' . etp_dma((string)$f['cad']));
    if ($ale && !$posa(t('Al·lèrgens') . ': ' . implode(', ', $ale))) $posa(t('Al·lèrgens') . ': ' . t('mira l\'etiqueta'));
    $posa((string)$f['des']);
    $posa(t('Pes') . ': ' . etp_kg((int)$f['grams']));
    $posa(t('Fet') . ': ' . etp_dma((string)$f['creat']));
    $posa(t('Lot') . ': ' . etp_lot($f));
    if ((float)$f['import'] > 0) $posa(t('Preu') . ': ' . number_format((float)$f['import'], 2, ',', '') . ' €');
    if ($ing !== '') { $l = t('Ingredients') . ': ' . $ing;
        if (!$posa($l)) { $lliure = ETP_QR_MAX - strlen($txt . $NL) - 3; if ($lliure > 40) $posa(rtrim(mb_strcut($l, 0, $lliure, 'UTF-8')) . '…'); } }
    return $txt;
}
/** 2.552 (l'usuari: «el botón que haga etiqueta QR o etiqueta 128»): les 18 xifres de la 1a línia en Code 128 (joc C, dues xifres per símbol).
 *  134 mòduls + 10 de marge a cada banda = 154. Només hi va el codi: la caducitat i els al·lèrgens, impresos. La Caixa el llegeix igual que el QR. */
const ETP_128_MOD = 154;
function etp_128_svg(string $c, string $estil = 'width:100%;height:100%'): string { return etp_128_dibuix(array_merge([105], array_map('intval', str_split($c, 2))), $estil); }
/** 2.628: qualsevol text (lletres, xifres i punts) en Code 128, joc B: l'etiqueta dels sacs «A123.2.26». */
function etp_128b_svg(string $c, string $estil = 'width:100%;height:100%'): string { return etp_128_dibuix(array_merge([104], array_map(fn($x) => ord($x) - 32, str_split($c))), $estil); }
function etp_128b_moduls(string $c): int { return (strlen($c) + 2) * 11 + 13 + 20; }
/** $v = valors dels símbols, amb el d'inici; s'hi afegeixen el control i el final. 10 mòduls de marge a cada banda. */
function etp_128_dibuix(array $v, string $estil): string {
    $P = explode(' ', '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232');
    $n = (count($v) + 1) * 11 + 13 + 20; $s = $v[0]; foreach ($v as $i => $x) if ($i) $s += $i * $x;
    $v[] = $s % 103; $x = 10; $d = '';
    foreach (str_split(implode('', array_map(fn($k) => $P[$k], $v)) . '2331112') as $i => $w) { if ($i % 2 === 0) $d .= "M$x 0h{$w}v10h-{$w}z"; $x += (int)$w; }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $n . ' 10" preserveAspectRatio="none" shape-rendering="crispEdges" style="display:block;' . $estil . '"><path fill="#fff" d="M0 0h' . $n . 'v10H0z"/><path d="' . $d . '"/></svg>';
}
/** Pàgina de l'etiqueta (65 × 45 mm), a punt per imprimir. $c128 = amb codi de barres 128 en lloc del QR. */
function etp_pagina(array $f, bool $imprimir, bool $c128 = false): string {
    $prova = !(int)$f['grams']; $ale = $prova ? [] : etp_alergens((int)$f['art']); $qr = etp_text_qr($f, $ale, etp_ingredients((int)$f['art']));
    $emp = trim((string)(ficha_empresa()['em_nom'] ?? ''));
    // cada quadret del QR, un nombre sencer de punts de la impressora (203 ppp = 0,125 mm): surt net i es llegeix bé
    $n = count(qr_matriu($qr)) + 8; $mod = max(2, (int)floor(26 / $n / 0.125)) * 0.125; $mq = round($n * $mod, 3);
    $al = $ale ? t('Al·lèrgens') . ': ' . implode(', ', $ale) : ''; $ll = mb_strlen($al);
    $eu = fn($v) => number_format((float)$v, 2, ',', '.');
    $fila = fn(string $k, string $v) => $v === '' ? '' : '<div class="f"><span>' . h($k) . '</span> <b>' . h($v) . '</b></div>';
    $css = '@page{size:' . ETP_AMPLE . 'mm ' . ETP_ALT . 'mm;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0}body{background:#525659;color:#000;font-family:Arial,sans-serif}'
         . '.pag{position:relative;width:' . ETP_AMPLE . 'mm;height:' . ETP_ALT . 'mm;overflow:hidden;background:#fff;margin:10px auto}'
         . '.nom{position:absolute;left:2mm;top:1.5mm;width:61mm;height:5mm;font:700 ' . (mb_strlen((string)$f['des']) > 24 ? '10' : '12') . 'pt/5mm Arial;white-space:nowrap;overflow:hidden}'
         . '.esq{position:absolute;left:2mm;top:7.2mm;width:34mm}.pes{font:700 15pt/6mm Arial}.f{font-size:7pt;line-height:3.2mm;white-space:nowrap}.imp{font:700 15pt/6.2mm Arial}'
         . '.qr{position:absolute;right:1mm;top:6.8mm;width:' . $mq . 'mm;height:' . $mq . 'mm}.qr svg{display:block;width:100%;height:100%}'
         . '.ale{position:absolute;left:2mm;top:34mm;width:61mm;height:7mm;overflow:hidden;font:700 ' . ($ll > 150 ? '4.6pt/1.75mm' : ($ll > 85 ? '5.5pt/2.3mm' : '7pt/3mm')) . ' Arial}'
         . '.peu{position:absolute;left:2mm;top:41.4mm;width:61mm;font:5.5pt/2.4mm Arial;white-space:nowrap;overflow:hidden}'
         . '.eines{text-align:center;padding:6px;background:#3c3f43}.eines button{font:14px Arial;padding:6px 18px;color:#000}@media print{body{background:#fff}.pag{margin:0}.eines{display:none}}'
         . ($c128 ? '.esq{overflow:hidden;width:' . ($prova ? 35 : 34) . 'mm}.dre{position:absolute;left:' . ($prova ? 38 : 27.5) . 'mm;top:7.6mm}.dre .f{line-height:3.8mm}.bar{position:absolute;left:' . (ETP_AMPLE - ETP_128_MOD * 0.375) / 2 . 'mm;top:23.2mm;width:' . ETP_128_MOD * 0.375 . 'mm;height:10.2mm}' : '');   // 0,375 mm = 3 punts de 203 ppp
    return '<!doctype html><html lang="' . idioma() . '" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><title>' . h(t('Etiqueta') . ' ' . etp_lot($f)) . '</title><style>' . $css . '</style>'
         . imp_script() . '</head><body><div class="eines"><button type="button" onclick="window.print()">' . h(t('Imprimir')) . '</button></div><div class="pag">'
         . '<div class="nom">' . h($f['des']) . '</div><div class="esq">' . ($prova ? implode('', array_map(fn($l) => '<div class="f">' . h($l) . '</div>', array_slice(etp_preus((int)$f['art']), 0, $c128 ? 4 : 5))) : '<div class="pes">' . h(etp_kg((int)$f['grams'])) . '</div>')
         . ((float)$f['import'] > 0 ? '<div class="f">' . h($eu($f['preu'])) . ' €/kg</div><div class="imp">' . h($eu($f['import'])) . ' €</div>' : '')
         . ($c128 ? '</div><div class="dre">' : '') . $fila(t('Fet') . ':', etp_dma((string)$f['creat'])) . $fila(t('Consumir abans de') . ':', etp_dma($f['cad'])) . $fila(t('Lot') . ':', etp_lot($f)) . '</div>'
         . ($c128 ? '<div class="bar">' . etp_128_svg(substr($qr, 0, 18)) : '<div class="qr">' . qr_svg($qr)) . '</div><div class="ale">' . h($al) . '</div>'
         . '<div class="peu">' . h(substr($qr, 0, 18) . ($emp !== '' ? ' · ' . $emp : '')) . '</div></div>'
         . '<script>window.__f360doc = "' . ($prova ? 'ofi_etiqueta' : 'obr_etiqueta') . '";' . ($imprimir ? 'addEventListener("load", function () { setTimeout(function () { window.print(); }, 200); });' : '') . '</script></body></html>';
}
