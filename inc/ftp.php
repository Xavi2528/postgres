<?php
// Envío del .MMM a la central por FTP, como el tpvwin (TpvEnvC.pas: sube el paquete a \CENTRAL\<nombre>).
// Los datos del FTP se guardan en data/ftp.php (no se sube a GitHub y no se puede descargar desde internet).
declare(strict_types=1);
require_once __DIR__ . '/envio.php';

const FTP_DEF = ['tienda' => '', 'host' => '', 'puerto' => 21, 'usuario' => '', 'clave' => '', 'carpeta' => '/CENTRAL', 'pasivo' => true, 'ftps' => false, 'auto' => true, 'proxy' => false, 'proxy_host' => '', 'carpeta_rebre' => '/TPVWIN'];

function ftp_cfg_ruta(): string { return dirname(__DIR__) . '/data/ftp.php'; }

function ftp_cfg(): array {
    $c = is_file(ftp_cfg_ruta()) ? (array)(include ftp_cfg_ruta()) : [];
    return array_replace(FTP_DEF, array_intersect_key($c, FTP_DEF));
}

function ftp_cfg_guardar(array $c): void {
    $c = array_replace(FTP_DEF, array_intersect_key($c, FTP_DEF));
    $d = dirname(ftp_cfg_ruta());
    if (!is_dir($d)) @mkdir($d, 0770, true);
    $php = "<?php\n// Datos del FTP de la central (se cambian en Funcions > Gestió > Comunicacions > Configuració FTP).\nreturn " . var_export($c, true) . ";\n";
    if (@file_put_contents(ftp_cfg_ruta(), $php, LOCK_EX) === false) throw new RuntimeException('No se puede escribir ' . ftp_cfg_ruta());
    if (function_exists('opcache_invalidate')) @opcache_invalidate(ftp_cfg_ruta(), true);
}

/** Carpeta de los .MMM ya enviados. */
function ftp_enviados(): string { $d = envio_carpeta() . '/enviados'; if (!is_dir($d)) @mkdir($d, 0770, true); return $d; }

/** .MMM que aún no han llegado a la central, del más antiguo al más nuevo. */
function ftp_pendientes(): array {
    $f = glob(envio_carpeta() . '/*.MMM') ?: [];
    usort($f, fn($a, $b) => filemtime($a) <=> filemtime($b));
    return $f;
}

function ftp_log(string $m): void { @file_put_contents(envio_carpeta() . '/envios.log', date('Y-m-d H:i:s') . ' ' . $m . "\n", FILE_APPEND | LOCK_EX); }

/** Últimas líneas del registro de envíos. */
function ftp_log_ultimas(int $n = 15): array {
    $l = @file(envio_carpeta() . '/envios.log', FILE_IGNORE_NEW_LINES) ?: [];
    return array_reverse(array_slice($l, -$n));
}

/** Conecta y entra en la carpeta. Devuelve la conexión o lanza una excepción con el motivo. */
function ftp_abrir(array $c, int $timeout = 15) {
    if ($c['host'] === '') throw new RuntimeException('Falta el servidor FTP.');
    if (!function_exists('ftp_connect')) throw new RuntimeException('El PHP del servidor no tiene la extensión ftp (activa extension=ftp en php.ini).');
    $con = $c['ftps'] ? @ftp_ssl_connect($c['host'], (int)$c['puerto'], $timeout) : @ftp_connect($c['host'], (int)$c['puerto'], $timeout);
    if (!$con) throw new RuntimeException('No se puede conectar con ' . $c['host'] . ':' . $c['puerto'] . '.');
    if (!@ftp_login($con, $c['usuario'], $c['clave'])) { @ftp_close($con); throw new RuntimeException('El servidor FTP no acepta el usuario o la clave.'); }
    @ftp_pasv($con, (bool)$c['pasivo']);
    $dir = trim(str_replace('\\', '/', (string)$c['carpeta']));
    if ($dir !== '' && $dir !== '/' && !@ftp_chdir($con, $dir)) { @ftp_close($con); throw new RuntimeException('No existe la carpeta ' . $dir . ' en el FTP.'); }
    return $con;
}

/** Prueba la conexión: devuelve el texto para la pantalla. */
function ftp_probar(array $c): string {
    $con = ftp_abrir($c);
    $dir = @ftp_pwd($con) ?: '/';
    $n = @ftp_nlist($con, '.');
    @ftp_close($con);
    return 'Conexión correcta. Carpeta ' . $dir . ($n === false ? '' : ' (' . count($n) . ' archivos).');
}

/** Sube los .MMM pendientes. Si un archivo se queda a medias lo borra del FTP (como el tpvwin) y lo deja pendiente.
 *  Devuelve [enviados, error o null]. */
function ftp_enviar_pendientes(?array $c = null, int $timeout = 15): array {
    $c ??= ftp_cfg();
    $pend = ftp_pendientes();
    if (!$pend) return [0, null];
    try { $con = ftp_abrir($c, $timeout); } catch (Throwable $e) { ftp_log('ERROR ' . $e->getMessage()); return [0, $e->getMessage()]; }
    $ok = 0; $err = null;
    foreach ($pend as $f) {
        $n = basename($f);
        if (@ftp_put($con, $n, $f, FTP_BINARY) && (($sz = @ftp_size($con, $n)) < 0 || $sz === filesize($f))) {
            @rename($f, ftp_enviados() . '/' . $n);
            ftp_log('ENVIADO ' . $n . ' (' . filesize(ftp_enviados() . '/' . $n) . ' bytes)');
            $ok++;
        } else {
            @ftp_delete($con, $n);
            $err = 'No se pudo subir ' . $n . '.';
            ftp_log('ERROR ' . $err);
            break;
        }
    }
    @ftp_close($con);
    return [$ok, $err];
}
