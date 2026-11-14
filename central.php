<?php
// ENVIAR DADES CENTRAL: prepara el .MMM entre dos fechas y lo sube por FTP (como "Enviar datos" del tpvwin).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ftp.php';

$c = ftp_cfg(); $msg = ''; $err = '';
$ult = trim((string)@file_get_contents(envio_carpeta() . '/ultimo_envio.txt'));
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['desde'] ?? '') ? $_POST['desde'] : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ult) ? $ult : date('Y-m-d'));
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['hasta'] ?? '') ? $_POST['hasta'] : date('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['acc'] ?? '') === 'preparar') {          // como "Enviar dades" del tpvwin: paquete entre dos fechas
            if ($desde > $hasta) throw new RuntimeException('La fecha inicial es posterior a la final.');
            $q = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);
            [$nombre, $bytes] = envio_paquete($desde, $hasta, null, trim((string)($q['g_des'] ?? '')));
            if (@file_put_contents(envio_carpeta() . '/' . $nombre, $bytes, LOCK_EX) === false) throw new RuntimeException('No se puede guardar el paquete.');
            if ($hasta > $ult) @file_put_contents(envio_carpeta() . '/ultimo_envio.txt', $hasta, LOCK_EX);
            $msg = 'Preparado ' . $nombre . '. ';
        }
        if ($c['host'] === '') $err = 'Faltan los datos del FTP: Funcions > GESTIO > COMUNICACIONS > Configuració FTP.';
        else {
            [$ok, $e] = ftp_enviar_pendientes($c);
            if ($e !== null) $err = $e . ($ok ? " (antes se enviaron $ok)" : '') . ' Queda pendiente.';
            else $msg .= $ok ? "Enviado a la central ($ok " . ($ok === 1 ? 'archivo' : 'archivos') . ').' : 'No había nada pendiente de enviar.';
        }
    } catch (Throwable $e) { $err = err_msg($e); }
}

head('Enviar dades central', 'funciones.php');
echo '<h1>Enviar dades a la central</h1>';
echo '<p class="mut">Al cerrar el Z se prepara y se envía solo. Aquí se puede volver a enviar un periodo o reintentar lo que se haya quedado pendiente. Qué datos se envían se elige en GESTIO > COMUNICACIONS > Configuració.</p>';
if ($msg) echo '<p style="background:#e5f4e5;padding:8px;border-radius:8px">' . h($msg) . '</p>';
if ($err) echo '<p style="background:#fde8ea;color:#b00020;padding:8px;border-radius:8px;font-weight:bold">' . h($err) . '</p>';
?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;font-size:18px">
  <label>Des de <input type="date" name="desde" value="<?= h($desde) ?>"></label><label>Fins a <input type="date" name="hasta" value="<?= h($hasta) ?>"></label>
  <button name="acc" value="preparar" style="font-size:18px;padding:10px 20px">⬆ ENVIAR</button>
  <button class="sec" name="acc" value="pendientes">Reintentar pendientes</button>
  <a class="btn sec" href="funciones.php">Sortir</a></div>
<p class="mut" style="margin-bottom:0">Botiga <?= h(envio_tienda()) ?> · FTP <?= h($c['host'] !== '' ? $c['host'] . $c['carpeta'] : 'sin configurar') ?></p>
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
