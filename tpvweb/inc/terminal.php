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

/** Tots els terminals. */
function term_lista(): array { term_tablas(); try { return q('SELECT * FROM tpw_term ORDER BY ter_cod'); } catch (Throwable $e) { return []; } }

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
    static $r = null; if ($r !== null) return $r;
    $r = []; $t = termx_t(); if ($t === '') return $r;
    try { foreach (q("SELECT * FROM $t WHERE tienda = ?", [termx_tienda()]) as $x) $r[(int)$x['ter_cod']] = $x; } catch (Throwable $e) {}
    return $r;
}
/** Desa dades de l'aparell d'un terminal (crea la fila si cal). */
function termx_desar(int $cod, array $camps): void {
    $t = termx_t(); if ($t === '' || !$camps) return;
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
/** Número del terminal d'aquest aparell, o 0 si aquest aparell encara no és cap terminal (o un altre aparell n'ha agafat el seu). */
function term_assignat(): int {
    static $r = null; if ($r !== null) return $r;
    $n = (int)($_COOKIE[term_cookie()] ?? 0);
    $hi = false; foreach (term_lista() as $x) if ((int)$x['ter_cod'] === $n) $hi = true;
    if (!$n || !$hi) return $r = 0;
    $d = (string)(termx_tots()[$n]['ter_disp'] ?? '');
    return $r = ($d === '' || hash_equals($d, disp_token())) ? $n : 0;
}
/** Aquest aparell passa a ser el terminal $n (en treu qualsevol altre aparell). */
function term_assignar(int $n): void {
    setcookie(term_cookie(), (string)$n, ['expires' => time() + 10 * 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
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
    return max($a, $b) + 1;
}

/** Z obert del calaix (fila de T23SAL). Si el calaix encara no en té, n'obre un amb el número següent. */
function z_abierto(?int $cal = null): ?array {
    term_tablas();
    if (!sal_te_calaix()) return q1('SELECT * FROM t23sal LIMIT 1') ?: null;      // sense permís per afegir la columna: un sol Z, com abans
    $cal = $cal ?? term_calaix();
    $r = q1('SELECT * FROM t23sal WHERE COALESCE(num_cal, 1) = ' . (int)$cal . ' ORDER BY num_z LIMIT 1');
    if ($r) return $r;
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
