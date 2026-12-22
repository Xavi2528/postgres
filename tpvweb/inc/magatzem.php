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

/** VENTA: con "Control stock" activo (botiga directa: ficha Empresa de la Oficina; si no, Gestió > Caixer, EM_ST), cada artículo con control de stock (ART_ST) resta lo vendido.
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
    any_de_data($de);
    $l = q('SELECT p.lin_via, p.lin_art, p.lin_can, a.art_des FROM t72ped p JOIN t11art a ON a.art_cod = p.lin_art WHERE p.lin_fec = ? ORDER BY p.lin_via, p.lin_num', [$de]);
    any_de_data($fec);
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
    // 5.44: sense Control stock les devolucions es graven igual (i van a l'Oficina), però no toquen el magatzem
    require_once __DIR__ . '/ajustes.php'; $st = !empty(ajustes()['stock']);
    $pdo = db(); $pdo->beginTransaction(); $num = 0;
    try {
        $c = q1("SELECT tpv_doc, tpv_nom FROM t73alb WHERE tpv_fec = ? AND tpv_reg = 'D' ORDER BY tpv_doc LIMIT 1", [$fec]);
        $abans = []; $ara = []; $albAbans = $c ? trim((string)$c['tpv_nom']) : '';   // lo que ya se pasó al albarán de la Oficina
        if ($c) {
            $doc = (int)$c['tpv_doc'];
            foreach (q('SELECT l.tpv_art, l.tpv_des, l.tpv_can, l.tpv_pre1' . ($dia ? ', a.art_dia' : '') . ' FROM t73albl l LEFT JOIN t11art a ON a.art_cod = l.tpv_art WHERE l.tpv_doc = ? ORDER BY l.tpv_num DESC', [$doc]) as $r) {
                // deshace la vez anterior: lo devuelto vuelve al stock; un artículo del día, que se puso a 0, recupera lo que tenía
                $diario = $dia && es_si($r['art_dia'] ?? '');
                if ($st) stock_mov((int)$r['tpv_art'], (string)$r['tpv_des'], $diario ? (float)$r['tpv_pre1'] : (float)$r['tpv_can']);
                if ((float)$r['tpv_can'] > 0) $abans[(int)$r['tpv_art']] = ($abans[(int)$r['tpv_art']] ?? 0) + (float)$r['tpv_can'];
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
            if ($st) {
                if ($pre === null) {                       // no estaba en el magatzem: lo da de alta y le pone control de stock
                    stock_mov($art, $des, 0.0);
                    try { ex('UPDATE t11art SET art_st = 1 WHERE art_cod = ? AND (art_st IS NULL OR art_st = 0)', [$art]); } catch (Throwable $e) {}
                }
                if ($dia && es_si($a['art_dia'] ?? '')) ex("UPDATE $T SET tpv_can = 0 WHERE tpv_art = ?", [$art]);
                else stock_mov($art, $des, -$can);
            }
            ex("INSERT INTO t73albl (tpv_doc, tpv_num, tpv_fec, tpv_cli, tpv_art, tpv_des, tpv_can, tpv_reg, tpv_can1, tpv_pre1) VALUES (?,?,?,-1,?,?,?,'D',?,?)",
               [$doc, ++$num, $fec, $art, $des, $can, $can, $pre ?? 0.0]);
            if ($can > 0) $ara[$art] = ($ara[$art] ?? 0) + $can;
        }
        // Botiga DIRECTA amb l'Oficina: com si hagués arribat el .MMM (FACWIN Recibe1.pas CreaDev) → al albarán de venta del día
        $alb = dev_oficina($fec, $abans, $ara, $albAbans);
        if ($num) ex('UPDATE t73alb SET tpv_nom = ? WHERE tpv_doc = ?', [$alb !== '' ? $alb : null, $doc]);
        else ex('DELETE FROM t73alb WHERE tpv_doc = ?', [$doc]);   // sin líneas no queda albarán
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $num;
}

/** DEVOLUCIONS → OFICINA (botiga directa, sin .MMM), como CreaDev de FACWIN (Recibe1.pas) con EM_DEV marcado en la ficha Empresa:
 *  el cliente es el de la botiga (t49ten.em_cli) y la serie la suya (em_ser); va al albarán de venta de ese día y cliente que no esté
 *  facturado o, si no hay, a uno nuevo. Cada artículo devuelto suma a LIN_DEV/LIN_DEV1 de su línea (si no la hay, línea nueva con
 *  cantidad 0). Solo pasa lo devuelto en positivo. Como se puede corregir todo el día, se aplica la diferencia con lo que ya se pasó
 *  ($abans, en el albarán $albAbans = t73alb.tpv_nom). Devuelve la clave del albarán ('' si no se ha pasado nada). Dentro de la transacción. */
function dev_oficina(string $fec, array $abans, array $ara, string $albAbans): string {
    if (!directa_oficina()) return '';
    $B = base_empresa(); if ($B === '') return '';
    $tda = (int)($_SESSION['tienda_cod'] ?? 0); $any = (int)substr($fec, 0, 4);
    $emp = empresa_oficina();                                               // la fitxa Empresa de la botiga (t49ten.em_emp)
    if (!$emp || !es_si($emp['em_dev'] ?? '')) return '';                     // Empresa sin «Devolucions»: como FACWIN, no crea nada
    $ten = q1("SELECT em_cli, em_ser FROM `$B`.t49ten WHERE em_cod = ?", [$tda]);
    $cli = (int)($ten['em_cli'] ?? 0);
    if (!$cli) { error_log("tpvweb dev_oficina: la botiga $tda no té client (t49ten.em_cli)"); return ''; }   // FACWIN: sin cliente no pasa nada
    $k = q1("SELECT * FROM `$B`.clients WHERE cli_cod = ?", [$cli]) ?? [];
    $serie = trim((string)($ten['em_ser'] ?? ''));
    $gs = $serie !== '' ? q1("SELECT g_cod, g_iva FROM `$B`.gserie WHERE g_cod = ?", [$serie]) : null;
    $gs ??= q1("SELECT g_cod, g_iva FROM `$B`.gserie ORDER BY g_cod LIMIT 1");
    $serie = (string)($gs['g_cod'] ?? 'A'); $conIva = es_si($gs['g_iva'] ?? '');

    // el albarán de la vez anterior; si no se pasó o ya no existe, lo de antes no cuenta y se pasa todo
    $cab = $albAbans !== '' ? q1("SELECT * FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ?", [$any, $albAbans]) : null;
    if (!$cab) $abans = [];

    // diferencia por artículo con lo que ya se había pasado
    $dif = [];
    foreach ($ara as $a => $v) $dif[$a] = $v - ($abans[$a] ?? 0);
    foreach ($abans as $a => $v) if (!isset($ara[$a])) $dif[$a] = -$v;
    $dif = array_filter($dif, fn($v) => abs($v) > 0.0001);
    if (!$dif) return $cab ? (string)$cab['alb_clave'] : '';
    if ($cab && trim((string)$cab['alb_fact']) !== '')
        throw new RuntimeException("Les devolucions d'aquest dia ja són a l'albarà $albAbans i està FACTURAT: no es poden modificar.");
    if (!$cab) $cab = q1("SELECT * FROM `$B`.albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND (alb_fact IS NULL OR alb_fact = '') ORDER BY alb_num LIMIT 1", [$any, $cli, $fec]);
    // Caixa 5.131 (22/12/2026, l'usuari: «cuando entran devoluciones, siempre busca el primer albarán de ese cliente del día. Nunca haga un
    // albarán en negativo. Tampoco se acepta»): sense albarà del dia del client de la botiga, les devolucions no es desen (no es crea cap albarà)
    if (!$cab && array_filter($dif, fn($v) => $v > 0))
        throw new RuntimeException('No hi ha cap albarà del client ' . $cli . ' del ' . date('d/m/Y', strtotime($fec)) . ' a l\'Oficina: les devolucions no es poden desar (no es fa cap albarà en negatiu).');
    if (!$cab) {
        if (!array_filter($dif, fn($v) => $v > 0)) return '';
        $n = (int)(q1("SELECT COALESCE(MAX(alb_num), 0) + 1 n FROM `$B`.albcab WHERE `any` = ? AND alb_serie = ? FOR UPDATE", [$any, $serie])['n'] ?? 1);
        ex("INSERT INTO `$B`.albcab (`any`, alb_clave, alb_num, alb_serie, alb_cli, alb_fec, alb_tip, alb_via, alb_ref, alb_abo, alb_ruta, alb_veh, alb_dto, alb_pts)
            VALUES (?,?,?,?,?,?,?, '1', ?, ?, ?, ?, ?, 0)",
           [$any, $serie . $n, $n, $serie, $cli, $fec, es_si($k['cli_inc'] ?? '') ? 'T' : 'F', mb_substr('Devolucions botiga ' . $tda, 0, 40), $fec, $k['cli_rut'] ?? null, $k['cli_veh'] ?? null, (float)($k['cli_dto'] ?? 0)]);
        $cab = q1("SELECT * FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ?", [$any, $serie . $n]);
    }
    $clave = (string)$cab['alb_clave']; $tip = (string)$cab['alb_tip'] === 'F' ? 'F' : 'T';
    $imp = fn($can, $dev, $pre, $dto) => round(($can - $dev) * $pre * (1 - $dto / 100), 2);   // como erpweb/inc/albara.php

    // Caixa 5.132 (22/12/2026, l'usuari: «una devolución se pone en el primer albarán de venta y que no sea negativo la cantidad; si quedase en
    // negativo, la cantidad que sobre se podría pasar al segundo o al tercer viaje de ese cliente»): cada article es descompta (Devol.) dels
    // albarans del dia del client per ordre de viatge, mai més del que s'hi ha servit; si no hi cap, no s'accepta. Mai línies noves en negatiu.
    $albs = q("SELECT * FROM `$B`.albcab WHERE `any` = ? AND alb_cli = ? AND alb_fec = ? AND (alb_fact IS NULL OR alb_fact = '') ORDER BY COALESCE(alb_via, '9'), alb_num FOR UPDATE", [$any, $cli, $fec]);
    if (!$albs) $albs = [$cab];
    $tocats = [];
    foreach ($dif as $art => $d) {
        $ordre = $d > 0 ? $albs : array_reverse($albs); $q = round(abs($d), 3); $nomArt = '';
        foreach ($ordre as $c) {
            if ($q <= 0.0005) break;
            $l = q1("SELECT lin_num, lin_can, lin_dev, lin_dev1, lin_pre, lin_dto, lin_des FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? AND lin_art = ? ORDER BY lin_num LIMIT 1", [$any, $c['alb_clave'], $art]);
            if (!$l) continue; $nomArt = trim((string)$l['lin_des']);
            $p = $d > 0 ? min($q, round((float)$l['lin_can'] - (float)$l['lin_dev'], 3)) : min($q, (float)$l['lin_dev']);
            if ($p <= 0.0005) continue;
            $s = $d > 0 ? $p : -$p; $q = round($q - $p, 3);
            $dv = round((float)$l['lin_dev'] + $s, 3);
            if ((float)$l['lin_can'] == 0.0 && $dv <= 0) ex("DELETE FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$any, $c['alb_clave'], $l['lin_num']]);   // línies velles en negatiu
            else { $i = $imp((float)$l['lin_can'], $dv, (float)$l['lin_pre'], (float)$l['lin_dto']);
                ex("UPDATE `$B`.alblin SET lin_dev = ?, lin_dev1 = ?, lin_imp = ?, lin_imp1 = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$dv, round((float)$l['lin_dev1'] + $s, 3), $i, $i, $any, $c['alb_clave'], $l['lin_num']]); }
            $tocats[(string)$c['alb_clave']] = $c;
        }
        if ($d > 0 && $q > 0.0005) {
            if ($nomArt === '') $nomArt = trim((string)(q1("SELECT art_des FROM `$B`.articles WHERE art_cod = ?", [$art])['art_des'] ?? $art));
            throw new RuntimeException('De ' . $nomArt . ' no es poden tornar ' . (0 + round($q, 3)) . ': als albarans d\'avui del client ' . $cli . ' no n\'hi ha prou (la quantitat quedaria en negatiu). No s\'accepta.');
        }
    }
    foreach ($tocats as $kk => $c) {
        $ls = q("SELECT lin_iva, lin_imp FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ?", [$any, $kk]);
        dev_oficina_totals($B, $any, $kk, $ls, (string)$c['alb_tip'] === 'F' ? 'F' : 'T', (float)$c['alb_dto']);
        $tt = (float)(q1("SELECT alb_pts FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ?", [$any, $kk])['alb_pts'] ?? 0);
        if ($tt < -0.004) throw new RuntimeException('Amb aquestes devolucions l\'albarà ' . $c['alb_serie'] . '-' . $c['alb_num'] . ' quedaria en negatiu: no s\'accepta.');
    }
    return (string)$albs[0]['alb_clave'];

    foreach ($dif as $art => $d) {   // (abans de 5.132; ja no s'hi arriba)
        $l = q1("SELECT lin_num, lin_can, lin_dev, lin_dev1, lin_pre, lin_dto FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? AND lin_art = ? ORDER BY lin_num LIMIT 1", [$any, $clave, $art]);
        if ($l) {
            $dev = round((float)$l['lin_dev'] + $d, 3); $dev1 = round((float)$l['lin_dev1'] + $d, 3);
            if ((float)$l['lin_can'] == 0.0 && $dev <= 0) { ex("DELETE FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$any, $clave, $l['lin_num']]); continue; }
            $i = $imp((float)$l['lin_can'], $dev, (float)$l['lin_pre'], (float)$l['lin_dto']);
            ex("UPDATE `$B`.alblin SET lin_dev = ?, lin_dev1 = ?, lin_imp = ?, lin_imp1 = ? WHERE `any` = ? AND lin_clave = ? AND lin_num = ?", [$dev, $dev1, $i, $i, $any, $clave, $l['lin_num']]);
            continue;
        }
        if ($d <= 0) continue;
        $a = q1("SELECT a.art_des, a.art_gru, a.art_alm, a.art_prod, a.art_env, a.art_fab, a.art_car, a.art_codp, t.tpci FROM `$B`.articles a LEFT JOIN `$B`.tiva t ON t.g_cod = a.art_iva WHERE a.art_cod = ?", [$art]);
        if (!$a) continue;
        // precio: tarifa especial del cliente, si no la suya, si no la 1; con IVA (pv1) si el albarán lleva IVA incluido, si no sin (pv1s)
        $p = null; foreach (array_filter([(int)($k['cli_esp'] ?? 0), (int)($k['cli_tar'] ?? 0), 1]) as $tar) { $p = q1("SELECT pv1, pv1s, dto1 FROM `$B`.artpreu WHERE art_cod = ? AND art_tar = ?", [$art, $tar]); if ($p) break; }
        $pre = (float)($tip === 'T' ? ($p['pv1'] ?? 0) : ($p['pv1s'] ?? $p['pv1'] ?? 0));
        $dto = es_si($k['cli_dtot'] ?? '') ? (float)($p['dto1'] ?? 0) : 0.0;
        $iva = $conIva ? (float)($a['tpci'] ?? 0) : 0.0;
        $num = (int)(q1("SELECT COALESCE(MAX(lin_num), 0) + 1 n FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ?", [$any, $clave])['n'] ?? 1);
        $i = $imp(0.0, $d, $pre, $dto);
        ex("INSERT INTO `$B`.alblin (`any`, lin_clave, lin_num, lin_serie, lin_doc, lin_art, lin_des, lin_can, lin_can1, lin_dev, lin_dev1, lin_pre, lin_iva, lin_dto, lin_imp, lin_imp1,
              lin_fec, lin_cli, lin_via, lin_rut, lin_abo, lin_veh, lin_artp, lin_st, lin_alm, lin_gru1, lin_env, lin_fab, lin_car, lin_enc)
            VALUES (?,?,?,?,?,?,?, 0, 0, ?,?,?,?,?,?,?, ?,?,?,?,?,?,?, 1, ?,?,?,?,?, '')",
           [$any, $clave, $num, $cab['alb_serie'], $cab['alb_num'], $art, mb_substr((string)$a['art_des'], 0, 35), $d, $d, $pre, $iva, $dto, $i, $i,
            $fec, $cli, $cab['alb_via'], $cab['alb_ruta'], $fec, $cab['alb_veh'], $a['art_codp'] ?: $art, $a['art_alm'] ?: 1, $a['art_prod'], $a['art_env'], es_si($a['art_fab'] ?? '') ? 'T' : 'F', $a['art_car']]);
    }
    $ls = q("SELECT lin_iva, lin_imp FROM `$B`.alblin WHERE `any` = ? AND lin_clave = ?", [$any, $clave]);
    if (!$ls && str_starts_with((string)$cab['alb_ref'], 'Devolucions botiga')) { ex("DELETE FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ?", [$any, $clave]); return ''; }
    dev_oficina_totals($B, $any, $clave, $ls, $tip, (float)$cab['alb_dto']);
    // Caixa 5.131: l'albarà no pot quedar en negatiu (més devolucions que el que s'ha servit): no s'accepta
    $tt = (float)(q1("SELECT alb_pts FROM `$B`.albcab WHERE `any` = ? AND alb_clave = ?", [$any, $clave])['alb_pts'] ?? 0);
    if ($tt < -0.004) throw new RuntimeException('Amb aquestes devolucions l\'albarà ' . $cab['alb_serie'] . '-' . $cab['alb_num'] . ' quedaria en negatiu (' . number_format($tt, 2, ',', '.') . ' €): no s\'accepta. Revisa les quantitats.');
    return $clave;
}

/** Totales del albarán como erpweb/inc/albara.php alb_totals (hasta 3 tipos de IVA; 'T' precios con IVA, 'F' sin IVA). */
function dev_oficina_totals(string $B, int $any, string $clave, array $ls, string $tip, float $dtoG): void {
    $per = []; foreach ($ls as $l) { $iv = (string)(float)$l['lin_iva']; $per[$iv] = ($per[$iv] ?? 0) + (float)$l['lin_imp']; }
    ksort($per, SORT_NUMERIC);
    $t = ['alb_pts' => 0.0, 'alb_des' => 0.0]; $i = 0;
    foreach ($per as $iva => $brut) {
        if (++$i > 3) throw new RuntimeException("L'albarà $clave tindria més de 3 tipus d'IVA.");
        $desc = round($brut * $dtoG / 100, 2); $bd = $brut - $desc; $iv = (float)$iva;
        if ($tip === 'F') { $base = round($bd, 2); $quota = round($base * $iv / 100, 2); $tot = $base + $quota; }
        else { $base = round($bd / (1 + $iv / 100), 2); $quota = round($bd - $base, 2); $tot = $bd; }
        $t["alb_bru$i"] = round($brut, 2); $t["alb_bim$i"] = $base; $t["alb_iva$i"] = $quota; $t["alb_tiva$i"] = $iv; $t["alb_req$i"] = 0; $t["alb_treq$i"] = 0;
        $t['alb_pts'] += $tot; $t['alb_des'] += $desc;
    }
    for ($j = $i + 1; $j <= 3; $j++) foreach (['bru', 'bim', 'iva', 'tiva', 'req', 'treq'] as $c) $t["alb_$c$j"] = 0;
    $t['alb_pts'] = round($t['alb_pts'], 2); $t['alb_des'] = round($t['alb_des'], 2);
    $set = []; $v = []; foreach ($t as $c => $x) { $set[] = "`$c` = ?"; $v[] = $x; }
    ex("UPDATE `$B`.albcab SET " . implode(', ', $set) . ' WHERE `any` = ? AND alb_clave = ?', array_merge($v, [$any, $clave]));
}
