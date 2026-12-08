<?php
// APPCC (25/11/2026, l'usuari: «fes la pantalla d'APPCC»). Com FACWIN (Accp1, Accp2, AccpOb, AccpOb1):
//  - t61apc1: catàleg de tasques (codi, nom; g_ins = instruccions, nou a la web: FACWIN les tenia en fitxers .RTF).
//  - t61apc : configuració per botiga (g_tie; 0 = l'obrador sense botiga): cada quants dies (g_t1), avisar quants dies abans (g_t2),
//             temperatura (g_tem S), matí/tarda (g_mt M/T, buit = tot el dia), dies de la setmana (g_dia1..7 = dl..dg).
//  - t61apc3: les tasques de cada dia (tienda, g_doc). g_est: 1 urgent (vermell), 2 diària (blau), 3 pendent (taronja), 4 informativa (verd).
//             g_sn: C = per fer (si passa la data sense fer-la, queda caducada), S = feta, N = no feta. En fer-la: g_fec, g_hor, g_caj/g_nomj
//             (qui), g_ntem (temperatura), g_com (comentari).
declare(strict_types=1);

const APPCC_EST = [1 => ['Urgent', '#c62828'], 2 => ['Diària', '#1565c0'], 3 => ['Pendent', '#e8650c'], 4 => ['Informativa', '#2e7d32']];
const APPCC_DIES = [1 => 'Dl', 2 => 'Dt', 3 => 'Dc', 4 => 'Dj', 5 => 'Dv', 6 => 'Ds', 7 => 'Dg'];

function appcc_taules(): void {
    static $fet = false; if ($fet || !empty($_SESSION['apc_taules'])) return; $fet = true;   // un cop per sessió (l'ALTER refà la taula)
    $e = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci';
    ex("CREATE TABLE IF NOT EXISTS t61apc1 (id INT NOT NULL AUTO_INCREMENT, g_cod INT NULL, g_nom VARCHAR(27) NULL, g_tex VARCHAR(50) NULL, PRIMARY KEY (id))$e");
    try { ex('ALTER TABLE t61apc1 ADD COLUMN IF NOT EXISTS g_ins TEXT NULL'); } catch (Throwable $x) {}
    ex("CREATE TABLE IF NOT EXISTS t61apc (id INT NOT NULL AUTO_INCREMENT, g_tie INT NULL, g_dep INT NULL, g_tra INT NULL, g_num INT NULL, g_doc INT NULL, g_cod INT NULL,
        g_des VARCHAR(27) NULL, g_t1 DECIMAL(15,2) NULL, g_t2 DECIMAL(15,2) NULL, g_tem VARCHAR(1) NULL, g_mt VARCHAR(1) NULL, g_z VARCHAR(1) NULL, g_tex VARCHAR(50) NULL,
        g_dia1 VARCHAR(1) NULL, g_dia2 VARCHAR(1) NULL, g_dia3 VARCHAR(1) NULL, g_dia4 VARCHAR(1) NULL, g_dia5 VARCHAR(1) NULL, g_dia6 VARCHAR(1) NULL, g_dia7 VARCHAR(1) NULL, PRIMARY KEY (id))$e");
    ex("CREATE TABLE IF NOT EXISTS t61apc3 (tienda SMALLINT NOT NULL, g_doc INT NOT NULL, g_cod INT NULL, g_des VARCHAR(27) NULL, g_feci DATE NULL, g_fecf DATE NULL,
        g_t1 DECIMAL(15,2) NULL, g_t2 DECIMAL(15,2) NULL, g_est VARCHAR(1) NULL, g_sn VARCHAR(1) NULL, g_mt VARCHAR(1) NULL, g_z VARCHAR(1) NULL, g_fec DATE NULL,
        g_caj INT NULL, g_nomj VARCHAR(20) NULL, g_com VARCHAR(40) NULL, g_hor VARCHAR(10) NULL, g_ntem DECIMAL(15,2) NULL, g_dep INT NULL, g_tra INT NULL, g_inci VARCHAR(60) NULL,
        PRIMARY KEY (tienda, g_doc), KEY k_fecf (tienda, g_fecf))$e");
    // els obradors van amb el codi de proveïdor en negatiu: la columna ha de ser INT (la de FACWIN era SMALLINT)
    try { $c = q1("SHOW COLUMNS FROM t61apc3 LIKE 'tienda'"); if ($c && stripos((string)$c['Type'], 'smallint') !== false) ex('ALTER TABLE t61apc3 MODIFY tienda INT NOT NULL'); } catch (Throwable $x) {}
    $_SESSION['apc_taules'] = 1;
}

/** Lloc de l'APPCC d'aquest terminal. Els OBRADORS són els proveïdors amb Obrador i F de fabricació (l'usuari, 25/11/2026): es guarden
 *  amb el codi en negatiu (-codi del proveïdor) perquè no es confonguin amb les botigues. A l'Obrador, el triat en entrar; si no, la
 *  «Botiga de l'obrador» del terminal; si no, 0. */
function appcc_tie_terminal(): int {
    if (!empty($_SESSION['obr'])) return -(int)$_SESSION['obr'];
    $t = terminal_actual(); return (int)($t['em_pan'] ?? 0);
}

/** Llocs: obradors [-codi => '🏭 nom'] i botigues [codi => 'codi · nom']. */
function appcc_botigues(): array {
    $o = [];
    try { if (!function_exists('prov_obradors')) require_once __DIR__ . '/obrador.php'; foreach (prov_obradors() as $x) $o[-$x['c']] = '🏭 ' . $x['d']; } catch (Throwable $e) {}
    try { foreach (q('SELECT em_cod, em_nom FROM t49ten ORDER BY em_cod') as $x) $o[(int)$x['em_cod']] = (int)$x['em_cod'] . ' · ' . trim((string)$x['em_nom']); } catch (Throwable $e) {}
    if (!$o) $o[0] = t('Obrador');
    return $o;
}

/** Crea les tasques que toquen avui i posa al dia els colors (com FACWIN TFrmAppcc.FormCreate / CreaLinApc). */
function appcc_generar(int $tie): void {
    appcc_taules();
    $avui = date('Y-m-d'); $dia = (int)date('N');   // 1 = dilluns ... 7 = diumenge
    foreach (q('SELECT * FROM t61apc WHERE g_tie = ? ORDER BY g_doc, id', [$tie]) as $c) {
        $cod = (int)$c['g_cod']; if ($cod < 1) continue;
        $vives = q('SELECT * FROM t61apc3 WHERE tienda = ? AND g_cod = ? AND g_fecf >= ?', [$tie, $cod, $avui]);
        if (!$vives) {
            $sem = false; foreach (APPCC_DIES as $k => $_) if (($c['g_dia' . $k] ?? '') === 'S') $sem = true;
            if ($sem && ($c['g_dia' . $dia] ?? '') !== 'S') continue;   // dies de la setmana: avui no toca
            $t1 = max(1, (int)$c['g_t1']); $mt = (string)($c['g_mt'] ?? '');
            $est = $sem || $t1 === 1 ? 2 : 4;
            if ($mt !== '' && $t1 <= 1) $est = 1;                       // matí o tarda i diària: urgent
            $doc = (int)(q1('SELECT COALESCE(MAX(g_doc), 0) + 1 n FROM t61apc3 WHERE tienda = ?', [$tie])['n'] ?? 1);
            ex('INSERT INTO t61apc3 (tienda, g_doc, g_cod, g_des, g_feci, g_fecf, g_t1, g_t2, g_est, g_sn, g_mt, g_z) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
               [$tie, $doc, $cod, mb_substr(appcc_nom($c), 0, 27), $avui, $sem ? $avui : date('Y-m-d', strtotime("+" . ($t1 - 1) . " day")), $sem ? null : $t1, $sem ? null : ($c['g_t2'] ?? null),
                (string)$est, 'C', $mt === '' ? 'S' : $mt, $sem ? '1' : '2']);
            continue;
        }
        foreach ($vives as $v) {   // per fer i amb avís: taronja quan falten els dies d'avís, vermell a la meitat
            if ($v['g_sn'] !== 'C' || $v['g_est'] === '2' || (int)$v['g_t2'] <= 0) continue;
            $falten = (int)floor((strtotime((string)$v['g_fecf']) - strtotime($avui)) / 86400);
            if ($falten > (int)$v['g_t2']) continue;
            $nou = $falten <= (int)round((float)$v['g_t2'] / 2) ? '1' : '3';
            if ($nou !== $v['g_est']) ex('UPDATE t61apc3 SET g_est = ? WHERE tienda = ? AND g_doc = ?', [$nou, $tie, (int)$v['g_doc']]);
        }
    }
}
/** Nom de la tasca d'una fila de configuració (el del catàleg si n'hi ha). */
function appcc_nom(array $c): string {
    static $cat = null; if ($cat === null) { $cat = []; try { foreach (q('SELECT g_cod, g_nom FROM t61apc1') as $x) $cat[(int)$x['g_cod']] = trim((string)$x['g_nom']); } catch (Throwable $e) {} }
    return ($cat[(int)$c['g_cod']] ?? '') ?: trim((string)($c['g_des'] ?? '')) ?: ('Tasca ' . (int)$c['g_cod']);
}
/** Tasques per fer ara (sn = C, del matí o de la tarda segons l'hora, amb data final d'avui en endavant). $est: '' = urgents i diàries (com FACWIN), '1'..'4' o 'tot'. */
function appcc_per_fer(int $tie, string $est = ''): array {
    $mt = (int)date('H') >= 15 ? 'T' : 'M';
    $w = "tienda = ? AND g_sn = 'C' AND g_mt IN (?, 'S') AND g_fecf >= ?"; $p = [$tie, $mt, date('Y-m-d')];
    if ($est === '') $w .= " AND g_est NOT IN ('3', '4')"; elseif ($est !== 'tot') { $w .= ' AND g_est = ?'; $p[] = $est; }
    return q("SELECT * FROM t61apc3 WHERE $w ORDER BY g_z, g_est, g_fecf, g_doc", $p);
}
/** Apunta la tasca $doc com a feta (S) o no feta (N). $tr = el treballador que signa (la clau ja s'ha comprovat). Torna el text de l'avís.
 *  2.608: la fan servir appcc.php i Treballs a fer (treballs_fer.php). */
function appcc_fer(int $tie, int $doc, string $sn, string $tem, string $com, array $tr): string {
    $v = q1("SELECT * FROM t61apc3 WHERE tienda = ? AND g_doc = ? AND g_sn = 'C'", [$tie, $doc]);
    if (!$v) throw new RuntimeException(t('Aquesta tasca ja no està per fer.'));
    $tem = str_replace(',', '.', trim($tem)); if ($tem !== '' && !is_numeric($tem)) throw new RuntimeException(t('La temperatura ha de ser un número.'));
    $conf = q1('SELECT g_tem FROM t61apc WHERE g_tie = ? AND g_cod = ? LIMIT 1', [$tie, (int)$v['g_cod']]);
    if (($conf['g_tem'] ?? '') === 'S' && $sn === 'S' && $tem === '') throw new RuntimeException(t('Posa la temperatura.'));
    ex('UPDATE t61apc3 SET g_sn = ?, g_fec = ?, g_hor = ?, g_caj = ?, g_nomj = ?, g_ntem = ?, g_com = ? WHERE tienda = ? AND g_doc = ?',
       [$sn, date('Y-m-d'), date('H:i:s'), (int)$tr['g_cod'], mb_substr(trim((string)$tr['g_des']), 0, 20), $tem === '' ? null : $tem, mb_substr(trim($com), 0, 40) ?: null, $tie, $doc]);
    registre('appcc', ($sn === 'S' ? 'feta' : 'no feta') . ': ' . $v['g_des'] . ($tem !== '' ? ' · ' . $tem . 'º' : '') . ' · ' . $tr['g_des']);
    return ($sn === 'S' ? '✔ ' : '✖ ') . $v['g_des'] . ' · ' . trim((string)$tr['g_des']);
}
/** Treballadors que poden apuntar tasques: els d'obrador (o d'Oficina si no n'hi ha), sense baixa. */
function appcc_treballadors(): array {
    $w = '(g_baja IS NULL OR g_baja > CURDATE())';
    $r = q("SELECT g_cod, g_des FROM trabajo WHERE $w AND (COALESCE(g_ob, 0) = 1 OR COALESCE(g_tpv, 0) = 1) ORDER BY g_des");
    return $r ?: q("SELECT g_cod, g_des FROM trabajo WHERE $w ORDER BY g_des");
}
