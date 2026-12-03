<?php
// 2.250 (30/11/2026, l'usuari: «en pantalla menú general un icono de salir que salga una pantalla bien grande: cierra la pantalla con la X; si sales
// del obrador y de la tienda siendo el último, también un buen cuadro, parecido al del TPV»). Pantalla de SORTIDA del programa:
// es treu el pas de l'entrada per terminal (la propera vegada es torna a demanar el terminal i la contrasenya) i es diu, en gran, que es tanqui amb la ✖.
// ?l=es → en castellà (la caixa); per defecte en català (Oficina / Obrador / portada).
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
setcookie('f360_ent', '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
$es = ($_GET['l'] ?? '') === 'es';
$T = $es
    ? ['tit' => 'Has salido del programa', 'x' => 'Cierra la pantalla con la', 'xd' => 'de arriba a la derecha', 'bot' => '✖ CERRAR LA VENTANA', 'alt' => 'Si la ventana no se cierra, pulsa <b>Alt + F4</b> en el teclado.', 'torna' => 'Volver a entrar']
    : ['tit' => 'Has sortit del programa', 'x' => 'Tanca la pantalla amb la', 'xd' => 'de dalt a la dreta', 'bot' => '✖ TANCAR LA FINESTRA', 'alt' => 'Si la finestra no es tanca, prem <b>Alt + F4</b> al teclat.', 'torna' => 'Tornar a entrar'];
?><!doctype html>
<html lang="<?= $es ? 'es' : 'ca' ?>" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>fleca360</title><link rel="icon" href="tpvweb/assets/fleca360.ico?v=2" sizes="any">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:rgba(40,25,10,.88);font:20px/1.4 system-ui,"Segoe UI",Arial,sans-serif;color:#000;padding:20px}
.adeu{background:#fff;border:6px solid #b3261e;border-radius:22px;box-shadow:0 20px 60px rgba(0,0,0,.6);width:min(820px,96vw);padding:34px 30px;text-align:center}
.adeu .ma{font-size:90px;line-height:1}
.adeu h1{margin:10px 0 18px;font-size:clamp(30px,5vw,46px);font-weight:900;color:#000}
.adeu .x{font-size:clamp(24px,4vw,36px);font-weight:800;margin:0 0 22px}
.adeu .x .creu{display:inline-grid;place-items:center;width:1.5em;height:1.5em;border-radius:8px;background:#ffd6d1;border:3px solid #b3261e;color:#b3261e;font-weight:900;vertical-align:middle}
.adeu button{font:900 26px system-ui;padding:18px 40px;border-radius:14px;background:#ffd6d1;border:3px solid #b3261e;color:#000;cursor:pointer}
.adeu .alt{font-size:18px;color:#333;margin:18px 0 6px}
.adeu a{font-size:17px;color:#333}
.fletxa{position:fixed;top:8px;right:14px;font-size:64px;font-weight:900;color:#ffd6d1;text-shadow:0 0 10px #b3261e;animation:bot 1s ease-in-out infinite alternate;pointer-events:none}
@keyframes bot{from{transform:translate(0,0)}to{transform:translate(8px,-8px)}}
@media (prefers-reduced-motion:reduce){.fletxa{animation:none}}
</style></head>
<body>
<div class="fletxa" aria-hidden="true">↗</div>
<div class="adeu" role="alertdialog" aria-labelledby="adeuT">
 <div class="ma" aria-hidden="true">👋</div>
 <h1 id="adeuT"><?= $T['tit'] ?></h1>
 <p class="x"><?= $T['x'] ?> <span class="creu">✖</span> <?= $T['xd'] ?></p>
 <button type="button" id="tanca"><?= $T['bot'] ?></button>
 <p class="alt"><?= $T['alt'] ?></p>
 <p><a href="index.php"><?= $T['torna'] ?></a></p>
</div>
<script>
// 2.368 (04/12/2026, l'usuari: «la pantalla de salir en vez de poner cierra la pantalla tendría de poner estoy cerrando el programa, gracias»):
// dins del programa fleca360.exe (finestra/fleca360.py posa window.__f360fin abans del codi de la pàgina) el programa es tanca sol:
// fora la ✖, la fletxa i el botó; només «Estic tancant el programa… Gràcies».
if (window.__f360fin) {
  document.querySelectorAll('.fletxa, .adeu .x, .adeu button, .adeu .alt, .adeu a').forEach(function (e) { e.remove(); });
  var p = document.createElement('p'); p.className = 'x'; p.textContent = <?= json_encode($es ? 'Estoy cerrando el programa… ¡Gracias!' : 'Estic tancant el programa… Gràcies!', JSON_UNESCAPED_UNICODE) ?>;
  document.querySelector('.adeu h1').after(p);
}
(async function () {
  try { if (document.fullscreenElement) await document.exitFullscreen(); } catch (e) {}   // fora de la pantalla completa: així es veu la ✖
  var tanca = function () { try { window.top.close(); } catch (e) {} try { window.close(); } catch (e) {} };
  document.getElementById('tanca').onclick = tanca;
})();
</script>
</body></html>
