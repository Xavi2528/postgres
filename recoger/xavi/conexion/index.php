<?php
// ERP 2.579 (07/12/2026, l'usuari: «/recoger/xavi/install, /recoger/xavi/conexion»): baixar conexion_fleca360, el programa de les botigues
// que venen amb el tpvwin (veure erpweb/inc/tpvwin.php). El codi d'alta el dona l'Oficina (Utilitats › Revisió › Connexió tpvwin).
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$dom = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$dom = (string)preg_replace('/^www\./', '', $dom);
if (!preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $dom)) $dom = '';
$h = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Conexión TPV · <?= $h($dom) ?></title><link rel="icon" href="../../../tpvweb/assets/fleca360.ico?v=2" sizes="any">
<style>
body{font:18px Segoe UI,Arial,sans-serif;background:#f6f4ef;color:#000;margin:0;display:flex;justify-content:center}
.c{max-width:720px;width:92vw;margin:30px 0}h1{font-size:30px;margin:0 0 6px;color:#c94a05}.dom{font-size:24px;font-weight:700;margin:0 0 18px}
.q{background:#fff;border:2px solid #e3d3b8;border-radius:12px;padding:16px 20px}
a.b{display:inline-block;font:700 22px Segoe UI,Arial;padding:16px 28px;border-radius:12px;background:#7ed27e;color:#000;text-decoration:none;margin:6px 0}
.fet{background:#e8f6e8;border:2px solid #2e9d3a;border-radius:10px;padding:12px 16px;font-weight:700;font-size:20px}
ol{line-height:1.6;padding-left:24px}.mut{color:#555;font-size:15px}
</style></head><body><div class="c">
<h1>🔌 Conexión TPV (tiendas con tpvwin)</h1>
<p class="dom">para <?= $h($dom ?: 'esta web') ?></p>
<div class="q">
<?php if (is_file(__DIR__ . '/../../../erpweb/descarregues/conexion_fleca360.exe')): ?>
<a class="b" id="b" href="baixa.php">⬇ Descargar la conexión</a>
<?php else: ?><p><b>El programa todavía no está en esta web.</b></p><?php endif; ?>
<p class="fet" id="fet" hidden>✔ Descargando. Cuando acabe, abre <u>conexion_fleca360</u>.</p>
<ol>
 <li>En Oficina › Utilitats › Revisió › <b>Connexió tpvwin</b>, elige la tienda y pulsa <b>«➕ Donar el codi»</b> (vale 30 minutos).</li>
 <li>En el ordenador de la caja de la tienda, descarga la conexión y ábrela.</li>
 <li>Escribe la web <b>https://<?= $h($dom) ?></b> y el código. Queda la <b>T</b> verde al lado del reloj y envía las ventas sola.</li>
 <li>Si la tienda ya la tenía, al abrir la nueva se cambia sola y no pide código.</li>
</ol>
<p class="mut">Necesita Windows con .NET Framework 4.8. No funciona en Windows XP.</p>
</div>
<script>(function () { var b = document.getElementById('b'); if (b) b.addEventListener('click', function () { document.getElementById('fet').hidden = false; }); })();</script>
</div></body></html>
