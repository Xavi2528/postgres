<?php
// REBRE DADES: como "Recibir datos" del tpvwin (TpvEnvC.pas). La central deja en el FTP, carpeta \TPVWIN, paquetes .MMM
// que empiezan por T o R + número de tienda (T06....MMM o R06....MMM). Se descargan (y se borran del FTP, como hace el tpvwin), se abren y
// cada tabla Paradox que traen sustituye a la tabla del mismo nombre de la base (T13TRA -> t13tra, T11ART -> t11art...).
declare(strict_types=1);
require_once __DIR__ . '/ftp.php';
require_once __DIR__ . '/paradox.php';

/** Grupos de la pantalla de recibir del tpvwin: nº de casilla (DBDATn) => [texto, prefijos de las tablas]. */
// T49TURNO (torns MATI/TARDA) va con la tienda, no con los treballadors (xavi, 15/11/2026).
const REBRE_GRUPOS = [
    1 => ['ARTICLES/GRUPS/TARIFA', ['T11', 'T14', 'T31', 'T32']], 2 => ['CONFIGURACIO PANTALLA', ['T15', 'T33']], 3 => ['TREBALLADORS', ['T13']],
    4 => ['CLIENTS', ['T12']], 5 => ['TEXTES', ['T43']], 6 => ['TAULA', ['T34']], 7 => ['TIPUS MOVIMENTS', ['T41']],
    8 => ['CONFIGURACIO TIQUET', ['T51', 'T49']], 14 => ['PREVISIO FORN', ['T72']], 17 => ['MISSATGES', ['T90']], 18 => ['APPCC', ['T61']],
];
/** Tablas que el tpvwin deja en la carpeta común (TPVWIN) y no en la del año. */
const REBRE_COMUNES = ['T51', 'T52', 'T61', 'T90', 'T44'];

function rebre_carpeta(string $sub = ''): string {
    $d = dirname(__DIR__) . '/data/rebre' . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($d)) @mkdir($d, 0770, true);
    return $d;
}

/** Abre un .MMM (formato TArchiver): devuelve [nombre => contenido]. */
function mmm_extraer(string $b): array {
    if (strlen($b) < 0x111 || unpack('V', $b, 0)[1] !== 0x1238) throw new RuntimeException('No es un paquete .MMM del tpvwin.');
    $p = 0x10D; $cl = unpack('V', $b, $p)[1]; $p += 4 + $cl;                  // comentario
    $out = []; $n = strlen($b);
    while ($p + 4 <= $n) {
        $nl = unpack('V', $b, $p)[1]; if ($nl <= 0 || $nl > 255) break;
        $nombre = substr($b, $p + 4, $nl); $p += 4 + $nl + 10 + 4 + 2 + 4 + 4 + 1;   // nombre, fecha, atributos, segmento, offsets, flags
        $t = unpack('Vus/Vcs', $b, $p); $p += 16;
        $fin = $p + $t['cs']; $datos = '';
        while ($p < $fin) {
            $len = unpack('l', pack('L', unpack('V', $b, $p)[1]))[1]; $crc = unpack('V', $b, $p + 4)[1]; $p += 8;
            $trozo = substr($b, $p, abs($len)); $p += abs($len);
            if (mmm_crc($trozo) !== $crc) throw new RuntimeException('El paquete está dañado (' . $nombre . ').');
            $datos .= $len < 0 ? $trozo : gzuncompress($trozo);
        }
        if (strlen($datos) !== $t['us']) throw new RuntimeException('El paquete está incompleto (' . $nombre . ').');
        $out[$nombre] = $datos;
    }
    return $out;
}

/** Valor de un campo Paradox ya en el formato de la base ('Y-m-d', 'H:i:s', 1/0, números, texto UTF-8). */
function px_leer_valor(string $t, string $raw) {
    if (trim($raw, "\0") === '') return null;
    switch ($t) {
        case 'A': return mb_convert_encoding(explode("\0", $raw, 2)[0], 'UTF-8', 'Windows-1252');
        case 'S': case 'I': case '+': case 'D': case 'T':
            $u = $t === 'S' ? unpack('n', $raw)[1] - 0x8000 : unpack('N', $raw)[1] - 0x80000000;
            if ($t === 'D') return gmdate('Y-m-d', ($u - 719163) * 86400);
            if ($t === 'T') return sprintf('%02d:%02d:%02d', intdiv($u, 3600000), intdiv($u, 60000) % 60, intdiv($u, 1000) % 60);
            return $u;
        case 'N': case '$':
            $r = ord($raw[0]) & 0x80 ? chr(ord($raw[0]) & 0x7F) . substr($raw, 1) : ~$raw;
            return unpack('E', $r)[1];
        case 'L': return ord($raw[0]) & 0x7F;
    }
    return null;                                                               // memos, gráficos...: no se traen
}

/** Lee todos los registros de una tabla Paradox: lista de [CAMPO => valor]. */
function px_leer(string $b): array {
    $s = px_schema($b); $rs = $s['rs']; $hs = $s['hs']; $bs = $s['bs'];
    $out = []; $blk = unpack('v', $b, 0x0E)[1]; $vistos = [];
    while ($blk && !isset($vistos[$blk]) && $hs + ($blk - 1) * $bs + 6 <= strlen($b)) {
        $vistos[$blk] = true; $off = $hs + ($blk - 1) * $bs;
        $h = unpack('vnext/vprev/sadd', $b, $off);
        $nreg = $h['add'] >= 0 ? intdiv($h['add'], $rs) + 1 : 0;
        for ($i = 0; $i < $nreg; $i++) {
            $r = substr($b, $off + 6 + $i * $rs, $rs); $p = 0; $fila = [];
            foreach ($s['campos'] as [$nom, $t, $sz]) { $fila[strtoupper($nom)] = px_leer_valor($t, substr($r, $p, $sz)); $p += $sz; }
            $out[] = $fila;
        }
        $blk = $h['next'];
    }
    return $out;
}

/** Nº de casilla del grupo de una tabla del paquete (null = no se aplica). */
function rebre_grupo(string $fichero): ?int {
    $p = strtoupper(substr($fichero, 0, 3));
    foreach (REBRE_GRUPOS as $n => [, $pref]) if (in_array($p, $pref, true)) return $n;
    return null;
}

/** Tabla de la base donde va un fichero del paquete, y sus columnas. null si no existe. */
function rebre_destino(string $fichero): ?array {
    $t = strtolower(pathinfo($fichero, PATHINFO_FILENAME));
    if (!preg_match('/^[a-z0-9_]{2,30}$/', $t)) return null;
    $donde = in_array(strtoupper(substr($fichero, 0, 3)), REBRE_COMUNES, true) ? [tcom($t), $t] : [$t, tcom($t)];
    foreach (array_unique($donde) as $q) {
        try {
            if (cfg('driver') === 'sqlite') $cols = array_column(q("PRAGMA table_info($q)"), 'name');
            else $cols = array_column(q("SHOW COLUMNS FROM $q"), 'Field');
            if ($cols) return [$q, $cols];
        } catch (Throwable $e) {}
    }
    return null;
}

/** Lo que trae un paquete: [fichero => ['grupo' => n|null, 'filas' => n, 'destino' => tabla|null]]. */
function rebre_contenido(string $ruta): array {
    $out = [];
    foreach (mmm_extraer((string)file_get_contents($ruta)) as $nom => $datos) {
        if (!preg_match('/\.db$/i', $nom)) continue;                          // .PX, .MB, imágenes...: no hacen falta en la base
        $g = rebre_grupo($nom); $d = $g !== null ? rebre_destino($nom) : null;
        $out[$nom] = ['grupo' => $g, 'filas' => (int)unpack('V', $datos, 6)[1], 'destino' => $d[0] ?? null];
    }
    ksort($out);
    return $out;
}

/** Pone en la base las tablas de los grupos marcados. Antes guarda una copia de cada tabla en data/rebre/copia/.
 *  Devuelve líneas de resultado para la pantalla. */
function rebre_aplicar(string $ruta, array $grupos): array {
    $res = []; $copia = rebre_carpeta('copia/' . date('Ymd-His'));
    $todo = mmm_extraer((string)file_get_contents($ruta));
    $total = 0; foreach ($todo as $nom => $datos) if (preg_match('/\.db$/i', $nom) && !empty($grupos[rebre_grupo($nom) ?? 0])) $total += (int)unpack('V', $datos, 6)[1];
    $hecho = 0;
    foreach ($todo as $nom => $datos) {
        if (!preg_match('/\.db$/i', $nom)) continue;
        $g = rebre_grupo($nom);
        if ($g === null || empty($grupos[$g])) continue;
        if (strtoupper(substr($nom, 0, 3)) === 'T72') {                      // albarà de la central: se añade a T72PED como el tpvwin (TrasPrev)
            $res[] = rebre_albaran($nom, $datos);
            continue;
        }
        $dest = rebre_destino($nom);
        if ($dest === null) { $res[] = "⚠️ $nom: no hay tabla " . strtolower(pathinfo($nom, PATHINFO_FILENAME)) . ' en la base, no se ha puesto.'; continue; }
        [$tabla, $cols] = $dest;
        $filas = px_leer($datos);
        $lc = array_change_key_case(array_flip($cols), CASE_UPPER);              // CAMPO => posición, para saber qué columnas hay
        $usar = array_values(array_filter(array_keys($filas[0] ?? []), fn($c) => isset($lc[$c])));
        if (!$usar && $filas) { $res[] = "⚠️ $nom: las columnas no coinciden con $tabla, no se ha puesto."; continue; }
        $real = array_map(fn($c) => $cols[$lc[$c]], $usar);                      // nombre tal como está en la base
        @file_put_contents($copia . '/' . basename(str_replace('`', '', $tabla)) . '.json.gz', gzencode(json_encode(q("SELECT * FROM $tabla"), JSON_UNESCAPED_UNICODE)));
        // Trabajadores: quien ha fichado hoy sigue fichado (el tpvwin, con presencia, espera a salir del programa para cambiarlos)
        $pres = []; $pcols = array_values(array_intersect(['g_act', 'g_fec', 'g_hore', 'g_hors'], array_map('strtolower', $cols)));
        if (strtoupper(substr($nom, 0, 3)) === 'T13' && $pcols && in_array('g_cod', array_map('strtolower', $cols), true))
            foreach (q('SELECT g_cod, ' . implode(', ', $pcols) . " FROM $tabla") as $r) $pres[(string)$r['g_cod']] = $r;
        $pdo = db(); $pdo->beginTransaction();
        try {
            ex("DELETE FROM $tabla");
            if ($filas) {
                $st = $pdo->prepare("INSERT INTO $tabla (" . implode(',', $real) . ') VALUES (' . implode(',', array_fill(0, count($real), '?')) . ')');
                foreach ($filas as $f) { $st->execute(array_map(fn($c) => $f[$c], $usar)); progreso('PONIENDO ' . $nom, ++$hecho, $total); }
            }
            foreach ($pres as $cod => $r) ex("UPDATE $tabla SET " . implode(', ', array_map(fn($c) => "$c = ?", $pcols)) . ' WHERE g_cod = ?', array_merge(array_map(fn($c) => $r[$c], $pcols), [$cod]));
            $pdo->commit();
            $res[] = "✔ $nom → $tabla: " . count($filas) . ' registros.';
        } catch (Throwable $e) {
            $pdo->rollBack(); error_log('tpvweb rebre ' . $nom . ': ' . $e->getMessage());
            $res[] = "⚠️ $nom: no se ha podido poner (" . ($e instanceof PDOException ? 'error de la base' : $e->getMessage()) . '). La tabla queda como estaba.';
        }
    }
    progreso('PUESTOS LOS DATOS', $hecho, $total, true);
    return $res;
}

/** T72TRAS (albarà / previsió que manda el facwin) -> T72PED, por fecha y viaje, como TrasPrev del tpvwin:
 *  si ese día y viaje ya está como albarán (LIN_ALB) se deja; si no, se sustituye por el que llega. */
function rebre_albaran(string $nom, string $datos): string {
    require_once __DIR__ . '/magatzem.php'; try { magatzem_tablas(); } catch (Throwable $e) {}
    $dest = rebre_destino('T72PED.db');
    if ($dest === null) return "⚠️ $nom: no hay tabla t72ped en la base, no se ha puesto.";
    [$tabla, $cols] = $dest;
    $lc = array_change_key_case(array_flip($cols), CASE_UPPER);
    $filas = px_leer($datos); $grupos = [];
    foreach ($filas as $f) $grupos[$f['LIN_FEC'] . '|' . $f['LIN_VIA']][] = $f;
    $c = fn($n) => $cols[$lc[$n]];
    $pdo = db(); $pdo->beginTransaction(); $puestos = 0; $dejados = [];
    try {
        foreach ($grupos as $k => $ff) {
            [$fec, $via] = explode('|', $k, 2);
            $hay = q1("SELECT COUNT(*) n, SUM(CASE WHEN " . $c('LIN_ALB') . " = 1 THEN 1 ELSE 0 END) a FROM $tabla WHERE " . $c('LIN_FEC') . ' = ? AND ' . $c('LIN_VIA') . ' = ?', [$fec, $via]);
            if ((int)($hay['a'] ?? 0) > 0) { $dejados[] = date('d/m', strtotime($fec)) . " viaje $via"; continue; }
            ex("DELETE FROM $tabla WHERE " . $c('LIN_FEC') . ' = ? AND ' . $c('LIN_VIA') . ' = ?', [$fec, $via]);
            $usar = array_values(array_filter(array_keys($ff[0]), fn($x) => isset($lc[$x])));
            $st = $pdo->prepare("INSERT INTO $tabla (" . implode(',', array_map($c, $usar)) . ') VALUES (' . implode(',', array_fill(0, count($usar), '?')) . ')');
            foreach ($ff as $f) { $st->execute(array_map(fn($x) => $f[$x], $usar)); $puestos++; }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack(); error_log('tpvweb rebre ' . $nom . ': ' . $e->getMessage());
        return "⚠️ $nom: no se ha podido poner el albarán (error de la base).";
    }
    return "✔ $nom → $tabla: $puestos líneas de albarán" . ($dejados ? ' (ya estaban como albarán y no se tocan: ' . implode(', ', $dejados) . ')' : '') . '.';
}

/** Descarga del FTP los paquetes de esta tienda (T o R + tienda + ....MMM) y los borra del FTP, como el tpvwin.
 *  Devuelve [nº descargados, error o null]. */
function rebre_ftp(?array $c = null): array {
    $c ??= ftp_cfg();
    $nd = fn($d) => strtoupper(trim(str_replace('\\', '/', (string)$d), '/'));
    if ($nd($c['carpeta_rebre'] ?: '/TPVWIN') === $nd($c['carpeta'])) return [0, 'La carpeta de Rebre no puede ser la misma que la de Enviar (se cogerían los envíos de la tienda).'];
    try { $con = ftp_abrir(array_replace($c, ['carpeta' => $c['carpeta_rebre'] ?: '/TPVWIN'])); } catch (Throwable $e) { ftp_log('ERROR rebre: ' . $e->getMessage()); return [0, $e->getMessage()]; }
    $tie = str_pad(envio_tienda(), 2, '0', STR_PAD_LEFT);         // el tpvwin antiguo usa T06..., el facwin actual R06...
    $ok = 0; $err = null;
    foreach (@ftp_nlist($con, '.') ?: [] as $f) {
        $n = basename(str_replace('\\', '/', $f));
        if (!preg_match('/^[TR]' . $tie . '.*\.mmm$/i', $n)) continue;
        $local = rebre_carpeta() . '/' . $n;
        if (ftp_copiar($con, false, $n, $local . '.part', 'RECIBIENDO ' . $n) && (($sz = @ftp_size($con, $n)) < 0 || $sz === filesize($local . '.part'))) {
            rename($local . '.part', $local); @ftp_delete($con, $n); $ok++;
            ftp_log('REBUT ' . $n . ' (' . filesize($local) . ' bytes)');
        } else { @unlink($local . '.part'); $err = 'No se pudo descargar ' . $n . '.'; ftp_log('ERROR rebre: ' . $err); break; }
    }
    @ftp_close($con);
    return [$ok, $err];
}

/** Paquetes recibidos pendientes de poner, del más antiguo al más nuevo. */
function rebre_pendientes(): array {
    $f = glob(rebre_carpeta() . '/*.[mM][mM][mM]') ?: [];
    usort($f, fn($a, $b) => filemtime($a) <=> filemtime($b));
    return $f;
}
