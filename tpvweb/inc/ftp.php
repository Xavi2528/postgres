<?php
// Envío del .MMM a la central por FTP, como el tpvwin (TpvEnvC.pas: sube el paquete a \CENTRAL\<nombre>).
// Los datos del FTP se guardan en data/ftp.php (no se sube a GitHub y no se puede descargar desde internet).
declare(strict_types=1);
require_once __DIR__ . '/envio.php';

const FTP_DEF = ['tienda' => '', 'host' => '', 'puerto' => 21, 'usuario' => '', 'clave' => '', 'carpeta' => '/CENTRAL', 'pasivo' => true, 'ftps' => false, 'auto' => true, 'proxy' => false, 'proxy_host' => '', 'carpeta_rebre' => '/TPVWIN', 'fw_botigues' => []];
// 4.72 (13/12/2026, l'usuari: «cada tienda que empecemos a trabajar, en Funcions › Gestió, una cajita Conexión con FACWIN: el FTP, qué tienda
//   es y un sí o un no; con sí, al hacer la Z envía el archivo de Z al FTP de FACWIN, y un botón Recoger»): fw_botigues = [botiga => true/false]

/** Aquesta botiga treballa amb FACWIN? Si s'ha triat a Connexió amb FACWIN, mana això; si no, com abans (botiga directa no, la resta «auto»). */
function fw_treballa(?array $c = null): bool {
    $c ??= ftp_cfg(); $b = (int)envio_tienda(); $l = (array)($c['fw_botigues'] ?? []);
    if (array_key_exists($b, $l)) return (bool)$l[$b];
    return !directa_oficina() && !empty($c['auto']);
}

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

/** Progreso del envío/recepción en curso, para la barra de la pantalla (api.php?a=progreso). */
function progreso(string $txt, int $hecho = 0, int $total = 0, bool $forzar = false): void {
    static $ult = 0.0;
    if (!$forzar && microtime(true) - $ult < 0.25) return;
    $ult = microtime(true);
    $f = dirname(__DIR__) . '/data/progreso.json';
    @file_put_contents($f . '.tmp', json_encode(['t' => $txt, 'h' => $hecho, 'n' => $total, 'ts' => time()], JSON_UNESCAPED_UNICODE));
    @rename($f . '.tmp', $f);
}

/** Barra fija con el último progreso (se ve al terminar aunque haya ido muy rápido). */
/** Ventana al terminar ENVIAR / REBRE DADES: dice claramente si ha ido bien, "PROCÉS FINALITZAT", y botón SORTIR.
 *  Con $seguir sale también CONTINUAR (cierra la ventana y deja seguir en la pantalla). */
function fin_proceso(bool $ok, string $titulo, string $detalle, bool $seguir = false, string $salir = 'funciones.php'): string {
    return '<div id="finp" style="position:fixed;inset:0;background:#0007;display:flex;align-items:center;justify-content:center;z-index:90">'
        . '<div style="background:#fff;border:3px solid ' . ($ok ? '#1b7f2a' : '#b00020') . ';border-radius:8px;padding:24px 34px;max-width:min(560px,92vw);text-align:center;font-family:system-ui,sans-serif">'
        . '<div style="font-size:54px;line-height:1">' . ($ok ? '✅' : '❌') . '</div>'
        . '<div style="font:800 26px system-ui;color:' . ($ok ? '#1b7f2a' : '#b00020') . ';margin:8px 0 2px">' . h($titulo) . '</div>'
        . '<div style="font:700 18px system-ui;margin-bottom:10px">' . ($ok ? 'PROCÉS FINALITZAT' : 'NO S\'HA POGUT ACABAR') . '</div>'
        . '<div style="font-size:15px;color:#333;margin-bottom:18px;white-space:pre-line">' . h($detalle) . '</div>'
        . '<div style="display:flex;gap:14px;justify-content:center">'
        . ($seguir || !$ok ? '<button type="button" onclick="document.getElementById(\'finp\').remove()" style="font:700 18px system-ui;padding:12px 22px;border:1px solid #999;border-radius:6px;background:linear-gradient(#fff,#e6e6e6);cursor:pointer">' . ($ok ? '▶ CONTINUAR' : '↩ TORNAR') . '</button>' : '')
        . '<a href="' . h($salir) . '" style="font:700 18px system-ui;padding:12px 26px;border:1px solid #999;border-radius:6px;background:linear-gradient(#fff,#e6e6e6);color:#222;text-decoration:none">🚪 SORTIR</a>'
        . '</div></div></div>';
}

function progreso_barra(): string {
    $p = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/progreso.json'), true) ?: [];
    if (($p['t'] ?? '') === '' || ($p['ts'] ?? 0) < time() - 300) return '';
    $pc = ($p['n'] ?? 0) > 0 ? min(100, (int)floor($p['h'] * 100 / $p['n'])) : 100;
    $u = preg_match('/^PUES|^PONI/', $p['t']) ? ' registros' : ' bytes';
    $num = fn($x) => number_format((int)$x, 0, ',', '.');
    return '<div class="prgf" style="position:relative;height:26px;border:1px solid #777;background:#eee;margin-top:auto">'
        . '<div style="position:absolute;inset:0 auto 0 0;width:' . $pc . '%;background:linear-gradient(#4c8df0,#1d5fd0)"></div>'
        . '<div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font:700 15px system-ui,sans-serif;text-shadow:0 0 3px #fff">' . $pc . ' %</div></div>'
        . '<div style="font:13px monospace;background:#fff;border:1px solid #bbb;border-top:0;padding:2px 8px">' . h($p['t'])
        . (($p['n'] ?? 0) > 0 ? ' · ' . $num($p['h']) . $u . ' de ' . $num($p['n']) . ' TOTALES' : '') . '</div>';
}

/** Copia por FTP mostrando el progreso. $subir: true = sube $local como $remoto, false = baja $remoto a $local. */
function ftp_copiar($con, bool $subir, string $remoto, string $local, string $txt): bool {
    $total = $subir ? (int)filesize($local) : max(0, (int)@ftp_size($con, $remoto));
    $fh = @fopen($local, $subir ? 'rb' : 'wb'); if (!$fh) return false;
    $r = $subir ? @ftp_nb_fput($con, $remoto, $fh, FTP_BINARY) : @ftp_nb_fget($con, $fh, $remoto, FTP_BINARY);
    while ($r === FTP_MOREDATA) { progreso($txt, (int)ftell($fh), $total); $r = @ftp_nb_continue($con); }
    $h = (int)ftell($fh); fclose($fh);
    $fin = strtr($txt, ['RECIBIENDO' => 'RECIBIDO', 'ENVIANDO' => 'ENVIADO']);
    progreso($r === FTP_FINISHED ? $fin : 'ERROR ' . $txt, $h, $total ?: $h, true);
    return $r === FTP_FINISHED;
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
    if (defined('FTP_USEPASVADDRESS')) @ftp_set_option($con, FTP_USEPASVADDRESS, false);   // FTP detrás de un router: usa la IP del servidor, no la que anuncia
    @ftp_pasv($con, (bool)$c['pasivo']);
    $dir = (string)$c['carpeta'];
    if (trim(str_replace('\\', '/', $dir), '/ ') !== '' && !ftp_entrar($con, $dir)) {
        $hay = ftp_carpetas($con);
        @ftp_close($con);
        throw new RuntimeException('No se encuentra la carpeta ' . $dir . ' en el FTP.' . ($hay ? ' Carpetas que hay al entrar: ' . implode(', ', $hay) . '.' : ' Al entrar no se ve ninguna carpeta (prueba a cambiar Modo pasivo).'));
    }
    return $con;
}

/** Entra en la carpeta como lo haría el tpvwin (\CENTRAL): prueba la ruta tal cual, relativa a donde deja el FTP al entrar
 *  y sin distinguir mayúsculas. */
function ftp_entrar($con, string $dir): bool {
    $dir = trim(str_replace('\\', '/', $dir));
    $ini = @ftp_pwd($con) ?: '/';
    $rel = trim($dir, '/');
    foreach (array_unique([$dir, '\\' . str_replace('/', '\\', $rel), $rel, '/' . $rel]) as $d) {   // 3.83: també «\CENTRAL», com el tpvwin
        if ($d !== '' && @ftp_chdir($con, $d)) return true;
        @ftp_chdir($con, $ini);
    }
    if (ftp_entrar_ci($con, $rel)) return true;
    @ftp_chdir($con, $ini);
    // Un nivel más abajo (p. ej. /httpdocs/CENTRAL en los servidores Plesk)
    foreach (ftp_carpetas($con) as $sub) {
        if (!@ftp_chdir($con, $sub)) continue;
        if (@ftp_chdir($con, $rel) || ftp_entrar_ci($con, $rel)) return true;
        @ftp_chdir($con, $ini);
    }
    return false;
}

/** Entra parte a parte sin distinguir mayúsculas desde la carpeta actual. */
function ftp_entrar_ci($con, string $rel): bool {
    $ini = @ftp_pwd($con) ?: '/';
    foreach (explode('/', $rel) as $parte) {
        $ok = false;
        foreach (ftp_carpetas($con) as $f) if (strcasecmp($f, $parte) === 0 && @ftp_chdir($con, $f)) { $ok = true; break; }
        if (!$ok) { @ftp_chdir($con, $ini); return false; }
    }
    return true;
}

/** Nombres de las carpetas (y archivos) de la carpeta actual del FTP. */
function ftp_carpetas($con): array {
    $l = @ftp_nlist($con, '.');
    if ($l === false) $l = @ftp_nlist($con, '');
    return array_values(array_filter(array_map(fn($x) => basename(str_replace('\\', '/', $x)), $l ?: []), fn($x) => $x !== '.' && $x !== '..'));
}

/** Prueba la conexión: devuelve el texto para la pantalla. */
function ftp_probar(array $c): string {
    $out = [];
    foreach (['Enviar' => $c['carpeta'], 'Rebre' => $c['carpeta_rebre'] ?: '/TPVWIN'] as $q => $d) {
        $con = ftp_abrir(array_replace($c, ['carpeta' => $d]));
        $out[] = "$q: " . (@ftp_pwd($con) ?: '/') . ' (' . count(ftp_carpetas($con)) . ' archivos)';
        @ftp_close($con);
    }
    return 'Conexión correcta. ' . implode(' · ', $out) . '.';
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
        if (ftp_copiar($con, true, $n, $f, 'ENVIANDO ' . $n) && (($sz = @ftp_size($con, $n)) < 0 || $sz === filesize($f))) {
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
