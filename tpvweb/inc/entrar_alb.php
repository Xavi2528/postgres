<?php
// 5.77 (19/12/2026, l'usuari: «después el albarán que viene de la oficina suma» · «al tocar Recibido»): ENTRAR ALBARANS DE L'OFICINA A LA BOTIGA.
//   Els albarans de venda de l'Oficina (albcab / alblin) al client de la botiga (t49ten.em_cli). En tocar REBUT, el que ha arribat suma a l'estoc
//   de la Caixa (t80alm); es pot corregir la quantitat si falta gènere. L'albarà de l'Oficina no es toca: la diferència es veu a la seva pantalla.
//   Perquè res no sumi dues vegades:
//   - cada albarà es rep un sol cop (alb_rebut, clau any + albarà);
//   - la sèrie G (Regularitzar stock) no surt: aquell estoc ja l'ha posat el recompte;
//   - un article comptat el dia de l'albarà o després: es pregunta si el gènere va arribar ABANS o DESPRÉS de comptar;
//   - el que ja es va passar al magatzem per VALORACIO FULLA (t72ped.lin_alb) no torna a sumar.
//   Només sumen els articles amb Control Stock (art_st), com resten els tiquets (stock_venta), i a l'article d'Equiv. Stock.
declare(strict_types=1);
require_once __DIR__ . '/magatzem.php';

const EA_DIES = 7;   // quants dies enrere es veuen

/** Les taules, per una connexió a part i fora de cap transacció (CREATE fa commit). */
function ea_taules(): void {
    if (($_SESSION['ea_tau'] ?? '') === base_empresa()) return;
    magatzem_tablas(); $pd = pdo_mysql(base_empresa());
    $pd->exec('CREATE TABLE IF NOT EXISTS alb_rebut (`any` SMALLINT NOT NULL, alb_clave VARCHAR(12) NOT NULL, tie INT NOT NULL, alb_fec DATE NULL, hora DATETIME NULL, treb INT NULL, treb_nom VARCHAR(40) NULL, PRIMARY KEY (`any`, alb_clave)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $pd->exec('CREATE TABLE IF NOT EXISTS alb_rebut_lin (`any` SMALLINT NOT NULL, alb_clave VARCHAR(12) NOT NULL, num INT NOT NULL, art INT NULL, des VARCHAR(40) NULL, can DECIMAL(15,4) NULL, reb DECIMAL(15,4) NULL, eq INT NULL, suma DECIMAL(15,4) NULL, PRIMARY KEY (`any`, alb_clave, num)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $_SESSION['ea_tau'] = base_empresa();
}
function ea_client(): int { return (int)(botiga_oficina()['em_cli'] ?? 0); }
/** 5.78 (19/12/2026, l'usuari: «regularizamos al primer día que conectamos el stock» · «solo los del mismo día que empecemos»): el dia del primer recompte de la botiga, o null si
 *  encara no ha comptat. Els albarans d'abans no surten: aquell gènere ja és al recompte. Els recomptes d'abans del 19/12/2026 (tpvwin, còpies importades) no compten. */
function ea_inici(): ?string {
    static $d = false; if ($d !== false) return $d; $B = base_empresa();
    $m = q1("SELECT MIN(tpv_fec) d FROM `$B`.t73alb WHERE tienda = ? AND tpv_reg = 'S' AND tpv_fec >= '2026-12-19'", [(int)$_SESSION['tienda_cod']])['d'] ?? null;
    return $d = $m ? substr((string)$m, 0, 10) : null;
}
/** Els albarans dels últims dies, amb el que s'ha rebut. */
function ea_llista(): array {
    $B = base_empresa(); $ini = ea_inici(); if ($ini === null) return []; $des = max($ini, date('Y-m-d', strtotime('-' . EA_DIES . ' days')));
    return q("SELECT a.`any`, a.alb_clave, a.alb_serie, a.alb_num, a.alb_fec, a.alb_via, a.alb_ref, r.hora, r.treb_nom,
                (SELECT COUNT(*) FROM `$B`.alblin l WHERE l.`any` = a.`any` AND l.lin_clave = a.alb_clave AND COALESCE(l.lin_can, 0) <> 0) n
              FROM `$B`.albcab a LEFT JOIN `$B`.alb_rebut r ON r.`any` = a.`any` AND r.alb_clave = a.alb_clave
              WHERE a.alb_cli = ? AND a.alb_fec BETWEEN ? AND ? AND COALESCE(a.alb_serie, '') <> 'G' ORDER BY a.alb_fec DESC, a.alb_num DESC", [ea_client(), $des, date('Y-m-d')]);
}
/** Un albarà d'aquesta botiga, o null. */
function ea_cab(int $any, string $k, bool $pany = false): ?array {
    $B = base_empresa(); $ini = ea_inici(); if ($ini === null) return null;
    return q1("SELECT * FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ? AND alb_cli = ? AND alb_fec >= ? AND alb_fec <= ? AND COALESCE(alb_serie, '') <> 'G'" . ($pany ? ' FOR UPDATE' : ''), [$any, $k, ea_client(), $ini, date('Y-m-d')]);
}
function ea_rebut(int $any, string $k): ?array { $B = base_empresa(); return q1("SELECT * FROM `$B`.alb_rebut WHERE `any` = ? AND alb_clave = ?", [$any, $k]); }
/** Articles (dels $arts) comptats a la botiga el dia $des o després: [article => true]. Els recomptes acabats, l'ARTICLE SOLT i el que hi ha a mitges. */
function ea_comptats(array $arts, string $des): array {
    $arts = array_values(array_unique(array_filter(array_map('intval', $arts)))); if (!$arts) return [];
    $in = implode(',', $arts); $o = []; $B = base_empresa();
    foreach (q("SELECT DISTINCT tpv_art a FROM `$B`.t73albl WHERE tienda = ? AND tpv_reg = 'S' AND tpv_fec >= ? AND tpv_art IN ($in)", [(int)$_SESSION['tienda_cod'], $des]) as $r) $o[(int)$r['a']] = true;
    try { foreach (q("SELECT DISTINCT l.art a FROM `$B`.recompte_lin l JOIN `$B`.recompte r ON r.id = l.rec WHERE r.tie = ? AND r.estat = 'O' AND l.can IS NOT NULL AND l.hora >= ? AND l.art IN ($in)", [(int)$_SESSION['tienda_cod'], $des . ' 00:00:00']) as $r) $o[(int)$r['a']] = true; }
    catch (Throwable $e) {}   // encara no s'ha fet mai cap recompte: no hi ha les taules
    return $o;
}
/** Les línies de l'albarà: num, art, des, can, eq (article que porta l'estoc), st (control stock), cpt (ja comptat), val (ja passat per VALORACIO FULLA). Fora de cap transacció. */
function ea_linies(array $cab): array {
    $B = base_empresa(); $fec = (string)$cab['alb_fec']; $o = []; $eqs = [];
    foreach (q("SELECT lin_num, lin_art, lin_des, lin_can FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? AND COALESCE(lin_can, 0) <> 0 ORDER BY lin_num", [(int)$cab['any'], $cab['alb_clave']]) as $l) {
        $art = (int)$l['lin_art']; [$eq, $ed] = art_equiv($art); $eqs[] = $eq;
        $o[(int)$l['lin_num']] = ['num' => (int)$l['lin_num'], 'art' => $art, 'des' => trim((string)$l['lin_des']), 'can' => round((float)$l['lin_can'], 4), 'eq' => $eq, 'edes' => $ed ?? trim((string)$l['lin_des']), 'st' => false, 'cpt' => false, 'val' => false];
    }
    $eqs = array_values(array_unique(array_filter($eqs))); if (!$eqs) return $o;
    require_once __DIR__ . '/ajustes.php'; $st = [];
    if (!empty(ajustes()['stock'])) foreach (q('SELECT art_cod, art_st FROM t11art WHERE art_cod IN (' . implode(',', $eqs) . ')') as $r) if (es_si($r['art_st'])) $st[(int)$r['art_cod']] = true;
    $cpt = ea_comptats($eqs, $fec); $val = []; $via = trim((string)$cab['alb_via']);
    any_de_data($fec);
    try { foreach (q('SELECT DISTINCT lin_art FROM t72ped WHERE lin_fec = ? AND lin_alb = 1' . ($via !== '' ? ' AND lin_via = ?' : ''), $via !== '' ? [$fec, $via] : [$fec]) as $r) $val[(int)$r['lin_art']] = true; }
    finally { any_posa(any_ara()); }
    foreach ($o as &$l) { $l['st'] = isset($st[$l['eq']]); $l['cpt'] = isset($cpt[$l['eq']]); $l['val'] = isset($val[$l['art']]); } unset($l);
    return $o;
}
/** REBUT. $reb = [num de línia => quantitat arribada]. $quan: 'A' = el gènere va arribar abans de comptar (els articles comptats no sumen), 'D' = després (sumen tots), '' = no s'ha comptat res.
 *  Torna quantes línies han sumat. */
function ea_rep(int $any, string $k, array $reb, string $quan, int $treb, string $nom): int {
    $cab = ea_cab($any, $k); if (!$cab) throw new RuntimeException(tr('Aquest albarà no existeix.'));
    $ls = ea_linies($cab); if (!$ls) throw new RuntimeException(tr('Aquest albarà no té línies.'));
    if (array_filter($ls, fn($l) => $l['st'] && $l['cpt'] && !$l['val']) && !in_array($quan, ['A', 'D'], true)) throw new RuntimeException(tr('Digues si el gènere va arribar abans o després de comptar.'));
    foreach ($ls as $n => &$l) {
        if (!array_key_exists($n, $reb)) throw new RuntimeException(tr('L\'albarà ha canviat a l\'Oficina: torna\'l a mirar.'));
        $v = str_replace(',', '.', trim((string)$reb[$n])); if ($v === '') $v = '0';
        if (!is_numeric($v) || abs((float)$v) > 99999) throw new RuntimeException(tr('Quantitat incorrecta') . ': ' . $l['des']);
        $l['reb'] = round((float)$v, 4); $l['suma'] = $l['st'] && !$l['val'] && !($l['cpt'] && $quan === 'A') ? $l['reb'] : 0.0;
    } unset($l);
    $B = base_empresa(); $pdo = db(); $pdo->beginTransaction(); $n = 0;
    try {
        if (!ea_cab($any, $k, true)) throw new RuntimeException(tr('Aquest albarà no existeix.'));   // el pany: dos terminals alhora, un darrere l'altre
        if (ea_rebut($any, $k)) throw new RuntimeException(tr('Aquest albarà ja està rebut.'));
        ex("INSERT INTO `$B`.alb_rebut (`any`, alb_clave, tie, alb_fec, hora, treb, treb_nom) VALUES (?,?,?,?,?,?,?)", [$any, $k, (int)$_SESSION['tienda_cod'], $cab['alb_fec'], date('Y-m-d H:i:s'), $treb ?: null, mb_substr($nom, 0, 40)]);
        foreach ($ls as $l) {
            ex("INSERT INTO `$B`.alb_rebut_lin (`any`, alb_clave, num, art, des, can, reb, eq, suma) VALUES (?,?,?,?,?,?,?,?,?)", [$any, $k, $l['num'], $l['art'] ?: null, mb_substr($l['des'], 0, 40), $l['can'], $l['reb'], $l['eq'] ?: null, $l['suma']]);
            if ($l['suma'] != 0.0) { stock_mov($l['eq'], $l['edes'], $l['suma']); $n++; }
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    return $n;
}
/** Per què no es pot desfer ('' = es pot): si ja s'ha comptat algun dels articles, el recompte mana. */
function ea_no_desfer(array $r, array $ls): string {
    $a = array_column(array_filter($ls, fn($l) => (float)$l['suma'] != 0.0), 'eq');
    return ea_comptats($a, substr((string)$r['hora'], 0, 10)) ? tr('Els articles ja s\'han comptat: no es pot desfer. Si hi ha un error, torna a comptar.') : '';
}
function ea_rebut_linies(int $any, string $k): array { $B = base_empresa(); return q("SELECT * FROM `$B`.alb_rebut_lin WHERE `any` = ? AND alb_clave = ? ORDER BY num", [$any, $k]); }
/** DESFER: treu de l'estoc el que havia sumat i l'albarà torna a quedar per rebre. */
function ea_desfer(int $any, string $k): void {
    $r = ea_rebut($any, $k); if (!$r || (int)$r['tie'] !== (int)$_SESSION['tienda_cod']) throw new RuntimeException(tr('Aquest albarà no està rebut.'));
    if (($m = ea_no_desfer($r, ea_rebut_linies($any, $k))) !== '') throw new RuntimeException($m);
    $B = base_empresa(); $pdo = db(); $pdo->beginTransaction();
    try {
        $ls = ea_rebut_linies($any, $k);
        if (ex("DELETE FROM `$B`.alb_rebut WHERE `any` = ? AND alb_clave = ?", [$any, $k]) !== 1) throw new RuntimeException(tr('Aquest albarà no està rebut.'));
        ex("DELETE FROM `$B`.alb_rebut_lin WHERE `any` = ? AND alb_clave = ?", [$any, $k]);
        foreach ($ls as $l) if ((float)$l['suma'] != 0.0) stock_mov((int)$l['eq'], (string)$l['des'], -(float)$l['suma']);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
