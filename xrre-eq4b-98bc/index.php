<?php
// 1.8 del programa fleca360.exe (04/12/2026, l'usuari: «si entramos en cangirabent.es, solo un dominio, el que hemos entrado»): dona el programa
// amb el domini d'aquesta web al nom (fleca360_cangirabent.es.exe); en obrir-lo, s'instal·la sol amb aquesta web i només pregunta Caixa, Obrador o Oficina.
// ERP 2.578 (07/12/2026, l'usuari: «se ha de cambiar el nombre por uno más complicado, solo falta que alguien pruebe esta entrada» · «yo haría un
// directorio para el install y la conexión tpv»): abans era /install (i /nuevo). Ara aquesta carpeta, amb un nom que no s'endevina, dona els dos
// programes: fleca360 i conexion_fleca360 (tpvwin). El nom de la carpeta és a erpweb/inc/app.php (INSTAL_DIR): si es canvia, als dos llocs.
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');   // que cap cercador no l'ensenyi
$dom = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$dom = (string)preg_replace('/^www\./', '', $dom);
if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $dom)) $dom = '';
$desc = __DIR__ . '/../erpweb/descarregues/';
$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
// ERP 2.431 (05/12/2026, l'usuari: «fer l'entrada per a Android» · «i demanarà terminal i contrasenya»): en un Android no dona
// l'.exe: instal·la l'APP fleca360 (app.webmanifest a l'arrel, icona a la pantalla d'inici, pantalla completa) que obre erpweb/entrada.php
// (Terminal + Contrasenya amb el teclat numèric; el número de terminal queda recordat). ?w=1 = la pàgina de Windows igualment.
if (preg_match('/Android/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')) && empty($_GET['w'])) { require __DIR__ . '/android.php'; exit; }
?><!doctype html>
<html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalar fleca360 · <?= $h($dom) ?></title><link rel="icon" href="../tpvweb/assets/fleca360.ico?v=2" sizes="any">
<style>
body{font:18px Segoe UI,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;display:flex;justify-content:center}
.c{max-width:720px;width:92vw;margin:30px 0}h1{font-size:30px;margin:0 0 6px;color:#c94a05}h2{font-size:24px;margin:0 0 10px}.dom{font-size:24px;font-weight:700;margin:0 0 18px}
.q{background:#fff;border:2px solid #e3d3b8;border-radius:12px;padding:16px 20px;margin:0 0 18px}
a.b{display:inline-block;font:700 22px Segoe UI,Arial;padding:16px 28px;border-radius:12px;background:#7ed27e;color:#000;text-decoration:none;margin:6px 10px 6px 0}
a.b2{font-size:16px;padding:10px 18px;background:#fff;border:1px solid #bbb}
.fet{background:#e8f6e8;border:2px solid #2e9d3a;border-radius:10px;padding:12px 16px;font-weight:700;font-size:20px}
ol{line-height:1.6;padding-left:24px}.mut{color:#555;font-size:15px}
</style></head><body><div class="c">
<h1>Instalar en este ordenador</h1>
<p class="dom">para <?= $h($dom ?: 'esta web') ?></p>

<div class="q"><h2>🖥 Programa fleca360</h2>
<?php if (is_file($desc . 'fleca360.exe')): ?>
<a class="b" href="baixa.php">⬇ Descargar el programa</a>
<?php else: ?><p><b>El programa todavía no está en esta web.</b></p><?php endif; ?>
<?php if (is_file($desc . 'fleca36032.exe')): ?><a class="b b2" href="baixa.php?b=32">Ordenador antiguo (Windows de 32 bits)</a><?php endif; ?>
<?php // 2.388 (l'usuari: «cuando se descarga el programa debería cerrar el navegador»): una web no pot tancar el navegador; es diu amb un rètol ?>
<p class="fet" hidden>✔ Descargando. Cuando acabe, abre el programa y <u>cierra el navegador</u>: ya no hace falta.</p>
<ol>
 <li>Descarga el programa y ábrelo (si Windows avisa, «Más información» › «Ejecutar de todas formas»).</li>
 <li>Toca dónde entra este ordenador: <b>Caja</b>, <b>Obrador</b> u <b>Oficina</b>, y confirma con <b>Sí</b>.</li>
 <li>Si el ordenador ya tenía el programa, sale la lista de empresas que tiene: pulsa <b>«➕ Añadir»</b> para poner también esta, con su propio icono en el escritorio. Las otras no se tocan.</li>
 <li>Se instala solo y pone el acceso directo en el escritorio.</li>
 <li>Si es Caja, elige la tienda y pulsa <b>«Pedir el terminal a Oficina»</b>. En Oficina sale el aviso <b>«⚠ Aparells esperant autorització»</b>: tocarlo y decir <b>Sí</b>. El ordenador entra solo y ya salen los usuarios; desde entonces, cada día solo usuario y contraseña. (Sin esperar: con la llave maestra.)</li>
 <li>Las impresoras de este ordenador se dan de alta solas: en Oficina › Utilitats › Impressores ya se pueden asignar a los documentos.</li>
</ol>
<p class="mut">Necesita Windows 10 o 11 con «Microsoft Edge WebView2» (ya viene con Windows).</p>
</div>

<?php if (is_file($desc . 'conexion_fleca360.exe')): ?>
<div class="q"><h2>🔌 Conexión TPV (tiendas con tpvwin)</h2>
<a class="b" href="baixa.php?p=tpv">⬇ Descargar la conexión</a>
<p class="fet" hidden>✔ Descargando. Cuando acabe, abre <u>conexion_fleca360</u>.</p>
<ol>
 <li>En Oficina › Utilitats › Revisió › <b>Connexió tpvwin</b>, elige la tienda y pulsa <b>«➕ Donar el codi»</b> (vale 30 minutos).</li>
 <li>En el ordenador de la caja de la tienda, descarga la conexión y ábrela.</li>
 <li>Escribe la web <b>https://<?= $h($dom) ?></b> y el código. Queda la <b>T</b> verde al lado del reloj y envía las ventas sola.</li>
 <li>Si la tienda ya la tenía, al abrir la nueva se cambia sola y no pide código.</li>
</ol>
</div>
<?php endif; ?>
<script>document.querySelectorAll('a.b').forEach(function (a) { a.addEventListener('click', function () { a.closest('.q').querySelector('.fet').hidden = false; }); });</script>
</div></body></html>
