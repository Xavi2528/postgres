<?php
// VISOR DE CLIENT en pantalla (2.47, 21/11/2026): un 2n monitor del PC de la caixa o una tauleta mirant al client.
// S'obre amb visor.php?k=<clau> (la clau de la botiga + terminal, la dona la caixa al botó 🖥 Visor): no cal entrar al TPV.
// Mateix PC: la caixa li parla a l'instant (BroadcastChannel). Tauleta: pregunta al servidor cada segon (data/visor/<clau>.json).
// Només ensenya el que es ven ara a la caixa (articles, total, canvi) i els missatges de Gestió; no pot fer res més.
$k = (string)($_GET['k'] ?? '');
if (!preg_match('/^[0-9a-f]{24}$/', $k)) { http_response_code(404); exit('Visor no encontrado'); }
$f = __DIR__ . '/data/visor/' . $k;
if (isset($_GET['j'])) {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    if (!is_file($f . '.json')) { echo '{}'; exit; }
    @touch($f . '.vist');          // la caixa sap que hi ha algú mirant i envia cada canvi
    readfile($f . '.json'); exit;
}
header('Cache-Control: no-store');
$n = mb_substr(trim((string)($_GET['n'] ?? '')), 0, 60);   // nom (botiga · terminal) quan s'obre des de l'entrada: només per ensenyar-lo petit
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visor</title><meta name="theme-color" content="#1b1410">
<style>
:root{--bg:#1b1410;--fg:#fff8ee;--mut:#c9b8a0;--ac:#f0b24a;--ok:#6fdc8c}
html,body{margin:0;height:100%;background:var(--bg);color:var(--fg);font-family:system-ui,"Segoe UI",sans-serif;overflow:hidden}
#app{position:fixed;inset:0;display:flex;flex-direction:column;padding:3vh 4vw;box-sizing:border-box}
.idle{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:2vh}
.idle h1{font-size:8vmin;margin:0;color:var(--ac);letter-spacing:.02em}
.idle p{font-size:5vmin;margin:0}
.idle .hora{font-size:4vmin;color:var(--mut);margin-top:4vh}
.ls{flex:1;overflow:hidden;display:flex;flex-direction:column;justify-content:flex-end}
.ls table{width:100%;border-collapse:collapse;font-size:4.2vmin}
.ls td{padding:.6vh .5vw;border-bottom:1px solid #ffffff1a;vertical-align:top}
.ls td.n{text-align:right;white-space:nowrap;color:var(--mut)}
.ls td.i{text-align:right;white-space:nowrap;font-weight:600}
.ls tr.on td{color:var(--ac)}
.tot{display:flex;justify-content:space-between;align-items:baseline;border-top:3px solid var(--ac);margin-top:2vh;padding-top:2vh;font-size:7vmin;font-weight:800}
.tot small{font-size:4vmin;font-weight:600;color:var(--mut)}
.fi{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3vh;font-size:6vmin;text-align:center}
.fi .c{font-size:12vmin;font-weight:800;color:var(--ok)}
.fi .g{font-size:5vmin;color:var(--ac)}
#peu{position:fixed;left:8px;bottom:6px;font-size:12px;color:#ffffff40;text-decoration:none}
</style></head><body>
<div id="app"></div>
<a id="peu" href="tpv.html" title="Volver a la entrada"><?= htmlspecialchars($n !== '' ? $n : 'Visor', ENT_QUOTES) ?> · salir</a>
<script>
const K = <?= json_encode($k) ?>, $app = document.getElementById('app');
// aquest aparell recorda el darrer visor (a l'entrada, «Visor» ofereix tornar-hi directament)
try { const p = new URLSearchParams(location.search), n = p.get('n') || ''; localStorage.setItem('tpv_visor_ult', JSON.stringify({u: 'visor.php?k=' + K + (n ? '&n=' + encodeURIComponent(n) : ''), n: n || 'terminal'})); } catch (e) {}
const eu = v => (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const qn = v => String(+(+v).toFixed(3)).replace('.', ',');
const el = (t, c, x) => { const e = document.createElement(t); if (c) e.className = c; if (x !== undefined) e.textContent = x; return e; };
let ult = '', st = {};
function pinta(s) {
  st = s || {};
  // si la caixa fa estona que no diu res (tancada, sense connexió), no es queda un tiquet vell a la pantalla
  const vell = st.t && Date.now() - st.t > 5 * 60000 && st.m !== 'idle';
  const m = !st.m || vell ? 'idle' : st.m;
  const clau = JSON.stringify([m, st.ls, st.tot, st.camb, st.ent, st.nom, st.m1, st.m2, st.l && st.l.d]);
  if (clau === ult && m !== 'idle') return; ult = clau;
  $app.textContent = '';
  if (m === 'idle') {
    const d = el('div', 'idle'); d.append(el('h1', '', st.nom || ''));
    if (st.m1) d.append(el('p', '', st.m1)); if (st.m2) d.append(el('p', '', st.m2));
    d.append(el('div', 'hora', new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'})));
    $app.append(d); return;
  }
  if (m === 'fi') {
    const d = el('div', 'fi');
    d.append(el('div', '', 'TOTAL  ' + eu(st.tot) + ' €'));
    if (st.ent !== null && st.ent !== undefined && +st.ent > 0) d.append(el('div', '', 'Entregado  ' + eu(st.ent) + ' €'));
    if (+st.camb > 0) { d.append(el('div', '', 'Cambio')); d.append(el('div', 'c', eu(st.camb) + ' €')); }
    d.append(el('div', 'g', '¡Gracias!'));
    $app.append(d); return;
  }
  const ls = el('div', 'ls'), tb = el('table'), lin = st.ls || [];
  lin.slice(-12).forEach((l, i, a) => {
    const tr = el('tr', i === a.length - 1 && m === 'lin' ? 'on' : '');
    tr.append(el('td', '', l.d), el('td', 'n', qn(l.can) + ' x ' + eu(l.pre)), el('td', 'i', eu(l.imp)));
    tb.append(tr);
  });
  ls.append(tb); $app.append(ls);
  const t = el('div', 'tot'); t.append(el('span', '', m === 'tot' ? 'A PAGAR' : 'TOTAL'), el('span', '', eu(st.tot) + ' €'));
  if (lin.length > 12) t.firstChild.append(el('small', '', '  (' + lin.length + ' artículos)'));
  $app.append(t);
}
pinta({});
// Mateix PC que la caixa: a l'instant
try { const bc = new BroadcastChannel('tpv-visor-' + K); bc.onmessage = e => { rebutBc = Date.now(); pinta(e.data); }; } catch (e) {}
let rebutBc = 0;
// Tauleta: cada segon al servidor (si el mateix PC ja li parla, no cal tan sovint)
async function pregunta() {
  try { const r = await fetch('visor.php?k=' + K + '&j=1', {cache: 'no-store'}); if (r.ok) { const s = await r.json(); if (!rebutBc || (s.t || 0) > (st.t || 0)) pinta(s); } } catch (e) {}
  setTimeout(pregunta, Date.now() - rebutBc < 60000 ? 5000 : 1000);
}
pregunta();
setInterval(() => { if (!st.m || st.m === 'idle') { ult = ''; pinta(st); } }, 30000);   // l'hora
// pantalla sempre encesa i pantalla completa en tocar
let lock = null;
async function encesa() { try { if (!lock && 'wakeLock' in navigator && document.visibilityState === 'visible') { lock = await navigator.wakeLock.request('screen'); lock.addEventListener('release', () => { lock = null; }); } } catch (e) {} }
document.addEventListener('visibilitychange', encesa); encesa();
document.addEventListener('pointerdown', () => { encesa(); if (!document.fullscreenElement && document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(() => {}); });
</script>
</body></html>
