<?php
// Portada de fleca360: cuatro entradas (20/11/2026): Tienda (TPV, tpvweb), Oficina y Obrador (erpweb, login.php?m=...), PDA (en preparación) · 2.93: MÒBIL (erpweb/xofer.php, mòbil dels xòfers).
// Cada una solo deja entrar a los terminales autorizados para eso (Empresa > Terminal) y a los trabajadores con ese permiso.
// 24/11/2026 (l'usuari, esbós «pantalla de entrada ideas»): frases a l'esquerra, el logo a la dreta i els botons amb l'estil del logo
// (taronja brillant amb el circuit, anell blau i lletra blanca).
declare(strict_types=1);
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin');
// 2.235 (29/11/2026, l'usuari: «vamos a modificar toda la forma de entrar al programa»): primer el NÚMERO DE TERMINAL i la seva contrasenya
// (erpweb/entrada.php). Un cop entrat, el terminal va sol on toca; només el terminal Administrador veu aquest menú general. Cada dia es torna a demanar.
// 16/12/2026 (l'usuari): el domini SOL ensenya la presentació del programa (presentacio.html), sense entrar-hi; al programa s'hi entra per /gestion (o /programa),
// que porta a /index.php (.htaccess). Els enllaços de dins ja van a index.php. A fleca360.com (la web de proves) sempre.
// 16/12/2026 (l'usuari: «lo puedes cambiar… no afecta a los que están trabajando»): també a cangirabent.es, però l'aparell que ja hi ha entrat com a terminal
// (galeta f360_term, erp_term o tpv_term_*) va directe a l'entrada, com sempre: les botigues hi entren pel domini sol. La presentació només la veu qui ve de fora.
// 16/12/2026 (l'usuari: «todas han de tener la misma entrada, han de entrar con gestión»): riera, seva i cancoll, sempre, també els terminals (2.790.4)
$prHost = strtolower((string)preg_replace('/^www\.|:\d+$/i', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$prTerm = (bool)preg_grep('/^(f360_term|erp_term|tpv_term(_\d+)?)$/', array_map('strval', array_keys($_COOKIE)));
if ((in_array($prHost, ['fleca360.com', 'riera.fleca360.com', 'seva.fleca360.com', 'cancoll.fleca360.com'], true) || ($prHost === 'cangirabent.es' && !$prTerm))
    && strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') === '/' && !isset($_GET['menu']) && is_file(__DIR__ . '/presentacio.html')) {
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache'); // 2.790.3 (l'usuari: «un letrero que será empresa Riera gestionado por fleca360.com»): rètol amb el nom de l'empresa d'aquesta web
    $prEmp = ['riera.fleca360.com' => 'Riera', 'seva.fleca360.com' => 'Seva'][$prHost] ?? ''; $prH = (string)file_get_contents(__DIR__ . '/presentacio.html');
    echo $prEmp === '' ? $prH : str_replace('<main>', '<main><p class="empresa"><b>Empresa ' . htmlspecialchars($prEmp, ENT_QUOTES, 'UTF-8') . '</b> gestionada por fleca360.com</p>', $prH); exit;
}
require __DIR__ . '/tpvweb/inc/seguretat.php';
$ent = seg_pas();   // 2.548: el pas va signat (abans es podia escriure a mà)
// (30/11/2026: es torna a pujar perquè a cancoll.fleca360.com s'havia esborrat per error)
// 2.241 (30/11/2026): el pas porta l'hora («tip.num.hora») i val 30 minuts
if (!$ent) { header('Location: erpweb/entrada.php'); exit; }
$entTip = $ent['tip'];
// 2.287 (01/12/2026, l'usuari: «cuando salimos de oficina ha de ir al menú de entrada y si no tiene permiso de tienda, obrador estarán desactivados»):
// en sortir de l'Oficina (?menu=1) es veu aquest menú; els botons que el terminal no pot obrir surten apagats (f360_usos, ent_marcar)
$usos = preg_match('/^[atob]{1,3}$/', (string)($_COOKIE['f360_usos'] ?? '')) ? (string)$_COOKIE['f360_usos'] : ['adm' => 'a', 'tpv' => 't', 'obr' => 'b', 'ofi' => 'o', 'fei' => ''][$entTip];
$pot = fn(string $l): bool => strpos($usos, 'a') !== false || strpos($usos, $l) !== false;
if ($entTip === 'fei' || ($entTip !== 'adm' && !isset($_GET['menu']))) { header('Location: ' . ['tpv' => 'tpvweb/entrar.php', 'obr' => 'erpweb/login.php?m=obrador', 'ofi' => 'erpweb/login.php?m=oficina', 'fei' => 'erpweb/treballs_fer.php'][$entTip]); exit; }
// 24/11/2026 (l'usuari): el nom del domini (29/11/2026: al mig, gran i verd) sense www ni l'extensió: fleca360.com → «fleca360», cangirabent.es → «Cangirabent»
$domini = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
$domini = (string)preg_replace('/^www\./', '', $domini);
$domini = preg_match('/^([a-z0-9-]{1,60})(\.[a-z0-9.-]+)?$/', $domini, $m) && !in_array($m[1], ['localhost', '127'], true) ? $m[1] : '';
if ($domini !== '' && $domini !== 'fleca360') $domini = ucfirst($domini);
require_once __DIR__ . '/erpweb/inc/empreses.php';   // 2.623: web amb diverses empreses: el nom de la d'aquest terminal
if (empw_max() > 1) { try { $domini = empw_de(seg_emp() ?: '0')['nom'] ?? $domini; } catch (Throwable $e) { error_log('fleca360 portada: ' . $e->getMessage()); } }
?><!doctype html>
<html lang="ca" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>fleca360</title>
<meta name="theme-color" content="#e8650c"><link rel="icon" href="tpvweb/assets/fleca360.ico?v=2" sizes="any"><link rel="icon" type="image/png" href="tpvweb/assets/icon-192.png?v=2">
<style>
:root{--bg:#f6f4ef;--ink:#2a2118;--or1:#ffb347;--or2:#f47b10;--or3:#c94a05;--bl1:#7cc4ff;--bl2:#1f6fe0;--bl3:#0b3f99}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:44px;
     font:16px/1.4 system-ui,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--ink);padding:28px 16px}
.cap{display:flex;align-items:center;justify-content:center;gap:56px;width:min(1100px,100%)}
.lemes{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:16px;max-width:520px}
.lemes li{font-size:17px;font-weight:700;line-height:1.35}
.lemes b{color:var(--or3);letter-spacing:.02em}
.logo{width:240px;height:240px;border-radius:44px;box-shadow:0 10px 28px rgba(201,74,5,.35);flex:none}
.opc{display:flex;gap:26px;flex-wrap:wrap;justify-content:center}
/* Botons com el logo: taronja brillant amb línies de circuit, vora fosca, reflex de vidre a dalt, anell blau amb la icona blanca */
a.ico{position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;width:220px;height:210px;
      border-radius:28px;text-decoration:none;color:#fff;isolation:isolate;
      background:
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='110' height='110' fill='none' stroke='%23ffd08a' stroke-opacity='.55' stroke-width='1.6'%3E%3Cpath d='M0 30h28l12 12h30M70 42V8M40 110V76l14-14h56M88 62v48M0 88h22'/%3E%3Ccircle cx='70' cy='8' r='3.5'/%3E%3Ccircle cx='28' cy='30' r='3.5'/%3E%3Ccircle cx='54' cy='62' r='3.5'/%3E%3Ccircle cx='22' cy='88' r='3.5'/%3E%3C/svg%3E"),
        radial-gradient(120% 90% at 30% 20%,var(--or1) 0%,var(--or2) 48%,var(--or3) 100%);
      border:3px solid #a63c04;
      box-shadow:inset 0 2px 0 rgba(255,255,255,.55),inset 0 -6px 14px rgba(120,35,0,.45),0 8px 18px rgba(166,60,4,.35);
      transition:transform .15s,box-shadow .15s,filter .15s}
a.ico::before{content:"";position:absolute;inset:0 0 55% 0;border-radius:26px 26px 60% 60%/26px 26px 30px 30px;
      background:linear-gradient(rgba(255,255,255,.45),rgba(255,255,255,0));z-index:-1;pointer-events:none}
a.ico:hover,a.ico:focus-visible{transform:translateY(-3px);filter:brightness(1.06);outline:none;
      box-shadow:inset 0 2px 0 rgba(255,255,255,.6),inset 0 -6px 14px rgba(120,35,0,.45),0 14px 26px rgba(166,60,4,.45)}
a.ico:focus-visible{outline:3px solid var(--bl2);outline-offset:3px}
a.ico:active{transform:translateY(1px)}
.anell{width:96px;height:96px;border-radius:50%;display:grid;place-items:center;
      background:radial-gradient(circle at 35% 30%,#4f9dff,var(--bl2) 55%,var(--bl3));
      border:4px solid #d9ecff;box-shadow:0 0 0 3px var(--bl3),0 6px 12px rgba(11,63,153,.45),inset 0 3px 6px rgba(255,255,255,.45)}
a.ico svg{width:54px;height:54px;stroke:#fff;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;filter:drop-shadow(0 1px 1px rgba(0,0,0,.35))}
a.ico b{font-size:27px;font-weight:900;letter-spacing:.05em;line-height:1;
      text-shadow:0 2px 0 #7a2c02,0 0 2px #7a2c02,1px 1px 0 #7a2c02,-1px 1px 0 #7a2c02,0 4px 8px rgba(0,0,0,.3)}
a.ico>span:not(.anell){font-size:14px;font-weight:700;color:#fff3e2;text-shadow:0 1px 2px rgba(90,30,0,.7)}
/* 2.250: SORTIR, fons clar i lletra negra (norma de l'usuari) */
a.ico.sortir{background:linear-gradient(#ffe9e6,#ffc9c2);border-color:#b3261e;color:#000}
a.ico.sortir b{color:#000;text-shadow:none}a.ico.sortir>span:not(.anell){color:#000;text-shadow:none}
a.ico.sortir .anell{background:radial-gradient(circle at 35% 30%,#ff8a80,#d32f2f 55%,#8e1b14);box-shadow:0 0 0 3px #8e1b14}
a.ico.off{filter:grayscale(.75) brightness(1.05);opacity:.6;cursor:default}
a.ico.off:hover{transform:none;filter:grayscale(.75) brightness(1.05)}
@media (max-width:820px){.cap{flex-direction:column-reverse;gap:22px;text-align:center}.logo{width:170px;height:170px;border-radius:26px}.lemes li{font-size:15px}}
@media (max-width:520px){a.ico{width:150px;height:160px;border-radius:22px}.anell{width:70px;height:70px}a.ico svg{width:38px;height:38px}a.ico b{font-size:20px}a.ico span{font-size:12px}.opc{gap:14px}}
/* 29/11/2026 (l'usuari): el nom del domini al MIG, gran i en verd (abans, petit a dalt a la dreta) */
.emp{margin:-16px 0;max-width:100%;text-align:center;font-weight:900;font-size:clamp(34px,6vw,58px);line-height:1.1;letter-spacing:.03em;color:#2e7d32;
      text-shadow:0 2px 0 #c8e6c9}
.emp span{display:inline-block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
@media (prefers-reduced-motion:reduce){a.ico{transition:none}a.ico:hover{transform:none}}
</style></head>
<body>
<header class="cap">
  <ul class="lemes">
    <li><b>FLECA360</b> — Tecnologia pràctica al servei de l'ofici de forner</li>
    <li><b>FLECA360</b> — El ritme de l'obrador, l'ordre d'una gestió completa</li>
    <li><b>FLECA360</b> — Fet amb coneixement de fleca, pensat per treballar millor</li>
  </ul>
  <img class="logo" src="tpvweb/assets/icon-512.png?v=2" alt="FLECA360">
</header>
<?php if ($domini !== ''): ?><div class="emp"><span><?=htmlspecialchars($domini, ENT_QUOTES, 'UTF-8') ?></span></div><?php endif; ?>
<nav class="opc" aria-label="Entrades">
  <?php $boto = fn(string $l, string $href, string $ak): string => $pot($l) ? 'class="ico" href="' . $href . '" accesskey="' . $ak . '"' : 'class="ico off" aria-disabled="true" title="Aquest terminal no hi té permís"'; ?>
  <a <?= $boto('t', 'tpvweb/', 't') ?>>
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v7h14v-7"/><path d="M10 20v-5h4v5"/></svg></span>
    <b>BOTIGA</b><span>Caixa</span></a>
  <a <?= $boto('o', 'erpweb/login.php?m=oficina', 'o') ?>>
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16"/><path d="M15 10h4a1 1 0 0 1 1 1v10"/><path d="M3 21h18"/><path d="M8 8h3M8 12h3M8 16h3"/></svg></span>
    <b>OFICINA</b><span>Gestió (ERP)</span></a>
  <a <?= $boto('b', 'erpweb/login.php?m=obrador', 'b') ?>>
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20h18"/><path d="M5 20V10h14v10"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M9 15h6"/></svg></span>
    <b>OBRADOR</b><span>Producció i comandes</span></a>
  <a class="ico" href="erpweb/pda.php" accesskey="p"><!-- 2.336 (l'usuari): PDA del magatzem al mòbil: inventari i entrada de mercaderia amb codis de barres -->
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M9 6h6M9 10h6"/><path d="M10 18h4"/></svg></span>
    <b>PDA</b><span>Magatzem: inventari i entrades</span></a>
  <a class="ico" href="erpweb/xofer.php" accesskey="m"><!-- 2.93 (l'usuari): una entrada MÒBIL a part de la PDA: mòbil dels xòfers (càrregues de gasoil amb foto) -->
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/><path d="M10 9h4v5h-4z"/><path d="M12 6v3"/></svg></span>
    <b>MÒBIL</b><span>Xòfers: gasoil</span></a>
  <a class="ico sortir" href="adeu.php" accesskey="s"><!-- 2.250 (l'usuari): SORTIR del programa → pantalla gran «tanca amb la ✖» -->
    <span class="anell"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/></svg></span>
    <b>SORTIR</b><span>Tancar el programa</span></a>
</nav>
<p style="margin:-20px 0 0;font-size:14px"><a href="erpweb/entrada.php?canvi=1" style="color:#555">⭐ Terminal <?= $ent['ter'] ?> <?= $entTip === 'adm' ? '(administrador) · ' : '' ?>canviar de terminal</a></p>
</body></html>
