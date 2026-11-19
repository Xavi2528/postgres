<?php
// Funcions > ENVIAR DADES CENTRAL: como "Enviar dades" del tpvwin. Salen marcadas las casillas de la configuración
// (Gestió > Comunicacions > Configuració) y, para este envío, se pueden marcar o desmarcar. Prepara el .MMM y lo sube por FTP.
require __DIR__ . '/inc/app.php'; require_login();
if (!term_es_mare()) { head('Dades central', 'funciones.php'); echo '<p class="err" style="font-size:22px"><b>' . h(term_txt()) . '</b><br>Les dades amb la central s\'envien i es reben des del terminal mare.</p>'; foot(); exit; }
require_once __DIR__ . '/inc/ftp.php';

$c = ftp_cfg(); $msg = ''; $err = '';
$ult = trim((string)@file_get_contents(envio_carpeta() . '/ultimo_envio.txt'));
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['desde'] ?? '') ? $_POST['desde'] : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ult) ? $ult : date('Y-m-d'));
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['hasta'] ?? '') ? $_POST['hasta'] : date('Y-m-d');
$on = envio_conf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    session_write_close();                                                    // para que la barra de progreso pueda preguntar mientras tanto
    progreso('', 0, 0, true);
    if (isset($_POST['marcadas'])) foreach ($on as $i => $v) $on[$i] = !empty($_POST['d'][$i]);
    try {
        if (($_POST['acc'] ?? '') === 'preparar') {          // paquete entre dos fechas con lo marcado
            if ($desde > $hasta) throw new RuntimeException('La fecha inicial es posterior a la final.');
            if (!array_filter(array_intersect_key($on, array_flip(ENVIO_WEB)))) throw new RuntimeException('Marca qué datos quieres enviar.');
            progreso('PREPARANDO EL PAQUETE', 0, 0, true);
            $q = q1('SELECT g_des FROM t13tra WHERE g_cod = ?', [(int)($_SESSION['func_caj'] ?? 0)]);
            [$nombre, $bytes] = envio_paquete($desde, $hasta, null, trim((string)($q['g_des'] ?? '')), $on);
            if (@file_put_contents(envio_carpeta() . '/' . $nombre, $bytes, LOCK_EX) === false) throw new RuntimeException('No se puede guardar el paquete.');
            if ($on[12] && $hasta > $ult) @file_put_contents(envio_carpeta() . '/ultimo_envio.txt', $hasta, LOCK_EX);
            $msg = 'Preparado ' . $nombre . ' con ' . envio_zs_txt() . ' (' . number_format(strlen($bytes), 0, ',', '.') . ' bytes). ';
        }
        if ($c['host'] === '') $err = 'Faltan los datos del FTP: Funcions > GESTIO > CONFIGURACIO PROGRAMA > COMUNICACIONS > Configuració FTP.';
        else {
            [$ok, $e] = ftp_enviar_pendientes($c);
            if ($e !== null) $err = $e . ($ok ? " (antes se enviaron $ok)" : '') . ' Queda pendiente.';
            else $msg .= $ok ? "Enviado a la central ($ok " . ($ok === 1 ? 'archivo' : 'archivos') . ').' : 'No había nada pendiente de enviar.';
        }
    } catch (Throwable $e) { $err = err_msg($e); }
}

head('Enviar dades', 'funciones.php', true, true);
if (directa_oficina()) echo '<p style="background:#fff3cd;border:2px solid #e0a800;padding:8px 12px;margin:6px 8px;font:700 17px system-ui">🔗 Aquesta botiga treballa DIRECTA amb l\'Oficina: les dades ja hi són al moment. Envia el paquet .MMM només en cas d\'EMERGÈNCIA (per exemple, si l\'oficina ha de treballar amb el FACWIN).</p>';
$pend = ftp_pendientes();
$log = ftp_log_ultimas(4);
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;gap:10px;min-height:0;margin:4px 8px}
form.pp{flex:1;background:#ffa385;border:1px solid #c98a72;padding:12px 30px;display:flex;flex-direction:column;min-height:0;overflow:auto}
h1{background:#ff0;color:#1d2fd0;display:inline-block;padding:0 4px;margin:0 0 14px;font-size:24px;align-self:flex-start}
.box{border:1px solid #fff8;padding:8px 40px;margin-bottom:8px}
.fe{display:flex;gap:30px;align-items:center;font:700 17px system-ui,sans-serif}.fe input{font-size:17px;padding:3px 6px}
.ls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-flow:column;grid-template-rows:repeat(10,auto);gap:4px 60px;padding:14px 40px}
.ls label{display:flex;justify-content:space-between;align-items:center;font:700 15px/1.3 monospace;letter-spacing:.5px;cursor:pointer}
.ls input{width:20px;height:20px}.ls .nw{opacity:.45;cursor:default}
.nota{font-weight:700;font-size:15px;margin:6px 0;text-align:center}
.st{background:#fff;border:1px solid #bbb;padding:3px 8px;font:13px monospace;min-height:20px;margin-top:6px}
.ok{background:#e5f4e5;padding:6px 10px}.ko{background:#fde8ea;color:#b00020;padding:6px 10px;font-weight:700}
.ac{width:170px;display:flex;flex-direction:column;gap:12px;justify-content:center;align-items:center;background:#ffa385;border:1px solid #c98a72}
.ac button,.ac a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:150px;height:84px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:18px;text-decoration:none;cursor:pointer;text-align:center}
.ac b{font-size:34px;line-height:1}
</style>
<form method="post" class="pp" id="fe" data-progreso><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="marcadas" value="1">
<h1>ENVIAR DADES A LA CENTRAL des de la Botiga <?= h(envio_tienda()) ?></h1>
<?php if ($msg) echo '<p class="ok">' . h($msg) . '</p>'; if ($err) echo '<p class="ko">' . h($err) . '</p>'; ?>
<div class="box fe"><label>Des de <input type="date" name="desde" value="<?= h($desde) ?>"></label><label>Fins a <input type="date" name="hasta" value="<?= h($hasta) ?>"></label></div>
<div class="box ls">
<?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 0, 0, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18] as $i) {     // como el tpvwin: 1-8 a la izquierda, el resto a la derecha
    if ($i === 0) { echo '<span></span>'; continue; }
    $n = ENVIO_DATOS[$i]; $web = in_array($i, ENVIO_WEB, true);
    echo '<label' . ($web ? '' : ' class="nw" title="La web todavía no envía estos datos"') . '>' . h($n) . '<input type="checkbox" name="d[' . $i . ']" value="1"'
        . ($on[$i] ? ' checked' : '') . ($web ? '' : ' disabled') . '></label>';
} ?>
</div>
<p class="nota">NO INTERRUMPIR ESTE PROCESO, PUEDE TARDAR VARIOS MINUTOS SEGUN LA INFORMACION SOLICITADA</p>
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST') echo progreso_barra(); ?>
<div class="st"><?php
    if ($pend) echo 'Pendientes de enviar: ' . h(implode(', ', array_map('basename', $pend)));
    else echo h($log[0] ?? ('FTP ' . ($c['host'] !== '' ? $c['host'] . $c['carpeta'] : 'sin configurar')));
?></div>
</form>
<div class="ac">
  <button form="fe" name="acc" value="preparar" data-progreso="Enviando a la central..."><b style="color:#2a2">✔</b>ACEPTAR</button>
  <?php if ($pend): ?><button form="fe" name="acc" value="pendientes" data-progreso="Enviando a la central..." style="height:56px;font-size:14px">Reintentar pendientes</button><?php endif; ?>
  <a href="funciones.php"><b style="color:#d00">✖</b>SORTIR</a>
</div>
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($msg !== '' || $err !== ''))
    echo $err !== '' ? fin_proceso(false, 'ERROR EN L\'ENVIAMENT', trim($msg . "\n" . $err)) : fin_proceso(true, str_contains($msg, 'Enviado') ? 'ENVIAT CORRECTAMENT' : 'FET', $msg); ?>
<script src="assets/progreso.js"></script>
<?php foot();
