<?php
// Envío a la central: el mismo paquete .MMM que genera el tpvwin en "Enviar datos" (TpvEnvC.pas),
// con las tablas *TRAS en formato Paradox. Se genera al cerrar el Z y se puede volver a descargar desde Cierres.
declare(strict_types=1);
require_once __DIR__ . '/paradox.php';
require_once __DIR__ . '/mmm.php';

/** Lanza una consulta y, si la tabla no existe en esta instalación, devuelve null (esa tabla no se envía). */
function envio_q(string $sql, array $p = []): ?array {
    try { return q($sql, $p); } catch (PDOException $e) { error_log('tpvweb envío: ' . $e->getMessage()); return null; }
}

/** Paquete con los cierres hechos entre $desde y $hasta (Y-m-d), sus tickets y movimientos, los créditos pendientes,
 *  los encargos desde $desde, los clientes y la presencia. Devuelve [nombre del fichero, contenido]. */
function envio_paquete(string $desde, string $hasta, ?int $ts = null): array {
    $ts ??= time();
    $T = fn(string $f) => file_get_contents(__DIR__ . '/mmm/' . $f);
    $tablas = [];                                                     // nombre en el paquete => [plantilla .db, filas, plantilla .PX o null]

    $cie = envio_q('SELECT * FROM t24cie WHERE num_fec >= ? AND num_fec <= ? ORDER BY num_z', [$desde, $hasta]) ?? [];
    if ($cie) {
        $zs = array_map(fn($c) => (int)$c['num_z'], $cie); $in = implode(',', array_fill(0, count($zs), '?'));
        $tablas['T21TRAS.db']  = ['T21TRAS.db',  envio_q("SELECT * FROM t21cab WHERE tpv_z IN ($in) ORDER BY tpv_z, tpv_doc", $zs) ?? []];
        $tablas['T21TRASL.db'] = ['T21TRASL.db', envio_q("SELECT * FROM t21lin WHERE tpv_z IN ($in) ORDER BY tpv_z, tpv_doc, tpv_num", $zs) ?? []];
        $tablas['T24TRAS.db']  = ['T24TRAS.db',  $cie];
    }
    // Movimientos de los Z ya cerrados en esas fechas
    $mov = envio_q('SELECT m.* FROM t42mov m JOIN t24cie c ON c.num_z = m.g_numz AND c.num_fec IS NOT NULL WHERE m.g_fec >= ? AND m.g_fec <= ? ORDER BY m.g_numz', [$desde, $hasta]);
    if ($mov) $tablas['T42TRAS.DB'] = ['T42TRAS.db', $mov];
    // Crédito: siempre todo lo pendiente de cobrar
    $cre = envio_q('SELECT * FROM ' . tcre() . " WHERE g_pag IS NULL OR g_pag = '' ORDER BY g_numz");
    if ($cre) $tablas['T44TRAS.db'] = ['T44TRAS.db', $cre];
    // Encargos desde la fecha inicial (también los de días posteriores)
    $enc = envio_q('SELECT * FROM t71enc WHERE tpv_fec >= ? ORDER BY tpv_doc', [$desde]);
    if ($enc) {
        $docs = array_map(fn($e) => (int)$e['tpv_doc'], $enc); $in = implode(',', array_fill(0, count($docs), '?'));
        $tablas['T71TRAS.db']  = ['T71TRAS.db',  $enc];
        $tablas['T71TRASL.db'] = ['T71TRASL.db', envio_q("SELECT * FROM t71encl WHERE tpv_doc IN ($in) ORDER BY tpv_doc, tpv_num", $docs) ?? []];
    }
    if ($cli = envio_q('SELECT * FROM t12cli')) $tablas['T12CLI.db'] = ['T12CLI.db', $cli, 'T12CLI.PX'];
    if ($pre = envio_q('SELECT * FROM t60pres')) $tablas['T60PRES.db'] = ['T60PRES.db', $pre, 'T60PRES.PX'];
    if ($sal = envio_q('SELECT * FROM t23sal')) $tablas['T23SAL.db'] = ['T23SAL.db', $sal];

    $fich = [];
    foreach ($tablas as $nombre => $t) {
        [$pl, $filas, $plPx] = $t + [2 => null];
        [$db, $px] = px_tabla($T($pl), $filas, $plPx !== null ? $T($plPx) : null);
        $fich[$nombre] = $db;
        if ($px !== null) $fich[preg_replace('/\.db$/i', '.PX', $nombre)] = $px;
    }
    // Nombre como el del tpvwin: prefijo + tienda (2 cifras) + díames + horaminuto + año
    $nombre = (string)(cfg('mmm_prefijo') ?? 'R') . str_pad(envio_tienda(), 2, '0', STR_PAD_LEFT) . date('dmHiY', $ts) . '.MMM';
    return [$nombre, mmm_paquete($fich, $ts)];
}

/** Número de tienda con el que entra en el facwin: el de Funciones > Enviament central, o si no el de config.php. */
function envio_tienda(): string {
    $f = dirname(__DIR__) . '/data/ftp.php';
    $t = is_file($f) ? trim((string)(((array)include $f)['tienda'] ?? '')) : '';
    return $t !== '' ? $t : (string)(cfg('mmm_tienda') ?? '01');
}

/** Carpeta donde se dejan los envíos (no accesible desde internet). */
function envio_carpeta(): string {
    $d = (string)(cfg('mmm_carpeta') ?: dirname(__DIR__) . '/data/enviar');
    if (!is_dir($d)) @mkdir($d, 0770, true);
    return $d;
}

/** Se llama al cerrar un Z: como el tpvwin, envía desde el día del último envío hasta el día de este Z
 *  (así entran los Z que se hayan cerrado desde entonces) y lo deja en la carpeta de envío. Nunca impide el cierre. */
function envio_al_cerrar(int $z): ?string {
    try {
        $f = q1('SELECT num_fec FROM t24cie WHERE num_z = ?', [$z]);
        $dia = substr((string)($f['num_fec'] ?? date('Y-m-d')), 0, 10);
        $ult = envio_carpeta() . '/ultimo_envio.txt';
        $desde = trim((string)@file_get_contents($ult));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || $desde > $dia || $desde < date('Y-m-d', strtotime($dia . ' -31 days'))) $desde = $dia;
        [$nombre, $bytes] = envio_paquete($desde, $dia);
        $ruta = envio_carpeta() . '/' . $nombre;
        if (@file_put_contents($ruta, $bytes, LOCK_EX) === false) throw new RuntimeException('no se pudo escribir ' . $ruta);
        @file_put_contents($ult, $dia, LOCK_EX);
        return $nombre;
    } catch (Throwable $e) {
        error_log('tpvweb envío del Z ' . $z . ': ' . $e->getMessage());
        return null;
    }
}
