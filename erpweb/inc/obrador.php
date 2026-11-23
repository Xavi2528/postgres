<?php
// Proveïdors d'OBRADOR (proveed.g_ob, casella «Obrador» de la fitxa; com FACWIN: «es Obrador»). Normes de l'usuari (24/11/2026):
//   - treballen amb la SÈRIE F obligatòria (fabricació, el seu consum i els seus albarans de compra);
//   - NO poden tenir factures (Factures Rebudes);
//   - CADA PROVEÏDOR (d'obrador o no) treballa amb un MAGATZEM (proveed.g_alm, camp nou): és el de les línies dels seus documents.
declare(strict_types=1);

const SERIE_OBRADOR = 'F';

/** Columna proveed.g_alm (magatzem del proveïdor). Fora de cap transacció (ALTER fa commit). */
function prov_alm_columna(): void {
    if (!empty($_SESSION['prov_alm_ok'])) return;
    try { if (!q1("SHOW COLUMNS FROM proveed LIKE 'g_alm'")) ex('ALTER TABLE proveed ADD COLUMN g_alm INT NULL'); $_SESSION['prov_alm_ok'] = 1; }
    catch (Throwable $e) { error_log('erpweb prov_alm_columna: ' . $e->getMessage()); }
}
/** El proveïdor és d'obrador? Torna [cod, des, alm] o null. */
function prov_obrador(int $prov): ?array {
    if ($prov < 1) return null;
    prov_alm_columna();
    $r = q1('SELECT g_cod, g_des, g_alm FROM proveed WHERE g_cod = ? AND COALESCE(g_ob, 0) = 1', [$prov]);
    return $r ? ['cod' => (int)$r['g_cod'], 'des' => (string)$r['g_des'], 'alm' => (int)($r['g_alm'] ?? 0)] : null;
}
/** Magatzem del proveïdor (0 = no en té). */
function prov_alm(int $prov): int { prov_alm_columna(); return (int)(q1('SELECT g_alm FROM proveed WHERE g_cod = ?', [$prov])['g_alm'] ?? 0); }
/** Proveïdors d'obrador actius (per triar-los amb icones a l'Obrador). */
function prov_obradors(): array {
    prov_alm_columna();
    return array_map(fn($r) => ['c' => (int)$r['g_cod'], 'd' => trim((string)$r['g_des']), 'alm' => (int)($r['g_alm'] ?? 0)],
        q('SELECT g_cod, g_des, g_alm FROM proveed WHERE COALESCE(g_ob, 0) = 1 AND (g_baj IS NULL OR g_baj > CURDATE()) ORDER BY g_des'));
}
