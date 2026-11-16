<?php
// PREVISIO FORN, VALORACIO FULLA y REGULARITZAR MAGATZEM, como el tpvwin (TpvPed.pas, TpvRegul.pas).
// T72PED (base del año): comanda al obrador por fecha (LIN_FEC) y viatge (LIN_VIA). LIN_CAN = lo pedido,
// LIN_SER = lo servido (lo que ha llegado), LIN_ALB = ya pasado al magatzem, LIN_ENV = 'SI' cuando ya se ha enviado a la central.
// T80ALM (base común): stock por artículo. T73ALB / T73ALBL: albaranes; la regularización es un albarán con TPV_REG = 'S'.
declare(strict_types=1);

/** Crea las tablas de pedidos y magatzem si en esta base no están (misma estructura que las del tpvwin). */
function magatzem_tablas(): void {
    static $hecho = false; if ($hecho) return; $hecho = true;
    $my = cfg('driver') === 'mysql'; $d = $my ? 'DOUBLE' : 'REAL'; $e = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $sql = [
        't72ped' => "CREATE TABLE t72ped (lin_fec DATE NOT NULL, lin_via CHAR(1) NOT NULL, lin_num INT NOT NULL, lin_fec1 DATE NULL, lin_art INT NULL,
            lin_des VARCHAR(27) NULL, lin_can $d NULL, lin_can1 $d NULL, lin_ser $d NULL, lin_env CHAR(2) NULL, lin_alb SMALLINT NULL, lin_win VARCHAR(12) NULL,
            lin_fecc DATE NULL, lin_horc VARCHAR(5) NULL, lin_fecm DATE NULL, lin_horm VARCHAR(5) NULL, PRIMARY KEY (lin_fec, lin_via, lin_num))$e",
        't73alb' => "CREATE TABLE t73alb (tpv_doc INT NOT NULL PRIMARY KEY, tpv_cli INT NULL, tpv_fec DATE NULL, tpv_nom VARCHAR(25) NULL, tpv_ref VARCHAR(25) NULL,
            tpv_ser SMALLINT NULL, tpv_ent SMALLINT NULL, tpv_reg CHAR(1) NULL)$e",
        't73albl' => "CREATE TABLE t73albl (tpv_doc INT NOT NULL, tpv_num INT NOT NULL, tpv_fec DATE NULL, tpv_cli INT NULL, tpv_art INT NULL, tpv_des VARCHAR(27) NULL,
            tpv_can $d NULL, tpv_reg CHAR(1) NULL, tpv_can1 $d NULL, tpv_pre1 $d NULL, PRIMARY KEY (tpv_doc, tpv_num))$e",
        tcom('t80alm') => 'CREATE TABLE ' . tcom('t80alm') . " (tpv_art INT NOT NULL PRIMARY KEY, tpv_des VARCHAR(25) NULL, tpv_can $d NULL)$e",
    ];
    foreach ($sql as $t => $q) {
        try { db()->query("SELECT 1 FROM $t LIMIT 1"); continue; } catch (Throwable $e) {}     // ya existe: no hace falta permiso CREATE
        try { db()->exec($q); }
        catch (Throwable $e) { throw new RuntimeException('No se puede crear la tabla ' . str_replace('`', '', $t) . ' (' . $e->getMessage() . '). Créala importando crear_tablas_1_base_del_ano.sql y crear_tablas_2_base_comun.sql.'); }
    }
}

/** EQUIV. STOCK (Gestió > Caixer): un artículo con "Codi Equiv. Stock" (T11ART.ART_CODP) que apunta a otro artículo
 *  mueve el stock de ese otro (se vende de otra forma pero en fabricación es lo mismo). Devuelve [código, descripción] del
 *  artículo que lleva el stock; sin la opción, sin código o si el código no existe, el propio artículo. */
function art_equiv(int $art): array {
    static $map = null;
    if ($map === null) {
        $map = [];
        require_once __DIR__ . '/ajustes.php';
        if (!empty(ajustes()['equiv_stock'])) {
            try {
                foreach (q('SELECT a.art_cod, p.art_cod p, p.art_des d FROM t11art a JOIN t11art p ON p.art_cod = a.art_codp WHERE a.art_codp IS NOT NULL AND a.art_codp <> 0 AND a.art_codp <> a.art_cod') as $r)
                    $map[(int)$r['art_cod']] = [(int)$r['p'], (string)$r['d']];
            } catch (Throwable $e) { error_log('tpvweb art_equiv: ' . $e->getMessage()); }
        }
    }
    return $map[$art] ?? [$art, null];
}

/** Lista artículo => artículo que lleva su stock (para que la pantalla ya ponga la línea en el bueno). */
function art_equiv_mapa(): array {
    $o = [];
    try { foreach (q('SELECT art_cod FROM t11art WHERE art_codp IS NOT NULL AND art_codp <> 0 AND art_codp <> art_cod') as $r) { [$p] = art_equiv((int)$r['art_cod']); if ($p !== (int)$r['art_cod']) $o[(int)$r['art_cod']] = $p; } }
    catch (Throwable $e) {}
    return $o;
}

/** Suma (o resta) al stock de un artículo; si no está en el magatzem, lo da de alta. */
function stock_mov(int $art, string $des, float $delta): void {
    $T = tcom('t80alm');
    if (ex("UPDATE $T SET tpv_can = COALESCE(tpv_can, 0) + ? WHERE tpv_art = ?", [$delta, $art]) === 0 && !q1("SELECT tpv_art FROM $T WHERE tpv_art = ?", [$art]))
        ex("INSERT INTO $T (tpv_art, tpv_des, tpv_can) VALUES (?, ?, ?)", [$art, mb_substr($des, 0, 25), $delta]);
}

/** VENTA: con "Control stock" activo (Gestió > Caixer, EM_ST), cada artículo con control de stock (ART_ST) resta lo vendido.
 *  Una devolución (cantidad negativa) lo vuelve a sumar. Si algo falla no para la venta: queda en el registro del servidor. */
function stock_venta(array $lineas): void {
    try {
        require_once __DIR__ . '/ajustes.php';
        if (empty(ajustes()['stock'])) return;
        magatzem_tablas();
        foreach ($lineas as [$art, $can]) {
            if (!(float)$can) continue;
            [$cod, $des] = art_equiv((int)$art['art_cod']);       // Equiv. Stock: el stock lo lleva otro artículo
            $st = es_si($art['art_st'] ?? '');
            if (!$st && $des !== null) { $p = q1('SELECT art_st FROM t11art WHERE art_cod = ?', [$cod]); $st = $p && es_si($p['art_st']); }
            if (!$st) continue;
            stock_mov($cod, $des ?? (string)$art['art_des'], -(float)$can);
        }
    } catch (Throwable $e) { error_log('tpvweb stock_venta: ' . $e->getMessage()); }
}

function stock_de(int $art): ?float {
    $r = q1('SELECT tpv_can FROM ' . tcom('t80alm') . ' WHERE tpv_art = ?', [$art]);
    return $r === null ? null : (float)$r['tpv_can'];
}

/** Lo que hay en un día y viatge, con el total de todos los viatges de ese día por artículo. */
function prev_cargar(string $fec, string $via): array {
    $l = q('SELECT lin_num, lin_art, lin_des, lin_can, lin_can1, lin_ser, lin_env, lin_alb, lin_fec1 FROM t72ped WHERE lin_fec = ? AND lin_via = ? ORDER BY lin_num', [$fec, $via]);
    $tot = []; foreach (q('SELECT lin_art, SUM(lin_can) s FROM t72ped WHERE lin_fec = ? GROUP BY lin_art', [$fec]) as $r) $tot[(int)$r['lin_art']] = (float)$r['s'];
    $vias = array_map(fn($r) => (string)$r['lin_via'], q('SELECT DISTINCT lin_via FROM t72ped WHERE lin_fec = ? ORDER BY lin_via', [$fec]));
    $env = false; $alb = false; $de = null;
    $out = [];
    foreach ($l as $r) {
        $env = $env || strtoupper((string)$r['lin_env']) === 'SI';
        $alb = $alb || !empty($r['lin_alb']);
        $de ??= $r['lin_fec1'] ?: null;
        $out[] = ['art' => (int)$r['lin_art'], 'd' => (string)$r['lin_des'], 'can' => (float)$r['lin_can'], 'tv' => $tot[(int)$r['lin_art']] ?? (float)$r['lin_can'],
                  'ven' => $r['lin_can1'] === null ? null : (float)$r['lin_can1'], 'ser' => $r['lin_ser'] === null ? null : (float)$r['lin_ser'], 'alb' => !empty($r['lin_alb']) ? 1 : 0];
    }
    return ['lineas' => $out, 'vias' => $vias, 'enviat' => $env, 'magatzem' => $alb, 'de' => $de];
}

/** PREVISIO FORN: guarda la comanda de ese día y viatge (sustituye a la que había). */
function prev_guardar(string $fec, string $via, array $lineas): void {
    $act = prev_cargar($fec, $via);
    if ($act['enviat'] || $act['magatzem']) throw new RuntimeException('Esta comanda ya se ha enviado o pasado al magatzem: NO MODIFICABLE.');
    if ($fec <= date('Y-m-d')) throw new RuntimeException('La comanda no puede ser para hoy: el obrador no tiene tiempo de hacerla.');
    $de = $act['de'];
    $pdo = db(); $pdo->beginTransaction();
    try {
        ex('DELETE FROM t72ped WHERE lin_fec = ? AND lin_via = ?', [$fec, $via]);
        $n = 0;
        foreach ($lineas as $x) {
            $art = (int)($x['art'] ?? 0); $can = (float)($x['can'] ?? 0); if (!$art || !$can) continue;
            $a = q1('SELECT art_des FROM t11art WHERE art_cod = ?', [$art]); if (!$a) continue;
            ex('INSERT INTO t72ped (lin_fec, lin_via, lin_num, lin_fec1, lin_art, lin_des, lin_can, lin_can1, lin_ser, lin_alb) VALUES (?,?,?,?,?,?,?,?,?,?)',
               [$fec, $via, ++$n, $de, $art, mb_substr((string)$a['art_des'], 0, 27), $can, isset($x['ven']) && $x['ven'] !== '' ? (float)$x['ven'] : null, $can, 0]);
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

/** COPIAR: copia a $fec las comandas (todos los viatges) de otro día, si $fec aún no tiene nada. */
function prev_copiar(string $fec, string $de): int {
    if ($fec <= date('Y-m-d')) throw new RuntimeException('La comanda no puede ser para hoy.');
    if (q1('SELECT lin_fec FROM t72ped WHERE lin_fec = ? LIMIT 1', [$fec])) throw new RuntimeException(date('d/m/Y', strtotime($fec)) . ' ya tiene comanda.');
    $l = q('SELECT p.lin_via, p.lin_art, p.lin_can, a.art_des FROM t72ped p JOIN t11art a ON a.art_cod = p.lin_art WHERE p.lin_fec = ? ORDER BY p.lin_via, p.lin_num', [$de]);
    if (!$l) throw new RuntimeException('El ' . date('d/m/Y', strtotime($de)) . ' no hay comanda.');
    $num = [];
    foreach ($l as $r) {
        $v = (string)$r['lin_via']; $num[$v] = ($num[$v] ?? 0) + 1;
        ex('INSERT INTO t72ped (lin_fec, lin_via, lin_num, lin_fec1, lin_art, lin_des, lin_can, lin_ser, lin_alb) VALUES (?,?,?,?,?,?,?,?,?)',
           [$fec, $v, $num[$v], $de, $r['lin_art'], mb_substr((string)$r['art_des'], 0, 27), $r['lin_can'], $r['lin_can'], 0]);
    }
    return count($l);
}

/** VALORACIO FULLA: guarda lo servido y pasa al magatzem (stock +) las líneas marcadas que aún no lo estaban. */
function val_guardar(string $fec, string $via, array $lineas): int {
    if ($fec > date('Y-m-d')) throw new RuntimeException('No se puede pasar al magatzem una comanda de un día que aún no ha llegado.');
    $act = q('SELECT lin_num, lin_art, lin_des, lin_alb FROM t72ped WHERE lin_fec = ? AND lin_via = ?', [$fec, $via]);
    $por = []; foreach ($act as $r) $por[(int)$r['lin_num']] = $r;
    $pdo = db(); $pdo->beginTransaction(); $pas = 0;
    try {
        foreach ($lineas as $x) {
            $n = (int)($x['num'] ?? 0); if (!isset($por[$n]) || !empty($por[$n]['lin_alb'])) continue;   // lo que ya está en el magatzem no se toca
            $ser = (float)($x['ser'] ?? 0); $marca = !empty($x['alb']);
            ex('UPDATE t72ped SET lin_ser = ?, lin_alb = ? WHERE lin_fec = ? AND lin_via = ? AND lin_num = ?', [$ser, $marca ? 1 : 0, $fec, $via, $n]);
            if ($marca) { [$cod, $des] = art_equiv((int)$por[$n]['lin_art']); stock_mov($cod, $des ?? (string)$por[$n]['lin_des'], $ser); $pas++; }
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $pas;
}

/** REGULARITZAR MAGATZEM: el albarán de regularización del día (TPV_REG = 'S'). */
function regul_cargar(string $fec): array {
    $c = q1("SELECT tpv_doc FROM t73alb WHERE tpv_fec = ? AND tpv_reg = 'S' ORDER BY tpv_doc LIMIT 1", [$fec]);
    if (!$c) return [];
    return array_map(fn($r) => ['art' => (int)$r['tpv_art'], 'd' => (string)$r['tpv_des'], 'can' => (float)$r['tpv_can1'], 'dif' => (float)$r['tpv_can'], 'ya' => 1],
        q('SELECT tpv_art, tpv_des, tpv_can1, tpv_can FROM t73albl WHERE tpv_doc = ? ORDER BY tpv_num', [$c['tpv_doc']]));
}

/** Guarda la regularización: cada artículo nuevo del día pasa a tener de stock lo contado (TPV_CAN1); en el albarán
 *  TPV_CAN = lo que se suma o resta y TPV_PRE1 = el stock que había. Un artículo ya regularizado hoy no se puede volver a regularizar. */
function regul_guardar(string $fec, array $lineas): int {
    $pdo = db(); $pdo->beginTransaction(); $n = 0;
    try {
        $c = q1("SELECT tpv_doc FROM t73alb WHERE tpv_fec = ? AND tpv_reg = 'S' ORDER BY tpv_doc LIMIT 1", [$fec]);
        $ya = []; $num = 0;
        if ($c) { $doc = (int)$c['tpv_doc']; foreach (q('SELECT tpv_art, tpv_num FROM t73albl WHERE tpv_doc = ?', [$doc]) as $r) { $ya[(int)$r['tpv_art']] = true; $num = max($num, (int)$r['tpv_num']); } }
        else {
            $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t73alb')['m'] ?? 0) + 1;
            ex("INSERT INTO t73alb (tpv_doc, tpv_fec, tpv_ser, tpv_reg, tpv_ref) VALUES (?, ?, 1, 'S', ?)", [$doc, $fec, 'REGULARITZACIO - MAGATZEM']);
        }
        foreach ($lineas as $x) {
            $art = art_equiv((int)($x['art'] ?? 0))[0]; if (!$art || isset($ya[$art]) || !isset($x['can']) || $x['can'] === '') continue;
            $a = q1('SELECT art_des FROM t11art WHERE art_cod = ?', [$art]); if (!$a) continue;
            $cont = (float)$x['can']; $des = mb_substr((string)$a['art_des'], 0, 27);
            $pre = stock_de($art) ?? 0.0; $dif = $cont - $pre;
            stock_mov($art, $des, $dif);
            try { ex('UPDATE t11art SET art_st = 1 WHERE art_cod = ? AND (art_st IS NULL OR art_st = 0)', [$art]); } catch (Throwable $e) {}
            ex("INSERT INTO t73albl (tpv_doc, tpv_num, tpv_fec, tpv_art, tpv_des, tpv_can, tpv_reg, tpv_can1, tpv_pre1) VALUES (?,?,?,?,?,?,'S',?,?)",
               [$doc, ++$num, $fec, $art, $des, $dif, $cont, $pre]);
            $ya[$art] = true; $n++;
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $n;
}

/** ¿Tiene T11ART la columna ART_DIA (artículo del día: lo que sobra no queda en stock)? */
function art_dia_hay(): bool {
    static $hay = null; if ($hay !== null) return $hay;
    try { db()->query('SELECT art_dia FROM t11art LIMIT 1'); $hay = true; } catch (Throwable $e) { $hay = false; }
    return $hay;
}

function es_si($v): bool { return in_array(strtoupper(trim((string)$v)), ['1', 'S', 'T', 'TRUE'], true); }

/** DEVOLUCIONS: el albarán de devoluciones del día (TPV_REG = 'D', TPV_CLI = -1), como TpvRegul.pas con regul = 'D'. */
function dev_cargar(string $fec): array {
    $c = q1("SELECT tpv_doc FROM t73alb WHERE tpv_fec = ? AND tpv_reg = 'D' ORDER BY tpv_doc LIMIT 1", [$fec]);
    if (!$c) return [];
    return array_map(fn($r) => ['art' => (int)$r['tpv_art'], 'd' => (string)$r['tpv_des'], 'can' => (float)$r['tpv_can1']],
        q('SELECT tpv_art, tpv_des, tpv_can1 FROM t73albl WHERE tpv_doc = ? ORDER BY tpv_num', [$c['tpv_doc']]));
}

/** Guarda las devoluciones del día (lo que ha sobrado en la tienda), sustituyendo las que ya había:
 *  primero devuelve al stock lo de la vez anterior; después cada línea resta del stock lo devuelto,
 *  y un artículo del día (ART_DIA) se queda con stock 0. En la línea TPV_CAN = TPV_CAN1 = lo devuelto y TPV_PRE1 = el stock que había.
 *  La central lo recibe con el resto de albaranes (T73TRAS / T73TRASL) en ENVIAR DADES. */
function dev_guardar(string $fec, array $lineas): int {
    if (count($lineas) > 500) throw new RuntimeException('Demasiadas líneas.');
    $dia = art_dia_hay(); $T = tcom('t80alm');
    $pdo = db(); $pdo->beginTransaction(); $num = 0;
    try {
        $c = q1("SELECT tpv_doc FROM t73alb WHERE tpv_fec = ? AND tpv_reg = 'D' ORDER BY tpv_doc LIMIT 1", [$fec]);
        if ($c) {
            $doc = (int)$c['tpv_doc'];
            foreach (q('SELECT l.tpv_art, l.tpv_des, l.tpv_can, l.tpv_pre1' . ($dia ? ', a.art_dia' : '') . ' FROM t73albl l LEFT JOIN t11art a ON a.art_cod = l.tpv_art WHERE l.tpv_doc = ? ORDER BY l.tpv_num DESC', [$doc]) as $r) {
                // deshace la vez anterior: lo devuelto vuelve al stock; un artículo del día, que se puso a 0, recupera lo que tenía
                $diario = $dia && es_si($r['art_dia'] ?? '');
                stock_mov((int)$r['tpv_art'], (string)$r['tpv_des'], $diario ? (float)$r['tpv_pre1'] : (float)$r['tpv_can']);
            }
            ex('DELETE FROM t73albl WHERE tpv_doc = ?', [$doc]);
        } else {
            $doc = (int)(q1('SELECT MAX(tpv_doc) m FROM t73alb')['m'] ?? 0) + 1;
            ex("INSERT INTO t73alb (tpv_doc, tpv_cli, tpv_fec, tpv_ser, tpv_reg, tpv_ref) VALUES (?, -1, ?, 1, 'D', ?)", [$doc, $fec, 'REGULARITZAR - QUADRAMENT']);
        }
        foreach ($lineas as $x) {
            $art = art_equiv((int)($x['art'] ?? 0))[0]; $can = round((float)($x['can'] ?? 0), 3);   // como el tpvwin: la línea va al artículo de Equiv. Stock
            if (!$art || !$can || abs($can) > 9999) continue;
            $a = q1('SELECT art_des' . ($dia ? ', art_dia' : '') . ' FROM t11art WHERE art_cod = ?', [$art]); if (!$a) continue;
            $des = mb_substr((string)$a['art_des'], 0, 27);
            $pre = stock_de($art);
            if ($pre === null) {                       // no estaba en el magatzem: lo da de alta y le pone control de stock
                stock_mov($art, $des, 0.0);
                try { ex('UPDATE t11art SET art_st = 1 WHERE art_cod = ? AND (art_st IS NULL OR art_st = 0)', [$art]); } catch (Throwable $e) {}
            }
            if ($dia && es_si($a['art_dia'] ?? '')) ex("UPDATE $T SET tpv_can = 0 WHERE tpv_art = ?", [$art]);
            else stock_mov($art, $des, -$can);
            ex("INSERT INTO t73albl (tpv_doc, tpv_num, tpv_fec, tpv_cli, tpv_art, tpv_des, tpv_can, tpv_reg, tpv_can1, tpv_pre1) VALUES (?,?,?,-1,?,?,?,'D',?,?)",
               [$doc, ++$num, $fec, $art, $des, $can, $can, $pre ?? 0.0]);
        }
        if (!$num) ex('DELETE FROM t73alb WHERE tpv_doc = ?', [$doc]);   // sin líneas no queda albarán
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $num;
}
