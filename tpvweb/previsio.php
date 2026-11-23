<?php
// Funcions > PREVISIO FORN (comanda al obrador) y VALORACIO FULLA (?m=val: confirmar el albarán que llega y pasarlo al magatzem).
// Como TpvPed.pas del tpvwin. Los datos van y vienen por api.php (prev, prev_guardar, prev_copiar, val_guardar).
// 2.98: ?m=com COMANDA OFICINA: la mateixa pantalla, però la comanda va a l'Oficina com a COMANDA DE VENDA (comcab / comlin) al client
// equivalent de la botiga; l'Oficina la passa a albarà (llavors ja no es pot tocar). Dades per api.php (com, com_guardar, com_copiar).
require __DIR__ . '/inc/app.php'; require_login();
$val = ($_GET['m'] ?? '') === 'val'; $com = ($_GET['m'] ?? '') === 'com';
if (!puede($val ? 34 : 33)) { header('Location: funciones.php?no=' . ($val ? 34 : 33)); exit; }
require_once __DIR__ . '/inc/envio.php';
$emp = trim((string)(tiquet_fila()['em_nom'] ?? ''));
head($val ? 'Valoració' : ($com ? 'Comanda Oficina' : 'Previsió forn'), 'funciones.php', true, true);
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:2px 6px}
.top{display:flex;align-items:baseline;gap:40px;font:700 22px system-ui,sans-serif;padding:2px 4px;white-space:nowrap;overflow:hidden}
.top small{font-size:13px;margin-left:auto}
.pv{flex:1;display:grid;grid-template-columns:minmax(330px,38%) 1fr;gap:8px;min-height:0}
.L{display:flex;flex-direction:column;gap:4px;min-height:0}.R{display:flex;flex-direction:column;gap:6px;min-height:0;min-width:0}
.ls{flex:1;overflow:auto;background:#fff;border:1px solid #888;min-height:120px}
.ls table{width:100%;border-collapse:collapse;font:700 15px system-ui,sans-serif}
.ls th{background:#fbe7a6;font-weight:400;font-size:13px;text-align:left;border:1px solid #999;padding:1px 4px;position:sticky;top:0}
.ls td{border:1px solid #ccc;padding:2px 4px;background:#fdebe1;cursor:pointer}.ls td.n{text-align:right;width:62px}
.ls td.tv{background:#e00;color:#fff}.ls tr.sel td:first-child{background:#1d5fd0;color:#fff}
.ls tr.mk td.sv{background:#84f2b0}.ls tr.ok td{background:#080;color:#fff}
.disp{display:flex;gap:4px;height:58px}.disp div{flex:1;background:#fff;border:1px solid #aaa;font:700 30px system-ui;display:flex;align-items:center;justify-content:flex-end;padding:0 12px}
.disp button{width:90px;font-size:30px;border:1px solid #aaa;background:linear-gradient(#fff,#e6e6e6);cursor:pointer}
.disp.val{height:76px}.disp.val button{width:50%;font:700 34px system-ui;background:linear-gradient(#efffef,#a8e8a8);border:2px solid #2a2}
.keys{display:grid;grid-template-columns:repeat(4,1fr);grid-auto-rows:62px;gap:3px}
.keys button{font:700 34px system-ui;border:1px solid #999;background:linear-gradient(#fff,#e9e9e9);cursor:pointer;color:#111}
.keys .ar{color:#1d5fd0}
.groups{display:grid;grid-template-columns:repeat(5,1fr);border:3px solid #f07c28;background:#fff}
.grid5{display:grid;grid-template-columns:repeat(5,1fr);grid-auto-rows:minmax(70px,1fr);flex:1;min-height:0}
.bot{display:flex;gap:6px;background:#f07c28;padding:6px;justify-content:center}
.bot button{width:132px;height:70px;border:1px solid #999;background:linear-gradient(#fff,#e6e6e6);font:700 15px system-ui;color:#222;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center}
.bot button b{font-size:26px;line-height:1}.bot button:disabled{opacity:.4;cursor:default}
.big{flex:1;display:flex;align-items:flex-start;justify-content:center;padding-top:40px}.big div{background:#aaa;font:700 40px system-ui;padding:4px 10px;line-height:1.15}
.av{font:700 16px system-ui;color:#b00020;text-align:center;white-space:pre-line;min-height:20px}
.modal{position:fixed;inset:0;background:#0006;display:none;align-items:center;justify-content:center;z-index:50}.modal.on{display:flex}
.modal .box{background:#fff;padding:20px 24px;border:2px solid #1d2fd0;min-width:320px;font:600 17px system-ui}
.modal input[type=date]{font-size:22px;padding:4px}.modal .vb{display:grid;grid-template-columns:repeat(3,80px);gap:6px;margin:10px 0}
.modal .vb button{height:60px;font:700 26px system-ui;cursor:pointer}.modal .vb button.hay{color:#e00}
.toast{position:fixed;left:50%;bottom:90px;transform:translateX(-50%);background:#222;color:#fff;padding:10px 18px;border-radius:6px;display:none;z-index:60;font:600 16px system-ui}
@media print{.R,.keys,.disp,.bot,.av{display:none}.pv{display:block}.ls{border:0}}
</style>
<div class="top"><span><?= $val ? 'VALORACIO' : ($com ? 'COMANDA OFICINA' : 'PREVISIO FORN') ?></span><span><?= h(envio_tienda()) ?> - <?= h($emp) ?></span><span id="tit"></span><small><?= date('d/m/Y') ?></small></div>
<div class="pv">
  <div class="L">
    <div class="ls"><table><thead><tr><th>DESCRIPCIO</th><th>QUANT</th><th>T.VIATGE</th><th><?= $val ? 'Servit?' : ($com ? '' : 'VENDA') ?></th></tr></thead><tbody id="lin"></tbody></table></div>
    <div class="av" id="av"></div>
    <div class="disp<?= $val ? ' val' : '' ?>"><button type="button" id="barra" title="<?= $val ? 'Confirma la línea y pasa a la siguiente (Intro)' : '' ?>">🧺<?= $val ? ' OK' : '' ?></button><div id="buf"></div></div>
    <div class="keys">
      <button class="ar" data-k="up">⬆</button><button data-k="7">7</button><button data-k="8">8</button><button data-k="9">9</button>
      <button data-k="-">−</button><button data-k="4">4</button><button data-k="5">5</button><button data-k="6">6</button>
      <button data-k=".">·</button><button data-k="1">1</button><button data-k="2">2</button><button data-k="3">3</button>
      <button class="ar" data-k="dn">⬇</button><button data-k="0">0</button><button data-k="c" style="font-size:22px">C</button><button data-k="del">🗑️</button>
    </div>
  </div>
  <div class="R">
    <?php if ($val): ?><div class="big"><div>VALORACIO<br>PASAR AL MAGATZEM</div></div>
    <?php else: ?><div class="groups" id="groups"></div><div class="grid5" id="grid"></div><?php endif; ?>
    <div class="bot">
      <button type="button" id="bSor"><b>🚪</b>SORTIR</button>
      <button type="button" id="bAce"><b style="color:#2a2">✔</b>ACEPTAR</button>
      <button type="button" id="bVia">CANVIAR EL VIATGE</button>
      <button type="button" id="bImp"<?= $val ? ' disabled' : '' ?>><b>🖨️</b>IMPRIMIR</button>
      <button type="button" id="bCop"<?= $val ? ' disabled' : '' ?>><b>📅</b>COPIAR</button>
    </div>
  </div>
</div>
<div class="modal" id="mFec"><div class="box"><div id="fTit">Data</div><p><input type="date" id="fIn"></p>
  <div id="fDe" style="display:none">Copiar del dia <input type="date" id="fDeIn"></div>
  <p style="display:flex;gap:10px"><button type="button" id="fOk" style="font-size:20px;padding:8px 24px">✔ ACEPTAR</button><button type="button" id="fNo" style="font-size:20px;padding:8px 18px">✖</button></p></div></div>
<div class="modal" id="mVia"><div class="box">VIATGE<div class="vb" id="vb"></div><button type="button" onclick="this.closest('.modal').classList.remove('on')">✖</button></div></div>
<div class="toast" id="toast"></div>
<script>
const VAL = <?= $val ? 'true' : 'false' ?>, COM = <?= $com ? 'true' : 'false' ?>;   // COM: comanda a l'Oficina (api com / com_guardar / com_copiar)
const A_CAR = COM ? 'com' : 'prev', A_DES = COM ? 'com_guardar' : 'prev_guardar', A_COP = COM ? 'com_copiar' : 'prev_copiar';
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const num = v => v === null || v === undefined || v === '' ? '' : (Number.isInteger(+v) ? String(+v) : (+v).toFixed(2).replace('.', ','));
const DIES = ['DIUMENGE', 'DILLUNS', 'DIMARTS', 'DIMECRES', 'DIJOUS', 'DIVENDRES', 'DISSABTE'];
const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
const hoy = new Date('<?= date('Y-m-d') ?>T12:00'), manana = new Date(hoy.getTime() + 864e5);   // la fecha del servidor, no la del navegador
let fec = VAL ? iso(hoy) : iso(manana), via = '1', L = [], sel = -1, buf = '', bloq = false, CSRF = '', P = null, scr = null;
function toast(t) { const e = $('toast'); e.textContent = t; e.style.display = 'block'; clearTimeout(toast.t); toast.t = setTimeout(() => e.style.display = 'none', 2800); }
async function get(a, q = '') { const r = await fetch('api.php?a=' + a + q); return r.json(); }
async function post(a, d) { const r = await fetch('api.php?a=' + a, {method: 'POST', headers: {'X-CSRF': CSRF, 'Content-Type': 'application/json'}, body: JSON.stringify(d)}); return r.json(); }

function titulo() { const d = new Date(fec + 'T12:00'); $('tit').textContent = 'VIATGE ' + via + '  ' + d.toLocaleDateString('es-ES', {day: '2-digit', month: '2-digit', year: 'numeric'}) + '  ' + DIES[d.getDay()]; }
async function carga() {
  const j = await get(A_CAR, '&fec=' + fec + '&via=' + via); if (j.error) { toast(j.error); return; }
  L = j.lineas; L.vias = j.vias; buf = ''; titulo();
  if (COM) {   // 2.98: passada a albarà a l'Oficina = ja no es pot tocar
    bloq = !!j.passat;
    $('av').textContent = bloq ? 'NO MODIFICABLE !\nPASSADA A L\'ALBARÀ ' + j.passat : (j.num ? 'Comanda ' + j.num + ' · ' + num(j.total) + ' €' : 'Comanda nova');
  } else {
  bloq = !VAL && (j.enviat || j.magatzem);
  $('av').textContent = bloq ? 'NO MODIFICABLE !\n' + (j.enviat ? 'COMANDA ENVIADA' : 'MAGATZEM') : (j.de ? 'Previsió del ' + j.de.split('-').reverse().join('/') : '');
  }
  sel = VAL ? L.findIndex(l => !l.alb) : L.length; if (sel < 0) sel = L.length - 1;
  pinta();
}
function pinta() {
  $('lin').innerHTML = L.map((l, i) => `<tr data-i="${i}" class="${i === sel ? 'sel' : ''} ${VAL && l.alb ? 'ok' : ''} ${VAL && l.mk ? 'mk' : ''}"><td>${esc(l.d)}</td><td class="n">${num(l.can)}</td><td class="n tv">${num(l.tv)}</td><td class="n sv">${num(VAL ? l.ser : l.ven)}</td></tr>`).join('')
    + (VAL ? '' : `<tr data-i="${L.length}" class="${sel === L.length ? 'sel' : ''}"><td>&nbsp;</td><td></td><td class="tv"></td><td></td></tr>`);
  $('buf').textContent = buf;
  const r = $('lin').querySelector('tr.sel'); if (r) r.scrollIntoView({block: 'nearest'});
}
const totalViatges = art => { let t = 0; L.forEach(l => { if (l.art === art) t += l.can; }); return t; };
async function recalcTV() {   // T.VIATGE = lo de este viatge + lo de los otros viatges de ese día
  const j = await get(A_CAR, '&fec=' + fec + '&via=' + via); if (j.error) return;
  const otros = {}; j.lineas.forEach(l => otros[l.art] = (otros[l.art] || 0) + l.can);
  const tot = {}; (j.lineas || []).forEach(l => tot[l.art] = l.tv);
  L.forEach(l => { l.tv = (tot[l.art] || 0) - (otros[l.art] || 0) + totalViatges(l.art); });
  pinta();
}
function cantidad() { let v = buf === '' ? 1 : (buf === '-' ? -1 : parseFloat(buf.replace(',', '.'))); return isNaN(v) ? null : v; }

// ---------- teclado ----------
document.querySelector('.keys').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k;
  if (k === 'up') { if (sel > 0) sel--; buf = ''; pinta(); return; }
  if (k === 'dn') { if (sel < L.length - (VAL ? 1 : 0)) sel++; buf = ''; pinta(); return; }
  if (k === 'c') { buf = ''; pinta(); return; }
  if (k === 'del') {
    if (buf) { buf = ''; pinta(); return; }
    if (bloq || sel < 0 || sel >= L.length) return;
    if (VAL) { if (!L[sel].alb) { L[sel].mk = false; pinta(); } return; }
    L.splice(sel, 1); recalcTV(); return;
  }
  if (k === '-') { buf = buf.startsWith('-') ? buf.slice(1) : '-' + buf; pinta(); return; }
  if (k === '.' && buf.includes('.')) return;
  if (buf.length < 8) buf += k; pinta();
};
// Toca una línea: la selecciona; si hay cantidad tecleada, la cambia (en VALORACIO: es lo que ha llegado y se marca)
$('lin').onclick = e => {
  const r = e.target.closest('tr[data-i]'); if (!r) return; const i = +r.dataset.i;
  if (buf !== '' && i < L.length && !bloq) {
    const v = cantidad(); if (v === null) return;
    if (VAL) { if (L[i].alb) { buf = ''; sel = i; pinta(); return; } L[i].ser = v; L[i].mk = true; }
    else { L[i].can = v; }
    buf = ''; sel = i; if (VAL) pinta(); else recalcTV(); return;
  }
  sel = i; buf = ''; pinta();
};
// La barra: en VALORACIO confirma la línea (con lo tecleado o lo que pone el albarán) y pasa a la siguiente
$('barra').onclick = () => {
  if (!VAL || sel < 0 || sel >= L.length) return;
  const l = L[sel];
  if (!l.alb) { if (buf !== '') { const v = cantidad(); if (v === null) return; l.ser = v; } else if (l.ser === null) l.ser = l.can; l.mk = true; }
  buf = ''; const sig = L.findIndex((x, i) => i > sel && !x.alb); sel = sig >= 0 ? sig : Math.min(sel + 1, L.length - 1); pinta();
};
document.addEventListener('keydown', e => { if (VAL && e.key === 'Enter') { e.preventDefault(); $('barra').click(); } });

// ---------- pantalla de artículos (PREVISIO) ----------
const COL = {clRed:'#ff0000',clBlack:'#000000',clGreen:'#008000',clBlue:'#0000ff',clPurple:'#800080',clMaroon:'#800000',clTeal:'#008080',clOlive:'#808000',clGray:'#808080',clNavy:'#000080',clFuchsia:'#ff00ff'};
const dcol = c => { if (!c) return '#0000ff'; if (COL[c]) return COL[c]; const m = /^\$([0-9a-f]{8})$/i.exec(c); if (!m || m[1].toUpperCase() === 'FFFFFFFF') return '#0000ff'; const h = m[1]; return '#' + h.slice(6, 8) + h.slice(4, 6) + h.slice(2, 4); };
const img = b => { if (!b || !P.imgs) return ''; const f = b.split(/[\\/]/).pop().replace(/\.bmp$/i, '').normalize('NFC').toLowerCase(); return `<img src="assets/bmp/${esc(f)}.png" alt="" onerror="this.remove()">`; };
const confBy = {};
function pintaGrupos() { $('groups').innerHTML = P.grupos.map(g => `<button type="button" class="bt ${scr.tip === 'C' && scr.cai === String(g.c) ? 'on' : ''}" data-g="${g.c}">${img(g.b)}<div class="t"><span>${esc(g.d)}</span></div></button>`).join(''); }
function pintaGrid() {
  const rows = confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || []; const slot = {}; rows.forEach(r => slot[r[3]] = r);
  const mas = !!confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)]; let h = '';
  for (let i = 1; i <= 24; i++) { const r = slot[i]; if (!r) { h += '<div></div>'; continue; }
    const [, , , , , , d, d1, d2, bmp, col, bold, flat] = r;
    h += `<button type="button" class="bt ${flat === 1 ? 'flat' : ''}" data-i="${i}">${img(bmp)}<div class="t" style="color:${dcol(col)};font-weight:${bold ? 700 : 400}">${[d, d1, d2].filter(Boolean).map(x => `<span>${esc(x)}</span>`).join('')}</div></button>`; }
  h += (mas || scr.n > 1) ? `<button type="button" class="bt" data-mas="1" style="color:#1d56a5;font-weight:700">${mas ? 'MÉS ▸' : '◂ 1'}</button>` : '<div></div>';
  $('grid').innerHTML = h;
}
function tocaArt(art) {
  if (bloq) { toast('Comanda NO MODIFICABLE'); return; }
  const v = cantidad(); if (v === null) return;
  const d = P.arts[art]; if (d === undefined) { toast('El artículo ' + art + ' no existe'); return; }
  const i = L.findIndex(l => l.art === art);
  if (i >= 0) { L[i].can = v; sel = i; } else { L.push({art, d, can: v, tv: v, ven: null, ser: null, alb: 0}); sel = L.length; }
  buf = ''; recalcTV();
}
async function initPantalla() {
  P = await get('pantalla'); if (P.error) { toast(P.error); return; } CSRF = P.csrf;
  P.conf.forEach(r => { const k = r[0] + '|' + r[1] + '|' + r[2]; (confBy[k] = confBy[k] || []).push(r); });
  if (VAL) return;
  scr = {tip: 'C', cai: P.grupos.length ? String(P.grupos[0].c) : '1', n: 1}; pintaGrupos(); pintaGrid();
  $('groups').onclick = e => { const b = e.target.closest('[data-g]'); if (!b) return; scr = {tip: 'C', cai: b.dataset.g, n: 1}; pintaGrupos(); pintaGrid(); };
  $('grid').onclick = e => {
    if (e.target.closest('[data-mas]')) { scr.n = confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)] ? scr.n + 1 : 1; pintaGrid(); return; }
    const b = e.target.closest('[data-i]'); if (!b) return;
    const r = (confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || []).find(x => x[3] === +b.dataset.i); if (!r) return;
    if (r[5]) { if (confBy['A|' + r[5] + '|1']) { scr = {tip: 'A', cai: r[5], n: 1}; pintaGrupos(); pintaGrid(); } return; }
    if (r[4]) tocaArt(r[4]);
  };
}

// ---------- botones ----------
async function guardar() {
  if (VAL) {
    const j = await post('val_guardar', {fec, via, lineas: L.map((l, i) => ({num: i + 1, ser: l.ser ?? l.can, alb: l.mk ? 1 : 0}))});
    if (j.error) { toast(j.error); return false; } if (j.n) toast(j.n + ' línies passades al magatzem.'); return true;
  }
  if (bloq) return true;
  const j = await post(A_DES, {fec, via, lineas: L.map(l => ({art: l.art, can: l.can, ven: l.ven}))});
  if (j.error) { toast(j.error); return false; }
  if (COM && j.num) toast('Comanda ' + j.num + ' enviada a l\'Oficina · ' + num(j.total) + ' €');
  return true;
}
function pideFecha(tit, def, cb, conDe) {
  $('fTit').textContent = tit; $('fIn').value = def; $('fIn').style.display = conDe ? 'none' : '';
  $('fDe').style.display = conDe ? '' : 'none'; if (conDe) { const d = new Date(fec + 'T12:00'); d.setDate(d.getDate() - 7); $('fDeIn').value = iso(d); }
  $('mFec').classList.add('on');
  $('fOk').onclick = () => { $('mFec').classList.remove('on'); cb(conDe ? $('fDeIn').value : $('fIn').value); };
}
$('fNo').onclick = () => $('mFec').classList.remove('on');
function elegirFecha() {
  pideFecha(VAL ? 'Data del albarà' : (COM ? 'Data d\'entrega de la comanda' : 'Data de la comanda (com a aviat demà)'), fec, v => {
    if (!v) return;
    if (COM && v < iso(hoy)) { toast('La comanda no pot ser d\'un dia passat.'); v = iso(hoy); }
    if (!VAL && !COM && v <= iso(hoy)) { toast('No es pot fer la comanda per avui: el forn no té temps de fer-la.'); v = iso(manana); }
    if (VAL && v > iso(hoy)) { toast('Aquest albarà encara no ha arribat.'); v = iso(hoy); }
    fec = v; via = '1'; carga().then(() => { if (L.vias && L.vias.length && !L.vias.includes(via)) { via = L.vias[0]; carga(); } });
  });
}
$('bSor').onclick = () => location = 'funciones.php';
$('bAce').onclick = async () => { if (await guardar()) { toast('Guardat.'); elegirFecha(); } };
$('bVia').onclick = async () => {
  if (!(await guardar())) return;
  $('vb').innerHTML = [1, 2, 3, 4, 5, 6, 7, 8, 9].map(n => `<button type="button" class="${(L.vias || []).includes(String(n)) ? 'hay' : ''}" data-v="${n}">${n}</button>`).join('');
  $('mVia').classList.add('on');
};
$('vb').onclick = e => { const b = e.target.closest('[data-v]'); if (!b) return; via = b.dataset.v; $('mVia').classList.remove('on'); carga(); };
$('bImp').onclick = () => window.print();
$('bCop').onclick = () => {
  if (L.length) { toast('Para copiar, la comanda tiene que estar vacía.'); return; }
  pideFecha('COPIAR una comanda d\'un altre dia a ' + fec.split('-').reverse().join('/'), '', async de => {
    const j = await post(A_COP, {fec, de}); if (j.error) { toast(j.error); return; }
    toast(j.n + ' línies copiades.'); carga();
  }, true);
};
initPantalla().then(() => { titulo(); elegirFecha(); });
</script>
<?php foot();
