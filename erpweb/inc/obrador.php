<?php
// Proveïdors d'OBRADOR. Normes de l'usuari (24/11/2026):
//   - NOMÉS és obrador el proveïdor que té marcada la casella «Obrador» (proveed.g_ob, com FACWIN) I la SÈRIE F (proveed.cli_serie);
//   - els seus documents (fabricació, consum i albarans de compra) van amb la sèrie F; NO poden tenir factures (Factures Rebudes);
//   - a l'Obrador, primer es tria l'obrador (icones) i després el treballador; Fabricació treballa amb aquest obrador;
//   - CADA PROVEÏDOR (d'obrador o no) treballa amb un MAGATZEM (proveed.g_alm, camp nou): és el de les línies dels seus documents.
declare(strict_types=1);

const SERIE_OBRADOR = 'F';
const SQL_ES_OBRADOR = "COALESCE(p.g_ob, 0) = 1 AND UPPER(TRIM(COALESCE(p.cli_serie, ''))) = 'F'";

/** Columna proveed.g_alm (magatzem del proveïdor). Fora de cap transacció (ALTER fa commit). */
function prov_alm_columna(): void {
    if (!empty($_SESSION['prov_alm_ok'])) return;
    try { if (!q1("SHOW COLUMNS FROM proveed LIKE 'g_alm'")) ex('ALTER TABLE proveed ADD COLUMN g_alm INT NULL'); $_SESSION['prov_alm_ok'] = 1; }
    catch (Throwable $e) { error_log('erpweb prov_alm_columna: ' . $e->getMessage()); }
}
/** El proveïdor és d'obrador (casella Obrador + sèrie F)? Torna [cod, des, alm, almd] o null. */
function prov_obrador(int $prov): ?array {
    if ($prov < 1) return null;
    prov_alm_columna();
    $r = q1('SELECT p.g_cod, p.g_des, p.g_alm, m.g_des almd FROM proveed p LEFT JOIN almacen m ON m.g_cod = p.g_alm WHERE p.g_cod = ? AND ' . SQL_ES_OBRADOR, [$prov]);
    return $r ? ['cod' => (int)$r['g_cod'], 'des' => (string)$r['g_des'], 'alm' => (int)($r['g_alm'] ?? 0), 'almd' => trim((string)($r['almd'] ?? ''))] : null;
}
/** Magatzem del proveïdor (0 = no en té). */
function prov_alm(int $prov): int { prov_alm_columna(); return (int)(q1('SELECT g_alm FROM proveed WHERE g_cod = ?', [$prov])['g_alm'] ?? 0); }
/** Obradors actius (per triar-los amb icones), amb el seu magatzem. */
function prov_obradors(): array {
    prov_alm_columna();
    return array_map(fn($r) => ['c' => (int)$r['g_cod'], 'd' => trim((string)$r['g_des']), 'alm' => (int)($r['g_alm'] ?? 0), 'almd' => trim((string)($r['almd'] ?? ''))],
        q('SELECT p.g_cod, p.g_des, p.g_alm, m.g_des almd FROM proveed p LEFT JOIN almacen m ON m.g_cod = p.g_alm
           WHERE ' . SQL_ES_OBRADOR . ' AND (p.g_baj IS NULL OR p.g_baj > CURDATE()) ORDER BY p.g_des'));
}
