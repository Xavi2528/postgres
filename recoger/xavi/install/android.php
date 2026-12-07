<?php
// /install en un ANDROID (ERP 2.431, 05/12/2026; l'inclou install/index.php). L'usuari: «fer l'entrada per a Android · i demanarà terminal i
// contrasenya». Botó «Instalar fleca360» (Chrome: beforeinstallprompt) → icona a la pantalla d'inici; l'app s'obre a pantalla completa a
// erpweb/entrada.php: Terminal + Contrasenya. Si el Chrome no ofereix el botó, s'explica el menú ⋮ › «Instalar aplicación».
// Variables de index.php: $dom, $h.
if (!isset($dom, $h)) exit;
?><!doctype html>
<html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar fleca360 · <?= $h($dom) ?></title>
<link rel="manifest" href="../../../app.webmanifest"><meta name="theme-color" content="#8a5a1f"><link rel="icon" type="image/png" href="../../../tpvweb/assets/icon-192.png?v=2">
<style>
body{font:19px system-ui,Roboto,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;display:flex;justify-content:center}
.c{max-width:640px;width:92vw;margin:24px 0 40px}
.cap{display:flex;align-items:center;gap:14px;margin-bottom:6px}.cap img{width:64px;height:64px;border-radius:14px}
h1{font-size:26px;margin:0;color:#c94a05}.dom{font-size:21px;font-weight:700;margin:4px 0 18px}
button.b,a.b{display:block;width:100%;box-sizing:border-box;font:700 24px system-ui,Arial;padding:20px;border-radius:14px;border:0;background:#7ed27e;color:#000;text-align:center;text-decoration:none;margin:10px 0;cursor:pointer}
a.b2{font-size:18px;padding:14px;background:#fff;border:1px solid #bbb}
.ok{background:#e8f6e8;border:2px solid #2e9d3a;border-radius:12px;padding:14px 16px;font-weight:700;font-size:20px}
.menu{background:#fff;border:2px dashed #c9a46a;border-radius:12px;padding:12px 16px}
ol{line-height:1.6;padding-left:24px}.mut{color:#444;font-size:16px}
</style></head><body><div class="c">
<div class="cap"><img src="../../../tpvweb/assets/icon-192.png?v=2" alt=""><div><h1>Instalar fleca360</h1><div class="mut">en este Android (tablet o móvil)</div></div></div>
<p class="dom"><?= $h($dom ?: 'esta web') ?></p>
<button type="button" class="b" id="binst" hidden>📲 Instalar fleca360</button>
<p class="ok" id="fet" hidden>✔ Instalado. Ya tienes el icono <b>fleca360</b> en la pantalla de inicio: ábrelo desde allí y cierra el navegador.</p>
<div class="menu" id="manual"><b>Si no sale el botón verde:</b> en Chrome toca <b>⋮</b> (arriba a la derecha) › <b>«Instalar aplicación»</b> o <b>«Añadir a pantalla de inicio»</b> › <b>Instalar</b>.</div>
<ol>
 <li>Abre <b>fleca360</b> desde el icono: se abre a pantalla completa.</li>
 <li>Pide el <b>número de terminal</b> y la <b>contraseña</b> (4 números), con el teclado de la pantalla. Te los da la Oficina (Empresa › Terminal).</li>
 <li>¿No tienes terminal? Toca <b>«📨 Demanar entrada»</b>, elige la tienda, el obrador o la oficina, y en la Oficina dicen <b>Sí</b> al aviso: el aparato entra solo.</li>
 <li>Las veces siguientes el número de terminal ya sale puesto: solo la contraseña.</li>
</ol>
<a class="b b2" href="../../../erpweb/entrada.php">Entrar sin instalar (en el navegador)</a>
<p class="mut">Usa Chrome. Si el aparato es muy antiguo y no deja instalar, entra con el botón de arriba.</p>
</div>
<script>
(function () {
  var ev = null, b = document.getElementById('binst');
  // ja dins l'app instal·lada: directament a l'entrada
  if (window.matchMedia('(display-mode: fullscreen)').matches || window.matchMedia('(display-mode: standalone)').matches) { location.replace('../../../erpweb/entrada.php?app=1'); return; }
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('../../../app-sw.js', {scope: '../../../'}).catch(function () {});
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); ev = e; b.hidden = false; });
  b.addEventListener('click', function () { if (!ev) return; ev.prompt(); ev.userChoice.then(function (r) { if (r && r.outcome === 'accepted') { b.hidden = true; } ev = null; }); });
  window.addEventListener('appinstalled', function () { b.hidden = true; document.getElementById('manual').hidden = true; document.getElementById('fet').hidden = false; });
})();
</script>
</body></html>
