<?php
// Configuració programa: parámetros de la instalación (solo lectura). Se cambian en config.php del servidor.
require __DIR__ . '/inc/app.php'; require_login();
if (!puede(1)) { header('Location: funciones.php?no=1'); exit; }
head('Configuració programa', 'funciones.php');
echo '<h1>Configuració programa</h1><p>Estos valores se cambian en el archivo <b>config.php</b> del servidor (por seguridad no se editan desde la pantalla).</p>';
$ocultar = ['db_pass', 'admin_password', 'clave_maestra', 'db_user', 'db_host'];
echo '<h2>Esta instalación</h2><div class="scroll"><table><tr><th>Parámetro</th><th>Valor</th></tr>';
$nom = ['nombre' => 'Nombre del comercio', 'terminal' => 'Nombre del terminal', 'years' => 'Años disponibles', 'presencia' => 'Control de presencia (fichar para atender)', 'forzar_https' => 'Obligar a HTTPS', 'driver' => 'Base de datos', 'db_name' => 'Base de datos de trabajo', 'db_comun' => 'Base común'];
foreach ($nom as $k => $l) { $v = cfg($k); if (is_array($v)) $v = implode(', ', $v); elseif (is_bool($v)) $v = $v ? 'Sí' : 'No'; echo '<tr><td>' . h($l) . '</td><td>' . h((string)$v) . '</td></tr>'; }
echo '<tr><td>Año de trabajo en uso</td><td>' . year() . '</td></tr></table></div>';
try {
    $a = q1('SELECT * FROM ' . tcom('t52acc') . ' LIMIT 1');
    if ($a) { echo '<h2>Parámetros del programa original (T52ACC, solo lectura)</h2><div class="scroll"><table><tr><th>Campo</th><th>Valor</th></tr>';
        foreach ($a as $k => $v) if ($v !== null && $v !== '') echo '<tr><td>' . h($k) . '</td><td>' . h((string)$v) . '</td></tr>';
        echo '</table></div>'; }
} catch (Throwable $e) {}
echo '<p><a class="btn sec" href="funciones.php">◂ Funciones</a></p>'; foot();
