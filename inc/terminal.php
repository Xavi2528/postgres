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
    $n = (int)($_COOKIE[term_cookie()] ?? 0);
    foreach (term_lista() as $x) if ((int)$x['ter_cod'] === $n) return $t = $x;
    return $t = term_mare();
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
