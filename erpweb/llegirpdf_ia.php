<?php
// 2.82 (25/11/2026, l'usuari): Factures Rebudes › «Llegir amb IA». Rep el PDF de la factura del proveïdor (POST, camp pdf)
// i torna en JSON el que n'ha llegit la IA (inc/ia.php). La pantalla (assets/llegirpdf.js) hi busca el proveïdor i els articles.
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/ia.php';
require_login(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
csrf_check();
session_write_close();   // la IA pot trigar: que no bloquegi les altres pantalles d'aquest usuari
try {
    $u = $_FILES['pdf'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK) throw new RuntimeException("No s'ha pogut pujar el fitxer.");
    if ($u['size'] > 20 * 1024 * 1024) throw new RuntimeException('El fitxer és massa gran (màxim 20 MB).');
    $pdf = (string)file_get_contents($u['tmp_name']);
    // 2.374 (l'usuari): també una FOTO de l'albarà o la factura (el navegador ja l'envia reduïda en JPEG)
    $mime = strncmp($pdf, '%PDF-', 5) === 0 ? 'application/pdf'
          : (strncmp($pdf, "\xFF\xD8\xFF", 3) === 0 ? 'image/jpeg' : (strncmp($pdf, "\x89PNG", 4) === 0 ? 'image/png' : (substr($pdf, 8, 4) === 'WEBP' ? 'image/webp' : '')));
    if ($mime === '') throw new RuntimeException('El fitxer no és un PDF ni una foto.');
    if ($mime !== 'application/pdf' && strlen($pdf) > 5 * 1024 * 1024) throw new RuntimeException('La foto és massa gran (màxim 5 MB).');
    json_out(['ok' => 1, 'dades' => ia_llegir_factura($pdf, $mime)]);
} catch (Throwable $e) {
    if (!$e instanceof RuntimeException) error_log('erpweb llegirpdf_ia: ' . $e->getMessage());
    json_out(['error' => t($e instanceof RuntimeException ? $e->getMessage() : 'La IA no ha pogut llegir la factura.')]);
}
