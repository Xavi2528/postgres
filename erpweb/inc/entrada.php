<?php
// ENTRADA PER NÚMERO DE TERMINAL (2.235, 29/11/2026, l'usuari: «vamos a modificar toda la forma de entrar al programa»):
//  - Primera pantalla (entrada.php): «Terminal número» + contrasenya del terminal (4 xifres, la proposa el programa a l'atzar i l'encarregat la pot canviar).
//  - Terminal que no existeix → «Demanar terminal» → avís a l'Oficina; en acceptar-lo (Empresa › Terminal) a l'aparell surt el número i la contrasenya.
//  - Llau mestra a la contrasenya → fitxa del terminal al mateix aparell (Botiga i quina / Obrador / Oficina / Administrador) i entra.
//  - Contrasenya mestra dels terminals (temporal, es canvia quan es vol, icona a Empresa › Terminal): només deixa passar el terminal a treballar.
//  - PC amb «fleca360 Impressió» que ja era aquest terminal: no cal la contrasenya.
//  - El terminal sap on va: Botiga → caixa d'aquella botiga (treballador), Obrador → Obrador (treballador), Oficina → usuari i clau, Administrador → menú general.
declare(strict_types=1);
require_once __DIR__ . '/term_clau.php';   // 2.411: llave, pase i huella de l'ordinador (programa fleca360 1.16)

/** Columnes i taula noves (no fa res si ja hi són). */
function ent_taules(): void {
    static $fet = false; if ($fet) return; $fet = true;
    terminal_taula(); terminal_sol_taula(); terminal_subst_col();
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_clau VARCHAR(10) NULL, ADD COLUMN IF NOT EXISTS em_adm TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_agpc VARCHAR(40) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_taules terminal: ' . $e->getMessage()); }
    // 2.270 (01/12/2026, l'usuari: «consultar la definición de pantalla cuando entramos en terminal»): pantalla de l'aparell
    // 2.296 (01/12/2026, l'usuari: «en obrador, en comandes i albarans compra, en la pantalla de nou no salen los proveedores»): la mida es
    // desava a em_pant, que ja era la «Pantalla Compra» (número) → l'Obrador buscava una pantalla «1280» que no existeix. Ara va a em_mida
    // i les em_pant que no són cap pantalla (t15pant) es buiden (llavors es fa servir la pantalla COMPRA, com abans)
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_mida VARCHAR(60) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_taules em_mida: ' . $e->getMessage()); }
    try { ex('UPDATE terminal SET em_pant = NULL WHERE em_pant IS NOT NULL AND em_pant NOT IN (SELECT g_cod FROM t15pant)'); }
    catch (Throwable $e) { error_log('erpweb ent_taules em_pant: ' . $e->getMessage()); }
    // 2.236: «Demanar terminal» diu l'empresa i si és per a Administració
    try { ex('ALTER TABLE terminal_sol ADD COLUMN IF NOT EXISTS emp VARCHAR(6) NULL, ADD COLUMN IF NOT EXISTS adm TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS nova TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS mida VARCHAR(60) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_taules sol: ' . $e->getMessage()); }
    try { ex('CREATE TABLE IF NOT EXISTS terminal_cfg (k VARCHAR(30) NOT NULL, v VARCHAR(100) NULL, canviat DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (k)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'); }
    catch (Throwable $e) { error_log('erpweb ent_taules cfg: ' . $e->getMessage()); }
    // 2.387: em_fix = terminal instal·lat amb el programa fleca360 (aquest ordinador hi entra sol, sense el número ni la contrasenya de cada dia)
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_fix TINYINT(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_taules em_fix: ' . $e->getMessage()); }
    tc_cols();
}
/** 2.387 (04/12/2026, l'usuari: «cangirabent.es/nuevo busco cuántos terminales hay y hago el siguiente» · «lo de pedir el número que sea como lo de
 *  conectarse y si no se puede la llave maestra»): codi de 6 xifres per instal·lar un ordinador nou (Empresa › Terminal), val 30 minuts
 *  (com Botigues Caixa › Connexió tpvwin). terminal_cfg 'codi_inst' = «codi|hora fins». Torna [codi, hora fins]. */
function ent_codi_inst_nou(string $per): array {
    ent_taules();
    $c = ent_atzar(6); $fins = time() + 1800;
    ex("INSERT INTO terminal_cfg (k, v, canviat, per) VALUES ('codi_inst', ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW(), per = VALUES(per)", [$c . '|' . $fins, mb_substr($per, 0, 40)]);
    return [$c, $fins];
}
/** El codi d'instal·lar vigent [codi, hora fins] o null. */
function ent_codi_inst(): ?array {
    ent_taules();
    try { $v = (string)(q1("SELECT v FROM terminal_cfg WHERE k = 'codi_inst'")['v'] ?? ''); } catch (Throwable $e) { return null; }
    if (!preg_match('/^(\d{6})\|(\d+)$/', $v, $m) || (int)$m[2] < time()) return null;
    return [$m[1], (int)$m[2]];
}
/** 2.391: crea (o torna a fer servir) el terminal fix de l'aparell $disp: TPV de la botiga $tie, Obrador o Oficina. Si l'aparell (o el mateix
 *  nom d'ordinador) ja era un terminal del programa, el mateix número; si no, el següent. Torna la fila del terminal. */
/** 2.726: $numF > 0 = aquest número de terminal (instal·lador d'una botiga i un terminal, amb la llave maestra) */
/** 2.732 (l'usuari: «en la tienda máximo 3 terminales por normalidad» · «después se puede modificar en Oficina/Botigues»): màxim de Caixes d'una botiga (terminal_cfg maxter_<botiga>, 3 si no s'ha posat) */
function ent_max_caixes(int $tie): int { ent_taules(); try { $v = q1('SELECT v FROM terminal_cfg WHERE k = ?', ['maxter_' . $tie]); } catch (Throwable $e) { $v = null; } $m = $v ? (int)$v['v'] : 3; return $m > 0 ? $m : 3; }
function ent_max_caixes_desar(int $tie, int $m, string $per = ''): void { ent_taules(); $m = max(1, min(99, $m)); ex("INSERT INTO terminal_cfg (k, v, canviat, per) VALUES (?, ?, NOW(), ?) ON DUPLICATE KEY UPDATE v = VALUES(v), canviat = NOW(), per = VALUES(per)", ['maxter_' . $tie, (string)$m, mb_substr($per, 0, 40)]); }
/** 2.732: abans de fer una Caixa nova d'una botiga: no passar del màxim (la llave maestra sí) i la primera (la mare) ha de ser un ordinador */
function ent_comprova_caixa(int $tie, int $num, string $tipo, bool $mestra): void {
    if ($tie < 1) return;
    $ja = q1('SELECT 1 x FROM terminal WHERE em_ter = ? AND em_tpv = 1 AND em_tie = ?', [$num, $tie]); if ($ja) return;   // ja era Caixa d'aquesta botiga
    $n = (int)(q1('SELECT COUNT(*) n FROM terminal WHERE em_tpv = 1 AND em_tie = ? AND em_ter <> ?', [$tie, $num])['n'] ?? 0); $max = ent_max_caixes($tie);
    if ($n >= $max && !$mestra) throw new RuntimeException('La tienda ' . $tie . ' ya tiene ' . $n . ' Cajas (máximo ' . $max . '). Otra más solo con la llave maestra, o sube el máximo en Oficina › Botigues.');
    if ($n === 0 && $tipo !== '' && !str_starts_with($tipo, 'Ordinador')) throw new RuntimeException('La primera Caja de la tienda (la madre) tiene que ser un ordenador, no una tableta ni un móvil.');
}
function ent_crear_fix(string $disp, string $pc, string $prog, string $tie, string $emp, string $tipo = '', string $ip = '', bool $nova = false, int $numF = 0, bool $mestra = false, string $clauF = '', bool $conserva = false): array {   // 2.851: $conserva = la fitxa ja està feta, no es toca
    ent_taules();
    if (!in_array($prog, ['tpv', 'obr', 'ofi'], true)) throw new RuntimeException('Elige Caja, Obrador u Oficina.');
    $vell = null;
    try { $vell = q1('SELECT * FROM terminal WHERE em_disp = ? AND COALESCE(em_fix, 0) = 1 ORDER BY em_ter LIMIT 1', [$disp]); } catch (Throwable $e) {}
    // 2.521 (l'usuari: «un acceso directo por cada empresa»): $nova = una entrada més del mateix ordinador (programa 1.19): no agafa el terminal de l'altra
    if ($numF > 0 && $numF !== TERM_MESTRE) { $vell = null; try { $vell = q1('SELECT * FROM terminal WHERE em_ter = ?', [$numF]) ?: null; } catch (Throwable $e) {} }
    if ($numF <= 0 && !$vell && !$nova && $pc !== '') { try { $vell = q1('SELECT * FROM terminal WHERE COALESCE(em_fix, 0) = 1 AND UPPER(TRIM(em_pc)) = UPPER(?) ORDER BY em_ter LIMIT 1', [$pc]); } catch (Throwable $e) {} }
    if ($numF > 0 && $numF !== TERM_MESTRE) $num = $numF;
    elseif ($vell) $num = (int)$vell['em_ter'];
    else { $num = (int)(q1('SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM terminal WHERE em_ter <> ?', [TERM_MESTRE])['n'] ?? 1); if ($num === TERM_MESTRE) $num++; }
    if ($prog === 'tpv') ent_comprova_caixa((int)$tie, $num, $tipo, $mestra);   // 2.732
    $nom = $vell ? trim((string)$vell['em_des']) : '';
    if ($nom === '') {
        $nomB = $pc !== '' ? mb_strtoupper($pc) : 'TERMINAL ' . $num;
        if ($prog === 'tpv') $nomB = mb_substr('CAIXA ' . $nomB, 0, 20);
        // 2.732 (l'usuari: «podría ser terminal 1_2 y terminal 1_3 para saber los que hay»): Caixa d'una botiga = CAIXA <botiga>_<número a la botiga>
        if ($prog === 'tpv' && (int)$tie > 0) { for ($tn = 1; $tn <= 99; $tn++) if (!q1('SELECT 1 x FROM terminal WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? AND em_ter <> ?', [(int)$tie, $tn, $num])) break; $nomB = 'CAIXA ' . (int)$tie . '_' . $tn; }
        $nom = $nomB; for ($i = 2; terminal_nom_repetit($nom, $num) && $i < 99; $i++) $nom = mb_substr($nomB, 0, 17) . ' ' . $i;
    }
    $clau = $vell && preg_match('/^\d{4,9}$/', trim((string)$vell['em_clau'])) ? trim((string)$vell['em_clau']) : (preg_match('/^\d{4,9}$/', $clauF) ? $clauF : ent_atzar(4));   // 2.734: la clau escrita a l'instal·lador
    if (!$conserva || !$vell) ent_desar_fitxa(['num' => $num, 'nom' => $nom, 'tip' => $prog, 'tie' => $tie, 'clau' => $clau, 'emp' => $emp]);
    terminal_subst($disp, $num);
    ex('UPDATE terminal SET em_disp = NULL WHERE em_disp = ? AND em_ter <> ?', [$disp, $num]);   // un aparell = un terminal
    ex('UPDATE terminal SET em_fix = 1, em_disp = ?, em_pc = ?, em_agpc = ?, em_tipo = COALESCE(NULLIF(?, \'\'), em_tipo), em_ip = COALESCE(NULLIF(?, \'\'), em_ip) WHERE em_ter = ?',
       [$disp, $pc !== '' ? $pc : null, $pc !== '' ? $pc : null, mb_substr($tipo, 0, 60), mb_substr($ip, 0, 45), $num]);
    // 2.411: instal·lat de nou → fora la clau d'abans; el programa (1.16) dona d'alta la seva en els 15 minuts següents (term_pase.php a=alta)
    ex('UPDATE terminal SET em_pclau = NULL, em_huella = NULL, em_pase_h = NULL, em_pase_fins = NULL, em_pase_act = NULL, em_fixat = ? WHERE em_ter = ?', [date('Y-m-d H:i:s'), $num]);
    return q1('SELECT * FROM terminal WHERE em_ter = ?', [$num]) ?: [];
}
/** 2.391 (04/12/2026, l'usuari: «mejor Oficina da al icono y el terminal entra solo, y salen los usuarios para entrar»): sol·licitud 'INS'
 *  del programa en instal·lar-se, acceptada a l'Oficina (avís «Aparells esperant autorització» › Sí, o Empresa › Terminal). Torna el número. */
function ent_acceptar_ins(array $s): int {
    $u = sol_usos($s); $prog = in_array('TPV', $u, true) ? 'tpv' : (in_array('OBR', $u, true) ? 'obr' : 'ofi');
    $t = ent_crear_fix((string)$s['disp'], trim((string)($s['pc'] ?? '')), $prog, $prog === 'tpv' ? (string)(int)$s['tienda'] : '',
                       (string)preg_replace('/\D/', '', (string)($s['emp'] ?? '')) ?: (string)cfg('empresa'), (string)($s['tipo'] ?? ''), (string)($s['ip'] ?? ''), !empty($s['nova']));
    ex("UPDATE terminal_sol SET estat = 'A', resolt = ?, per = ? WHERE id = ?", [date('Y-m-d H:i:s'), mb_substr((string)($_SESSION['usuari'] ?? ''), 0, 40), (int)$s['id']]);
    registre('terminal_instal', 'terminal ' . (int)$t['em_ter'] . ' ' . trim((string)$t['em_des']) . ' · ' . $prog . ($prog === 'tpv' ? ' botiga ' . (int)$s['tienda'] : '') . ' · acceptat a l\'Oficina');
    return (int)$t['em_ter'];
}
/** El terminal instal·lat amb el programa que és AQUEST aparell (em_fix i em_disp), o null. */
function ent_fix_aparell(): ?array {
    ent_taules();
    try { $t = q1('SELECT * FROM terminal WHERE em_disp = ? AND COALESCE(em_fix, 0) = 1 ORDER BY em_ter LIMIT 1', [disp_token()]); } catch (Throwable $e) { return null; }
    if ($t && tc_te_clau($t) && !tc_pase_ok($t)) return null;   // 2.411: amb llave d'ordinador, només entra sol amb el pase del programa
    return $t && ent_tipus($t) !== '' ? $t : null;
}
/** 2.623: a l'entrada, quina empresa és ('' si la web només en té una). 2.624: i, només als aparells de l'empresa mare, un botó per a cada una de les altres. */
function ent_tria_empresa(string $pag): string {
    try { $l = empw_llista(); } catch (Throwable $e) { error_log('erpweb ent_tria_empresa: ' . $e->getMessage()); return ''; }
    if (count($l) < 2) return '';
    if (!empw_mare()) $l = array_filter($l, fn($e) => $e['v'] === empw_ara());
    $qs = $_GET; unset($qs['w']); $o = '<nav aria-label="Empresa" style="display:flex;flex-wrap:wrap;gap:8px;margin:0 0 12px">';
    foreach ($l as $e) {
        $st = 'font:700 19px system-ui,sans-serif;padding:10px 16px;border-radius:8px;color:#000;text-decoration:none;';
        $o .= $e['v'] === empw_ara() ? '<b aria-current="true" style="' . $st . 'background:#ffe3b0;border:3px solid #c94a05">✔ ' . h($e['nom']) . '</b>'
            : '<a href="' . h($pag . '?' . http_build_query(['w' => $e['v']] + $qs)) . '" style="' . $st . 'background:#fff;border:2px solid #c9a46b">' . h($e['nom']) . '</a>';
    }
    return $o . '</nav>';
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
/** 30/11/2026 (l'usuari: «cuando entramos nos ha de pedir terminal y contraseña»): la caixa i l'Oficina/Obrador passen primer per
 *  l'entrada per número de terminal? terminal_cfg 'entrada_oblig' = '1'/'0'; si no s'ha dit mai: sí a fleca360.com (proves), no a la resta
 *  (cangirabent.es: les botigues reals encara no tenen contrasenyes de terminal). Es canvia a la icona de la clau d'Empresa › Terminal. */
// 2.242 (30/11/2026, l'usuari: «piensa que Can Girabent también está en pruebas»): activada per defecte a tots els dominis
function ent_host_defecte(): string { return '1'; }
/** 2.302 (l'usuari): TERMINAL MESTRE per arreglar coses: número 2528 + llau mestra → Oficina. No pot ser cap terminal de veritat. */
const TERM_MESTRE = 2528;
/** 2.243 (30/11/2026, l'usuari: «en la empresa Riera no se ha creado ningún usuario y no deja entrar, se ha quedado en un bucle; cuando no hay
 *  ningún usuario se tendría de dejar entrar sin contraseña para crear el primero»): empresa acabada de crear. Sense cap terminal no es demana
 *  l'entrada per terminal; sense terminals NI treballadors, a l'Oficina s'entra sense contrasenya per crear el primer treballador. */
function ent_sense_terminals(): bool {
    try { return !q1('SELECT 1 x FROM terminal LIMIT 1'); } catch (Throwable $e) { return true; }
}
function ent_arrencada(): bool {
    // 2.244: n'hi ha prou que no hi hagi cap treballador (a Riera ja s'havia fet el terminal 1 i continuava en bucle); amb terminals,
    // abans ja s'ha passat per l'entrada de terminal i la seva contrasenya
    try { treb_taula(); return !q1('SELECT 1 x FROM trabajo LIMIT 1'); } catch (Throwable $e) { return false; }
}
function ent_obligatoria(): bool {
    if (ent_sense_terminals()) return false;   // 2.243: empresa nova, encara sense terminals
    try { ent_taules(); $v = q1("SELECT v FROM terminal_cfg WHERE k = 'entrada_oblig'"); return ($v ? (string)$v['v'] : ent_host_defecte()) === '1'; }
    catch (Throwable $e) { return false; }
}
/** 30/11/2026 (l'usuari: «no me pide terminal, entra directamente a la tienda»): el pas per l'entrada de terminal val per UNA entrada;
 *  quan el treballador ja és dins, es treu (en sortir, es torna a demanar el terminal i la contrasenya). */
/** 2.241: el tipus del pas d'entrada vàlid ('adm','tpv','obr','ofi') o '' (sense pas, format antic o més vell de 30 minuts). */
function ent_pas(): string {
    return seg_pas()['tip'] ?? '';   // 2.548: signat i lligat a l'aparell (tpvweb/inc/seguretat.php) · 2.254 (l'usuari: «mejor que la contraseña del terminal se desactive a las 12 como lo habías hecho»): fins a mitjanit
}
function ent_consumir(): void {
    // 2.254 (l'usuari: «mejor que la contraseña del terminal se desactive a las 12 como lo habías hecho»): ja no es gasta en entrar; val fins a mitjanit
}
/** 2.608 (08/12/2026, l'usuari: «PDA, móvil o tablet, eso lo decidiremos en el momento que abrimos el terminal, para qué servirá»): columnes de
 *  Treballs a fer: em_flloc lloc (0 = tots), em_fque què rep (C comandes de la Caixa, T treballs, A APPCC), em_fmode P paret / M una persona.
 *  2.609: em_fpos llocs de preparació de les comandes que rep («1,2»; en blanc = tots). */
function ent_fei_cols(): void {
    static $fet = false; if ($fet) return; $fet = true;
    try { q('SELECT em_flloc, em_fque, em_fmode, em_fpos, em_apar FROM terminal LIMIT 1'); return; } catch (Throwable $e) {}
    try { ex('ALTER TABLE terminal ADD COLUMN IF NOT EXISTS em_flloc INT NULL, ADD COLUMN IF NOT EXISTS em_fque VARCHAR(5) NULL, ADD COLUMN IF NOT EXISTS em_fmode CHAR(1) NULL, ADD COLUMN IF NOT EXISTS em_fpos VARCHAR(120) NULL, ADD COLUMN IF NOT EXISTS em_apar CHAR(1) NULL'); }
    catch (Throwable $e) { error_log('erpweb ent_fei_cols: ' . $e->getMessage()); }
}
/** Quin aparell és (08/12/2026, l'usuari: «en la segunda fila: ordenador, PC, tablet, móvil o PDA»): terminal.em_apar. */
const ENT_APARELLS = ['O' => '🖥 Ordinador', 'T' => '📱 Tauleta', 'M' => '📞 Mòbil', 'P' => '📟 PDA'];
/** L'aparell segons el que ha dit el navegador (em_tipo: «Tauleta · Android · Chrome»), o ''. */
function ent_aparell_de(string $tipo): string { foreach (['Ordinador' => 'O', 'Tauleta' => 'T', 'Mòbil' => 'M'] as $n => $k) if (mb_stripos($tipo, $n) === 0) return $k; return ''; }
/** MONITOR DE CUINA O CAFETERIA (l'usuari: es dona d'alta com a Caixa i es diu que és de cuina): un aparell de la paret que només rep les comandes
 *  de la Caixa d'una botiga. Per dins és el mateix terminal de Treballs a fer (em_pda + em_fque = 'C'). */
function ent_es_monitor(array $t): bool {
    return (int)($t['em_pda'] ?? 0) === 1 && trim((string)($t['em_fque'] ?? '')) === 'C' && ($t['em_fmode'] ?? '') !== 'M' && (int)($t['em_flloc'] ?? 0) >= 0;
}
/** 2.769 (14/12/2026, l'usuari: «la pantalla de cocina en Android, entrar directamente al visor»): l'aparell que ja és un MONITOR DE CUINA
 *  (s'hi ha entrat una vegada amb el terminal i la contrasenya, o la llau mestra) hi torna a entrar sol, sense contrasenya, cada dia.
 *  Només ensenya comandes (no ven ni dona dades). Per treure-ho: Sortir del monitor amb la llau mestra (esborra f360_term d'aquest aparell). */
function ent_monitor_aparell(): ?array {
    $n = (int)($_COOKIE['f360_term'] ?? 0); if ($n < 1) return null;
    try { ent_fei_cols(); $t = q1('SELECT * FROM terminal WHERE em_ter = ? AND em_disp = ?', [$n, disp_token()]); } catch (Throwable $e) { return null; }
    if (!$t || ent_tipus($t) !== 'fei' || !ent_es_monitor($t)) return null;
    if (function_exists('tc_bloqueja') && tc_bloqueja($t)) return null;
    return $t;
}
/** On va el terminal: 'adm' (menú general),'tpv' (caixa), 'obr' (Obrador), 'ofi' (Oficina), '' (no té res marcat). */
function ent_tipus(array $t): string {
    if ((int)($t['em_adm'] ?? 0) === 1) return 'adm';
    // 2.486 (l'usuari: «si el terminal és Oficina i té marcat Caixa i Obrador, en sortir anem al menú general per poder anar a Caixa o Obrador»):
    // amb Oficina marcada el terminal és d'Oficina (entra a l'Oficina); Caixa i Obrador s'obren des del menú general
    if ((int)($t['em_ofi'] ?? 0) === 1) return 'ofi';
    if ((int)($t['em_tpv'] ?? 0) === 1) return 'tpv';
    if ((int)($t['em_obr'] ?? 0) === 1 || (int)($t['em_pan'] ?? 0) > 0) return 'obr';
    if ((int)($t['em_ofi'] ?? 0) === 1) return 'ofi';
    if ((int)($t['em_pda'] ?? 0) === 1 && trim((string)($t['em_fque'] ?? '')) !== '') return 'fei';   // 2.608: PDA, mòbil o tauleta de Treballs a fer
    return '';
}
/** Adreça on entra (des de la carpeta erpweb/). */
function ent_desti(string $tip): string {
    return ['adm' => '../index.php', 'tpv' => '../tpvweb/entrar.php', 'obr' => 'login.php?m=obrador', 'ofi' => 'login.php?m=oficina', 'fei' => 'treballs_fer.php'][$tip] ?? '';
}
/** 2.236 (30/11/2026, l'usuari: «ha de pedir empresa y centro de trabajo y número de terminal»): les empreses [codi => «codi - nom»]. */
function ent_empreses(): array {
    $o = [];
    try { foreach (q('SELECT e.em_cod, e.em_nom FROM empresa e JOIN (SELECT em_cod, MAX(em_any) a FROM empresa GROUP BY em_cod) u ON u.em_cod = e.em_cod AND u.a = e.em_any ORDER BY CAST(e.em_cod AS UNSIGNED)') as $r) $o[(string)$r['em_cod']] ??= $r['em_cod'] . ' - ' . trim((string)$r['em_nom']); }
    catch (Throwable $e) { error_log('erpweb ent_empreses: ' . $e->getMessage()); }
    return $o;
}
/** Centres de treball [valor => text]: cada botiga («tpv:N»), Obrador, Oficina i Administració (menú general). */
function ent_centres(array $botigues): array {
    $o = [];
    foreach ($botigues as $b) $o['tpv:' . (int)$b['em_cod']] = '🏪 ' . (int)$b['em_cod'] . ' - ' . trim((string)$b['em_nom']);
    return $o + ['obr' => '🏭 Obrador', 'ofi' => '🏢 Oficina', 'adm' => '⭐ Administració (menú general)'];
}
/** El terminal és d'aquest centre de treball? (botiga: la seva, o un terminal de «Totes les botigues»). */
function ent_centre_ok(array $t, string $cen): bool {
    $tip = ent_tipus($t);
    if (preg_match('/^tpv:(\d+)$/', $cen, $m)) return $tip === 'tpv' && ((int)($t['em_tie'] ?? 0) === 0 || (int)$t['em_tie'] === (int)$m[1]);
    return $tip !== '' && $tip === $cen;
}
/** El centre de treball d'un terminal («tpv:N», 'obr', 'ofi', 'adm' o ''). */
function ent_cen_de(array $t): string { $tip = ent_tipus($t); return $tip === 'tpv' ? 'tpv:' . (int)($t['em_tie'] ?? 0) : $tip; }
/** 2.236: fitxa d'Empresa › Terminal oberta des de l'entrada amb la llau mestra (15 minuts). Torna les dades o null. */
function ent_fitxa_mestra(): ?array {
    $f = $_SESSION['ent_fitxa'] ?? null;
    if (!is_array($f)) return null;
    if (time() - (int)($f['t'] ?? 0) > 900) { $_SESSION = []; header('Location: entrada.php'); exit; }
    return $f;
}
/** Aquest aparell passa a ser el terminal $t: s'hi apunta l'aparell (els altres aparells en surten) i avui ja no es torna a demanar.
 *  2.236: es recorden l'empresa i el centre triats (surten ja escrits l'endemà; l'Oficina entra a aquesta empresa). */
function ent_marcar(array $t, string $agentPc = '', string $emp = '', string $cen = ''): string {
    $n = (int)$t['em_ter']; $tip = ent_tipus($t);
    terminal_apuntar($n);
    if ($agentPc !== '') { try { ex('UPDATE terminal SET em_agpc = ? WHERE em_ter = ?', [mb_substr($agentPc, 0, 40), $n]); } catch (Throwable $e) {} }
    // 2.270: definició de pantalla que envia l'entrada (camp «pant», p. ex. «1280×800 · finestra 1280×690 · tàctil»)
    $pant = preg_replace('/[^0-9×x·,. a-zA-Zàèéíòóú]/u', '', (string)($_POST['pant'] ?? ''));
    if ($pant !== '') { try { ent_taules(); ex('UPDATE terminal SET em_mida = ? WHERE em_ter = ?', [mb_substr($pant, 0, 60), $n]); } catch (Throwable $e) { error_log('erpweb em_mida: ' . $e->getMessage()); } }   // 2.296: em_mida (no em_pant)
    if (empw_ara() !== '') empw_galeta(empw_ara());   // 2.623: l'empresa d'aquest aparell queda dita (la Caixa hi va també)
    $sec = !empty($_SERVER['HTTPS']);
    // 2.241 (30/11/2026, l'usuari: «aun me sale esta pantalla»): el pas val 30 minuts i porta l'hora («tip.num.hora»); les galetes
    // d'abans («tip.num», fins a mitjanit) ja no valen i es torna a demanar el terminal i la contrasenya
    setcookie('f360_ent', seg_pas_fes($tip, $n, disp_token()), ['expires' => strtotime('tomorrow'), 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    // 2.287 (01/12/2026, l'usuari: «cuando salimos de oficina ha de ir al menú de entrada y si no tiene permiso de tienda, obrador estarán desactivados»):
    // què pot obrir aquest terminal al menú general (t = Botiga, o = Oficina, b = Obrador; a = administrador, tot). Només és per pintar els botons:
    // cada programa ja comprova el terminal en entrar.
    $usos = $tip === 'adm' ? 'a' : (((int)($t['em_tpv'] ?? 0) === 1 ? 't' : '') . ((int)($t['em_ofi'] ?? 0) === 1 ? 'o' : '') . (((int)($t['em_obr'] ?? 0) === 1 || (int)($t['em_pan'] ?? 0) > 0) ? 'b' : ''));
    setcookie('f360_usos', $usos, ['expires' => strtotime('tomorrow'), 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    setcookie('f360_term', (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    if ($emp === '') $emp = trim((string)($t['em_emp'] ?? ''));
    if ($emp !== '' && ctype_digit($emp)) { setcookie('f360_emp', $emp, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]); $_COOKIE['f360_emp'] = $emp; }
    if ($cen !== '' && preg_match('/^(tpv:\d+|obr|ofi|adm)$/', $cen)) setcookie('f360_cen', $cen, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $sec]);
    return $tip;
}
/** Desa la fitxa del terminal feta a l'entrada amb la llau mestra. Torna el número de terminal. */
function ent_desar_fitxa(array $p, string $agentPc = ''): int {
    ent_taules();
    $c = (int)($p['num'] ?? 0); if ($c < 1 || $c > 9999) throw new RuntimeException('El número de terminal ha de ser de 1 a 9999.');
    if ($c === TERM_MESTRE) throw new RuntimeException('El ' . TERM_MESTRE . ' és el terminal mestre: tria un altre número.');
    $nom = mb_substr(trim((string)($p['nom'] ?? '')), 0, 20); if ($nom === '') $nom = 'Terminal ' . $c;
    $rep = terminal_nom_repetit($nom, $c); if ($rep) throw new RuntimeException('Ja hi ha un terminal amb aquest nom: ' . $rep['em_ter'] . ' ' . trim((string)$rep['em_des']) . '. Posa-n\'hi un altre.');
    $tip = (string)($p['tip'] ?? ''); if (!in_array($tip, ['tpv', 'obr', 'ofi', 'adm'], true)) throw new RuntimeException('Tria on entra aquest terminal: Botiga, Obrador, Oficina o Administrador.');
    $tieTxt = trim((string)($p['tie'] ?? '')); if ($tip === 'tpv' && $tieTxt === '') throw new RuntimeException('Tria la botiga.');
    $clau = trim((string)($p['clau'] ?? '')); if (!preg_match('/^\d{4,9}$/', $clau)) throw new RuntimeException('La contrasenya del terminal ha de ser de 4 xifres (de 4 a 9).');
    $vell = q1('SELECT * FROM terminal WHERE em_ter = ?', [$c]);
    db()->beginTransaction();
    try {
        $emp = (string)preg_replace('/\D/', '', (string)($p['emp'] ?? '')); if ($emp === '') $emp = (string)cfg('empresa');   // 2.236: l'empresa triada a l'entrada
        if (!$vell) ex('INSERT INTO terminal (em_ter, em_emp, em_any) VALUES (?, ?, ?)', [$c, $emp, (string)date('Y')]);
        else ex('UPDATE terminal SET em_emp = ? WHERE em_ter = ?', [$emp, $c]);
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
