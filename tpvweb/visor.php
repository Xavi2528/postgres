<?php
// VISOR DE CLIENT en pantalla (2.47, 21/11/2026): un 2n monitor del PC de la caixa o una tauleta mirant al client.
// S'obre amb visor.php?k=<clau> (la clau de la botiga + terminal, la dona la caixa al botó 🖥 Visor): no cal entrar al TPV.
// Mateix PC: la caixa li parla a l'instant (BroadcastChannel). Tauleta: pregunta al servidor cada segon (data/visor/<clau>.json).
// Només ensenya el que es ven ara a la caixa (articles, total, canvi) i els missatges de Gestió; no pot fer res més.
$k = (string)($_GET['k'] ?? '');
if (!preg_match('/^[0-9a-f]{24}$/', $k)) { http_response_code(404); exit('Visor no encontrado'); }
$f = __DIR__ . '/data/visor/' . $k;
// 2.52: IMATGES I VÍDEOS de l'Oficina › Botigues › Visor (la caixa escriu la llista a <clau>.media.json, com a molt cada minut)
if (isset($_GET['media'])) {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    if (is_file($f . '.media.json')) readfile($f . '.media.json'); else echo 'null';
    exit;
}
if (isset($_GET['j'])) {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    if (!is_file($f . '.json')) { echo '{}'; exit; }
    @touch($f . '.vist');          // la caixa sap que hi ha algú mirant i envia cada canvi
    // _edat = segons des de l'últim avís de la caixa (avisa cada minut mentre està oberta): així el visor sap si s'ha apagat (2.55)
    $s = json_decode((string)@file_get_contents($f . '.json'), true); if (!is_array($s)) $s = [];
    clearstatcache(); $s['_edat'] = max(0, time() - (int)@filemtime($f . '.json'));
    echo json_encode($s, JSON_UNESCAPED_UNICODE); exit;
}
header('Cache-Control: no-store');
$n = mb_substr(trim((string)($_GET['n'] ?? '')), 0, 60);   // nom (botiga · terminal) quan s'obre des de l'entrada: només per ensenyar-lo petit
?><!doctype html>
<html lang="es" translate="no" class="notranslate"><head><meta charset="utf-8"><meta name="google" content="notranslate"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Visor</title><meta name="theme-color" content="#1b1410">
<style>
/* 2.50: com el tiquet de la caixa (style.css .tkt / .fx.total), demanat per l'usuari amb una captura */
:root{--bg:#f6f4ef;--fg:#222;--mut:#777;--ac:#8a5a1f;--ok:#2e7d32}
html,body{margin:0;height:100%;background:var(--bg);color:var(--fg);font-family:system-ui,"Segoe UI",sans-serif;overflow:hidden}
/* 2.51: dues meitats (esbós de l'usuari): a l'esquerra el tiquet, a la dreta publicitat / foto. Tauleta dreta: una a sobre de l'altra. */
#pant{position:fixed;inset:0;display:grid;grid-template-columns:1fr 1fr;background:var(--bg)}
#app{position:relative;display:flex;flex-direction:column;gap:1.5vh;padding:2vh 1.5vw;box-sizing:border-box;min-width:0;min-height:0}
#pub{position:relative;overflow:hidden;background:#fff;border-left:3px solid #222;min-width:0;min-height:0}
/* 2.52: imatges i vídeos (LATERAL a #pub, ESPERA a #espera, a tota la pantalla amb la caixa parada) */
.car{position:absolute;inset:0;overflow:hidden}
.car>img,.car>video{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;opacity:0;transition:opacity .8s}
.car>.on{opacity:1}
#apagat{position:fixed;inset:0;z-index:20;background:#1b1410;color:#fff8ee;display:none;flex-direction:column;align-items:center;justify-content:center;gap:3vh;text-align:center;padding:4vw}
#apagat.on{display:flex}#apagat .ic{font-size:16vmin;line-height:1;color:#f0b24a}#apagat h1{font-size:7vmin;margin:0}#apagat p{font-size:5vmin;margin:0;color:#c9b8a0}
#apagat a{font-size:3.2vmin;color:#f0b24a;margin-top:3vh}
#apagat a.tria{font-size:5vmin;font-weight:700;color:#000;background:#f0b24a;border-radius:10px;padding:2vh 4vw;text-decoration:none}
#espera{position:fixed;inset:0;z-index:5;background:#000;display:none}
#espera.on{display:block}
#espera>img,#espera>video{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;opacity:0;transition:opacity .8s}#espera>.on{opacity:1}   /* 5.21 (l'usuari: «no se adaptan a la pantalla pequeña»): faltava la mida, sortien a mida real. */ /* 5.05 (14/12/2026, l'usuari: «que las imágenes del visor se adapten a la pantalla» → «se cortan»): la d'ESPERA es veu sencera (abans cover, retallava) */
#pub .buit{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2vh;color:var(--ac);font-size:clamp(22px,6vmin,60px);font-weight:700;text-align:center;padding:2vw}
#pub .buit img{position:static;opacity:1;width:28%;height:auto}
@media (orientation:portrait){#pant{grid-template-columns:1fr;grid-template-rows:1.3fr 1fr}#pub{border-left:0;border-top:3px solid #222}}
.idle{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:2vh}
.idle h1{font-size:8vmin;margin:0;color:var(--ac);letter-spacing:.02em}
.idle p{font-size:5vmin;margin:0}
.idle .hora{font-size:4vmin;color:var(--mut);margin-top:4vh}
.tkt{flex:1;min-height:0;overflow:hidden;background:#fffdf4;border:1px solid #9d957f;display:flex;flex-direction:column}
.tkt .sc{flex:1;min-height:0;overflow:auto}
.tkt table{width:100%;border-collapse:collapse;font-size:clamp(16px,3.6vmin,34px)}
.tkt th{position:sticky;top:0;background:#d9d1b8;border:1px solid #b9b09a;padding:.4vh .8vw;font-size:clamp(12px,2.2vmin,22px);text-align:left}
.tkt td{padding:.9vh .8vw;background:#fff;border-bottom:1px solid #e4dec9;border-left:1px solid #cfc6ad;border-right:1px solid #cfc6ad}
.tkt th.n,.tkt td.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.tkt tr.sel td{background:#1f6fd0;color:#fff}
.peu{display:flex;align-items:stretch;gap:1vw;height:clamp(60px,14vh,150px)}
.peu .lbl{flex:1;display:flex;align-items:center;justify-content:center;font-size:clamp(18px,4.5vmin,44px);font-weight:700;color:#8a5a1f;background:linear-gradient(#fbe7b5,#e2b65a);border:1px solid #b9923f;border-radius:4px}
.peu .total{flex:1.7;display:flex;align-items:center;justify-content:center;font-size:clamp(30px,9vmin,96px);font-weight:700;color:#1d56a5;background:linear-gradient(#f3f8ff,#d3e2f6);border:2px solid #7f9fcf;border-radius:4px;font-variant-numeric:tabular-nums}
.peu.cob{height:clamp(50px,11vh,120px)}.peu.cob .lbl{flex:.9;font-size:clamp(14px,3.2vmin,34px)}.peu.cob .total{flex:1.2;font-size:clamp(24px,7vmin,76px)}.peu.cob .total.camb{color:#1b5e20;background:linear-gradient(#f1fbf1,#cfeccf);border-color:#6fae6f}
.grac{text-align:center;font-size:clamp(20px,5vmin,48px);font-weight:700;color:var(--ac)}
.fi{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3vh;font-size:6vmin;text-align:center}
.fi .c{font-size:12vmin;font-weight:800;color:var(--ok)}
.fi .g{font-size:5vmin;color:var(--ac)}
#cdb{display:none;position:fixed;left:2vw;right:2vw;bottom:3vh;z-index:50;background:#fff7d6;color:#000;border:4px solid #e0a800;border-radius:18px;padding:2vh 3vw;box-shadow:0 10px 40px rgba(0,0,0,.35);text-align:center;font-family:system-ui,sans-serif}
#cdb.on{display:block}#cdb.f{background:#e7f8e7;border-color:#2e9d3a}#cdb.x{background:#ffe5e5;border-color:#c00}
#cdb .g{font-size:clamp(22px,6vmin,64px);font-weight:800}#cdb .n{font-size:clamp(30px,10vmin,110px);font-weight:800;color:#1d56a5;font-variant-numeric:tabular-nums}#cdb.f .n{color:#1b5e20}#cdb .s{font-size:clamp(16px,3.6vmin,36px);font-weight:600}
#peu{position:fixed;left:8px;bottom:4px;font-size:11px;color:#0000002e;text-decoration:none}
</style></head><body>
<div id="pant"><div id="app"></div><div id="pub"></div></div><div id="espera"></div>
<div id="apagat"><div class="ic">🔌</div><h1>El terminal ya se ha apagado</h1><p><?= htmlspecialchars($n, ENT_QUOTES) ?></p><p>La caja de este terminal está cerrada. Si se vende en otro terminal, elígelo:</p><a href="tpv.html?p=<?= rawurlencode('entrar.php?visor=1') ?>" target="_top" class="tria">🖥 Elegir terminal</a></div>
<a id="peu" href="tpv.html" target="_top" title="Volver a la entrada"><?= htmlspecialchars($n !== '' ? $n : 'Visor', ENT_QUOTES) ?> · salir</a>
<script>
// 2.50: sempre dins del marc tpv.html (com totes les pantalles del TPV): és el que manté la PANTALLA COMPLETA
if (window.top === window) location.replace('tpv.html?p=' + encodeURIComponent('visor.php' + location.search));
const K = <?= json_encode($k) ?>, $app = document.getElementById('app');
// aquest aparell recorda el darrer visor (a l'entrada, «Visor» ofereix tornar-hi directament)
try { const p = new URLSearchParams(location.search), n = p.get('n') || ''; localStorage.setItem('tpv_visor_ult', JSON.stringify({u: 'visor.php?k=' + K + (n ? '&n=' + encodeURIComponent(n) : ''), n: n || 'terminal'})); } catch (e) {}
const eu = v => (+v || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const qn = v => String(+(+v).toFixed(3)).replace('.', ',');
const el = (t, c, x) => { const e = document.createElement(t); if (c) e.className = c; if (x !== undefined) e.textContent = x; return e; };
let ult = '', st = {};
// 3.91 (l'usuari): els textos en l'idioma de l'empresa (st.idi el diu la caixa: 'ca' / 'es')
const TX = {ca: {des: 'DESCRIPCIÓ', can: 'QUANT', pag: 'A PAGAR', ent: 'Entregat', camb: 'Canvi', gr: 'Gràcies!', cdP: 'Pagui al CashDro', cdF: 'Falta', cdC: 'Reculli el canvi', cdG: 'Pagat. Gràcies!', cdX: 'Pagament cancel·lat', dfP: 'Passi la targeta pel datàfon', dfD: 'Devolució a la targeta', dfX: 'Targeta: no s\'ha cobrat'},
            es: {des: 'DESCRIPCIÓN', can: 'CANT', pag: 'A PAGAR', ent: 'Entregado', camb: 'Cambio', gr: '¡Gracias!', cdP: 'Pague en el CashDro', cdF: 'Falta', cdC: 'Recoja el cambio', cdG: 'Pagado. ¡Gracias!', cdX: 'Pago cancelado', dfP: 'Pase la tarjeta por el datáfono', dfD: 'Devolución a la tarjeta', dfX: 'Tarjeta: no se ha cobrado'}};
// 4.52: franja del CashDro (la caixa la posa a st.cd mentre el client paga a la màquina)
function pintaCd(cd) {
  let b = document.getElementById('cdb');
  if (!b) { b = el('div'); b.id = 'cdb'; document.body.append(b); }
  const k = JSON.stringify(cd || null); if (b.dataset.k === k) return; b.dataset.k = k;
  b.className = cd ? (cd.can ? 'on x' : cd.fi ? 'on f' : 'on') : ''; b.textContent = '';
  if (!cd) return;
  if (cd.df) {   // 5.59: datàfon (la caixa hi posa el que diu el programa del banc)
    if (cd.fi) { b.append(el('div', 'g', '✔ ' + T('cdG'))); return; }
    if (cd.can) { b.append(el('div', 'g', '✖ ' + T('dfX'))); return; }
    b.append(el('div', 'g', '💳 ' + T(cd.dev ? 'dfD' : 'dfP')), el('div', 'n', (cd.dev ? '− ' : '') + eu(cd.imp) + ' €'));
    if (cd.txt) b.append(el('div', 's', cd.txt));
    return;
  }
  if (cd.can) { b.append(el('div', 'g', '✖ ' + T('cdX'))); return; }
  if (cd.fi) { b.append(el('div', 'g', +cd.canvi > 0 ? T('cdC') : T('cdG'))); if (+cd.canvi > 0) b.append(el('div', 'n', eu(cd.canvi) + ' €')); return; }
  b.append(el('div', 'g', '💶 ' + T('cdP')), el('div', 'n', eu(cd.imp) + ' €'));
  if (+cd.ent > 0) b.append(el('div', 's', T('ent') + ' ' + eu(cd.ent) + ' € · ' + T('cdF') + ' ' + eu(cd.falta) + ' €'));
}
const T = k => (TX[st.idi] || TX.ca)[k];
function pinta(s) {
  st = s || {};
  // 2.55: la caixa ha sortit (Sortir) o fa més de 3 minuts que no avisa (la caixa avisa cada minut): «El terminal ya se ha apagado»
  const apagat = !!st.tancat || (typeof st._edat === 'number' && st._edat > 180);
  document.getElementById('apagat').classList.toggle('on', apagat);
  const m = !st.m || apagat ? 'idle' : st.m;
  pintaCd(apagat ? null : st.cd);   // 4.52
  pintaPub(apagat ? 'apagat' : m);
  const clau =JSON.stringify([m, st.ls, st.sel, st.tot, st.camb, st.ent, st.nom, st.m1, st.m2, st.l && st.l.d]);
  if (clau === ult && m !== 'idle') return; ult = clau;
  $app.textContent = '';
  if (m === 'idle') {
    const d = el('div', 'idle'); d.append(el('h1', '', st.nom || ''));
    if (st.m1) d.append(el('p', '', st.m1)); if (st.m2) d.append(el('p', '', st.m2));
    d.append(el('div', 'hora', new Date().toLocaleTimeString('es-ES', {hour: '2-digit', minute: '2-digit'})));
    $app.append(d); return;
  }
  // 3.87 (l'usuari: «cuando pasamos a cobrar se ha de visualizar debajo de las líneas el cobro y el cambio»): cobrant (tot) i cobrat (fi)
  // es queden les línies i a sota TOTAL · ENTREGADO · CAMBIO
  if (m === 'fi' && !(st.ls && st.ls.length)) {   // sense línies (caixa antiga): com abans
    const d = el('div', 'fi');
    d.append(el('div', '', 'TOTAL  ' + eu(st.tot) + ' €'));
    if (st.ent !== null && st.ent !== undefined && +st.ent > 0) d.append(el('div', '', T('ent') + '  ' + eu(st.ent) + ' €'));
    if (+st.camb > 0) { d.append(el('div', '', T('camb'))); d.append(el('div', 'c', eu(st.camb) + ' €')); }
    d.append(el('div', 'g', T('gr')));
    $app.append(d); return;
  }
  // com el tiquet de la caixa: DESCRIPCIÓ · QUANT · P.V.P · TOTAL, la línia marcada en blau i el total a sota
  const lin = st.ls || [], sel = m === 'lin' ? (Number.isInteger(st.sel) ? st.sel : lin.length - 1) : -1;
  const tk = el('div', 'tkt'), sc = el('div', 'sc'), tb = el('table'), th = el('tr');
  [[T('des'), ''], [T('can'), 'n'], ['P.V.P', 'n'], ['TOTAL', 'n']].forEach(([t, c]) => th.append(el('th', c, t)));
  const hd = el('thead'); hd.append(th); tb.append(hd); const bd = el('tbody');
  lin.forEach((l, i) => { const tr = el('tr', i === sel ? 'sel' : ''); tr.append(el('td', '', l.d), el('td', 'n', qn(l.can)), el('td', 'n', eu(l.pre)), el('td', 'n', eu(l.imp))); bd.append(tr); });
  tb.append(bd); sc.append(tb); tk.append(sc); $app.append(tk);
  const p = el('div', 'peu'); p.append(el('div', 'lbl', m === 'tot' ? T('pag') : 'TOTAL'), el('div', 'total', eu(st.tot)));
  $app.append(p);
  const teEnt = st.ent !== null && st.ent !== undefined && +st.ent > 0;
  if ((m === 'tot' || m === 'fi') && teEnt) {
    const c = el('div', 'peu cob');
    c.append(el('div', 'lbl', T('ent').toUpperCase()), el('div', 'total', eu(st.ent)), el('div', 'lbl', T('camb').toUpperCase()), el('div', 'total camb', eu(st.camb)));
    $app.append(c);
  }
  if (m === 'fi') $app.append(el('div', 'grac', T('gr')));
  const on = sc.querySelector('tr.sel') || bd.lastElementChild; if (on) on.scrollIntoView({block: 'nearest'});
}
// ---- IMATGES I VÍDEOS (2.52, Oficina › Botigues › Visor). LATERAL (L/A): a la dreta del tiquet, una darrere l'altra.
//      ESPERA (E/A): a tota la pantalla quan la caixa està parada (si no n'hi ha, la pantalla d'espera de sempre). Imatges 8 s; vídeos sencers, sense so.
function Carrusel(box) { this.box = box; this.items = []; this.i = -1; this.t = null; this.clau = null; }
Carrusel.prototype.posa = function (items) {
  const c = JSON.stringify(items); if (c === this.clau) return;
  this.clau = c; this.items = items; this.i = -1; this.box.textContent = ''; this.seg();
};
Carrusel.prototype.atura = function () { clearTimeout(this.t); this.box.querySelectorAll('video').forEach(v => v.pause()); this.box.textContent = ''; this.clau = null; };
Carrusel.prototype.seg = function () {
  clearTimeout(this.t); if (!this.items.length) return;
  const me = this, it = this.items[this.i = (this.i + 1) % this.items.length], sol = this.items.length === 1;
  const mostra = x => {
    if (me.items[me.i] !== it) return;
    me.box.append(x); requestAnimationFrame(() => x.classList.add('on'));
    me.box.querySelectorAll('.on').forEach(y => { if (y !== x) { y.classList.remove('on'); setTimeout(() => { if (y.pause) y.pause(); y.remove(); }, 900); } });
  };
  if (it.t === 'V') {
    const v = document.createElement('video'); v.muted = true; v.playsInline = true; v.preload = 'auto'; v.loop = sol;
    v.oncanplay = () => { v.oncanplay = null; mostra(v); v.play().catch(() => {}); };
    v.onended = () => me.seg();
    v.onerror = () => { me.t = setTimeout(() => me.seg(), 2000); };
    v.src = it.u;
    if (!sol) this.t = setTimeout(() => me.seg(), 10 * 60000);   // per si un vídeo es penja
  } else {
    const im = new Image(); im.alt = ''; im.onload = () => mostra(im); im.onerror = () => { me.t = setTimeout(() => me.seg(), 1000); }; im.src = it.u;
    if (!sol) this.t = setTimeout(() => me.seg(), 8000);
  }
};
const $pub = document.getElementById('pub'), $esp = document.getElementById('espera');
const carLat = new Carrusel(el('div', 'car')), carEsp = new Carrusel($esp);
let mediaSrv = null, modePub = '';
async function carregaMedia() {
  try { const r = await fetch('visor.php?k=' + K + '&media=1', {cache: 'no-store'}); if (r.ok) { const l = await r.json(); if (Array.isArray(l)) { mediaSrv = l; ult = ''; pinta(st); } } } catch (e) {}
}
function pintaPub(m) {
  const tots = (mediaSrv || st.media || []).filter(x => x && typeof x.u === 'string' && /^media\/visor\/[a-f0-9]{20}\/[^/]+$/.test(x.u));
  // 4.81 (l'usuari): C = CASHDRO, a la dreta del tiquet només mentre el client paga al CashDro (st.cd); després, les LATERALS de sempre
  // 5.59 (l'usuari: «me haces una imagen para poner que han de pasar la tarjeta»): mentre es cobra amb el datàfon, a la dreta la imatge de passar la targeta
  if (m !== 'apagat' && st.cd && st.cd.df && !st.cd.can && !st.cd.fi) {
    $esp.classList.remove('on'); carEsp.atura();
    if (modePub !== 'df') { modePub = 'df'; carLat.atura(); $pub.textContent = ''; const d = el('div', 'buit'), im = el('img'); im.src = 'assets/visor_targeta.svg?v=1'; im.alt = ''; im.style.width = '86%'; d.append(im); $pub.append(d); }
    return;
  }
  const cdI = tots.filter(x => x.us === 'C'), enCd = m !== 'apagat' && !!(st.cd && !st.cd.df && !st.cd.can && !st.cd.fi) && cdI.length > 0;   // 4.82: pagat al CashDro (cd.fi) → ja surt GRÀCIES
  // 4.82 (l'usuari: «este tiene que salir cuando acabamos el ticket»): G = GRÀCIES, a la dreta en acabar de cobrar (m = 'fi'); el canvi es veu a l'esquerra
  const grI = tots.filter(x => x.us === 'G'), enGr = !enCd && (m === 'fi' || !!(st.cd && st.cd.fi)) && grI.length > 0;
  const lat = enCd ? cdI : enGr ? grI : tots.filter(x => x.us === 'L' || x.us === 'A'), esp = tots.filter(x => x.us === 'E' || x.us === 'A');
  // ESPERA: caixa parada i hi ha imatges / vídeos d'espera → a tota la pantalla
  if (m === 'idle' && esp.length) { $esp.classList.add('on'); carEsp.posa(esp); } else { $esp.classList.remove('on'); carEsp.atura(); }
  // LATERAL
  if (lat.length) {
    if (modePub !== 'car') { modePub = 'car'; $pub.textContent = ''; $pub.append(carLat.box); }
    carLat.posa(lat);
  } else {
    const k = 'buit|' + (st.nom || ''); if (modePub === k) return; modePub = k; carLat.atura();
    $pub.textContent = ''; const d = el('div', 'buit'), im = el('img'); im.src = 'assets/icon-512.png?v=2'; im.alt = '';
    d.append(im, el('div', '', st.nom || '')); $pub.append(d);
  }
}
carregaMedia(); setInterval(carregaMedia, 60000);
pinta({});
// Mateix PC que la caixa: a l'instant
try { const bc = new BroadcastChannel('tpv-visor-' + K); bc.onmessage = e => { rebutBc = Date.now(); pinta(e.data); }; } catch (e) {}
let rebutBc = 0;
// Tauleta: cada segon al servidor (si el mateix PC ja li parla, no cal tan sovint)
async function pregunta() {
  try {
    const r = await fetch('visor.php?k=' + K + '&j=1', {cache: 'no-store'});
    if (r.ok) { const s = await r.json(); if (Date.now() - rebutBc > 90000 || (s.t || 0) > (st.t || 0) || s.tancat) pinta(s); }   // també si no hi ha canvis: _edat diu si la caixa segueix viva
  } catch (e) {}
  setTimeout(pregunta, Date.now() - rebutBc < 60000 ? 5000 : 1000);
}
pregunta();
setInterval(() => { if (!st.m || st.m === 'idle') { ult = ''; pinta(st); } }, 30000);   // l'hora
// pantalla sempre encesa i pantalla completa en tocar
let lock = null;
async function encesa() { try { if (!lock && 'wakeLock' in navigator && document.visibilityState === 'visible') { lock = await navigator.wakeLock.request('screen'); lock.addEventListener('release', () => { lock = null; }); } } catch (e) {} }
document.addEventListener('visibilitychange', encesa); encesa();
// pantalla completa del marc (window.top), com la caixa: el navegador exigeix un toc, el primer toc a la pantalla la posa
document.addEventListener('pointerdown', () => {
  encesa();
  try { const d = window.top.document, w = window.top; if (w.innerWidth >= screen.width - 2 && w.innerHeight >= screen.height - 2) return;   // 2.69: ja ocupa tota la pantalla
        if (!d.fullscreenElement && d.documentElement.requestFullscreen) d.documentElement.requestFullscreen({navigationUI: 'hide'}).catch(() => {}); } catch (e) {}
});
</script>
</body></html>
