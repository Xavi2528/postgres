<?php
// Enviament central: datos del FTP de la central y envío de los .MMM pendientes (como "Enviar datos" del tpvwin).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ftp.php';

$c = ftp_cfg(); $msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $n = [
        'tienda'  => preg_replace('/\D/', '', (string)($_POST['tienda'] ?? '')),
        'host'    => trim((string)($_POST['host'] ?? '')),
        'puerto'  => max(1, min(65535, (int)($_POST['puerto'] ?? 21) ?: 21)),
        'usuario' => trim((string)($_POST['usuario'] ?? '')),
        'clave'   => (string)($_POST['clave'] ?? '') !== '' ? (string)$_POST['clave'] : $c['clave'],   // en blanco = deja la que había
        'carpeta' => trim((string)($_POST['carpeta'] ?? '')),
        'pasivo'  => !empty($_POST['pasivo']),
        'ftps'    => !empty($_POST['ftps']),
        'auto'    => !empty($_POST['auto']),
    ];
    if (preg_match('#^(s?ftp)://#i', $n['host'])) $n['host'] = preg_replace('#^s?ftp://#i', '', rtrim($n['host'], '/'));
    try {
        ftp_cfg_guardar($n); $c = ftp_cfg(); $msg = 'Guardado.';
        $acc = (string)($_POST['acc'] ?? '');
        if ($acc === 'probar') $msg = ftp_probar($c);
        if ($acc === 'enviar') {
            [$ok, $e] = ftp_enviar_pendientes($c);
            if ($e !== null) $err = $e . ($ok ? " (antes se enviaron $ok)" : '');
            else $msg = $ok ? "Enviados $ok archivos a la central." : 'No hay nada pendiente de enviar.';
        }
    } catch (Throwable $e) { $err = $e->getMessage(); }
}

head('Enviament central', 'funciones.php');
echo '<h1>Enviament central</h1>';
echo '<p class="mut">Al cerrar el Z se prepara el paquete .MMM con los cierres, tiquets, movimientos, créditos, encargos, clientes y presencia, y se sube por FTP a la central igual que hacía el tpvwin. Si no hay conexión se queda pendiente y se vuelve a intentar en el siguiente cierre o con <b>Enviar ahora</b>.</p>';
if ($msg) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">' . h($msg) . '</p>';
if ($err) echo '<p style="background:#fde8ea;color:#b00020;padding:8px;border-radius:8px;font-weight:bold">' . h($err) . '</p>';
if (!function_exists('ftp_connect')) echo '<p class="err">El PHP del servidor no tiene activada la extensión FTP: en php.ini quita el ; de la línea <code>extension=ftp</code> y reinicia Apache.</p>';
$ck = fn($k) => $c[$k] ? ' checked' : '';
?>
<form method="post" class="card" autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div style="display:grid;grid-template-columns:220px 1fr;gap:8px;max-width:640px;align-items:center">
  <label>Número de tienda</label><input name="tienda" value="<?= h($c['tienda'] !== '' ? $c['tienda'] : (string)cfg('mmm_tienda')) ?>" maxlength="2" inputmode="numeric" style="width:80px" title="El número con el que la tienda entra en el facwin">
  <label>Servidor FTP</label><input name="host" value="<?= h($c['host']) ?>" placeholder="ftp.ejemplo.com" style="width:100%">
  <label>Puerto</label><input name="puerto" value="<?= (int)$c['puerto'] ?>" inputmode="numeric" style="width:100px">
  <label>Usuario</label><input name="usuario" value="<?= h($c['usuario']) ?>" style="width:100%">
  <label>Clave</label><input type="password" name="clave" value="" placeholder="<?= $c['clave'] !== '' ? '•••••• (en blanco = no cambiarla)' : '' ?>" autocomplete="new-password" style="width:100%">
  <label>Carpeta en el FTP</label><input name="carpeta" value="<?= h($c['carpeta']) ?>" placeholder="/CENTRAL" style="width:100%">
  <label>Opciones</label><div>
    <label><input type="checkbox" name="pasivo" value="1"<?= $ck('pasivo') ?>> Modo pasivo (recomendado)</label><br>
    <label><input type="checkbox" name="ftps" value="1"<?= $ck('ftps') ?>> Conexión cifrada (FTPS)</label><br>
    <label><input type="checkbox" name="auto" value="1"<?= $ck('auto') ?>> Enviar automáticamente al cerrar el Z</label></div>
</div>
<p><button name="acc" value="guardar">Guardar</button> <button class="sec" name="acc" value="probar">Probar conexión</button> <button class="sec" name="acc" value="enviar">Enviar ahora</button> <a class="btn sec" href="funciones.php">Volver</a></p>
</form>
<?php
$pend = ftp_pendientes();
echo '<h2>Pendientes de enviar</h2>';
if (!$pend) echo '<p class="mut">Nada pendiente.</p>';
else { echo '<table><tr><th>Archivo</th><th>Preparado</th><th class="n">Tamaño</th></tr>';
    foreach ($pend as $f) echo '<tr><td>' . h(basename($f)) . '</td><td>' . date('d/m/Y H:i', filemtime($f)) . '</td><td class="n">' . number_format(filesize($f) / 1024, 0, ',', '.') . ' KB</td></tr>';
    echo '</table>'; }
$log = ftp_log_ultimas();
if ($log) { echo '<h2>Últimos envíos</h2><table>';
    foreach ($log as $l) echo '<tr><td style="font-family:monospace">' . h($l) . '</td></tr>';
    echo '</table>'; }
foot();
