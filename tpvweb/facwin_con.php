<?php
// Funcions › GESTIO › CONNEXIÓ AMB FACWIN (4.72, 13/12/2026, l'usuari: «seguiremos trabajando en paralelo con FACWIN: cada tienda que empecemos,
// en Funcions › Gestió, una cajita Conexión con FACWIN: el FTP del FACWIN, qué tienda es y un sí o un no. Con sí, al hacer la Z envía el archivo
// de Z al FTP de FACWIN. Y otro botón Recoger, por si FACWIN le envía artículos, precios, pantallas… cualquier archivo de los que ya tenemos»).
// El SÍ/NO es de cada botiga (data/ftp.php › fw_botigues); l'FTP és el mateix per a totes (Configuració FTP). Recollir = REBRE DADES (rebre.php).
require __DIR__ . '/inc/app.php'; require_login();
require_once __DIR__ . '/inc/ftp.php';

$c = ftp_cfg(); $b = (int)envio_tienda(); $msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acc = (string)($_POST['acc'] ?? '');
    try {
        if ($acc === 'si' || $acc === 'no') {
            if ($b <= 0) throw new RuntimeException('Aquesta caixa no sap quina botiga és (GESTIO › CONFIGURACIO TICKET).');
            $l = (array)($c['fw_botigues'] ?? []); $l[$b] = $acc === 'si'; $c['fw_botigues'] = $l;
            ftp_cfg_guardar($c); $c = ftp_cfg();
            $msg = $acc === 'si' ? 'Botiga ' . $b . ': SÍ treballa amb FACWIN. En tancar la Z, el paquet s\'enviarà sol a l\'FTP de FACWIN.' : 'Botiga ' . $b . ': NO treballa amb FACWIN. En tancar la Z no s\'envia res.';
        } elseif ($acc === 'probar') $msg = ftp_probar($c);
    } catch (Throwable $e) { $err = $e->getMessage(); }
}
$si = fw_treballa($c);
$nomb = trim((string)(tiquet_fila()['em_nom'] ?? '')); if ($nomb === '' && directa_oficina()) $nomb = trim((string)($_SESSION['tienda_nom'] ?? ''));
head('Connexió amb FACWIN', 'gestio.php?tab=comun', true, true);   // 4.75: es surt a Configuració programa › Comunicacions
?>
<style>
main.wide{margin:6px 30px}
h1{color:#c00;margin:6px 0 12px;font-size:26px}
.fw{display:flex;gap:40px;align-items:flex-start;flex-wrap:wrap}
.fwd{font-size:19px;display:grid;grid-template-columns:170px 1fr;gap:10px 14px;align-items:center;max-width:720px}
.fwd b{font-size:20px}
.sn{display:flex;gap:14px}.sn button{font:800 26px system-ui;width:150px;height:80px;border-radius:10px;border:3px solid #999;background:#f3f3f3;color:#000;cursor:pointer}
.sn button.on.s{background:#c8e9cb;border-color:#2e7d32}.sn button.on.n{background:#fde0e0;border-color:#c00}
.bt{display:flex;flex-direction:column;gap:12px}
.bt button,.bt a{display:flex;align-items:center;justify-content:center;gap:10px;width:260px;height:72px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);color:#000;font-weight:800;font-size:19px;text-decoration:none;border-radius:8px;cursor:pointer}
.bt .ic{font-size:30px}
.ok{background:#e5f4e5;padding:8px 12px;border-radius:6px;font-size:18px}.ko{background:#fde8ea;color:#b00020;padding:8px 12px;border-radius:6px;font-weight:700;font-size:18px}
.mut{color:#333;font-size:16px}
</style>
<form method="post" data-sin-enter autocomplete="off"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<h1>CONNEXIÓ AMB FACWIN</h1>
<?php if ($msg) echo '<p class="ok">' . h($msg) . '</p>'; if ($err) echo '<p class="ko">' . h($err) . '</p>'; ?>
<div class="fw">
 <div class="fwd">
  <span>Botiga</span><b><?= $b > 0 ? $b : '?' ?><?= $nomb !== '' ? ' - ' . h($nomb) : '' ?></b>
  <span>Treballa amb FACWIN?</span>
  <div class="sn"><button name="acc" value="si" class="s<?= $si ? ' on' : '' ?>">SÍ</button><button name="acc" value="no" class="n<?= !$si ? ' on' : '' ?>">NO</button></div>
  <span>FTP de FACWIN</span><span><?= $c['host'] !== '' ? h($c['host']) . ' · ' . h($c['usuario']) : '<b style="color:#c00">sense posar</b>' ?></span>
  <span>Carpetes</span><span>Enviar <b><?= h($c['carpeta'] ?: '/CENTRAL') ?></b> · Recollir <b><?= h($c['carpeta_rebre'] ?: '/TPVWIN') ?></b></span>
  <span></span><span class="mut">Amb <b>SÍ</b>: en tancar la Z, el paquet de la Z (com el del TPVWIN) s'envia sol a l'FTP de FACWIN.<br><b>Recollir</b>: el que FACWIN hagi enviat a aquesta botiga (articles, preus, pantalles…); es marca què es posa.</span>
 </div>
 <div class="bt">
  <a href="rebre.php"><span class="ic">⬇</span>RECOLLIR</a>
  <a href="central.php"><span class="ic">⬆</span>ENVIAR ARA</a>
  <a href="internet.php?de=fw"><span class="ic">🌐</span>CONFIGURACIÓ FTP</a>
  <button name="acc" value="probar"><span class="ic">🔌</span>PROVAR CONNEXIÓ</button>
  <a href="gestio.php?tab=comun"><span class="ic" style="color:#d00">✖</span>SORTIR</a>
 </div>
</div>
</form>
<?php foot();
