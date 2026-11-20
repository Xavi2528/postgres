<?php
// Portada de fleca360: cuatro entradas (20/11/2026): Tienda (TPV, tpvweb), Oficina y Obrador (erpweb, login.php?m=...), PDA (en preparación).
// Cada una solo deja entrar a los terminales autorizados para eso (Empresa > Terminal) y a los trabajadores con ese permiso.
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin');
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>fleca360</title>
<meta name="theme-color" content="#8a5a1f"><link rel="icon" href="tpvweb/assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="tpvweb/assets/icon-192.png?v=2">
<style>
:root{--bg:#f6f4ef;--card:#fff;--ink:#222;--mut:#777;--ac:#8a5a1f;--ac2:#f1e3cf;--line:#e2dccf}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:28px;
     font:16px/1.4 system-ui,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--ink);padding:24px 16px}
h1{margin:0;font-size:34px;letter-spacing:.02em;color:var(--ac)}
.sub{margin:-18px 0 0;color:var(--mut)}
.opc{display:flex;gap:22px;flex-wrap:wrap;justify-content:center}
a.ico{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;width:220px;height:200px;
      background:var(--card);border:2px solid var(--line);border-radius:18px;text-decoration:none;color:var(--ink);
      box-shadow:0 2px 6px rgba(0,0,0,.06);transition:border-color .15s,transform .15s}
a.ico:hover,a.ico:focus-visible{border-color:var(--ac);transform:translateY(-2px);outline:none}
a.ico svg{width:72px;height:72px;stroke:var(--ac);fill:none;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
a.ico b{font-size:24px;letter-spacing:.04em}
a.ico span{color:var(--mut);font-size:14px}
a.ico.off{opacity:.5;cursor:default}a.ico.off:hover{border-color:var(--line);transform:none}
@media (max-width:520px){a.ico{width:150px;height:150px}a.ico svg{width:52px;height:52px}a.ico b{font-size:19px}}
@media (prefers-reduced-motion:reduce){a.ico{transition:none}a.ico:hover{transform:none}}
</style></head>
<body>
<h1>fleca360</h1>
<p class="sub">Gestión de la panadería</p>
<div class="opc">
  <a class="ico" href="tpvweb/" accesskey="t">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v7h14v-7"/><path d="M10 20v-5h4v5"/></svg>
    <b>TIENDA</b><span>Caja (TPV)</span></a>
  <a class="ico" href="erpweb/login.php?m=oficina" accesskey="o">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16"/><path d="M15 10h4a1 1 0 0 1 1 1v10"/><path d="M3 21h18"/><path d="M8 8h3M8 12h3M8 16h3"/></svg>
    <b>OFICINA</b><span>Gestión (ERP)</span></a>
  <a class="ico" href="erpweb/login.php?m=obrador" accesskey="b">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20h18"/><path d="M5 20V10h14v10"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M9 15h6"/></svg>
    <b>OBRADOR</b><span>Producción y pedidos</span></a>
  <a class="ico off" aria-disabled="true" title="En preparación">
    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M9 6h6M9 10h6"/><path d="M10 18h4"/></svg>
    <b>PDA</b><span>En preparación</span></a>
</div>
</body></html>
