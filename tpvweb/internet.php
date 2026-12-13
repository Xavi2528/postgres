<?php
// Gestió > COMUNICACIONS > Configuració FTP: pantalla INTERNET del tpvwin (datos del FTP de la central).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ftp.php';

$c = ftp_cfg(); $msg = ''; $err = '';
// 4.75 (l'usuari: «al aceptar me salgo a Comunicaciones»): si s'ha obert des de Connexió amb FACWIN, Acceptar i Cancel·lar hi tornen
$torna = ($_GET['de'] ?? $_POST['de'] ?? '') === 'fw' ? 'facwin_con.php' : 'gestio.php?tab=comun';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $host = trim((string)($_POST['host'] ?? ''));
    $host = preg_replace('#^s?ftp://#i', '', rtrim($host, '/'));
    $abans = $c;
    $c = array_replace($c, [
        'host'    => $host,
        'usuario' => trim((string)($_POST['usuario'] ?? '')),
        'clave'   => (string)($_POST['clave'] ?? '') !== '' ? (string)$_POST['clave'] : $c['clave'],   // en blanco = deja la que había
        'puerto'  => max(1, min(65535, (int)($_POST['puerto'] ?? 21) ?: 21)),
        'pasivo'  => !empty($_POST['pasivo']),
        'proxy'   => !empty($_POST['proxy']),
        'proxy_host' => trim((string)($_POST['proxy_host'] ?? '')),
        'carpeta' => trim((string)($_POST['carpeta'] ?? '')) ?: '/CENTRAL',
        'carpeta_rebre' => trim((string)($_POST['carpeta_rebre'] ?? '')) ?: '/TPVWIN',
        'ftps'    => !empty($_POST['ftps']),
    ]);
    try {
        if ((string)($_POST['clave'] ?? '') === '' && seg_canvi_servidor($abans, $c)) throw new RuntimeException('Has cambiado el servidor o el usuario: vuelve a escribir la clave.');   // 4.20
        ftp_cfg_guardar($c); $c = ftp_cfg();
        if (($_POST['acc'] ?? '') === 'probar') $msg = ftp_probar($c);
        else { header('Location: ' . $torna); exit; }
    } catch (Throwable $e) { $err = $e->getMessage(); }
}

head('Internet', 'funciones.php', true, true);
$ck = fn($k) => $c[$k] ? ' checked' : '';
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:4px 30px}
form.it{flex:1;display:flex;flex-direction:column;min-height:0;max-width:1180px}
h1{color:#1d2fd0;margin:6px 0 10px;font-size:24px}
.top{display:flex;gap:30px;align-items:flex-start}
.grid{display:grid;grid-template-columns:130px 1fr;gap:6px 10px;align-items:center;font-size:17px;font-weight:600}
.grid input[type=text],.grid input[type=password],.grid input:not([type]){font-size:16px;padding:4px 6px}
.ck{display:inline-flex;align-items:center;gap:6px;font-weight:600}.ck input{width:20px;height:20px}
.box{border:1px solid #bbb;padding:6px 10px;grid-column:1/3;display:grid;grid-template-columns:120px 1fr;gap:6px;align-items:center}
.bt{display:flex;flex-direction:column;gap:12px;margin-top:30px}
.bt button,.bt a{display:flex;flex-direction:column;align-items:center;justify-content:center;width:150px;height:78px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#1d2fd0;font-weight:700;font-size:17px;text-decoration:none;border-radius:3px;cursor:pointer}
.bt .x{color:#d00;font-size:34px;line-height:1}.bt .v{color:#2a2;font-size:34px;line-height:1}
.ok{background:#e5f4e5;padding:6px 10px;border-radius:6px}.ko{background:#fde8ea;color:#b00020;padding:6px 10px;border-radius:6px;font-weight:700}
.tq{margin-top:10px;display:flex;flex-direction:column;flex:1;min-height:150px;max-height:330px;max-width:1150px}
.tq-f{display:flex;flex:1}.tq button{font:700 clamp(14px,2.6vh,26px) system-ui,sans-serif;border:1px solid #aaa;background:linear-gradient(#fff,#e8e8e8);min-width:0;cursor:pointer;color:#111}
.tq button.vac{visibility:hidden}.tq button.on,.tq button:active{background:#ffe08a}
</style>
<form method="post" class="it" data-sin-enter autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><?php if ($torna === 'facwin_con.php') echo '<input type="hidden" name="de" value="fw">'; ?>
<h1>INTERNET</h1>
<?php if ($msg) echo '<p class="ok">' . h($msg) . '</p>'; if ($err) echo '<p class="ko">' . h($err) . '</p>';
if (!function_exists('ftp_connect')) echo '<p class="ko">El PHP del servidor no tiene activada la extensión FTP: en php.ini quita el ; de la línea extension=ftp y reinicia Apache.</p>'; ?>
<div class="top"><div class="grid" style="flex:1;max-width:700px">
  <span>FTP</span><input name="host" value="<?= h($c['host']) ?>" style="width:440px">
  <span>ID Usuari</span><input name="usuario" value="<?= h($c['usuario']) ?>" style="width:320px">
  <span>Pasword</span><input type="text" class="pwd" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore data-veure="ftp" name="clave" value="" placeholder="<?= $c['clave'] !== '' ? '•••••• (en blanco = no cambiarla)' : '' ?>" style="width:320px<?= $c['clave'] !== '' ? ';background:#e3f4e4;border:2px solid #2e7d32' : '' ?>"><?php // 3.76 (l'usuari: «la clave, si está, tendría que estar en verde») ?>
  <span>Port</span><div style="display:flex;justify-content:space-between;align-items:center"><input name="puerto" value="<?= (int)$c['puerto'] ?>" inputmode="numeric" style="width:60px"><label class="ck"><input type="checkbox" name="pasivo" value="1"<?= $ck('pasivo') ?>> Modo pasivo</label></div>
  <div class="box"><label class="ck"><input type="checkbox" name="proxy" value="1"<?= $ck('proxy') ?>> Proxy Server</label><span></span><span>Proxy Server</span><input name="proxy_host" value="<?= h($c['proxy_host']) ?>" style="width:420px"></div>
  <span>Carpetes</span><div style="display:flex;gap:10px;align-items:center"><span title="Donde se dejan los envíos a la central">Enviar</span><input name="carpeta" value="<?= h($c['carpeta']) ?>" style="width:110px"><span title="De donde se recogen los datos que manda la central">Rebre</span><input name="carpeta_rebre" value="<?= h($c['carpeta_rebre']) ?>" style="width:110px"><span title="Se cambia en GESTIO > CONFIGURACIO TICKET">Botiga <b><?= h(envio_tienda()) ?></b></span><label class="ck"><input type="checkbox" name="ftps" value="1"<?= $ck('ftps') ?>> FTPS</label></div>
</div>
<div class="bt"><a href="<?= h($torna) ?>"><span class="x">✖</span>CANCEL·LAR</a><button name="acc" value="ok"><span class="v">✔</span>ACEPTAR</button><button name="acc" value="probar" style="height:50px;font-size:15px">Probar conexión</button></div></div>
<div data-teclado></div>
</form>
<script src="assets/teclado.js"></script>
<?php foot();
