<?php
// Envío a la central: el mismo paquete .MMM que genera el tpvwin en "Enviar datos" (TpvEnvC.pas),
// con las tablas *TRAS en formato Paradox. Se genera al cerrar el Z y se puede volver a descargar desde Cierres.
declare(strict_types=1);
require_once __DIR__ . '/paradox.php';
require_once __DIR__ . '/mmm.php';
require_once __DIR__ . '/ajustes.php';

/** Lanza una consulta y, si la tabla no existe en esta instalación, devuelve null (esa tabla no se envía). */
function envio_q(string $sql, array $p = []): ?array {
    try { return q($sql, $p); } catch (PDOException $e) { error_log('tpvweb envío: ' . $e->getMessage()); return null; }
}

/** Busca la tabla en la base del año y en la común (en el tpvwin unas están en la carpeta del año y otras en TPVWIN).
 *  $sql lleva {T} donde va el nombre. Devuelve las filas, o null si la tabla no existe en ningún sitio. */
function envio_t(array $nombres, string $sql, array $p = [], bool $comunPrimero = false): ?array {
    foreach ($nombres as $n) {
        $donde = $comunPrimero ? [tcom($n), $n] : [$n, tcom($n)];
        foreach (array_unique($donde) as $t) {
            try { return q(str_replace('{T}', $t, $sql), $p); } catch (PDOException $e) {}
        }
    }
    error_log('tpvweb envío: no se encuentra la tabla ' . implode('/', $nombres));
    return null;
}

/** Paquete con los cierres hechos entre $desde y $hasta (Y-m-d), sus tickets y movimientos, los créditos pendientes,
 *  los encargos desde $desde, los clientes y la presencia. Devuelve [nombre del fichero, contenido]. */
/** Datos maestros que se envían enteros si se marca su casilla (como el R02 de la tienda 02). */
const ENVIO_MAESTROS = [
    1 => ['T11ART.db', 'T11ALERG.db', 'T11ARTM.db', 'T11ARTB.db', 'T31VEN.DB', 'T32CAI.DB', 'T14IVA.DB', 'T11ARTN.db', 'T11TAR.db', 'T11PROM.DB'],
    2 => ['T15CONF.db', 'T33PAN.DB'],
    3 => ['T13TRA.db', 'T13HUE.DB'],
    5 => ['T43TEX.db', 'T43TEXN.db'],
    6 => ['T34MES.DB'],
    7 => ['T41TIP.db'],
];

/** $on = casillas para este envío (si no, las de la configuración). */
function envio_paquete(string $desde, string $hasta, ?int $ts = null, string $quien = '', ?array $on = null): array {
    $ts ??= time();
    $T = fn(string $f) => file_get_contents(__DIR__ . '/mmm/' . $f);
    $tablas = [];                                                     // nombre en el paquete => [plantilla .db, filas, plantilla .PX o null]
    $on = ($on ?? []) + envio_conf();                                 // casillas de este envío o las de Gestió > Comunicacions > Configuració

    $GLOBALS['envio_zs'] = [];                                        // los Z que van en el paquete (para enseñarlos)
    $cie = !$on[12] ? [] : envio_q('SELECT * FROM t24cie WHERE num_fec >= ? AND num_fec <= ? ORDER BY num_z', [$desde, $hasta]) ?? [];
    if ($cie) {
        $zs = array_map(fn($c) => (int)$c['num_z'], $cie); $GLOBALS['envio_zs'] = $zs; $in = implode(',', array_fill(0, count($zs), '?'));
        $tablas['T21TRAS.db']  = ['T21TRAS.db',  envio_q("SELECT * FROM t21cab WHERE tpv_z IN ($in) ORDER BY tpv_z, tpv_doc", $zs) ?? []];
        $tablas['T21TRASL.db'] = ['T21TRASL.db', envio_q("SELECT * FROM t21lin WHERE tpv_z IN ($in) ORDER BY tpv_z, tpv_doc, tpv_num", $zs) ?? []];
        $tablas['T24TRAS.db']  = ['T24TRAS.db',  $cie];
    }
    // Movimientos de los Z ya cerrados en esas fechas
    $mov = !$on[11] ? null : envio_q('SELECT m.* FROM t42mov m JOIN t24cie c ON c.num_z = m.g_numz AND c.num_fec IS NOT NULL WHERE m.g_fec >= ? AND m.g_fec <= ? ORDER BY m.g_numz', [$desde, $hasta]);
    if ($mov) $tablas['T42TRAS.DB'] = ['T42TRAS.db', $mov];
    // Crédito: siempre todo lo pendiente de cobrar
    $cre = !$on[10] ? null : envio_q('SELECT * FROM ' . tcre() . " WHERE g_pag IS NULL OR g_pag = '' ORDER BY g_numz");
    if ($cre) $tablas['T44TRAS.db'] = ['T44TRAS.db', $cre];
    // Encargos desde la fecha inicial (también los de días posteriores)
    $enc = !$on[13] ? null : envio_q('SELECT * FROM t71enc WHERE tpv_fec >= ? ORDER BY tpv_doc', [$desde]);
    if ($enc) {
        $docs = array_map(fn($e) => (int)$e['tpv_doc'], $enc); $in = implode(',', array_fill(0, count($docs), '?'));
        $tablas['T71TRAS.db']  = ['T71TRAS.db',  $enc];
        $tablas['T71TRASL.db'] = ['T71TRASL.db', envio_q("SELECT * FROM t71encl WHERE tpv_doc IN ($in) ORDER BY tpv_doc, tpv_num", $docs) ?? []];
        if (($fij = envio_t(['t70encl'], 'SELECT * FROM {T}', [], true)) !== null) $tablas['T70ENCL.DB'] = ['T70ENCL.db', $fij, 'T70ENCL.PX'];   // encargos fijos
    }
    // Albaranes (devoluciones) de esas fechas, con sus líneas
    $alb = !$on[15] ? null : envio_t(['t73alb'], 'SELECT * FROM {T} WHERE tpv_fec >= ? AND tpv_fec <= ? ORDER BY tpv_doc', [$desde, $hasta]);
    if ($alb) {
        $docs = array_map(fn($e) => (int)$e['tpv_doc'], $alb); $in = implode(',', array_fill(0, count($docs), '?'));
        $tablas['T73TRAS.db']  = ['T73TRAS.db', $alb];
        $tablas['T73TRASL.db'] = ['T73TRASL.db', envio_t(['t73albl', 't73lin', 't73albaral'], "SELECT * FROM {T} WHERE tpv_doc IN ($in) ORDER BY tpv_doc, tpv_num", $docs) ?? []];
    }
    if ($on[4] && $cli = envio_q('SELECT * FROM t12cli')) $tablas['T12CLI.db'] = ['T12CLI.db', $cli, 'T12CLI.PX'];
    if ($on[9] && $pre = envio_q('SELECT * FROM t60pres')) $tablas['T60PRES.db'] = ['T60PRES.db', $pre, 'T60PRES.PX'];
    if ($sal = (sal_te_calaix() ? envio_q('SELECT * FROM t23sal WHERE COALESCE(num_cal, 1) = ' . term_calaix()) : envio_q('SELECT * FROM t23sal'))) $tablas['T23SAL.db'] = ['T23SAL.db', $sal];
    // Previsió forn (comandas al obrador, T72PED) desde la fecha inicial, como el tpvwin; las de esas fechas quedan como enviadas
    if (!empty($on[14]) && ($ped = envio_t(['t72ped'], 'SELECT * FROM {T} WHERE lin_fec >= ? ORDER BY lin_fec, lin_via, lin_num', [$desde]))) {
        $tablas['T72TRAS.DB'] = ['T72TRAS.db', $ped];
        try { ex('UPDATE t72ped SET lin_env = ? WHERE lin_fec >= ? AND lin_fec <= ?', ['SI', $desde, $hasta]); } catch (Throwable $e) {}
    }
    // Artículos, pantalla, treballadors: la tabla entera (si existe en esta instalación)
    foreach (ENVIO_MAESTROS as $n => $lista) if (!empty($on[$n])) foreach ($lista as $nom) {
        $tb = strtoupper(pathinfo($nom, PATHINFO_FILENAME));
        if (($f = envio_t([strtolower($tb)], 'SELECT * FROM {T}')) === null) continue;
        if ($tb === 'T13TRA' && array_filter($f, fn($r) => seg_clau_xifrada((string)($r['g_cla'] ?? '')))) continue;   // 4.21: xifrades, el tpvwin no les entén
        $tablas[$nom] = [$tb . '.db', $f, is_file(__DIR__ . '/mmm/' . $tb . '.PX') ? $tb . '.PX' : null];
    }
    // Tablas que el tpvwin envía enteras
    // 4.71 (13/12/2026, l'usuari, amb el paquet R02131210322026.MMM del TPVWIN: «sin los campos que no tiene FACWIN»): T52ACC amb els
    //   camps exactes del TPVWIN que llegeix FACWIN (T52ACC_FW.db = la capçalera d'aquell paquet, sense dades); els 5 nous (EM_ENCC...) no hi van
    foreach (['T80ALM.DB' => ['T80ALM.db', 't80alm', 16], 'T61APC3.DB' => ['T61APC3.db', 't61apc3', 18], 'T52ACC.DB' => ['T52ACC_FW.db', 't52acc', 0], 'T90MENC.db' => ['T90MENC.db', 't90menc', 17]] as $nom => [$pl, $tb, $n])
        if (($n === 0 || $on[$n]) && ($f = envio_t([$tb], 'SELECT * FROM {T}', [], true)) !== null) $tablas[$nom] = [$pl, $f];
    // TPVTEMP: una fila con las fechas del envío y quién lo hace (como el tpvwin)
    if ($tablas) $tablas['TPVTEMP.db'] = ['TPVTEMP.db', [['tpv_fec' => $desde, 'tpv_des1' => date('d/m/Y', strtotime($hasta)), 'tpv_des' => mb_substr($quien, 0, 30)]]];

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

/** Texto con los Z del último paquete preparado, para comprobarlos al recibir en la central. */
function envio_zs_txt(): string {
    $z = $GLOBALS['envio_zs'] ?? [];
    return $z ? (count($z) === 1 ? 'Z ' . $z[0] : 'Z ' . implode(', ', $z)) : 'sin Z';
}

/** Número de tienda (Botiga): el de Gestió > CONFIGURACIO TICKET (T51EMP.EM_TERM, como el tpvwin);
 *  si no está, el que se puso antes en la configuración FTP o en config.php. */
function envio_tienda(): string {
    static $t = null;
    if ($t !== null) return $t;
    if (directa_oficina() && (int)($_SESSION['tienda_cod'] ?? 0) > 0) return $t = (string)(int)$_SESSION['tienda_cod'];   // botiga directa: el seu codi
    $r = tiquet_fila();
    $v = trim((string)($r['em_term'] ?? ''));
    if ($v === '' && !array_key_exists('em_term', $r)) {
        $f = dirname(__DIR__) . '/data/ticketcfg.php';
        $v = is_file($f) ? trim((string)(((array)include $f)['term'] ?? '')) : '';
    }
    $v = preg_replace('/\D/', '', $v);
    return $t = ($v !== '' ? str_pad($v, 2, '0', STR_PAD_LEFT) : envio_tienda_cfg());
}

/** Número de tienda de la configuración FTP antigua o de config.php. */
function envio_tienda_cfg(): string {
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
        $f = q1('SELECT c.num_fec, t.g_des FROM t24cie c LEFT JOIN t13tra t ON t.g_cod = c.num_cai WHERE c.num_z = ?', [$z]);
        $dia = substr((string)($f['num_fec'] ?? date('Y-m-d')), 0, 10);
        $ult = envio_carpeta() . '/ultimo_envio' . (directa_oficina() ? '_' . (int)envio_tienda() : '') . '.txt';   // 4.70: botigues directes, cadascuna el seu
        $desde = trim((string)@file_get_contents($ult));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || $desde > $dia || $desde < date('Y-m-d', strtotime($dia . ' -31 days'))) $desde = $dia;
        [$nombre, $bytes] = envio_paquete($desde, $dia, null, trim((string)($f['g_des'] ?? '')));
        $ruta = envio_carpeta() . '/' . $nombre;
        if (@file_put_contents($ruta, $bytes, LOCK_EX) === false) throw new RuntimeException('no se pudo escribir ' . $ruta);
        @file_put_contents($ult, $dia, LOCK_EX);
        return $nombre;
    } catch (Throwable $e) {
        error_log('tpvweb envío del Z ' . $z . ': ' . $e->getMessage());
        return null;
    }
}
