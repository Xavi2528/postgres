<?php
// PDF dels documents (com FACWIN, carpeta EM_PDF de l'empresa). Al servidor, en una carpeta privada FORA de la web:
//   <vhost>/fleca360-pdf/<empresa>/<any>/   (o la de config.php 'pdf_dir'). No va a GitHub.
// Noms com FACWIN: factura de compra = <sèrie><número>.PDF o "Factura <nº factura>.PDF"; proveïdor = P<codi>.PDF.
declare(strict_types=1);

function pdf_dir(?int $any = null): string {
    $base = (string)(cfg('pdf_dir') ?: dirname(__DIR__, 3) . '/fleca360-pdf');
    $emp = preg_replace('/[^A-Za-z0-9_-]/', '', empresa_actual()) ?: '1';
    return rtrim($base, '/\\') . '/' . $emp . '/' . ($any ?? any_actual());
}
/** Busca un dels noms a la carpeta, sense distingir majúscules (Windows no ho fa i el servidor sí). */
function pdf_trobar(string $dir, array $noms): ?string {
    if (!is_dir($dir)) return null;
    $vol = array_map('mb_strtolower', $noms);
    foreach ((array)scandir($dir) as $f) {
        if ($f === '.' || $f === '..') continue;
        $i = array_search(mb_strtolower((string)$f), $vol, true);
        if ($i !== false && is_file($dir . '/' . $f)) return $dir . '/' . $f;
    }
    return null;
}
/** Noms possibles del PDF d'una factura rebuda (fila de facmc). El primer és el que es fa servir en pujar-ne un. */
function pdf_noms_factura_compra(array $fac): array {
    $n = [trim((string)$fac['alb_serie']) . (int)$fac['alb_num'] . '.PDF'];
    $v = trim((string)($fac['alb_veh'] ?? ''));
    if ($v !== '') $n[] = 'Factura ' . $v . '.PDF';
    return $n;
}
/** 2.444 (l'usuari: «en facturas y albaranes compra no está entrada foto o pdf»): document d'un albarà de compra (fila d'albmc). */
function pdf_noms_albara_compra(array $alb): array {
    return ['ALB' . trim((string)$alb['alb_serie']) . (int)$alb['alb_num'] . '.PDF'];
}
const PDF_EXT_IMG = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
/** Els noms + els mateixos amb extensió de foto (el document pot ser un PDF o una foto). */
function pdf_amb_fotos(array $noms): array {
    $r = $noms;
    foreach ($noms as $n) { $b = preg_replace('/\.pdf$/i', '', $n); foreach (array_keys(PDF_EXT_IMG) as $e) $r[] = $b . '.' . strtoupper($e); }
    return $r;
}
/** Desa un fitxer pujat ($_FILES[...]) com a document: PDF o foto (JPG, PNG, WEBP), fins a 25 MB. Treu el que hi hagués abans
 *  (si $substituir) amb qualsevol extensió. Torna '' si ha anat bé o el motiu. */
function pdf_desar_pujat(?array $u, string $dir, string $nomPdf, bool $substituir = true): string {
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) return t('No s\'ha pogut pujar el fitxer.');
    if ((int)$u['size'] > 25 * 1024 * 1024) return t('El fitxer és massa gran (màxim 25 MB).');
    $cap = (string)file_get_contents((string)$u['tmp_name'], false, null, 0, 5);
    if ($cap === '%PDF-') $ext = 'PDF';
    else { $m = @getimagesize((string)$u['tmp_name'])['mime'] ?? ''; $ext = strtoupper((string)array_search($m, PDF_EXT_IMG, true)); if ($ext === '') return t('El fitxer no és un PDF ni una foto (JPG, PNG).'); }
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) return t('No es pot crear la carpeta dels PDF al servidor.');
    $vell = pdf_trobar($dir, pdf_amb_fotos([$nomPdf]));
    if ($vell && !$substituir) return '';
    $nou = $dir . '/' . preg_replace('/\.pdf$/i', '', $nomPdf) . '.' . $ext;
    $tmp = $nou . '.nou';
    if (!move_uploaded_file((string)$u['tmp_name'], $tmp)) return t('No s\'ha pogut desar el PDF al servidor.');
    if ($vell) @unlink($vell);
    if (!@rename($tmp, $nou)) { @unlink($tmp); return t('No s\'ha pogut desar el PDF al servidor.'); }
    return '';
}

// ---- 2.83 (25/11/2026, l'usuari): «Llegir PDF / amb IA» aprèn quin article és cada concepte de la factura de cada proveïdor ----
// clau = text del concepte al PDF, normalitzat (sense números ni dates: «CUOTA MENSUAL IONOS VPS LINUX XL»); art i des = els que s'hi han posat en desar.
function pdf_apres_taula(): void {
    static $fet = false; if ($fet) return; $fet = true;
    ex('CREATE TABLE IF NOT EXISTS pdf_apres (prov INT NOT NULL, clau VARCHAR(80) NOT NULL, art INT NOT NULL, num INT NULL, des VARCHAR(35) NULL, fec DATETIME NULL, PRIMARY KEY (prov, clau))');
}
/** Desa el que s'ha après de les línies d'una factura rebuda: [[clau, art, fila, des], ...]. Mai fa fallar el desat de la factura. */
function pdf_apres_desar(int $prov, array $linies): void {
    try {
        pdf_apres_taula();
        foreach ($linies as [$clau, $art, $num, $des]) {
            $clau = mb_substr(trim(preg_replace('/\s+/', ' ', (string)$clau)), 0, 80);
            if ($clau === '' || (int)$art <= 0) continue;
            ex('INSERT INTO pdf_apres (prov, clau, art, num, des, fec) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE art = VALUES(art), num = VALUES(num), des = VALUES(des), fec = NOW()',
               [$prov, $clau, (int)$art, $num ? (int)$num : null, mb_substr((string)$des, 0, 35)]);
        }
    } catch (Throwable $e) { error_log('erpweb pdf_apres: ' . $e->getMessage()); }
}
