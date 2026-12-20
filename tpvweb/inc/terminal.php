<?php
// Terminals, botiga i calaix, com el tpvwin:
//  - Cada dispositiu (navegador) és un terminal amb el seu número (EM_CTA de T51EMP al tpvwin, es grava a T24CIE.NUM_PEND).
//  - Cada calaix té el seu Z obert (al tpvwin, el T23SAL és local de cada ordinador). Terminals amb el mateix calaix comparteixen Z.
//  - "Sense Tancament de Caixa (1 Z)" (EM_RCIE): el terminal fa servir el Z del terminal mare (servidor) i no pot tancar caixa
//    ni canviar torn/calaix; tampoc enviar ni rebre dades (al tpvwin, només el servidor).
//  - El número de Z és únic per a tots: el següent és el darrer de T24CIE + 1.
declare(strict_types=1);

const TERM_COOKIE = 'tpv_term';
/** Galeta del terminal: amb multiempresa, una per botiga (un mateix navegador pot ser terminal de botigues diferents). */
function term_cookie(): string { return es_multi() ? TERM_COOKIE . '_' . (int)($_SESSION['tienda_id'] ?? 0) : TERM_COOKIE; }

function term_tablas(): void {
    static $hecho = false; if ($hecho) return; $hecho = true;
    $e = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    try { db()->query('SELECT 1 FROM tpw_term LIMIT 1'); }
    catch (Throwable $x) {
        try {
            db()->exec("CREATE TABLE tpw_term (ter_cod INT NOT NULL PRIMARY KEY, ter_nom VARCHAR(20) NULL, ter_ser SMALLINT NULL, ter_cal INT NULL, ter_rcie SMALLINT NULL)$e");
            ex('INSERT INTO tpw_term (ter_cod, ter_nom, ter_ser, ter_cal, ter_rcie) VALUES (1, ?, 1, 1, 0)', [mb_substr((string)cfg('terminal'), 0, 20)]);
        } catch (Throwable $x2) {}
    }
    try { db()->query('SELECT num_cal FROM t23sal LIMIT 1'); }
    catch (Throwable $x) { try { db()->exec('ALTER TABLE t23sal ADD num_cal INT NULL'); } catch (Throwable $x2) {} }   // calaix del Z obert (NULL = 1)
}

/** Tots els terminals d'aquesta botiga. Botiga directa: de la fitxa ÚNICA de terminals de l'Oficina (Empresa > Terminal). */
function term_lista(bool $refrescar = false): array {
    static $l = null; if ($l !== null && !$refrescar) return $l;
    if (($T = term_oficina()) !== '') {
        try { return $l = q("SELECT em_tnum ter_cod, em_des ter_nom, em_tser ter_ser, em_cal ter_cal, em_rcie ter_rcie, em_ter, em_pc ter_pc, em_tipo ter_tipo, em_ip ter_ip, em_ult ter_ult, em_disp ter_disp
                             FROM $T WHERE em_tpv = 1 AND (em_tie = ? OR em_tie = 0) ORDER BY em_tnum", [(int)($_SESSION['tienda_cod'] ?? 0)]); }   // em_tie 0 = totes les botigues
        catch (Throwable $e) { error_log('tpvweb term_lista oficina: ' . $e->getMessage()); return $l = []; }
    }
    term_tablas(); try { return $l = q('SELECT * FROM tpw_term ORDER BY ter_cod'); } catch (Throwable $e) { return $l = []; }
}

// ---- Fitxa única de terminals (20/11/2026): tot es configura a l'Oficina. La botiga directa llegeix els seus terminals de
//      `<base empresa>`.terminal (em_tpv = 1, em_tie = botiga, em_tnum = número dins la botiga) i hi apunta l'aparell.
//      La primera vegada hi passa els que tenia a tpw_term (i l'aparell de tpw_termx). Les botigues amb base pròpia segueixen amb tpw_term.
/** Taula de terminals de l'Oficina per a aquesta botiga directa, o '' si la botiga no és directa. */
function term_oficina(): string {
    static $t = null; if ($t !== null) return $t;
    $t = '';
    if (!function_exists('directa_oficina') || !directa_oficina() || ($B = base_empresa()) === '') return $t;
    $T = "`$B`.terminal";
    try { db()->query("SELECT em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc, em_tipo, em_ip, em_ult, em_disp FROM $T LIMIT 1"); }
    catch (Throwable $e) {
        try {   // la taula o les columnes noves encara no hi són (l'Oficina també les crea en obrir Empresa > Terminal)
            db()->exec("CREATE TABLE IF NOT EXISTS $T (em_ter INT NOT NULL, em_des VARCHAR(20) NULL, em_any VARCHAR(5) NULL, em_emp VARCHAR(4) NULL, em_ac TINYINT(1) NULL, em_pan INT NULL, em_bal INT NULL, em_port INT NULL,
                em_prov INT NULL, em_ser VARCHAR(1) NULL, em_ser1 VARCHAR(1) NULL, em_usu VARCHAR(40) NULL, em_pre TINYINT(1) NULL, em_imp TINYINT(1) NULL, em_pda TINYINT(1) NULL, em_pant INT NULL, em_pantf INT NULL,
                em_fab INT NULL, em_alm INT NULL, em_lib INT NULL, PRIMARY KEY (em_ter)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            db()->exec("ALTER TABLE $T ADD COLUMN IF NOT EXISTS em_ofi TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tpv TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_tie INT NULL,
                ADD COLUMN IF NOT EXISTS em_tnum INT NULL, ADD COLUMN IF NOT EXISTS em_cal INT NULL, ADD COLUMN IF NOT EXISTS em_tser TINYINT(1) NULL, ADD COLUMN IF NOT EXISTS em_rcie TINYINT(1) NULL,
                ADD COLUMN IF NOT EXISTS em_pc VARCHAR(40) NULL, ADD COLUMN IF NOT EXISTS em_tipo VARCHAR(60) NULL, ADD COLUMN IF NOT EXISTS em_ip VARCHAR(45) NULL,
                ADD COLUMN IF NOT EXISTS em_ult DATETIME NULL, ADD COLUMN IF NOT EXISTS em_disp VARCHAR(32) NULL");
        } catch (Throwable $e2) { error_log('tpvweb term_oficina: ' . $e2->getMessage()); return $t; }
    }
    $t = $T;
    term_oficina_passar($T, $B);
    return $t;
}
/** Si la fitxa de l'Oficina encara no té cap terminal d'aquesta botiga, hi passa els de tpw_term (o en crea l'1, terminal mare). */
function term_oficina_passar(string $T, string $B): void {
    $tie = (int)($_SESSION['tienda_cod'] ?? 0); if ($tie < 1) return;
    try {
        // Només UNA vegada per botiga (21/11/2026): si a l'Oficina se n'esborren tots els terminals, no es tornen a copiar
        $M = "`$B`.terminal_migrat";
        db()->exec("CREATE TABLE IF NOT EXISTS $M (tienda INT NOT NULL, data DATETIME NULL, PRIMARY KEY (tienda)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        if (q1("SELECT 1 x FROM $T WHERE em_tpv = 1 AND em_tie = ?", [$tie])) { ex("INSERT IGNORE INTO $M (tienda, data) VALUES (?, NOW())", [$tie]); return; }
        if (q1("SELECT 1 x FROM $M WHERE tienda = ?", [$tie])) return;   // ja es va fer: els terminals nous es demanen i s'autoritzen a l'Oficina
        ex("INSERT IGNORE INTO $M (tienda, data) VALUES (?, NOW())", [$tie]);
        $vells = []; try { $vells = q('SELECT * FROM tpw_term ORDER BY ter_cod'); } catch (Throwable $e) {}
        if (!$vells) $vells = [['ter_cod' => 1, 'ter_nom' => (string)cfg('terminal'), 'ter_ser' => 1, 'ter_cal' => 1, 'ter_rcie' => 0]];
        $nb = trim((string)($_SESSION['tienda_nom'] ?? ''));
        foreach ($vells as $v) {
            $x = []; try { $x = q1("SELECT * FROM `$B`.tpw_termx WHERE tienda = ? AND ter_cod = ?", [$tie, (int)$v['ter_cod']]) ?? []; } catch (Throwable $e) {}
            $n = (int)(q1("SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM $T")['n'] ?? 1);
            $nom = trim((string)$v['ter_nom']) !== '' ? (string)$v['ter_nom'] : ($nb !== '' ? $nb : 'Botiga ' . $tie) . ' ' . (int)$v['ter_cod'];
            ex("INSERT INTO $T (em_ter, em_des, em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc, em_tipo, em_ip, em_ult, em_disp) VALUES (?,?,1,?,?,?,?,?,?,?,?,?,?)",
               [$n, mb_substr($nom, 0, 20), $tie, (int)$v['ter_cod'], max(1, (int)$v['ter_cal']), (int)$v['ter_ser'] === 1 ? 1 : 0, (int)$v['ter_rcie'] === 1 ? 1 : 0,
                $x['ter_pc'] ?? null, $x['ter_tipo'] ?? null, $x['ter_ip'] ?? null, $x['ter_ult'] ?? null, $x['ter_disp'] ?? null]);
        }
    } catch (Throwable $e) { error_log('tpvweb term_oficina_passar: ' . $e->getMessage()); }
}
/** Dona d'alta un terminal nou d'aquesta botiga (calaix del terminal mare, sense tancament de caixa). Torna el número dins la botiga. */
function term_alta(string $nom, string $pc = ''): int {
    $mare = term_mare(); $cal = max(1, (int)($mare['ter_cal'] ?? 1));
    if (($T = term_oficina()) !== '') {
        $tie = (int)($_SESSION['tienda_cod'] ?? 0);
        $tn = (int)(q1("SELECT COALESCE(MAX(em_tnum), 0) + 1 n FROM $T WHERE em_tpv = 1 AND em_tie = ? AND em_tnum < 90", [$tie])['n'] ?? 1);   // 90-99: reservats per als de totes les botigues
        if ($tn > 99) throw new RuntimeException('Ja hi ha 99 terminals en aquesta botiga.');
        $n = (int)(q1("SELECT COALESCE(MAX(em_ter), 0) + 1 n FROM $T")['n'] ?? 1);
        $primer = !q1("SELECT 1 x FROM $T WHERE em_tpv = 1 AND em_tie = ?", [$tie]);   // la primera caixa de la botiga és la mare (i tanca caixa)
        // Un aparell = UN terminal amb diversos usos (21/11/2026): si aquest aparell ja és un terminal (p. ex. d'Oficina) que encara
        // no és caixa de cap botiga, s'hi afegeix «Caixa de botiga» en lloc de fer-ne un altre
        $meu = q1("SELECT em_ter FROM $T WHERE em_disp = ? AND COALESCE(em_tpv, 0) = 0 ORDER BY em_ter LIMIT 1", [disp_token()]);
        if ($meu) {
            ex("UPDATE $T SET em_tpv = 1, em_tie = ?, em_tnum = ?, em_cal = ?, em_tser = ?, em_rcie = ?, em_pc = COALESCE(em_pc, ?) WHERE em_ter = ?",
               [$tie, $tn, $primer ? 1 : $cal, $primer ? 1 : 0, $primer ? 0 : 1, $pc !== '' ? mb_substr($pc, 0, 40) : null, (int)$meu['em_ter']]);
            term_lista(true);
            return $tn;
        }
        // 3.22 (l'usuari: «vigilar si el nom ja existeix, per no confondre»): alta automàtica amb un nom que no tingui cap altre terminal (« 2», « 3»...)
        $nom = mb_substr(trim($nom), 0, 20) ?: 'Terminal ' . $n;
        for ($i = 2, $base = $nom; $i < 100 && q1("SELECT 1 x FROM $T WHERE UPPER(TRIM(em_des)) = UPPER(?)", [$nom]); $i++) $nom = mb_substr($base, 0, 20 - strlen(' ' . $i)) . ' ' . $i;
        ex("INSERT INTO $T (em_ter, em_des, em_tpv, em_tie, em_tnum, em_cal, em_tser, em_rcie, em_pc) VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?)", [$n, mb_substr($nom, 0, 20), $tie, $tn, $primer ? 1 : $cal, $primer ? 1 : 0, $primer ? 0 : 1, $pc !== '' ? mb_substr($pc, 0, 40) : null]);
        term_lista(true);
        return $tn;
    }
    $tn = (int)(q1('SELECT COALESCE(MAX(ter_cod), 0) + 1 m FROM tpw_term')['m'] ?? 1);
    if ($tn > 99) throw new RuntimeException('Ja hi ha 99 terminals.');
    ex('INSERT INTO tpw_term (ter_cod, ter_nom, ter_ser, ter_cal, ter_rcie) VALUES (?, ?, 0, ?, 1)', [$tn, mb_substr($nom, 0, 20), $cal]);
    term_lista(true);
    if ($pc !== '') termx_desar($tn, ['ter_pc' => mb_substr($pc, 0, 40)]);
    return $tn;
}

/** El terminal mare (servidor): el primer marcat, o el primer de la llista. */
function term_mare(): array {
    $l = term_lista();
    foreach ($l as $t) if ((int)$t['ter_ser'] === 1) return $t;
    return $l[0] ?? ['ter_cod' => 1, 'ter_nom' => (string)cfg('terminal'), 'ter_ser' => 1, 'ter_cal' => 1, 'ter_rcie' => 0];
}

/** El terminal d'aquest dispositiu (galeta). Sense galeta, o si ja no existeix, és el terminal mare. */
function term_actual(): array {
    static $t = null; if ($t !== null) return $t;
    $n = term_assignat();
    if ($n) foreach (term_lista() as $x) if ((int)$x['ter_cod'] === $n) return $t = $x;
    return $t = term_mare();
}

// ---- Aparells (20/11/2026): cada aparell (ordinador, tauleta, mòbil) ha de ser un terminal amb la seva fitxa. Així a cada
//      línia de tiquet (tpv_term) i a la capçalera (tpv_win) queda de quin aparell s'ha fet, encara que s'entri amb el mateix codi.
//      L'aparell es reconeix per una galeta pròpia (tpv_disp, a l'atzar). Un terminal = un aparell: si un altre aparell agafa
//      el terminal, el primer l'ha de tornar a triar. El navegador no deixa llegir el nom de l'ordinador: s'escriu a la fitxa.
//      Dades a tpw_termx (amb la botiga directa, a la base de l'empresa amb el codi de botiga).
const DISP_COOKIE = 'tpv_disp';

/** Taula de les dades dels aparells (la crea si no hi és). '' si no es pot fer servir. */
function termx_t(): string {
    static $t = null; if ($t !== null) return $t;
    $B = function_exists('directa_oficina') && directa_oficina() ? base_empresa() : '';
    $t = $B !== '' ? "`$B`.tpw_termx" : 'tpw_termx';
    try { db()->query("SELECT 1 FROM $t LIMIT 1"); }
    catch (Throwable $e) {
        try {
            $eng = cfg('driver') === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
            db()->exec("CREATE TABLE $t (tienda INT NOT NULL DEFAULT 0, ter_cod INT NOT NULL, ter_pc VARCHAR(40) NULL, ter_tipo VARCHAR(60) NULL, ter_ip VARCHAR(45) NULL,
                        ter_ult DATETIME NULL, ter_disp VARCHAR(32) NULL, PRIMARY KEY (tienda, ter_cod))$eng");
        } catch (Throwable $e2) { error_log('tpvweb tpw_termx: ' . $e2->getMessage()); $t = ''; }
    }
    return $t;
}
function termx_tienda(): int { return function_exists('directa_oficina') && directa_oficina() ? (int)($_SESSION['tienda_cod'] ?? 0) : 0; }
/** Dades dels aparells de cada terminal: [ter_cod => fila]. */
function termx_tots(): array {
    if (term_oficina() !== '') { $o = []; foreach (term_lista() as $x) $o[(int)$x['ter_cod']] = $x; return $o; }   // fitxa de l'Oficina
    static $r = null; if ($r !== null) return $r;
    $r = []; $t = termx_t(); if ($t === '') return $r;
    try { foreach (q("SELECT * FROM $t WHERE tienda = ?", [termx_tienda()]) as $x) $r[(int)$x['ter_cod']] = $x; } catch (Throwable $e) {}
    return $r;
}
/** Desa dades de l'aparell d'un terminal (crea la fila si cal). */
function termx_desar(int $cod, array $camps): void {
    if (!$camps) return;
    if (($T = term_oficina()) !== '') {   // fitxa de l'Oficina: ter_pc -> em_pc, ter_tipo -> em_tipo...
        try {
            $set = implode(', ', array_map(fn($c) => 'em_' . substr($c, 4) . ' = ?', array_keys($camps)));
            ex("UPDATE $T SET $set WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ?", array_merge(array_values($camps), [(int)($_SESSION['tienda_cod'] ?? 0), $cod]));
            term_lista(true);
        } catch (Throwable $e) { error_log('tpvweb termx_desar oficina: ' . $e->getMessage()); }
        return;
    }
    $t = termx_t(); if ($t === '') return;
    try {
        if (!q1("SELECT 1 x FROM $t WHERE tienda = ? AND ter_cod = ?", [termx_tienda(), $cod])) ex("INSERT INTO $t (tienda, ter_cod) VALUES (?, ?)", [termx_tienda(), $cod]);
        $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($camps)));
        ex("UPDATE $t SET $set WHERE tienda = ? AND ter_cod = ?", array_merge(array_values($camps), [termx_tienda(), $cod]));
    } catch (Throwable $e) { error_log('tpvweb termx_desar: ' . $e->getMessage()); }
}
/** Identificador d'aquest aparell (galeta per a 10 anys; si no en té, se li'n dona un). */
function disp_token(): string {
    static $k = null; if ($k !== null) return $k;
    $k = (string)($_COOKIE[DISP_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $k)) {
        $k = bin2hex(random_bytes(16));
        if (!headers_sent()) setcookie(DISP_COOKIE, $k, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
        $_COOKIE[DISP_COOKIE] = $k;
    }
    return $k;
}
/** Tipus d'aparell segons el navegador: "Tauleta · Android · Chrome". */
function aparell_tipus(): string {
    $u = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('/iPad|Tablet|Tab\b|SM-T|Nexus 7|Nexus 10|KF[A-Z]{2}/i', $u) || (stripos($u, 'Android') !== false && stripos($u, 'Mobile') === false)) $tip = 'Tauleta';
    elseif (preg_match('/Mobile|iPhone|iPod|Android/i', $u)) $tip = 'Mòbil';
    else $tip = 'Ordinador';
    $so = preg_match('/Windows/i', $u) ? 'Windows' : (preg_match('/Android/i', $u) ? 'Android' : (preg_match('/iPhone|iPad|iPod/i', $u) ? 'iOS' : (preg_match('/Mac OS/i', $u) ? 'Mac' : (preg_match('/CrOS/i', $u) ? 'ChromeOS' : (preg_match('/Linux/i', $u) ? 'Linux' : '')))));
    $nav = preg_match('/Edg\//', $u) ? 'Edge' : (preg_match('/OPR\//', $u) ? 'Opera' : (preg_match('/Firefox\//', $u) ? 'Firefox' : (preg_match('/Chrome\//', $u) ? 'Chrome' : (preg_match('/Safari\//', $u) ? 'Safari' : ''))));
    return implode(' · ', array_filter([$tip, $so, $nav]));
}
// ---- Registre d'activitat (20/11/2026): taula `registre` de la base de l'empresa (la mateixa que l'Oficina, app TPV), o de la base
//      pròpia de la botiga si no és directa. Entrades, sortides, cada desar i cada acció de la caixa que escriu (POST a l'API).
function registre_t(): string {
    static $t = null; if ($t !== null) return $t;
    $B = function_exists('directa_oficina') && directa_oficina() ? base_empresa() : '';
    $t = $B !== '' ? "`$B`.registre" : 'registre';
    if (cfg('driver') !== 'mysql') return $t = '';
    try { db()->exec("CREATE TABLE IF NOT EXISTS $t (id BIGINT NOT NULL AUTO_INCREMENT, data DATETIME NOT NULL, app VARCHAR(4) NULL, tienda INT NULL, terminal INT NULL,
              aparell VARCHAR(12) NULL, ip VARCHAR(45) NULL, treb INT NULL, usuari VARCHAR(40) NULL, accio VARCHAR(40) NULL, detall VARCHAR(255) NULL,
              PRIMARY KEY (id), KEY k_data (data), KEY k_term (tienda, terminal, data)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); }
    catch (Throwable $e) { error_log('tpvweb registre: ' . $e->getMessage()); $t = ''; }
    return $t;
}
/** Apunta una acció de la caixa (mai fa fallar res). $caixer = codi de la dependenta, si se sap. */
function registre_tpv(string $accio, string $detall = '', ?int $caixer = null): void {
    $t = registre_t(); if ($t === '') return;
    try {
        $us = (string)($_SESSION['usuario_nom'] ?? ($_SESSION['ok'] ?? '' ? 'admin' : ''));
        ex("INSERT INTO $t (data, app, tienda, terminal, aparell, ip, treb, usuari, accio, detall) VALUES (?, 'TPV', ?, ?, ?, ?, ?, ?, ?, ?)",
           [date('Y-m-d H:i:s'), (int)($_SESSION['tienda_cod'] ?? 0) ?: null, term_assignat() ?: null, substr(disp_token(), 0, 12), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            $caixer, mb_substr($us, 0, 40) ?: null, mb_substr($accio, 0, 40), mb_substr($detall, 0, 255) ?: null]);
        if (random_int(1, 1000) === 1) ex("DELETE FROM $t WHERE data < DATE_SUB(NOW(), INTERVAL 3 YEAR) LIMIT 5000");
    } catch (Throwable $e) { error_log('tpvweb registre: ' . $e->getMessage()); }
}
/** USUARIS ACTIUS (22/11/2026): la caixa apunta la seva sessió a la taula `actius` de la base de l'empresa (com a molt un cop per minut),
 *  perquè a l'Oficina (Treballadors > Usuaris actius) es vegi qui està connectat. Mateixa taula que erpweb (inc/app.php actius_taula). */
function actius_t(): string {
    static $t = null; if ($t !== null) return $t;
    if (cfg('driver') !== 'mysql') return $t = '';
    $B = function_exists('directa_oficina') && directa_oficina() ? base_empresa() : '';
    $t = $B !== '' ? "`$B`.actius" : 'actius';
    try { db()->exec("CREATE TABLE IF NOT EXISTS $t (clau CHAR(16) NOT NULL, app VARCHAR(4) NOT NULL, tienda INT NULL, terminal INT NULL, treb INT NULL, usuari VARCHAR(40) NULL,
              aparell VARCHAR(60) NULL, ip VARCHAR(45) NULL, entrada DATETIME NOT NULL, ult DATETIME NOT NULL, PRIMARY KEY (clau), KEY k_ult (ult)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"); }
    catch (Throwable $e) { error_log('tpvweb actius: ' . $e->getMessage()); $t = ''; }
    return $t;
}
/** Torna false si aquesta sessió l'ha tancada una altra entrada del mateix usuari (25/11/2026: un usuari només pot ser dins una vegada,
 *  a la caixa, l'Oficina o l'Obrador; en entrar en un altre lloc es pot tancar aquesta). Es mira a cada petició (és la clau primària). */
function actiu_tpv(): bool {
    if (empty($_SESSION['ok'])) return true;
    $t = actius_t(); if ($t === '') return true;
    if (!empty($_SESSION['act_dins']) && !empty($_SESSION['act_id'])) {
        try { if (!q1("SELECT 1 x FROM $t WHERE clau = ?", [$_SESSION['act_id']])) return false; } catch (Throwable $e) {}
    }
    if ((int)($_SESSION['act_vist'] ?? 0) > time() - 60) return true;
    $_SESSION['act_vist'] = time();
    $_SESSION['act_id'] ??= bin2hex(random_bytes(8));
    try {
        ex("INSERT INTO $t (clau, app, tienda, terminal, treb, usuari, aparell, ip, entrada, ult) VALUES (?, 'TPV', ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE tienda = VALUES(tienda), terminal = VALUES(terminal), treb = VALUES(treb), usuari = VALUES(usuari), aparell = VALUES(aparell), ip = VALUES(ip), ult = NOW()",
           [$_SESSION['act_id'], (int)($_SESSION['tienda_cod'] ?? 0) ?: null, term_assignat() ?: null, !empty($_SESSION['treb_cod']) ? (int)$_SESSION['treb_cod'] : null,
            mb_substr((string)($_SESSION['usuario_nom'] ?? ''), 0, 40) ?: null, mb_substr(aparell_tipus(), 0, 60), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
        $_SESSION['act_dins'] = 1;
    } catch (Throwable $e) { error_log('tpvweb actius: ' . $e->getMessage()); }
    return true;
}
function actiu_tpv_treure(): void {
    if (empty($_SESSION['act_id']) || ($t = actius_t()) === '') return;
    try { ex("DELETE FROM $t WHERE clau = ?", [$_SESSION['act_id']]); } catch (Throwable $e) {}
}
/** Cada POST (pantalles i API): què, la pantalla o l'acció, i la dependenta si la porta. */
function registre_tpv_post(bool $api): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    if ($api && in_array($_GET['a'] ?? '', ['apr_mare', 'apr_posa'], true)) return;   // 5.101: un cada segon, no és cap acció de ningú
    $pg = basename($_SERVER['SCRIPT_NAME'] ?? ''); $caj = null; $det = '';
    if ($api) {
        $in = json_decode((string)file_get_contents('php://input'), true); $in = is_array($in) ? $in : $_POST;
        foreach (['caj', 'cajero', 'tra'] as $k) if (isset($in[$k]) && is_scalar($in[$k]) && ctype_digit((string)$in[$k])) { $caj = (int)$in[$k]; break; }
        foreach (['doc', 'z', 'cli', 'total', 'tot'] as $k) if (isset($in[$k]) && is_scalar($in[$k])) $det .= " $k=" . mb_substr((string)$in[$k], 0, 15);
        registre_tpv('api:' . mb_substr((string)($_GET['a'] ?? ''), 0, 30), trim($det), $caj);
        return;
    }
    $q = (string)($_SERVER['QUERY_STRING'] ?? '');
    registre_tpv('desar', $pg . ($q !== '' ? '?' . mb_substr($q, 0, 60) : '') . ' · ' . count(array_filter(array_keys($_POST), fn($k) => $k !== 'csrf' && $k !== 'maestra')) . ' camps');
}
/** Aquest aparell és un terminal de caixa de «Totes les botigues» (fitxa de l'Oficina, em_tie = 0). */
function term_totes_botigues(): bool {
    if (($T = term_oficina()) === '') return false;
    try { return (bool)q1("SELECT 1 x FROM $T WHERE em_disp = ? AND em_tpv = 1 AND em_tie = 0", [disp_token()]); } catch (Throwable $e) { return false; }
}
/** Sol·licituds d'alta d'aparells (base de l'empresa, les autoritza l'Oficina a Empresa > Terminal). '' si la botiga no és directa. */
function term_sol_t(): string {
    static $t = null; if ($t !== null) return $t;
    $t = ''; if (term_oficina() === '' || ($B = base_empresa()) === '') return $t;
    try { db()->exec("CREATE TABLE IF NOT EXISTS `$B`.terminal_sol (id INT NOT NULL AUTO_INCREMENT, data DATETIME NULL, tipus VARCHAR(10) NULL, tienda INT NULL, ter_vol INT NULL,
              nom VARCHAR(20) NULL, pc VARCHAR(40) NULL, tipo VARCHAR(60) NULL, ip VARCHAR(45) NULL, disp VARCHAR(32) NULL, usuari VARCHAR(40) NULL,
              estat CHAR(1) NULL, resolt DATETIME NULL, per VARCHAR(40) NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
          $t = "`$B`.terminal_sol"; } catch (Throwable $e) { error_log('tpvweb terminal_sol: ' . $e->getMessage()); }
    return $t;
}
/** Aquest aparell demana a l'Oficina ser un terminal de caixa d'aquesta botiga ($terVol = em_ter d'un terminal que ja existeix, o null = nou). */
function term_demanar(?int $terVol, string $nom, string $pc, ?int $tienda = null): void {
    $S = term_sol_t(); if ($S === '') throw new RuntimeException('No es pot enviar la sol·licitud a l\'Oficina.');
    // 22/11/2026: només es treu la de caixa pendent d'aquest aparell (abans també la d'Oficina/Obrador, i la que s'havia demanat desapareixia)
    ex("DELETE FROM $S WHERE disp = ? AND estat = 'P' AND tipus = 'TPV'", [disp_token()]);
    ex("INSERT INTO $S (data, tipus, tienda, ter_vol, nom, pc, tipo, ip, disp, usuari, estat) VALUES (?, 'TPV', ?, ?, ?, ?, ?, ?, ?, ?, 'P')",
       [date('Y-m-d H:i:s'), $tienda ?? (int)($_SESSION['tienda_cod'] ?? 0), $terVol, mb_substr($nom, 0, 20), $pc !== '' ? mb_substr($pc, 0, 40) : null, mb_substr(aparell_tipus(), 0, 60),
        mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), disp_token(), mb_substr((string)($_SESSION['usuario'] ?? $_SESSION['usuari'] ?? ''), 0, 40) ?: null]);
}
/** La sol·licitud d'aquest aparell (la darrera), o null. */
function term_sol_meva(): ?array {
    $S = term_sol_t(); if ($S === '') return null;
    try { return q1("SELECT * FROM $S WHERE disp = ? ORDER BY id DESC LIMIT 1", [disp_token()]); } catch (Throwable $e) { return null; }
}
/** Número del terminal d'aquest aparell, o 0 si aquest aparell encara no és cap terminal (o un altre aparell n'ha agafat el seu). */
function term_assignat(): int {
    static $r = null; if ($r !== null) return $r;
    if (term_oficina() !== '') {   // fitxa de l'Oficina: l'aparell és el que hi té apuntat (l'autoritza l'Oficina o la llau mestra)
        foreach (term_lista() as $x) if (!empty($x['ter_disp']) && hash_equals((string)$x['ter_disp'], disp_token())) return $r = (int)$x['ter_cod'];
        return $r = 0;   // 4.20: fora el pas antic per la galeta del número (qualsevol es podia quedar un terminal sense aparell)
    }
    $n = (int)($_COOKIE[term_cookie()] ?? 0);
    $hi = false; foreach (term_lista() as $x) if ((int)$x['ter_cod'] === $n) $hi = true;
    if (!$n || !$hi) return $r = 0;
    $d = (string)(termx_tots()[$n]['ter_disp'] ?? '');
    return $r = ($d === '' || hash_equals($d, disp_token())) ? $n : 0;
}
/** Aquest aparell passa a ser el terminal $n (en treu qualsevol altre aparell). */
function term_assignar(int $n): void {
    setcookie(term_cookie(), (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    // Fitxa de l'Oficina: si l'aparell ja era un altre terminal (p. ex. d'Oficina), els seus usos passen a aquest i l'altre queda sense aparell
    if (($T = term_oficina()) !== '') {
        try {
            $tie = (int)($_SESSION['tienda_cod'] ?? 0);
            $dest = q1("SELECT em_ter FROM $T WHERE em_tpv = 1 AND em_tie IN (?, 0) AND em_tnum = ? ORDER BY em_tie DESC LIMIT 1", [$tie, $n]);
            $vell = $dest ? q1("SELECT * FROM $T WHERE em_disp = ? AND em_ter <> ? LIMIT 1", [disp_token(), (int)$dest['em_ter']]) : null;
            if ($vell) {
                $set = []; $v = [];
                foreach (['em_ofi', 'em_obr', 'em_pda'] as $c) if (array_key_exists($c, $vell) && (int)$vell[$c] === 1) $set[] = "$c = 1";
                if ((int)($vell['em_pan'] ?? 0) > 0) { $set[] = 'em_pan = COALESCE(em_pan, ?)'; $v[] = (int)$vell['em_pan']; }
                if ($set) ex("UPDATE $T SET " . implode(', ', $set) . ' WHERE em_ter = ?', array_merge($v, [(int)$dest['em_ter']]));
                ex("UPDATE $T SET em_disp = NULL WHERE em_ter = ?", [(int)$vell['em_ter']]);
            }
        } catch (Throwable $e) { error_log('tpvweb term_assignar: ' . $e->getMessage()); }
    }
    termx_desar($n, ['ter_disp' => disp_token(), 'ter_tipo' => mb_substr(aparell_tipus(), 0, 60), 'ter_ip' => mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), 'ter_ult' => date('Y-m-d H:i:s')]);
}
/** En entrar a la caixa: apunta l'aparell, el tipus, la IP i l'hora al terminal (com a molt un cop per minut). */
function term_apuntar_entrada(): void {
    $n = term_assignat(); if (!$n) return;
    if (($_SESSION['term_apunt'] ?? 0) > time() - 60 && ($_SESSION['term_apunt_n'] ?? 0) === $n) return;
    $_SESSION['term_apunt'] = time(); $_SESSION['term_apunt_n'] = $n;
    termx_desar($n, ['ter_disp' => disp_token(), 'ter_tipo' => mb_substr(aparell_tipus(), 0, 60), 'ter_ip' => mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), 'ter_ult' => date('Y-m-d H:i:s')]);
}

/** Calaix que fa servir el terminal: "1 Z" = el del terminal mare. */
function term_calaix(?array $t = null): int {
    $t = $t ?? term_actual();
    if ((int)$t['ter_rcie'] === 1 && (int)$t['ter_ser'] !== 1) return max(1, (int)(term_mare()['ter_cal'] ?? 1));
    return max(1, (int)($t['ter_cal'] ?? 1));
}

/** Pot tancar caixa, canviar torn/calaix, enviar i rebre dades (al tpvwin: servidor, o terminal sense "1 Z"). */
function term_pot_tancar(?array $t = null): bool { $t = $t ?? term_actual(); return (int)$t['ter_ser'] === 1 || (int)$t['ter_rcie'] !== 1; }
function term_es_mare(?array $t = null): bool { $t = $t ?? term_actual(); return (int)$t['ter_ser'] === 1; }

/** Text per a pantalles: "Botiga 60 · Terminal 2 · Calaix 1". */
function term_txt(): string {
    $t = term_actual(); require_once __DIR__ . '/envio.php'; $b = envio_tienda();
    return 'Botiga ' . $b . ' · Terminal ' . (int)$t['ter_cod'] . (trim((string)$t['ter_nom']) !== '' ? ' (' . trim((string)$t['ter_nom']) . ')' : '') . ' · Calaix ' . term_calaix($t);
}

/** Següent número de Z lliure (com el tpvwin: el darrer de T24CIE + 1; també mira els Z oberts). */
function z_seguent(): int {
    $a = (int)(q1('SELECT MAX(num_z) m FROM t24cie')['m'] ?? 0);
    $b = (int)(q1('SELECT MAX(num_z) m FROM t23sal')['m'] ?? 0);
    $c = 0; try { $c = (int)(q1('SELECT MAX(tpv_z) m FROM t21cab')['m'] ?? 0); } catch (Throwable $e) {}   // 4.87: també els tiquets del tpvwin
    return max($a, $b, $c) + 1;
}

/** 4.87 (13/12/2026, l'usuari, Centelles: la Caixa tenia oberta la Z 545 i la botiga, amb el tpvwin, ja anava per la Z 580: «como está mal,
 *  no están todas las Z»): la Z oberta d'aquest calaix és VELLA si després n'hi ha de més noves (tiquets o Z tancades del tpvwin) i els seus
 *  tiquets són d'abans d'ahir o més antics (o no en té cap). Llavors es treu de T23SAL (els tiquets es queden a la seva Z) i la Caixa obre la
 *  següent a l'última de la botiga. Una Z oberta d'un altre calaix amb tiquets d'avui/ahir no és mai vella. Una vegada per petició. */
function z_oberta_vella(array $r): bool {
    static $fet = [];
    $zo = (int)$r['num_z']; if (isset($fet[$zo])) return $fet[$zo];
    $fet[$zo] = false;
    try {
        $pdo = db(); if ($pdo->inTransaction()) return false;
        $mx = max((int)(q1('SELECT MAX(num_z) m FROM t24cie WHERE num_fec IS NOT NULL')['m'] ?? 0), (int)(q1('SELECT MAX(tpv_z) m FROM t21cab')['m'] ?? 0));
        if ($mx <= $zo) return false;
        $ult = (string)(q1('SELECT MAX(tpv_fec) f FROM t21cab WHERE tpv_z = ?', [$zo])['f'] ?? '');
        $nou = (string)(q1('SELECT MAX(tpv_fec) f FROM t21cab WHERE tpv_z > ?', [$zo])['f'] ?? '');
        if ($nou === '') $nou = (string)(q1('SELECT MAX(num_fec) f FROM t24cie WHERE num_z > ? AND num_fec IS NOT NULL', [$zo])['f'] ?? '');
        $vella = $ult === '' ? $nou !== '' : ($nou !== '' && substr($nou, 0, 10) > substr($ult, 0, 10) && substr($ult, 0, 10) < date('Y-m-d', strtotime('-1 day')));
        if (!$vella) return false;
        ex('DELETE FROM t23sal WHERE num_z = ?', [$zo]);
        ex('DELETE FROM t24cie WHERE num_z = ? AND num_fec IS NULL', [$zo]);   // la reserva del número (no la Z tancada del tpvwin, si n'hi ha)
        if (function_exists('registre_tpv')) { try { registre_tpv('z_vella', 'Z oberta vella ' . $zo . ' (últim tiquet ' . ($ult ?: '—') . '): la botiga ja va per la Z ' . $mx . '; la Caixa obre la següent'); } catch (Throwable $e) {} }
        error_log('tpvweb z_oberta_vella: botiga ' . (int)($_SESSION['tienda_cod'] ?? 0) . ' Z ' . $zo . ' → nova després de ' . $mx);
        return $fet[$zo] = true;
    } catch (Throwable $e) { error_log('tpvweb z_oberta_vella: ' . $e->getMessage()); return false; }
}

/** Z obert del calaix (fila de T23SAL). Si el calaix encara no en té, n'obre un amb el número següent. */
function z_abierto(?int $cal = null): ?array {
    // 5.58: sempre a l'any del calaix, encara que la pantalla estigui mirant un altre any
    $y = any_posat(); if ($y === any_ara()) return z_abierto_any($cal);
    any_torna(); try { return z_abierto_any($cal); } finally { any_posa($y); }
}
function z_abierto_any(?int $cal = null): ?array {
    term_tablas();
    if (!sal_te_calaix()) return q1('SELECT * FROM t23sal LIMIT 1') ?: null;      // sense permís per afegir la columna: un sol Z, com abans
    $cal = $cal ?? term_calaix();
    $r = q1('SELECT * FROM t23sal WHERE COALESCE(num_cal, 1) = ' . (int)$cal . ' ORDER BY num_z LIMIT 1');
    if ($r && !z_oberta_vella($r)) return $r;
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $z = z_seguent();
        ex('INSERT INTO t23sal (num_z, num_ape, tic_zant, tot_sal, tic_canc, tic_efe, num_cal) VALUES (?, 0, 0, 0, 0, 0, ?)', [$z, $cal]);
        if (!q1('SELECT 1 x FROM t24cie WHERE num_z = ?', [$z])) ex('INSERT INTO t24cie (num_z) VALUES (?)', [$z]);   // reserva el número
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); }
    return q1('SELECT * FROM t23sal WHERE COALESCE(num_cal, 1) = ' . (int)$cal . ' ORDER BY num_z LIMIT 1') ?: null;
}

/** T23SAL té la columna del calaix. */
function sal_te_calaix(): bool {
    static $ok = null; if ($ok !== null) return $ok;
    term_tablas();
    try { db()->query('SELECT num_cal FROM t23sal LIMIT 1'); return $ok = true; } catch (Throwable $e) { return $ok = false; }
}

/** Tanca el Z obert $z (total o parcial): grava T24CIE amb $cols i passa el calaix al Z següent amb $saldoNou de fons.
 *  Ha d'anar dins d'una transacció oberta. */
function z_tancar(int $z, array $cols, float $saldoNou): int {
    $abierto = q1('SELECT num_z FROM t23sal WHERE num_z = ?', [$z]);
    if (!$abierto) throw new RuntimeException('El Z ' . $z . ' ja estava tancat.');
    if (q1('SELECT 1 x FROM t24cie WHERE num_z = ?', [$z])) {
        $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($cols)));
        ex("UPDATE t24cie SET $set WHERE num_z = ?", array_merge(array_values($cols), [$z]));
    } else {
        ex('INSERT INTO t24cie (' . implode(',', array_keys($cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($cols));
    }
    $n = z_seguent();
    ex('INSERT INTO t24cie (num_z) VALUES (?)', [$n]);
    ex('UPDATE t23sal SET num_z = ?, num_fec = NULL, num_hor = NULL, num_ape = 0, tot_cai = NULL, num_tic = NULL, num_pend = NULL, tic_tot = NULL, tic_zant = ?, tic_cre = NULL, tic_sal = NULL, tot_sal = ?, tic_can = NULL, tic_cua = NULL, tic_canc = 0, tic_efe = 0 WHERE num_z = ?',
       [$n, $saldoNou, $saldoNou, $z]);
    return $n;
}

/** Nom del terminal per als tiquets (TPV_WIN, 12 caràcters). */
function term_nom(): string { $n = trim((string)(term_actual()['ter_nom'] ?? '')); return mb_substr($n !== '' ? $n : (string)cfg('terminal'), 0, 12); }
