<?php
// 2.562 (07/12/2026, l'usuari): Factures Rebudes › «Llegir factura electrònica (XML)». Rep l'XML del proveïdor (POST, camp pdf) i en torna les dades en JSON
// (inc/efactura.php), més dues comprovacions: si va a nom d'una altra empresa i si ja s'havia entrat. No desa res: es desa en gravar la factura (compra.php).
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/efactura.php';
require __DIR__ . '/inc/pdf.php';
require_login(true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'POST'], 405);
csrf_check();
try {
    $u = $_FILES['pdf'] ?? null;
    if (!$u || ($u['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$u['tmp_name'])) throw new RuntimeException("No s'ha pogut pujar el fitxer.");
    if ((int)$u['size'] > EFAC_MAX) throw new RuntimeException('El fitxer és massa gran (màxim 10 MB).');
    $d = efac_llegir((string)file_get_contents((string)$u['tmp_name']));
    $d['avisos'] = array_map('t', $d['avisos']);
    $nostre = efac_nif((string)((ficha_empresa() ?? [])['em_dni'] ?? ''));
    if ($nostre !== '' && $d['nif_client'] !== '' && $nostre !== $d['nif_client']) $d['avisos'][] = t('La factura va a nom d\'una altra empresa') . ': ' . $d['nom_client'] . ' (' . $d['nif_client'] . ')';
    // ja entrada? mateix NIF del proveïdor i mateix número (sense mirar signes), aquest any i l'anterior
    $num = pdf_num_prov($d['numero_factura']);
    if ($num !== '' && $d['nif_proveidor'] !== '')
        foreach (q("SELECT f.`any`, f.alb_serie, f.alb_num, f.alb_veh FROM facmc f JOIN proveed p ON p.g_cod = f.alb_cli WHERE f.`any` IN (?, ?) AND COALESCE(f.alb_veh, '') <> ''
                    AND REPLACE(REPLACE(REPLACE(UPPER(COALESCE(p.g_dni, '')), '-', ''), ' ', ''), '.', '') IN (?, ?)", [any_actual(), any_actual() - 1, $d['nif_proveidor'], 'ES' . $d['nif_proveidor']]) as $f)
            if (str_replace('-', '', pdf_num_prov((string)$f['alb_veh'])) === str_replace('-', '', $num)) { $d['avisos'][] = t('Aquesta factura ja està entrada') . ': ' . trim((string)$f['alb_serie']) . '-' . (int)$f['alb_num'] . ' (' . (int)$f['any'] . ')'; break; }
    json_out(['ok' => 1, 'dades' => $d]);
} catch (Throwable $e) {
    $usu = $e instanceof RuntimeException && !$e instanceof PDOException;   // PDOException també és RuntimeException
    if (!$usu) error_log('erpweb llegirxml: ' . $e->getMessage());
    json_out(['error' => t($usu ? $e->getMessage() : 'No s\'ha pogut llegir la factura electrònica.')]);
}
