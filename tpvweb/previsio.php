<?php
// Funcions > PREVISIO FORN (comanda al obrador) y VALORACIO FULLA (?m=val: confirmar el albarán que llega y pasarlo al magatzem).
// Como TpvPed.pas del tpvwin. Los datos van y vienen por api.php (prev, prev_guardar, prev_copiar, val_guardar).
// 2.98: ?m=com COMANDA OFICINA: la mateixa pantalla, però la comanda va a l'Oficina com a COMANDA DE VENDA (comcab / comlin) al client
// equivalent de la botiga; l'Oficina la passa a albarà (llavors ja no es pot tocar). Dades per api.php (com, com_guardar).
// 4.18 (06/12/2026, l'usuari: «la proposta de previsió ha de ser el mateix a la botiga que a l'Oficina; una va per tàctil amb forma de tiquet, i quan li
// donem al TOTAL només ens demanarà fer previsió / comanda»): ?m=com obre el tiquet amb la PROPOSTA del programa (la d'Oficina › Vendes), es modifica i
// TOTAL fa la comanda. Les botigues que treballen amb l'Oficina ja no tenen la PREVISIO FORN a part: la comanda també hi queda (t72ped, per a VALORACIO FULLA).
require __DIR__ . '/inc/app.php'; require_login();
$val = ($_GET['m'] ?? '') === 'val'; $com = ($_GET['m'] ?? '') === 'com';
if ($val && previsio_oficina()) { header('Location: entrar_alb.php'); exit; }   // 5.77: amb l'Oficina, el gènere entra amb l'albarà
if (!$val && !$com && previsio_oficina()) { header('Location: previsio.php?m=com'); exit; }
if (!puede($val ? 34 : 33)) { header('Location: funciones.php?no=' . ($val ? 34 : 33)); exit; }
require_once __DIR__ . '/inc/envio.php';
$emp = trim((string)(tiquet_fila()['em_nom'] ?? ''));
head($val ? 'Valoració' : ($com ? 'Previsió' : 'Previsió forn'), 'funciones.php', true, true);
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
.pv.com{grid-template-columns:minmax(420px,47%) 1fr}.pv.com .ls td.n{width:44px;font-weight:400}.pv.com .ls td.q{width:58px;font-weight:700;font-size:18px;background:#fff}.pv.com .ls td.q.mod{background:#fff3a8}.pv.com .ls tr.sel td.q{outline:2px solid #1d5fd0;outline-offset:-2px}
.pv.com .bot button{min-width:0;padding:0 2px;font-size:13px}.pv.com .bot .tot{font-size:24px}.pv.com .keys{grid-auto-rows:54px}.tips{display:flex;gap:4px}.tips button{flex:1;height:42px;font:700 15px system-ui;border:1px solid #999;background:#fff;color:#000;cursor:pointer}.tips button.on{background:#ffe2c4;border:2px solid #f07c28}
.bot .tot{width:190px;background:linear-gradient(#efffef,#a8e8a8);border:2px solid #2a2;font-size:24px;color:#000}
#mTot .box{text-align:center;color:#000}#mTot .g{display:block;width:100%;margin-top:12px;padding:18px 24px;font:700 22px system-ui;cursor:pointer;color:#000;border:1px solid #999;background:#fff}#mTot .g.si{background:linear-gradient(#efffef,#a8e8a8);border:2px solid #2a2}
@media print{.R,.keys,.disp,.bot,.av,.tips{display:none}.pv{display:block}.ls{border:0}}
/* 5.58.1 (16/12/2026, l'usuari, botiga 5: «se corta un poco la pantalla por abajo»): l'última fila del teclat (⬇ 0 C 🗑️) sortia de la pantalla; ara tot cap a l'alçada que hi ha */
@media screen and (min-width:901px){.keys{height:auto;flex:none;grid-auto-rows:min(62px,9vh)}.disp{flex:none;height:min(58px,8.5vh)}.av{flex:none}.ls{min-height:0}.grid5{grid-auto-rows:minmax(0,1fr)}.groups,.bot{flex:none}.bot button{height:min(70px,11vh)}.pv.com .keys{grid-auto-rows:min(54px,8vh)}.disp.val{height:min(76px,11vh)}.tips{flex:none}}
</style>
<div class="top"><span><?= $val ? 'VALORACIO' : ($com ? 'PREVISIÓ' : 'PREVISIO FORN') ?></span><span><?= h(envio_tienda()) ?> - <?= h($emp) ?></span><span id="tit"></span><small><?= date('d/m/Y') ?></small></div>
<div class="pv<?= $com ? ' com' : '' ?>">
  <div class="L">
    <?php if ($com): ?><div class="tips" id="tips"><button type="button" data-tip="P" class="on">🍞 PRODUCCIÓ (per dia)</button><button type="button" data-tip="R">🛒 REVENDA (per setmana)</button></div><?php endif; ?>
    <div class="ls"><table><thead><tr><?php if ($com): ?><th>DESCRIPCIO</th><th title="Mitjana venuda">Mitj.</th><th title="Última venda">Últ.</th><th title="Devolucions">Dev.</th><th title="Encàrrecs manuals">Enc.</th><th>QUANT</th><?php else: ?><th>DESCRIPCIO</th><th>QUANT</th><th>T.VIATGE</th><th><?= $val ? 'Servit?' : 'VENDA' ?></th><?php endif; ?></tr></thead><tbody id="lin"></tbody></table></div>
    <div class="av" id="av"></div>
    <div class="disp<?= $val ? ' val' : '' ?>"><button type="button" id="barra" title="<?= $val ? 'Confirma la línea y pasa a la siguiente (Intro)' : '' ?>"><?= $com ? '✔' : '🧺' ?><?= $val ? ' OK' : '' ?></button><div id="buf"></div></div>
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
      <?php if ($com): ?><button type="button" id="bAce" class="tot">TOTAL</button><button type="button" id="bDia"><b>📆</b>CANVIAR EL DIA</button><?php else: ?><button type="button" id="bAce"><b style="color:#2a2">✔</b>ACEPTAR</button><?php endif; ?>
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
<div class="modal" id="mTot"><div class="box"><div id="tTx" style="font-size:20px;white-space:pre-line"></div><button type="button" class="g si" id="tSi">✔ FER PREVISIÓ</button><button type="button" class="g" id="tNo">SENSE FER-LA</button><button type="button" class="g" id="tX">✖ TORNAR</button></div></div>
<div class="toast" id="toast"></div>
<script>
const VAL = <?= $val ? 'true' : 'false' ?>, COM = <?= $com ? 'true' : 'false' ?>;   // COM: previsió / comanda de l'Oficina (api com / com_guardar)
let tip = 'P', J = null, tocat = false, nReq = 0;   // COM: tipus, la resposta de l'Oficina i si s'ha modificat el tiquet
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
// COM (4.18): el tiquet surt amb la proposta (p) o, si ja hi ha comanda, amb les seves quantitats (c); passada a albarà a l'Oficina = ja no es pot tocar
const liniaCom = l => ({art: l.a, d: l.d, can: l.c !== undefined ? +l.c : +l.p, x: l});
async function cargaCom() {
  const n = ++nReq; J = null; L = []; sel = -1; bloq = true; buf = ''; titulo(); pinta(); $('av').textContent = 'Calculant la proposta…';
  let j; try { j = await get('com', '&fec=' + fec + '&via=' + via + '&tip=' + tip); } catch (e) { j = {error: 'Sense connexió amb l\'Oficina.'}; }
  if (n !== nReq) return; if (j.error) { $('av').textContent = j.error; return; }
  J = j; tocat = false; L = j.l.map(liniaCom).filter(l => l.can); L.vias = j.vias; bloq = !!j.bloq;
  $('av').textContent = bloq ? 'NO MODIFICABLE !\nPASSADA A L\'ALBARÀ ' + j.bloq : j.com ? 'Previsió ' + j.com.num + ' · ' + (+j.com.total).toFixed(2).replace('.', ',') + ' €'
    : j.vias.length ? 'Aquest dia ja té previsió al viatge ' + j.vias.join(', ') + '. Aquest viatge és nou.' : L.length ? 'PROPOSTA: revisa les quantitats i fes TOTAL' : 'Sense proposta: toca els articles i fes TOTAL';
  sel = L.length ? 0 : -1; pinta();
}
async function carga() {
  if (COM) return cargaCom();
  const j = await get('prev', '&fec=' + fec + '&via=' + via); if (j.error) { toast(j.error); return; }
  L = j.lineas; L.vias = j.vias; buf = ''; titulo();
  bloq = !VAL && (j.enviat || j.magatzem);
  $('av').textContent = bloq ? 'NO MODIFICABLE !\n' + (j.enviat ? 'PREVISIÓ ENVIADA' : 'MAGATZEM') : (j.de ? 'Previsió del ' + j.de.split('-').reverse().join('/') : '');
  sel = VAL ? L.findIndex(l => !l.alb) : L.length; if (sel < 0) sel = L.length - 1;
  pinta();
}
function pinta() {
  if (COM) {
    $('lin').innerHTML = L.map((l, i) => `<tr data-i="${i}" class="${i === sel ? 'sel' : ''}"><td>${esc(l.d)}</td>${['m', 'u', 'v', 'e'].map(k => `<td class="n">${+l.x[k] ? num(l.x[k]) : ''}</td>`).join('')}<td class="n q${l.can !== +l.x.p ? ' mod' : ''}">${num(l.can)}</td></tr>`).join('');
    $('buf').textContent = buf; const r = $('lin').querySelector('tr.sel'); if (r) r.scrollIntoView({block: 'nearest'}); return;
  }
  $('lin').innerHTML = L.map((l, i) => `<tr data-i="${i}" class="${i === sel ? 'sel' : ''} ${VAL && l.alb ? 'ok' : ''} ${VAL && l.mk ? 'mk' : ''}"><td>${esc(l.d)}</td><td class="n">${num(l.can)}</td><td class="n tv">${num(l.tv)}</td><td class="n sv">${num(VAL ? l.ser : l.ven)}</td></tr>`).join('')
    + (VAL ? '' : `<tr data-i="${L.length}" class="${sel === L.length ? 'sel' : ''}"><td>&nbsp;</td><td></td><td class="tv"></td><td></td></tr>`);
  $('buf').textContent = buf;
  const r = $('lin').querySelector('tr.sel'); if (r) r.scrollIntoView({block: 'nearest'});
}
const totalViatges = art => { let t = 0; L.forEach(l => { if (l.art === art) t += l.can; }); return t; };
async function recalcTV() {   // T.VIATGE = lo de este viatge + lo de los otros viatges de ese día
  if (COM) { tocat = true; pinta(); return; }
  const j = await get('prev', '&fec=' + fec + '&via=' + via); if (j.error) return;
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
  if (k === 'dn') { if (sel < L.length - (VAL || COM ? 1 : 0)) sel++; buf = ''; pinta(); return; }
  if (k === 'c') { buf = ''; pinta(); return; }
  if (k === 'del') {
    if (buf) { buf = ''; pinta(); return; }
    if (bloq || sel < 0 || sel >= L.length) return;
    if (VAL) { if (!L[sel].alb) { L[sel].mk = false; pinta(); } return; }
    L.splice(sel, 1); if (COM && sel >= L.length) sel = L.length - 1; recalcTV(); return;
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
    else if (COM && !v) { L.splice(i, 1); buf = ''; sel = Math.min(i, L.length - 1); recalcTV(); return; }   // 0 = fora
    else { L[i].can = v; }
    buf = ''; sel = i; if (VAL) pinta(); else recalcTV(); return;
  }
  sel = i; buf = ''; pinta();
};
// La barra: en VALORACIO confirma la línea (con lo tecleado o lo que pone el albarán) y pasa a la siguiente
$('barra').onclick = () => {
  if (COM) {   // ✔: posa la quantitat teclejada a la línia marcada i passa a la següent (per repassar la proposta)
    if (sel < 0 || sel >= L.length) return;
    if (buf !== '' && !bloq) { const v = cantidad(); if (v === null) return; if (v) L[sel].can = v; else { L.splice(sel, 1); sel--; } tocat = true; }
    buf = ''; if (sel < L.length - 1) sel++; pinta(); return;
  }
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
    h += `<button type="button" class="bt ${flat === 1 ? 'flat' : ''}${r[5] ? ' sub' : ''}" data-i="${i}">${img(bmp)}<div class="t" style="color:${dcol(col)};font-weight:${bold ? 700 : 400}">${[d, d1, d2].filter(Boolean).map(x => `<span>${esc(x)}</span>`).join('')}</div></button>`; }
  h += (mas || scr.n > 1) ? `<button type="button" class="bt" data-mas="1" style="color:#1d56a5;font-weight:700">${mas ? 'MÉS ▸' : '◂ 1'}</button>` : '<div></div>';
  $('grid').innerHTML = h;
}
function tocaArt(art) {
  if (bloq) { toast('Previsió NO MODIFICABLE'); return; }
  const v = cantidad(); if (v === null) return;
  if (COM) {   // com la proposta: la línia va a l'article de producció (Equiv. Producció)
    if (!J) return; const q = J.eq[art]; let nom = q ? q[1] : P.arts[art]; if (q) art = q[0]; if (nom === undefined) { toast('L\'article ' + art + ' no existeix'); return; }
    const k = L.findIndex(l => l.art === art);
    if (!v) { if (k >= 0) L.splice(k, 1); sel = L.length - 1; } else if (k >= 0) { L[k].can = v; sel = k; }
    else { const x = J.l.find(l => l.a === art) || {a: art, d: nom, m: 0, u: 0, v: 0, e: 0, p: 0}; L.push({art, d: x.d, can: v, x}); sel = L.length - 1; }
    buf = ''; recalcTV(); return;
  }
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
  const j = await post('prev_guardar', {fec, via, lineas: L.map(l => ({art: l.art, can: l.can, ven: l.ven}))});
  if (j.error) { toast(j.error); return false; }
  return true;
}
// ---------- COM: TOTAL = fer la previsió / comanda (4.18) ----------
let fent = false;
async function ferComanda() {
  if (fent || !J || bloq) return false; fent = true; let j;
  try { j = await post('com_guardar', {fec, via, tip, nou: J.com ? 0 : 1, l: L.map(l => ({a: l.art, d: l.d, m: l.x.m, u: l.x.u, v: l.x.v, e: l.x.e, p: l.x.p, c: l.can}))}); }
  catch (e) { j = {error: 'Sense connexió amb l\'Oficina: la previsió NO s\'ha fet.'}; }
  fent = false; if (j.error) { toast(j.error); $('av').textContent = j.error; return false; }
  tocat = false; toast(j.num ? '✔ PREVISIÓ ' + j.num + ' feta' : 'Previsió esborrada'); return true;
}
function preguntaTotal(surt) {   // surt = què fer després (Sortir, canviar de dia o viatge): llavors també es pot marxar sense fer-la
  const d = new Date(fec + 'T12:00'), u = L.reduce((s, l) => s + l.can, 0);
  $('tTx').textContent = (surt ? 'Has modificat el tiquet i no has fet la previsió.\n' : '') + DIES[d.getDay()] + ' ' + fec.split('-').reverse().join('/') + ' · VIATGE ' + via + '\n' + L.length + ' articles · ' + num(u) + ' unitats';
  $('tSi').textContent = L.length ? '✔ FER PREVISIÓ' : '🗑️ ESBORRAR LA PREVISIÓ'; $('tNo').style.display = surt ? '' : 'none'; $('mTot').classList.add('on');
  $('tSi').onclick = async () => { if (await ferComanda()) { $('mTot').classList.remove('on'); if (surt) surt(); else carga(); } else if (!fent) $('mTot').classList.remove('on'); };
  $('tNo').onclick = () => { $('mTot').classList.remove('on'); tocat = false; surt(); };
}
$('tX').onclick = () => $('mTot').classList.remove('on');
const abans = f => { if (COM && tocat && !bloq && (L.length || (J && J.com))) preguntaTotal(f); else f(); };
if (COM) {
  $('tips').onclick = e => { const b = e.target.closest('[data-tip]'); if (!b || b.dataset.tip === tip) return; abans(() => { tip = b.dataset.tip; $('tips').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); carga(); }); };
  $('bDia').onclick = () => abans(elegirFecha);
}
function pideFecha(tit, def, cb, conDe) {
  $('fTit').textContent = tit; $('fIn').value = def; $('fIn').style.display = conDe ? 'none' : '';
  $('fDe').style.display = conDe ? '' : 'none'; if (conDe) { const d = new Date(fec + 'T12:00'); d.setDate(d.getDate() - 7); $('fDeIn').value = iso(d); }
  $('mFec').classList.add('on');
  $('fOk').onclick = () => { $('mFec').classList.remove('on'); cb(conDe ? $('fDeIn').value : $('fIn').value); };
}
$('fNo').onclick = () => $('mFec').classList.remove('on');
function elegirFecha() {
  pideFecha(VAL ? 'Data del albarà' : (COM ? 'Data d\'entrega de la previsió' : 'Data de la previsió (com a aviat demà)'), fec, v => {
    if (!v) return;
    if (COM && v < iso(hoy)) { toast('La previsió no pot ser d\'un dia passat.'); v = iso(hoy); }
    if (!VAL && !COM && v <= iso(hoy)) { toast('No es pot fer la previsió per avui: el forn no té temps de fer-la.'); v = iso(manana); }
    if (VAL && v > iso(hoy)) { toast('Aquest albarà encara no ha arribat.'); v = iso(hoy); }
    fec = v; via = '1'; if (COM) { cargaCom().then(() => { if (J && !J.com && J.vias.length) { via = J.vias[0]; cargaCom(); } }); return; }
    carga().then(() => { if (L.vias && L.vias.length && !L.vias.includes(via)) { via = L.vias[0]; carga(); } });
  });
}
$('bSor').onclick = () => abans(() => { location = 'funciones.php'; });
$('bAce').onclick = async () => {
  if (COM) { if (bloq) { toast('Previsió NO MODIFICABLE'); return; } if (!J) return; if (!L.length && !J.com) { toast('El tiquet és buit.'); return; } preguntaTotal(null); return; }
  if (await guardar()) { toast('Guardat.'); elegirFecha(); } };
$('bVia').onclick = async () => {
  if (COM) { abans(triaVia); return; }
  if (!(await guardar())) return;
  triaVia();
};
function triaVia() {
  $('vb').innerHTML = [1, 2, 3, 4, 5, 6, 7, 8, 9].map(n => `<button type="button" class="${(L.vias || []).includes(String(n)) ? 'hay' : ''}" data-v="${n}">${n}</button>`).join('');
  $('mVia').classList.add('on');
}
$('vb').onclick = e => { const b = e.target.closest('[data-v]'); if (!b) return; via = b.dataset.v; $('mVia').classList.remove('on'); carga(); };
$('bImp').onclick = () => window.print();
$('bCop').onclick = () => {
  if (COM) {   // porta al tiquet les quantitats d'un altre dia (mateix viatge); no es fa res fins al TOTAL
    if (bloq || !J) { toast('Previsió NO MODIFICABLE'); return; }
    pideFecha('COPIAR la previsió d\'un altre dia a ' + fec.split('-').reverse().join('/'), '', async de => {
      if (!de) return; let j; try { j = await get('com', '&fec=' + de + '&via=' + via + '&tip=' + tip); } catch (e) { j = {error: 'Sense connexió amb l\'Oficina.'}; }
      if (j.error) { toast(j.error); return; } if (!j.doc) { toast('El ' + de.split('-').reverse().join('/') + ' no hi ha previsió al viatge ' + via + '.'); return; }
      const v = L.vias; L = j.l.map(liniaCom).filter(l => l.can).map(l => ({...l, x: J.l.find(x => x.a === l.art) || {a: l.art, d: l.d, m: 0, u: 0, v: 0, e: 0, p: 0}})); L.vias = v;
      tocat = true; sel = L.length ? 0 : -1; buf = ''; pinta(); toast(L.length + ' línies copiades. Falta fer TOTAL.');
    }, true); return;
  }
  if (L.length) { toast('Para copiar, la previsión tiene que estar vacía.'); return; }
  pideFecha('COPIAR una previsió d\'un altre dia a ' + fec.split('-').reverse().join('/'), '', async de => {
    const j = await post('prev_copiar', {fec, de}); if (j.error) { toast(j.error); return; }
    toast(j.n + ' línies copiades.'); carga();
  }, true);
};
initPantalla().then(() => { titulo(); elegirFecha(); });
</script>
<?php foot();
