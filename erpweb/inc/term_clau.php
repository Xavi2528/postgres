<?php
// LLAVE, PASE I HUELLA DEL TERMINAL (2.411, 05/12/2026). L'usuari: «el programa en python que controle los terminales ... para tener más
// seguridad» → «ok, 1, 2 i 4 adelante»:
//  1. Llave propia de cada ordinador: el programa fleca360 (1.16) fa una clau secreta i la guarda xifrada amb el Windows (DPAPI: només es pot
//     llegir en aquell ordinador i usuari). En instal·lar-se (instal_term.php, just després de crear el terminal) la passa al servidor
//     (em_pclau) amb la «huella» de l'ordinador (em_huella: MachineGuid, número de sèrie del disc, targeta de xarxa; només els hash).
//  2. Pase del dia: cada vegada que s'obre, el programa signa una petició amb la clau (HMAC) i el servidor li dona un pase de 4 hores
//     (galeta f360_pase, renovada cada 20 minuts mentre el programa és obert). Sense pase, un terminal amb clau NO entra sol (entrada.php).
//  4. Si la huella no és la mateixa (disc canviat, carpeta copiada, Windows clonat) o la clau no lliga, no entra: a l'Oficina surt l'avís
//     parpellejant (terminal_sol tipus 'HUE') «El terminal N ha canviat d'ordinador. Autoritzar?»; Sí = la nova huella/clau queda bona.
declare(strict_types=1);

const TC_PASE_SEG = 4 * 3600;      // el pase dura 4 h (el programa el renova cada 20 min)
const TC_ALTA_SEG = 15 * 60;       // la clau es pot donar d'alta fins a 15 min després de crear el terminal
const TC_MARGE_SEG = 600;          // rellotge de l'ordinador ± 10 min

function tc_cols(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_pclau VARCHAR(64) NULL, ADD COLUMN IF NOT EXISTS em_huella VARCHAR(200) NULL,
              ADD COLUMN IF NOT EXISTS em_fixat DATETIME NULL, ADD COLUMN IF NOT EXISTS em_pase_h CHAR(64) NULL, ADD COLUMN IF NOT EXISTS em_pase_fins DATETIME NULL,
              ADD COLUMN IF NOT EXISTS em_pase_act TINYINT(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb tc_cols terminal: ' . $e->getMessage()); }
    // 2.413 (punt 3, l'usuari: «Sí, bloquéalo»): «Només amb el programa fleca360» (es marca sol quan el terminal rep la llave)
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_nomesprog TINYINT(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb tc_cols terminal: ' . $e->getMessage()); }
    try { terminal_sol_taula(); ex('ALTER TABLE terminal_sol ADD COLUMN IF NOT EXISTS hue VARCHAR(200) NULL, ADD COLUMN IF NOT EXISTS nclau VARCHAR(64) NULL'); }
    catch (Throwable $e) { error_log('erpweb tc_cols sol: ' . $e->getMessage()); }
}
/** La huella que envia el programa: {mg, vol, mac} (hash hex, 0–64), en JSON ordenat. '' si no és vàlida. */
function tc_huella_json($h): string {
    if (!is_array($h)) return '';
    $o = [];
    foreach (['mg', 'vol', 'mac'] as $k) { $v = strtolower((string)($h[$k] ?? '')); if (!preg_match('/^[a-f0-9]{0,64}$/', $v)) return ''; $o[$k] = $v; }
    return $o['mg'] === '' ? '' : (string)json_encode($o);
}
/** Mateix ordinador? El MachineGuid igual i, a més, el disc o la targeta de xarxa iguals. */
function tc_huella_igual(string $a, string $b): bool {
    $x = json_decode($a, true); $y = json_decode($b, true);
    if (!is_array($x) || !is_array($y) || ($x['mg'] ?? '') === '' || !hash_equals((string)$x['mg'], (string)($y['mg'] ?? ''))) return false;
    $ig = fn($k) => ($x[$k] ?? '') !== '' && hash_equals((string)$x[$k], (string)($y[$k] ?? ''));
    return $ig('vol') || $ig('mac');
}
function tc_firma(string $clauHex, string $msg): string { return hash_hmac('sha256', $msg, (string)hex2bin($clauHex)); }
/** El terminal té clau i aquest aparell porta un pase vàlid (galeta f360_pase)? */
function tc_pase_ok(array $t): bool {
    $p = (string)($_COOKIE['f360_pase'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $p) || (string)($t['em_pase_h'] ?? '') === '' || (int)($t['em_pase_act'] ?? 0) !== 1) return false;
    if (strtotime((string)($t['em_pase_fins'] ?? '')) < time()) return false;
    return hash_equals((string)$t['em_pase_h'], hash('sha256', $p));
}
/** Terminal amb clau d'ordinador? (llavors només entra sol amb pase) */
function tc_te_clau(array $t): bool { return preg_match('/^[a-f0-9]{64}$/', (string)($t['em_pclau'] ?? '')) === 1; }
/** 2.413 (punt 3): el terminal és «Només amb el programa» i aquest aparell no porta el pase del programa → no s'hi pot entrar (navegador). */
function tc_bloqueja(array $t): bool { return (int)($t['em_nomesprog'] ?? 0) === 1 && tc_te_clau($t) && !tc_pase_ok($t); }
function tc_bloqueja_txt(array $t): string {
    return sprintf(t('El terminal %d només es pot obrir amb el programa fleca360 del seu ordinador (no des del navegador).'), (int)$t['em_ter']);
}
/** Sol·licitud 'HUE' (una de pendent per terminal): la veu l'Oficina a l'avís parpellejant. */
function tc_demanar(array $t, string $hue, string $nclau, string $pc): void {
    terminal_sol_taula(); tc_cols();
    ex("DELETE FROM terminal_sol WHERE tipus = 'HUE' AND ter_vol = ? AND estat = 'P'", [(int)$t['em_ter']]);
    ex("INSERT INTO terminal_sol (data, tipus, tienda, ter_vol, nom, pc, tipo, ip, disp, estat, hue, nclau) VALUES (?, 'HUE', ?, ?, ?, ?, 'Programa fleca360', ?, ?, 'P', ?, ?)",
       [date('Y-m-d H:i:s'), (int)($t['em_tie'] ?? 0) ?: null, (int)$t['em_ter'], mb_substr(trim((string)$t['em_des']), 0, 20), mb_substr($pc, 0, 40) ?: null,
        mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), (string)($t['em_disp'] ?? '') ?: null, $hue !== '' ? $hue : null, $nclau !== '' ? $nclau : null]);
}
/** Text de l'avís de l'Oficina per a una sol·licitud 'HUE'. */
function tc_text_sol(array $s): string {
    $t = null; try { $t = q1('SELECT em_ter, em_des, em_pclau FROM terminal WHERE em_ter = ?', [(int)$s['ter_vol']]); } catch (Throwable $e) {}
    $qui = (int)$s['ter_vol'] . ' «' . trim((string)($t['em_des'] ?? $s['nom'])) . '»';
    $on = ' (' . t('ordinador') . ' ' . (trim((string)$s['pc']) ?: '?') . ' · IP ' . (string)$s['ip'] . ' · ' . date('d/m H:i', strtotime((string)$s['data'])) . ')';
    if ($t && !tc_te_clau($t)) return sprintf(t('El programa del terminal %s demana la seva llave de seguretat. Autoritzar-lo?'), $qui) . $on;
    return sprintf(t('El terminal %s s\'ha obert en un ordinador diferent o canviat. Autoritzar-lo?'), $qui) . $on;
}
/** Oficina diu Sí: la huella (i la clau nova, si n'hi ha) queden bones. */
function tc_acceptar_sol(array $s): void {
    tc_cols();
    $t = q1('SELECT * FROM terminal WHERE em_ter = ?', [(int)$s['ter_vol']]);
    if (!$t) throw new RuntimeException(t('Aquest terminal ja no existeix.'));
    $nc = (string)($s['nclau'] ?? '');
    if ($nc === '' && !tc_te_clau($t)) throw new RuntimeException(t('A la petició no hi ha cap clau.'));
    ex('UPDATE terminal SET em_pclau = ?, em_huella = COALESCE(?, em_huella), em_pase_h = NULL, em_pase_fins = NULL, em_pase_act = NULL, em_nomesprog = COALESCE(em_nomesprog, 1) WHERE em_ter = ?',
       [$nc !== '' ? $nc : (string)$t['em_pclau'], (string)($s['hue'] ?? '') ?: null, (int)$t['em_ter']]);
    ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$s['id']]);
    registre('terminal_huella', 'terminal ' . (int)$t['em_ter'] . ' · ' . ($nc !== '' ? 'clau nova' : 'huella nova') . ' · ordinador ' . trim((string)$s['pc']) . ' · acceptat a l\'Oficina');
}
