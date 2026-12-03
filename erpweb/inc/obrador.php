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
/** 2.365 (l'usuari: «tenen una fitxa dels departaments que tenen, es poden donar d'alta a la mateixa fitxa; servirà per a fabricació,
 *  diferents ordres de fabricació o producció»): DEPARTAMENTS de cada obrador (Proveïdors › pestanya Departaments).
 *  Cada departament diu quins grups d'article fa (dep_gart = «1,4,7»; buit = tots): l'Ordre de producció es pot treure per departament.
 *  Fora de cap transacció (CREATE fa commit). */
function obr_dep_taula(): void {
    if (!empty($_SESSION['obr_dep_ok'])) return;
    try { ex('CREATE TABLE IF NOT EXISTS obr_dep (id INT AUTO_INCREMENT PRIMARY KEY, dep_prov INT NOT NULL, dep_cod INT NOT NULL, dep_des VARCHAR(40) NOT NULL DEFAULT \'\',
              dep_gart VARCHAR(255) NOT NULL DEFAULT \'\', KEY (dep_prov, dep_cod)) DEFAULT CHARSET=utf8mb4'); $_SESSION['obr_dep_ok'] = 1; }
    catch (Throwable $e) { error_log('erpweb obr_dep_taula: ' . $e->getMessage()); }
}
/** Departaments d'un obrador (0 = de tots els obradors): [['id','prov','provd','cod','des','gart' => [int...]], ...] */
function obr_deps(int $prov = 0): array {
    obr_dep_taula();
    try {
        $rs = q('SELECT d.id, d.dep_prov, d.dep_cod, d.dep_des, d.dep_gart, p.g_des provd FROM obr_dep d LEFT JOIN proveed p ON p.g_cod = d.dep_prov'
              . ($prov > 0 ? ' WHERE d.dep_prov = ?' : '') . ' ORDER BY p.g_des, d.dep_prov, d.dep_cod', $prov > 0 ? [$prov] : []);
    } catch (Throwable $e) { error_log('erpweb obr_deps: ' . $e->getMessage()); return []; }
    return array_map(fn($r) => ['id' => (int)$r['id'], 'prov' => (int)$r['dep_prov'], 'provd' => trim((string)$r['provd']), 'cod' => (int)$r['dep_cod'], 'des' => trim((string)$r['dep_des']),
        'gart' => array_values(array_filter(array_map('intval', explode(',', (string)$r['dep_gart'])), fn($x) => $x > 0))], $rs);
}
/** Desa els departaments de la fitxa (POST dep[i][id|cod|des|gart[]|x]). Dins de la transacció de la fitxa. */
function obr_deps_desar(int $prov, array $files): void {
    foreach ($files as $r) {
        if (!is_array($r)) continue;
        $id = (int)($r['id'] ?? 0); $des = mb_substr(trim((string)($r['des'] ?? '')), 0, 40); $codi = (int)($r['cod'] ?? 0);
        if (!empty($r['x'])) { if ($id > 0) ex('DELETE FROM obr_dep WHERE id = ? AND dep_prov = ?', [$id, $prov]); continue; }
        if ($id === 0 && $des === '') continue;                                         // fila d'alta buida
        if ($des === '') throw new RuntimeException(t('Departament') . ': ' . t('posa el nom.'));
        if ($codi < 1) $codi = (int)(q1('SELECT COALESCE(MAX(dep_cod), 0) + 1 m FROM obr_dep WHERE dep_prov = ?', [$prov])['m'] ?? 1);
        $ga = implode(',', array_unique(array_filter(array_map('intval', (array)($r['gart'] ?? [])), fn($x) => $x > 0)));
        if ($id > 0) ex('UPDATE obr_dep SET dep_cod = ?, dep_des = ?, dep_gart = ? WHERE id = ? AND dep_prov = ?', [$codi, $des, $ga, $id, $prov]);
        else ex('INSERT INTO obr_dep (dep_prov, dep_cod, dep_des, dep_gart) VALUES (?,?,?,?)', [$prov, $codi, $des, $ga]);
    }
}
/** Obradors actius (per triar-los amb icones), amb el seu magatzem. */
function prov_obradors(): array {
    prov_alm_columna();
    return array_map(fn($r) => ['c' => (int)$r['g_cod'], 'd' => trim((string)$r['g_des']), 'alm' => (int)($r['g_alm'] ?? 0), 'almd' => trim((string)($r['almd'] ?? ''))],
        q('SELECT p.g_cod, p.g_des, p.g_alm, m.g_des almd FROM proveed p LEFT JOIN almacen m ON m.g_cod = p.g_alm
           WHERE ' . SQL_ES_OBRADOR . ' AND (p.g_baj IS NULL OR p.g_baj > CURDATE()) ORDER BY p.g_des'));
}
