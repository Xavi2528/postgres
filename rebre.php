<?php
// Funcions > REBRE DADES: como "Rebre dades de la central" del tpvwin. Recoge del FTP los .MMM que manda la central,
// enseña qué trae cada uno (lo que no trae sale en gris), se marca o desmarca y con ACEPTAR se pone en la base.
require __DIR__ . '/inc/app.php'; require_login();
if (!term_es_mare()) { head('Dades central', 'funciones.php'); echo '<p class="err" style="font-size:22px"><b>' . h(term_txt()) . '</b><br>Les dades amb la central s\'envien i es reben des del terminal mare.</p>'; foot(); exit; }
require_once __DIR__ . '/inc/recibir.php';

$msg = ''; $err = ''; $res = [];
$pend = rebre_pendientes();
$sel = basename((string)($_POST['f'] ?? $_GET['f'] ?? ''));
$ruta = $sel !== '' && is_file(rebre_carpeta() . '/' . $sel) ? rebre_carpeta() . '/' . $sel : ($pend[0] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    session_write_close();                                                    // para que la barra de progreso pueda preguntar mientras tanto
    progreso('', 0, 0, true);
    $acc = (string)($_POST['acc'] ?? '');
    try {
        if ($acc === 'ftp') {
            [$n, $e] = rebre_ftp();
            if ($e !== null) $err = $e;
            else $msg = $n ? ($n === 1 ? "Recibido 1 paquete" : "Recibidos $n paquetes") . ' de la central.' : 'No hay nada nuevo de la central en el FTP.';
        } elseif ($acc === 'subir' && !empty($_FILES['mmm']['tmp_name'])) {      // como el PenDrive del tpvwin
            $nom = basename((string)$_FILES['mmm']['name']);
            if (!preg_match('/^[A-Za-z0-9_\-]+\.mmm$/i', $nom)) throw new RuntimeException('El archivo tiene que ser un .MMM.');
            mmm_extraer((string)file_get_contents($_FILES['mmm']['tmp_name']));  // comprueba que se puede abrir
            move_uploaded_file($_FILES['mmm']['tmp_name'], rebre_carpeta() . '/' . $nom);
            header('Location: rebre.php?f=' . rawurlencode($nom)); exit;
        } elseif ($acc === 'posar' && $ruta) {
            $g = array_map(fn($x) => true, array_intersect_key((array)($_POST['g'] ?? []), REBRE_GRUPOS));
            if (!$g) throw new RuntimeException('Marca qué datos quieres poner.');
            $res = rebre_aplicar($ruta, $g);
            @rename($ruta, rebre_carpeta('posats') . '/' . basename($ruta));
            ftp_log('POSAT ' . basename($ruta) . ': ' . implode(' ', array_map(fn($i) => REBRE_GRUPOS[$i][0], array_keys($g))));
            $msg = 'Datos puestos.';
        } elseif ($acc === 'esborrar' && $ruta) {                                // la papelera del tpvwin
            @rename($ruta, rebre_carpeta('esborrats') . '/' . basename($ruta));
            $msg = basename($ruta) . ' apartado sin poner (queda en data/rebre/esborrats).';
        }
    } catch (Throwable $e) { $err = err_msg($e); }
    $pend = rebre_pendientes(); if (!$ruta || !is_file($ruta)) $ruta = $pend[0] ?? null;
}

/** "R60141121282026.MMM" -> "Botiga 60 14/11 Hora 21:28" (T o R + tienda + díames + horaminuto + año) */
function rebre_titulo(string $n): string {
    if (!preg_match('/^[TR](\d\d)(\d\d)(\d\d)(\d\d)(\d\d)(\d{4})/i', $n, $m)) return $n;
    return "Botiga " . (int)$m[1] . " {$m[2]}/{$m[3]} Hora {$m[4]}:{$m[5]}";
}

head('Rebre dades', 'funciones.php', true, true);
$cont = null;
if ($ruta) { try { $cont = rebre_contenido($ruta); } catch (Throwable $e) { $err = $e->getMessage(); } }
$hay = []; if ($cont) foreach ($cont as $x) if ($x['grupo'] !== null) $hay[$x['grupo']] = true;
$botiga = envio_tienda(); try { $nomb = trim((string)(array_change_key_case(q1('SELECT * FROM ' . tcom('t51emp') . ' LIMIT 1') ?: [], CASE_LOWER)['em_nom'] ?? '')); } catch (Throwable $e) { $nomb = ''; }
if ($nomb === '') $nomb = trim((string)((ajustes_acc() ?? [])['EM_V2'] ?? ''));
// Casillas como en el tpvwin: a la izquierda 1-8 e Imatge, a la derecha 9-18
$etq = ENVIO_DATOS + [19 => 'Imatge'];
$orden = [1, 2, 3, 4, 5, 6, 7, 8, 19, 0, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18];
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;gap:10px;min-height:0;margin:4px 8px}
form.pp{flex:1;background:#ffa385;border:1px solid #c98a72;padding:10px 30px;display:flex;flex-direction:column;min-height:0;overflow:auto}
h1{background:#ff0;color:#1d2fd0;padding:0 6px;margin:0 0 6px;font-size:23px;line-height:1.25;max-width:880px}
.box{border:1px solid #fff8;padding:6px 10px;margin-bottom:8px}
.lsb{display:flex;gap:6px;align-items:flex-start}
.ls{flex:1;max-width:700px;min-height:96px;max-height:150px;overflow:auto;background:#ffffe8;border:1px solid #888}
.ls a{display:block;padding:2px 10px;color:#1d2fd0;text-decoration:none;font:600 20px/1.35 system-ui,sans-serif;white-space:nowrap}
.ls a.on{background:#1d6fd0;color:#fff}.ls p{margin:8px 10px;color:#555}
.pap{width:68px;height:78px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);font-size:36px;cursor:pointer}
.gr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-flow:column;grid-template-rows:repeat(10,auto);gap:3px 60px;padding:12px 30px}
.gr label{display:flex;justify-content:space-between;align-items:center;font:700 15px/1.3 monospace;letter-spacing:.5px;cursor:pointer;min-height:22px}
.gr input{width:20px;height:20px}.gr .off{color:#fff;opacity:.75;cursor:default;text-shadow:0 0 1px #a66}
.nota{font-weight:700;font-size:15px;margin:4px 0;text-align:center}
.ruta{font:600 15px monospace;margin:4px 0}
.st{background:#fff;border:1px solid #bbb;padding:3px 8px;font:13px monospace;min-height:20px;margin-top:6px;max-height:110px;overflow:auto}
.ok{color:#060}.ko{color:#b00020;font-weight:700}
.ac{width:170px;display:flex;flex-direction:column;gap:14px;justify-content:center;align-items:center;background:#ffa385;border:1px solid #c98a72}
.ac button,.ac a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:150px;height:84px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:18px;text-decoration:none;cursor:pointer;text-align:center}
.ac b{font-size:32px;line-height:1}
.pd{font-size:13px;margin-top:6px}
</style>
<form method="post" class="pp" id="fp" enctype="multipart/form-data" data-progreso onkeydown="return event.key !== 'Enter' || event.target.tagName === 'BUTTON'"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<h1>REBRE DADES DE LA CENTRAL a la Botiga <?= h($botiga) ?><?= $nomb !== '' ? '<br>' . h($nomb) : '' ?></h1>
<div class="box lsb"><div class="ls">
<?php if (!$pend) echo '<p>No hay datos de la central pendientes de poner. Pulsa <b>Rebre de l\'FTP</b>.</p>';
foreach ($pend as $f) { $n = basename($f); echo '<a href="rebre.php?f=' . rawurlencode($n) . '"' . ($ruta === $f ? ' class="on"' : '') . '>' . h($n) . ' : ' . h(rebre_titulo($n)) . '</a>'; } ?>
</div><?php if ($ruta): ?><button class="pap" name="acc" value="esborrar" title="Apartar este paquete sin poner">🗑️</button><input type="hidden" name="f" value="<?= h(basename($ruta)) ?>"><?php endif; ?></div>
<div class="box gr">
<?php foreach ($orden as $i) {
    if ($i === 0) { echo '<span></span>'; continue; }
    $si = $cont !== null && isset($hay[$i]) && isset(REBRE_GRUPOS[$i]);      // lo trae el paquete y la web lo sabe poner
    echo '<label' . ($si ? '' : ' class="off"') . '>' . h($etq[$i]) . '<input type="checkbox"' . ($si ? ' name="g[' . $i . ']" value="1"' : ' disabled') . ' checked></label>';
} ?>
</div>
<p class="nota">NO INTERRUMPIR ESTE PROCESO, PUEDE TARDAR VARIOS MINUTOS SEGUN LA INFORMACION SOLICITADA</p>
<p class="ruta"><?= $ruta ? h('data/rebre/' . basename($ruta)) . ' · ' . number_format((int)filesize($ruta), 0, ',', '.') . ' bytes' : '&nbsp;' ?></p>
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST') echo progreso_barra(); ?>
<div class="st"><?php
    if ($msg) echo '<div class="ok">' . h($msg) . '</div>';
    if ($err) echo '<div class="ko">' . h($err) . '</div>';
    foreach ($res as $r) echo '<div>' . h($r) . '</div>';
    if (!$msg && !$err && !$res && $cont) { $t = []; foreach ($cont as $nom => $x) $t[] = $nom . ' ' . $x['filas'] . ($x['grupo'] !== null && !$x['destino'] ? ' (no está en la base)' : ''); echo h(implode(' · ', $t)); }
?></div>
<p class="pd">O desde un PenDrive: <input type="file" name="mmm" accept=".mmm,.MMM"> <button name="acc" value="subir">Obrir</button></p>
</form>
<div class="ac">
  <button form="fp" name="acc" value="ftp" data-progreso="Recibiendo de la central..." style="height:62px;font-size:16px">Internet<small style="font-weight:400;font-size:12px">rebre de l'FTP</small></button>
  <?php if ($ruta && $cont !== null): ?><button form="fp" name="acc" value="posar" data-progreso="Poniendo los datos en la base..."><b style="color:#2a2">✔</b>ACEPTAR</button><?php endif; ?>
  <a href="funciones.php"><b style="color:#d00">✖</b>SORTIR</a>
</div>
<script src="assets/progreso.js"></script>
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($msg !== '' || $err !== '')) {
    if ($err !== '') echo fin_proceso(false, 'ERROR EN REBRE DADES', $err);
    elseif (($acc ?? '') === 'posar') echo fin_proceso(true, 'DADES POSADES CORRECTAMENT', implode("\n", $res));
    elseif (($acc ?? '') === 'ftp' && $pend) echo fin_proceso(true, 'REBUT CORRECTAMENT', $msg . "\nToca ACEPTAR per posar les dades.", true);
    else echo fin_proceso(true, ($acc ?? '') === 'ftp' ? 'REBUT CORRECTAMENT' : 'FET', $msg);
} ?>
<?php foot();
