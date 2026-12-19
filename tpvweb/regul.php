<?php
// Funcions > REGULARITZAR MAGATZEM, como TpvRegul.pas del tpvwin: se teclea lo que hay contado y se toca el artículo.
// Al ACEPTAR, el stock de cada artículo queda igual a lo contado con un albarán de regularización del día (suma o resta).
// Un artículo regularizado hoy sale en gris y no se puede volver a regularizar hasta mañana.
// Con ?m=dev es Funcions > DEVOLUCIONS (el mismo formulario del tpvwin con regul = 'D'): lo que ha sobrado en la tienda.
// Se puede repetir un artículo y corregir todo el día; al ACEPTAR resta del stock lo devuelto (un artículo del día queda a 0).
require __DIR__ . '/inc/app.php'; require_login();
$pDev = ($_GET['m'] ?? '') === 'dev' ? 39 : 35;   // 5.03: DEVOLUCIONS té permís propi
if (!puede($pDev)) { header('Location: funciones.php?no=' . $pDev); exit; }
$dev = ($_GET['m'] ?? '') === 'dev';
require_once __DIR__ . '/inc/ajustes.php';
$sinStock = empty(ajustes()['stock']);
// 5.86: FER LLISTA › ＋ o una fitxa: es fa amb la pantalla de venda (caja.php, fitRef) i s'acaba amb el TOTAL
if (!$dev && isset($_GET['fitxa']) && directa_oficina()) { $_SESSION['fit_ed'] = ['id' => max(0, (int)$_GET['fitxa']), 'tie' => (int)($_SESSION['tienda_cod'] ?? 0), 'ts' => time()]; header('Location: caja.php?fitxa=1'); exit; }
// 5.76 (18/12/2026, l'usuari: «en el icono de regularizar se tendrá de poner icono de hacer lista, y otro de regularizar»): botiga directa amb l'Oficina:
// les fitxes i el recompte són erpweb/recompte_fer.php (la mateixa pantalla que al mòbil); la d'ara, tocant els botons dels articles, és ?art=1
if (!$dev && !isset($_GET['art']) && directa_oficina()) {
    head('Regularitzar magatzem', 'funciones.php', true, true);
    echo '<style>.rgm{display:flex;flex-wrap:wrap;gap:22px;justify-content:center;max-width:980px;margin:5vh auto}.rgm a{width:270px;min-height:230px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:3px solid #8a5a1f;border-radius:18px;background:#fff6e6;color:#000;font:800 25px system-ui;text-align:center;text-decoration:none;padding:12px}.rgm a b{font-size:72px;line-height:1}.rgm a small{font:400 17px system-ui}.rgm a.ver{background:#c8e9cb;border-color:#2e7d32}.rgm a.sur{background:#ffd6d1;border-color:#b3261e;min-height:90px;width:100%;max-width:854px;flex-direction:row}.rgm a.sur b{font-size:38px}</style>'
       . '<main class="wide"><div class="rgm"><a class="ver" href="oficina.php?a=rec"><b>📋</b>REGULARITZAR<small>Comptar una fitxa</small></a><a href="oficina.php?a=llis"><b>📝</b>FER LLISTA<small>Begudes, Pastisseria...</small></a><a href="regul.php?art=1"><b>👆</b>ARTICLE SOLT<small>Tocant el seu botó</small></a><a class="sur" href="' . (previsio_oficina() ? 'magatzem.php' : 'funciones.php') . '"><b>🚪</b>SORTIR</a></div></main>';
    foot(); exit;
}
head($dev ? 'Devolucions' : 'Regularitzar magatzem', 'funciones.php', true, true);
// 5.44 (14/12/2026, l'usuari: «las devoluciones no tienen nada que ver con control de stock, siempre funcionan»): DEVOLUCIONS sempre;
// sense Control stock es graven i passen a l'Oficina igual, però no toquen el magatzem (inc/magatzem.php dev_guardar)
if (false && $dev && $sinStock) {   // abans, com el tpvwin: sense Control stock no deixava entrar
    echo '<main class="wide"><div class="card" style="max-width:560px;margin:60px auto;text-align:center;font:700 20px system-ui"><p>⚠️ Control Stock no està actiu a l\'EMPRESA</p>'
       . '<p style="font-weight:400;font-size:16px">Oficina: Empresa &gt; Modificar &gt; Configuració &gt; Control Stock.</p><p><a class="btn" href="funciones.php" style="font-size:18px;padding:8px 20px">Tornar</a></p></div></main>';
    foot(); exit;
}
?>
<style>
body{height:100vh;display:flex;flex-direction:column;overflow:hidden;background:#f0f0f0}
main.wide{flex:1;display:flex;flex-direction:column;min-height:0;margin:2px 6px}
.top{display:flex;align-items:baseline;gap:40px;font:700 22px system-ui,sans-serif;padding:2px 4px;white-space:nowrap;overflow:hidden}
.top small{font-size:13px;margin-left:auto}
.pv{flex:1;display:grid;grid-template-columns:minmax(330px,38%) 1fr;gap:8px;min-height:0}
.L{display:flex;flex-direction:column;gap:4px;min-height:0}.R{display:flex;flex-direction:column;gap:6px;min-height:0}
.ls{flex:1;overflow:auto;background:#fff;border:1px solid #888;min-height:120px}
.ls table{width:100%;border-collapse:collapse;font:700 15px system-ui,sans-serif}
.ls th{background:#fbe7a6;font-weight:400;font-size:13px;text-align:left;border:1px solid #999;padding:1px 4px;position:sticky;top:0}
.ls td{border:1px solid #ccc;padding:2px 4px;background:#fdebe1;cursor:pointer}.ls td.n{text-align:right;width:62px}
.ls td.tv{background:#e00;color:#fff}.ls tr.sel td:first-child{background:#1d5fd0;color:#fff}
.ls tr.mk td.sv{background:#84f2b0}.ls tr.ok td{background:#080;color:#fff}
.disp{display:flex;gap:4px;height:58px}.disp div{flex:1;background:#fff;border:1px solid #aaa;font:700 30px system-ui;display:flex;align-items:center;justify-content:flex-end;padding:0 12px}
.disp button{width:90px;font-size:30px;border:1px solid #aaa;background:linear-gradient(#fff,#e6e6e6);cursor:pointer}
.keys{display:grid;grid-template-columns:repeat(4,1fr);grid-auto-rows:62px;gap:3px}
.keys button{font:700 34px system-ui;border:1px solid #999;background:linear-gradient(#fff,#e9e9e9);cursor:pointer;color:#111}
.keys .ar{color:#1d5fd0}
.groups{display:grid;grid-template-columns:repeat(5,1fr);border:3px solid #f07c28;background:#fff}
.grid5{display:grid;grid-template-columns:repeat(5,1fr);grid-auto-rows:minmax(70px,1fr);flex:1;min-height:0}
.bot{display:flex;gap:6px;background:#f07c28;padding:6px;justify-content:center}
.top span{font-size:22px}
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
.grid5 .bt.anul{background:#6b6b6b !important;border-color:#444}.grid5 .bt.anul img{opacity:.5}
/* 5.58.1 (16/12/2026, l'usuari, botiga 5: «se corta un poco la pantalla por abajo»): l'última fila del teclat (⬇ 0 C 🗑️) sortia de la pantalla; ara tot cap a l'alçada que hi ha */
@media screen and (min-width:901px){.keys{height:auto;flex:none;grid-auto-rows:min(62px,9vh)}.disp{flex:none;height:min(58px,8.5vh)}.av{flex:none}.ls{min-height:0}.grid5{grid-auto-rows:minmax(0,1fr)}.groups,.bot{flex:none}.bot button{height:min(70px,11vh)}}
</style>
<div class="top" style="color:#1d2fd0"><span><?= $dev ? 'DEVOLUCIONS' : 'REGULARITZAR MAGATZEM' ?></span><span style="margin-left:auto;margin-right:auto"><?= date('d/m/Y') ?></span></div>
<div class="pv">
  <div class="L">
    <div class="ls"><table><thead><tr><th>DESCRIPCIO</th><th>QUANT</th><?php if (!$dev): ?><th title="Lo que se suma o resta al stock">+/−</th><?php endif; ?></tr></thead><tbody id="lin"></tbody></table></div>
    <div class="av" id="av"></div>
    <div class="disp"><button type="button" id="barra" style="visibility:hidden"></button><div id="buf"></div></div>
    <div class="keys">
      <button class="ar" data-k="up">⬆</button><button data-k="7">7</button><button data-k="8">8</button><button data-k="9">9</button>
      <button data-k="-">−</button><button data-k="4">4</button><button data-k="5">5</button><button data-k="6">6</button>
      <button data-k=".">·</button><button data-k="1">1</button><button data-k="2">2</button><button data-k="3">3</button>
      <button class="ar" data-k="dn">⬇</button><button data-k="0">0</button><button data-k="c" style="font-size:22px">C</button><button data-k="del">🗑️</button>
    </div>
  </div>
  <div class="R">
    <div class="groups" id="groups"></div><div class="grid5" id="grid"></div>
    <div class="bot" style="gap:60px"><button type="button" id="bImp"><b>🖨️</b>IMPRIMIR</button><button type="button" id="bAce"><b style="color:#2a2">✔</b>ACEPTAR</button><button type="button" id="bSor"><b>🚪</b>SORTIR</button></div>
  </div>
</div>
<div class="toast" id="toast"></div>
<script>
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const num = v => v === null || v === undefined || v === '' ? '' : (Number.isInteger(+v) ? String(+v) : (+v).toFixed(2).replace('.', ','));
const fec = '<?= date('Y-m-d') ?>';   // la fecha del servidor
const DEV = <?= $dev ? 'true' : 'false' ?>;   // DEVOLUCIONS: se puede repetir y corregir todo; sin columna +/−
let L = [], sel = 0, buf = '', CSRF = '', P = null, scr = null, L0 = '[]', escSurt = false;
const escL = () => JSON.stringify(L.map(l => [l.art, +l.can]));   // 4.31: Esc pregunta si hi ha línies sense guardar (assets/esc.js)
window.escDades = {hi: () => escL() !== L0, desa: () => { escSurt = true; $('bAce').click(); }};
function toast(t) { const e = $('toast'); e.textContent = t; e.style.display = 'block'; clearTimeout(toast.t); toast.t = setTimeout(() => e.style.display = 'none', 2800); }
async function get(a, q = '') { const r = await fetch('api.php?a=' + a + q); return r.json(); }
async function post(a, d) { const r = await fetch('api.php?a=' + a, {method: 'POST', headers: {'X-CSRF': CSRF, 'Content-Type': 'application/json'}, body: JSON.stringify(d)}); return r.json(); }
const ya = art => L.some(l => l.art === art && l.ya);
const puesto = art => !DEV && L.some(l => l.art === art);          // con cantidad (guardada o no): el botón queda anulado
function pinta() {
  $('lin').innerHTML = L.map((l, i) => `<tr data-i="${i}" class="${i === sel ? 'sel' : ''} ${l.ya ? 'ok' : ''}"><td>${esc(l.d)}</td><td class="n">${num(l.can)}</td>${DEV ? '' : `<td class="n">${l.ya ? (l.dif > 0 ? '+' : '') + num(l.dif) : ''}</td>`}</tr>`).join('')
    + `<tr data-i="${L.length}" class="${sel === L.length ? 'sel' : ''}"><td>&nbsp;</td><td></td>${DEV ? '' : '<td></td>'}</tr>`;
  $('buf').textContent = buf; const r = $('lin').querySelector('tr.sel'); if (r) r.scrollIntoView({block: 'nearest'});
  if (P && scr) pintaGrid();
}
async function carga() { const j = await get(DEV ? 'dev' : 'regul', '&fec=' + fec); if (j.error) { toast(j.error); return; } L = j.lineas; L0 = escL(); sel = L.length; buf = ''; pinta(); }
const cantidad = () => { if (buf === '') return null; const v = parseFloat(buf.replace(',', '.')); return isNaN(v) ? null : v; };
document.querySelector('.keys').onclick = e => {
  const b = e.target.closest('[data-k]'); if (!b) return; const k = b.dataset.k;
  if (k === 'up') { if (sel > 0) sel--; buf = ''; pinta(); return; }
  if (k === 'dn') { if (sel < L.length) sel++; buf = ''; pinta(); return; }
  if (k === 'c') { buf = ''; pinta(); return; }
  if (k === 'del') { if (buf) { buf = ''; pinta(); return; } if (sel < L.length && !L[sel].ya) { L.splice(sel, 1); pinta(); } else if (sel < L.length) toast('Ya regularizado hoy: no se puede quitar.'); return; }
  if (k === '-') { buf = buf.startsWith('-') ? buf.slice(1) : '-' + buf; pinta(); return; }
  if (k === '.' && buf.includes('.')) return;
  if (buf.length < 8) buf += k; pinta();
};
$('lin').onclick = e => {
  const r = e.target.closest('tr[data-i]'); if (!r) return; const i = +r.dataset.i;
  if (buf !== '' && i < L.length && !L[i].ya) { const v = cantidad(); if (v !== null) L[i].can = v; buf = ''; }
  sel = i; pinta();
};
const COL = {clRed:'#ff0000',clBlack:'#000000',clGreen:'#008000',clBlue:'#0000ff',clPurple:'#800080',clMaroon:'#800000',clTeal:'#008080',clOlive:'#808000',clGray:'#808080',clNavy:'#000080',clFuchsia:'#ff00ff'};
const dcol = c => { if (!c) return '#0000ff'; if (COL[c]) return COL[c]; const m = /^\$([0-9a-f]{8})$/i.exec(c); if (!m || m[1].toUpperCase() === 'FFFFFFFF') return '#0000ff'; const h = m[1]; return '#' + h.slice(6, 8) + h.slice(4, 6) + h.slice(2, 4); };
const img = b => { if (!b || !P.imgs) return ''; const f = b.split(/[\\/]/).pop().replace(/\.bmp$/i, '').normalize('NFC').toLowerCase(); return `<img src="assets/bmp/${esc(f)}.png" alt="" onerror="this.remove()">`; };
const confBy = {};
function pintaGrupos() { $('groups').innerHTML = P.grupos.map(g => `<button type="button" class="bt ${scr.tip === 'C' && scr.cai === String(g.c) ? 'on' : ''}" data-g="${g.c}">${img(g.b)}<div class="t"><span>${esc(g.d)}</span></div></button>`).join(''); }
function pintaGrid() {
  const rows = confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || []; const slot = {}; rows.forEach(r => slot[r[3]] = r);
  const mas = !!confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)]; let h = '';
  for (let i = 1; i <= 24; i++) { const r = slot[i]; if (!r) { h += '<div></div>'; continue; }
    const [, , , , art, , d, d1, d2, bmp, col, bold, flat] = r; const gris = art && puesto(art);
    h += `<button type="button" class="bt ${flat === 1 ? 'flat' : ''}${r[5] ? ' sub' : ''}${gris ? ' anul' : ''}" data-i="${i}" ${gris ? 'title="Ya regularizado hoy"' : ''}>${img(bmp)}<div class="t" style="color:${gris ? '#fff' : dcol(col)};font-weight:${gris || bold ? 700 : 400}">${[d, d1, d2].filter(Boolean).map(x => `<span>${esc(x)}</span>`).join('')}</div></button>`; }
  h += (mas || scr.n > 1) ? `<button type="button" class="bt" data-mas="1" style="color:#1d56a5;font-weight:700">${mas ? 'MÉS ▸' : '◂ 1'}</button>` : '<div></div>';
  $('grid').innerHTML = h;
}
function tocaArt(art) {
  art = (P.eq && P.eq[art]) || art;   // Equiv. Stock: la línea va al artículo que lleva el stock
  if (DEV) {   // como el tpvwin: sin cantidad tecleada es 1
    const d = P.arts[art]; if (d === undefined) return;
    const v = buf === '' ? 1 : cantidad(); if (!v) { toast('Cantidad incorrecta.'); buf = ''; pinta(); return; }
    L.push({art, d, can: v}); sel = L.length; buf = ''; pinta(); return;
  }
  if (ya(art)) { toast('Este artículo ya se ha regularizado hoy.'); return; }
  const v = cantidad(); if (v === null) { toast('Primero teclea la cantidad contada.'); return; }
  const d = P.arts[art]; if (d === undefined) return;
  if (puesto(art)) { toast('Este artículo ya tiene cantidad: para corregirla toca su línea, o 🗑️ para quitarla.'); return; }
  L.push({art, d, can: v}); sel = L.length;
  buf = ''; pinta();
}
(async () => {
  P = await get('pantalla'); if (P.error) { toast(P.error); return; } CSRF = P.csrf;
  P.conf.forEach(r => { const k = r[0] + '|' + r[1] + '|' + r[2]; (confBy[k] = confBy[k] || []).push(r); });
  scr = {tip: 'C', cai: P.grupos.length ? String(P.grupos[0].c) : '1', n: 1}; pintaGrupos();
  $('groups').onclick = e => { const b = e.target.closest('[data-g]'); if (!b) return; scr = {tip: 'C', cai: b.dataset.g, n: 1}; pintaGrupos(); pintaGrid(); };
  $('grid').onclick = e => {
    if (e.target.closest('[data-mas]')) { scr.n = confBy[scr.tip + '|' + scr.cai + '|' + (scr.n + 1)] ? scr.n + 1 : 1; pintaGrid(); return; }
    const b = e.target.closest('[data-i]'); if (!b) return;
    const r = (confBy[scr.tip + '|' + scr.cai + '|' + scr.n] || []).find(x => x[3] === +b.dataset.i); if (!r) return;
    if (r[5]) { if (confBy['A|' + r[5] + '|1']) { scr = {tip: 'A', cai: r[5], n: 1}; pintaGrupos(); pintaGrid(); } return; }
    if (r[4]) tocaArt(r[4]);
  };
  carga();
})();
const SURT = <?= json_encode($dev && !empty($_SESSION['nomes_dev']) ? 'funciones.php?fin=1' : 'funciones.php') ?>;   // 5.58: només DEVOLUCIONS → directe a la venda
$('bSor').onclick = () => location = SURT;
$('bImp').onclick = () => window.print();
$('bAce').onclick = async () => {
  if (DEV) {
    const j = await post('dev_guardar', {fec, lineas: L.map(l => ({art: l.art, can: l.can}))});
    if (j.error) { toast(j.error); return; } toast(j.n ? j.n + ' línies de devolució guardades.' : 'Devolucions esborrades.'); setTimeout(() => location = SURT, 1500); return;
  }
  const nuevas = L.filter(l => !l.ya); if (!nuevas.length) { location = 'funciones.php'; return; }
  const j = await post('regul_guardar', {fec, lineas: nuevas.map(l => ({art: l.art, can: l.can}))});
  if (j.error) { escSurt = false; toast(j.error); return; } toast(j.n + ' artícles regularitzats.'); if (escSurt) { location = 'funciones.php'; return; } carga();
};
</script>
<?php foot();
