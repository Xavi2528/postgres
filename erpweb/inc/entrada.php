<?php
// ENTRADA PER NÚMERO DE TERMINAL (2.235, 29/11/2026, l'usuari: «vamos a modificar toda la forma de entrar al programa»):
//  - Primera pantalla (entrada.php): «Terminal número» + contrasenya del terminal (4 xifres, la proposa el programa a l'atzar i l'encarregat la pot canviar).
//  - Terminal que no existeix → «Demanar terminal» → avís a l'Oficina; en acceptar-lo (Empresa › Terminal) a l'aparell surt el número i la contrasenya.
//  - Llau mestra a la contrasenya → fitxa del terminal al mateix aparell (Botiga i quina / Obrador / Oficina / Administrador) i entra.
//  - Contrasenya mestra dels terminals (temporal, es canvia quan es vol, icona a Empresa › Terminal): només deixa passar el terminal a treballar.
//  - PC amb «fleca360 Impressió» que ja era aquest terminal: no cal la contrasenya.
//  - El terminal sap on va: Botiga → caixa d'aquella botiga (treballador), Obrador → Obrador (treballador), Oficina → usuari i clau, Administrador → menú general.
declare(strict_types=1);

/** Columnes i taula noves (no fa res si ja hi són). */
function ent_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    terminal_taula(); terminal_sol_taula();
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_clau VARCHAR(10) NULL, ADD COLUMN IF NOT EXISTS em_adm TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_agpc VARCHAR(40) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_taules terminal: ' . $e->getMessage()); }
    try { ex('CREATE TABLE IF NOT EXISTS terminal_cfg (k VARCHAR(30) NOT NULL, v VARCHAR(100) NULL, canviat DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (k)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'); }
    catch (Throwable $e) { error_log('erpweb ent_taules cfg: ' . $e->getMessage()); }
}
/** Xifres a l'atzar ($n xifres). */
function ent_atzar(int $n = 4): string { return str_pad((string)random_int(0, 10 ** $n - 1), $n, '0', STR_PAD_LEFT); }
/** Contrasenya mestra dels terminals (la primera vegada se'n fa una de 6 xifres a l'atzar). */
function ent_mestra_term(): string {
    ent_taules();
    try {
        $v = trim((string)(q1("SELECT v FROM terminal_cfg WHERE k = 'mestra_term'")['v'] ?? ''));
        if ($v === '') { $v = ent_atzar(6); ex("INSERT INTO terminal_cfg (k, v, canviat, per) VALUES ('mestra_term', ?, NOW(), 'automàtic') ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW()", [$v]); }
        return $v;
    } catch (Throwable $e) { error_log('erpweb ent_mestra_term: ' . $e->getMessage()); return ''; }
}
function ent_mestra_term_posar(string $v, string $per): void {
    ent_taules();
    ex("INSERT INTO terminal_cfg (k, v, canviat, per) VALUES ('mestra_term', ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW(), per = VALUES(per)", [$v, mb_substr($per, 0, 40)]);
}
/** On va el terminal: 'adm' (menú general), 'tpv' (caixa), 'obr' (Obrador), 'ofi' (Oficina), '' (no té res marcat). */
function ent_tipus(array $t): string {
    if ((int)($t['em_adm'] ?? 0) === 1) return 'adm';
    if ((int)($t['em_tpv'] ?? 0) === 1) return 'tpv';
    if ((int)($t['em_obr'] ?? 0) === 1 || (int)($t['em_pan'] ?? 0) > 0) return 'obr';
    if ((int)($t['em_ofi'] ?? 0) === 1) return 'ofi';
    return '';
}
/** Adreça on entra (des de la carpeta erpweb/). */
function ent_desti(string $tip): string {
    return ['adm' => '../index.php', 'tpv' => '../tpvweb/entrar.php', 'obr' => 'login.php?m=obrador', 'ofi' => 'login.php?m=oficina'][$tip] ?? '';
}
/** Aquest aparell passa a ser el terminal $t: s'hi apunta l'aparell (els altres aparells en surten) i avui ja no es torna a demanar. */
function ent_marcar(array $t, string $agentPc = ''): string {
    $n = (int)$t['em_ter']; $tip = ent_tipus($t);
    terminal_apuntar($n);
    if ($agentPc !== '') { try { ex('UPDATE terminal SET em_agpc = ? WHERE em_ter = ?', [mb_substr($agentPc, 0, 40), $n]); } catch (Throwable $e) {} }
    $sec = !empty($_SERVER['HTTPS']);
    // fins a mitjanit: l'endemà es torna a demanar (la contrasenya; el número ja surt escrit)
    setcookie('f360_ent', $tip . '.' . $n, ['expires' => strtotime('tomorrow'), 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    setcookie('f360_term', (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    return $tip;
}
/** Desa la fitxa del terminal feta a l'entrada amb la llau mestra. Torna el número de terminal. */
function ent_desar_fitxa(array $p, string $agentPc = ''): int {
    ent_taules();
    $c = (int)($p['num'] ?? 0); if ($c < 1 || $c > 9999) throw new RuntimeException('El número de terminal ha de ser de 1 a 9999.');
    $nom = mb_substr(trim((string)($p['nom'] ?? '')), 0, 20); if ($nom === '') $nom = 'Terminal ' . $c;
    $rep = terminal_nom_repetit($nom, $c); if ($rep) throw new RuntimeException('Ja hi ha un terminal amb aquest nom: ' . $rep['em_ter'] . ' ' . trim((string)$rep['em_des']) . '. Posa-n\'hi un altre.');
    $tip = (string)($p['tip'] ?? ''); if (!in_array($tip, ['tpv', 'obr', 'ofi', 'adm'], true)) throw new RuntimeException('Tria on entra aquest terminal: Botiga, Obrador, Oficina o Administrador.');
    $tieTxt = trim((string)($p['tie'] ?? '')); if ($tip === 'tpv' && $tieTxt === '') throw new RuntimeException('Tria la botiga.');
    $clau = trim((string)($p['clau'] ?? '')); if (!preg_match('/^\d{4,9}$/', $clau)) throw new RuntimeException('La contrasenya del terminal ha de ser de 4 xifres (de 4 a 9).');
    $vell = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]);
    db()->beginTransaction();
    try {
        if (!$vell) ex('INSERT INTO terminal (em_ter, em_emp, em_any) VALUES (?, ?, ?)', [$c, (string)cfg('empresa'), (string)date('Y')]);
        ex('UPDATE terminal SET em_des = ?, em_clau = ?, em_adm = ?, em_ofi = ?, em_obr = ? WHERE em_ter = ?',
           [$nom, $clau, $tip === 'adm' ? 1 : 0, in_array($tip, ['ofi', 'adm'], true) ? 1 : 0, in_array($tip, ['obr', 'adm'], true) ? 1 : 0, $c]);
        if (in_array($tip, ['tpv', 'ofi'], true)) ex('UPDATE terminal SET em_pan = NULL WHERE em_ter = ?', [$c]);   // «Botiga de l'obrador» el faria anar a l'Obrador
        if ($tip === 'tpv' || $tip === 'adm') {
            $tie = $tip === 'adm' ? 0 : (int)$tieTxt;   // l'administrador entra a la caixa de qualsevol botiga
            $jaHi = $vell && (int)($vell['em_tpv'] ?? 0) === 1 && $vell['em_tie'] !== null && (int)$vell['em_tie'] === $tie;
            if (!$jaHi) term_posar_caixa($c, $tie, 0);
        } else ex('UPDATE terminal SET em_tpv = 0 WHERE em_ter = ?', [$c]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if (function_exists('registre')) registre('terminal_fitxa_entrada', 'llau mestra · terminal ' . $c . ' · ' . $tip . ($tip === 'tpv' ? ' botiga ' . (int)$tieTxt : ''));
    return $c;
}
