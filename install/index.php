<?php
// 1.8 del programa fleca360.exe (04/12/2026, l'usuari: «si entramos en cangirabent.es, solo un dominio, el que hemos entrado» ·
// «por ejemplo cangirabent/nuevo, /install»): www.laweb.com/install dona el programa amb el domini d'aquesta web al nom
// (fleca360_cangirabent.es.exe); en obrir-lo, s'instal·la sol amb aquesta web i només pregunta TPV, Obrador o Oficina.
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
$dom = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$dom = (string)preg_replace('/^www\./', '', $dom);
if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $dom)) $dom = '';
$desc = __DIR__ . '/../erpweb/descarregues/';
$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
// ERP 2.431 (05/12/2026, l'usuari: «fer l'entrada per a Android» · «i demanarà terminal i contrasenya»): en un Android, /install no dona
// l'.exe: instal·la l'APP fleca360 (app.webmanifest a l'arrel, icona a la pantalla d'inici, pantalla completa) que obre erpweb/entrada.php
// (Terminal + Contrasenya amb el teclat numèric; el número de terminal queda recordat). ?w=1 = la pàgina de Windows igualment.
if (preg_match('/Android/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')) && empty($_GET['w'])) { require __DIR__ . '/android.php'; exit; }
?><!doctype html>
<html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar fleca360 · <?= $h($dom) ?></title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2" sizes="any">
<style>
body{font:18px Segoe UI,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;display:flex;justify-content:center}
.c{max-width:720px;width:92vw;margin:40px 0}h1{font-size:30px;margin:0 0 6px;color:#c94a05}.dom{font-size:24px;font-weight:700;margin:0 0 22px}
a.b{display:inline-block;font:700 22px Segoe UI,Arial;padding:16px 28px;border-radius:12px;background:#7ed27e;color:#000;text-decoration:none;margin:6px 10px 6px 0}
a.b2{font-size:16px;padding:10px 18px;background:#fff;border:1px solid #bbb}
ol{line-height:1.6;padding-left:24px}.mut{color:#555;font-size:15px}
</style></head><body><div class="c">
<h1>Instalar el programa fleca360</h1>
<p class="dom">en este ordenador, para <?= $h($dom ?: 'esta web') ?></p>
<?php if (is_file($desc . 'fleca360.exe')): ?>
<a class="b" href="baixa.php">⬇ Descargar el programa</a>
<?php else: ?><p><b>El programa todavía no está en esta web.</b></p><?php endif; ?>
<?php if (is_file($desc . 'fleca36032.exe')): ?><a class="b b2" href="baixa.php?b=32">Ordenador antiguo (Windows de 32 bits)</a><?php endif; ?>
<?php // 2.388 (l'usuari: «cuando se descarga el programa debería cerrar el navegador»): una web no pot tancar el navegador; es diu amb un rètol ?>
<p id="fet" hidden style="background:#e8f6e8;border:2px solid #2e9d3a;border-radius:10px;padding:12px 16px;font-weight:700;font-size:20px">✔ Descargando. Cuando acabe, abre el programa y <u>cierra el navegador</u>: ya no hace falta.</p>
<script>document.querySelectorAll('a.b').forEach(function (a) { a.addEventListener('click', function () { document.getElementById('fet').hidden = false; }); });</script>
<ol>
 <li>Descarga el programa y ábrelo (si Windows avisa, «Más información» › «Ejecutar de todas formas»).</li>
 <li>Toca dónde entra este ordenador: <b>Caja</b>, <b>Obrador</b> u <b>Oficina</b>, y confirma con <b>Sí</b>.</li>
 <li>Si el ordenador ya tenía el programa, sale la lista de empresas que tiene: pulsa <b>«➕ Añadir»</b> para poner también esta, con su propio icono en el escritorio. Las otras no se tocan.</li>
 <li>Se instala solo y pone el acceso directo en el escritorio.</li>
 <li>Si es Caja, elige la tienda y pulsa <b>«Pedir el terminal a Oficina»</b>. En Oficina sale el aviso <b>«⚠ Aparells esperant autorització»</b>: tocarlo y decir <b>Sí</b>. El ordenador entra solo y ya salen los usuarios; desde entonces, cada día solo usuario y contraseña. (Sin esperar: con la llave maestra.)</li>
 <li>Las impresoras de este ordenador se dan de alta solas: en Oficina › Utilitats › Impressores ya se pueden asignar a los documentos.</li>
</ol>
<p class="mut">Necesita Windows 10 o 11 con «Microsoft Edge WebView2» (ya viene con Windows).</p>
</div></body></html>
