<?php
// Gestió > COMUNICACIONS > Configuració: "Configuració ENVIAR DADES" del tpvwin (qué datos se envían a la central, campo EM_CONF).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ajustes.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    envio_conf_guardar(array_map(fn($x) => true, (array)($_POST['d'] ?? [])), mb_substr(trim((string)($_POST['red'] ?? '')), 0, 60));
    header('Location: gestio.php?tab=comun'); exit;
}
$conf = envio_conf();
$acc = ajustes_acc();
$red = (string)($acc['EM_ENV'] ?? '');
head('Configuració ENVIAR DADES', 'funciones.php', true, true);
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;min-height:0;margin:4px 8px}
form.ed{display:flex;gap:10px;flex:1;min-height:0;max-width:1260px}
.pp{flex:1;background:#ffa385;border:1px solid #c98a72;padding:14px 30px;display:flex;flex-direction:column}
h1{background:#ff0;color:#1d2fd0;display:inline-block;padding:0 4px;margin:0 0 30px;font-size:24px;align-self:flex-start}
.box{border:1px solid #fff8;padding:8px 40px}.red{display:flex;align-items:center;gap:16px;margin-bottom:6px}
.red b{width:150px;text-align:center}.red span{color:#e00;font-size:15px}
.ls{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-flow:column;grid-template-rows:repeat(9,auto);gap:4px 60px;padding:18px 40px}
.ls label{display:flex;justify-content:space-between;align-items:center;font:700 15px/1.3 monospace;letter-spacing:.5px;cursor:pointer}
.ls input{width:20px;height:20px}.ls .nw{opacity:.55}
.nota{font-weight:700;font-size:16px;margin-top:14px;text-align:center}
.ac{width:150px;background:#ffa385;border:1px solid #c98a72;display:flex;align-items:center;justify-content:center}
.ac button{display:flex;flex-direction:column;align-items:center;width:132px;height:92px;justify-content:center;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:20px;cursor:pointer}
.ac .v{color:#2a2;font-size:40px;line-height:1}
</style>
<form method="post" class="ed"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<div class="pp"><h1>Configuració ENVIAR DADES</h1>
  <div class="box red"><b>Unitat Xarxa</b><input name="red" value="<?= h($red) ?>" style="width:380px"><span>Teclea la ruta destino. Ej: S:\FACWIN\1\RECIBIR</span></div>
  <div class="box ls">
  <?php foreach (ENVIO_DATOS as $i => $n) {
      $web = in_array($i, ENVIO_WEB, true);
      echo '<label' . ($web ? '' : ' class="nw" title="La web todavía no envía estos datos"') . '>' . h($n) . '<input type="checkbox" name="d[' . $i . ']" value="1"' . ($conf[$i] ? ' checked' : '') . '></label>';
  } ?>
  </div>
  <p class="nota">Las casillas en gris son datos que la web todavía no envía (los manda el tpvwin desde el ordenador de la tienda).</p>
</div>
<div class="ac"><button><span class="v">✔</span>ACEPTAR</button></div>
</form>
<?php foot();
