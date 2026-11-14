<?php
// Funcions > REBRE DADES: recoge del FTP los .MMM que manda la central y pone sus datos en la base (como el tpvwin).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/recibir.php';

$msg = ''; $err = ''; $res = [];
$pend = rebre_pendientes();
$sel = basename((string)($_POST['f'] ?? $_GET['f'] ?? ''));
$ruta = $sel !== '' && is_file(rebre_carpeta() . '/' . $sel) ? rebre_carpeta() . '/' . $sel : ($pend[0] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acc = (string)($_POST['acc'] ?? '');
    try {
        if ($acc === 'ftp') {
            [$n, $e] = rebre_ftp();
            if ($e !== null) $err = $e;
            else $msg = $n ? "Recibidos $n " . ($n === 1 ? 'paquete' : 'paquetes') . ' de la central.' : 'No hay nada nuevo de la central en el FTP.';
        } elseif ($acc === 'subir' && !empty($_FILES['mmm']['tmp_name'])) {      // como el PenDrive del tpvwin
            $nom = basename((string)$_FILES['mmm']['name']);
            if (!preg_match('/^[A-Za-z0-9_\-]+\.mmm$/i', $nom)) throw new RuntimeException('El archivo tiene que ser un .MMM.');
            mmm_extraer((string)file_get_contents($_FILES['mmm']['tmp_name']));  // comprueba que se puede abrir
            move_uploaded_file($_FILES['mmm']['tmp_name'], rebre_carpeta() . '/' . $nom);
            header('Location: rebre.php?f=' . rawurlencode($nom)); exit;
        } elseif ($acc === 'posar' && $ruta) {
            $g = array_map(fn($x) => true, (array)($_POST['g'] ?? []));
            if (!$g) throw new RuntimeException('Marca qué datos quieres poner.');
            $res = rebre_aplicar($ruta, $g);
            @rename($ruta, rebre_carpeta('posats') . '/' . basename($ruta));
            ftp_log('POSAT ' . basename($ruta) . ': ' . implode(' ', array_map(fn($i) => REBRE_GRUPOS[$i][0], array_keys($g))));
            $msg = 'Datos puestos.';
        } elseif ($acc === 'esborrar' && $ruta) {
            @rename($ruta, rebre_carpeta('esborrats') . '/' . basename($ruta));
            $msg = 'Paquete apartado sin poner (queda en data/rebre/esborrats).';
        }
    } catch (Throwable $e) { $err = err_msg($e); }
    $pend = rebre_pendientes(); if (!$ruta || !is_file($ruta)) $ruta = $pend[0] ?? null;
}

/** "T06141115302026.MMM" -> "Botiga 6 · 14/11 15:30" */
function rebre_titulo(string $n): string {
    if (!preg_match('/^[TR](\d\d)(\d\d)(\d\d)(\d\d)(\d\d)(\d{4})/i', $n, $m)) return $n;
    return "Botiga " . (int)$m[1] . " · {$m[2]}/{$m[3]}/{$m[6]} {$m[4]}:{$m[5]}";
}

head('Rebre dades', 'funciones.php', true, true);
$cont = null;
if ($ruta) { try { $cont = rebre_contenido($ruta); } catch (Throwable $e) { $err = $e->getMessage(); } }
$hay = []; if ($cont) foreach ($cont as $x) if ($x['grupo'] !== null) $hay[$x['grupo']] = true;
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;gap:10px;min-height:0;margin:6px 8px}
.pp{flex:1;background:#b9d7f0;border:1px solid #7fa6c7;padding:12px 24px;display:flex;flex-direction:column;min-height:0;overflow:auto}
h1{background:#ff0;color:#1d2fd0;display:inline-block;padding:0 4px;margin:0 0 12px;font-size:24px;align-self:flex-start}
.ls{display:flex;flex-direction:column;gap:4px;margin-bottom:10px}.ls a{display:block;padding:6px 10px;background:#fff;border:1px solid #9ab;color:#111;text-decoration:none;font-family:monospace;font-size:16px}
.ls a.on{background:#1d2fd0;color:#fff}
.gr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 50px;padding:10px 20px;border:1px solid #fff8;margin:6px 0}
.gr label{display:flex;justify-content:space-between;align-items:center;font:700 15px/1.3 monospace;cursor:pointer}.gr input{width:22px;height:22px}.gr .off{opacity:.4}
table.tb{font-size:13px;background:#fff8;border-collapse:collapse}table.tb td{padding:1px 8px}
.ac{width:170px;display:flex;flex-direction:column;gap:12px;justify-content:center;align-items:center;background:#b9d7f0;border:1px solid #7fa6c7}
.ac button,.ac a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:150px;height:78px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:16px;text-decoration:none;cursor:pointer;text-align:center}
.ac b{font-size:30px;line-height:1}.ok{background:#e5f4e5;padding:6px 10px;border-radius:6px}.ko{background:#fde8ea;color:#b00020;padding:6px 10px;border-radius:6px;font-weight:700}
.nota{font-weight:700;font-size:15px;text-align:center;margin-top:8px}
</style>
<form method="post" class="pp" id="fp" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<h1>REBRE DADES</h1>
<?php if ($msg) echo '<p class="ok">' . h($msg) . '</p>'; if ($err) echo '<p class="ko">' . h($err) . '</p>';
foreach ($res as $r) echo '<div>' . h($r) . '</div>';
if (!$pend) echo '<p>No hay datos de la central pendientes de poner. Pulsa <b>Rebre de l\'FTP</b> para mirar si hay algo nuevo.</p>';
else {
    echo '<div class="ls">';
    foreach ($pend as $f) { $n = basename($f); echo '<a href="rebre.php?f=' . rawurlencode($n) . '"' . ($ruta === $f ? ' class="on"' : '') . '>' . h($n) . ' : ' . h(rebre_titulo($n)) . '</a>'; }
    echo '</div><input type="hidden" name="f" value="' . h(basename((string)$ruta)) . '">';
    if ($cont !== null) {
        echo '<div class="gr">';
        foreach (REBRE_GRUPOS as $i => [$t]) echo '<label' . (isset($hay[$i]) ? '' : ' class="off"') . '>' . h($t) . '<input type="checkbox" name="g[' . $i . ']" value="1"' . (isset($hay[$i]) ? ' checked' : ' disabled') . '></label>';
        echo '</div><table class="tb"><tr><th>Arxiu</th><th>Registres</th><th>Va a</th></tr>';
        foreach ($cont as $nom => $x) echo '<tr><td>' . h($nom) . '</td><td style="text-align:right">' . $x['filas'] . '</td><td>'
            . ($x['grupo'] === null ? '<i>no se pone</i>' : ($x['destino'] ? h(str_replace('`', '', $x['destino'])) : '<b style="color:#b00020">no está en la base</b>')) . '</td></tr>';
        echo '</table><p class="nota">Lo marcado sustituye a lo que hay en la base (se guarda una copia antes en data/rebre/copia).<br>NO INTERRUMPIR ESTE PROCESO.</p>';
    }
} ?>
<p style="margin-top:auto">O desde un PenDrive: <input type="file" name="mmm" accept=".mmm,.MMM"> <button name="acc" value="subir">Obrir</button></p>
</form>
<div class="ac">
  <button form="fp" name="acc" value="ftp"><b>⬇️</b>Rebre de l'FTP</button>
  <?php if ($ruta && $cont !== null): ?><button form="fp" name="acc" value="posar"><b style="color:#2a2">✔</b>ACEPTAR</button>
  <button form="fp" name="acc" value="esborrar" style="height:56px;font-size:14px">Apartar sense posar</button><?php endif; ?>
  <a href="funciones.php"><b>🚪</b>SORTIR</a>
</div>
<?php foot();
