// Compra del mode obrador, com la caixa del tpvweb: 1a pantalla = últimes compres (NOU / COPIAR); després la pantalla del terminal:
// grup = proveïdor, botons = matèries (25 per pàgina, un botó pot obrir una altra pantalla). Teclat: caixes o quantitat.
(function () {
  'use strict';
  var arrel = document.getElementById('obcomp'); if (!arrel) return;
  var $ = function (id) { return document.getElementById(id); }, es = document.documentElement.lang === 'es';
  var GR = window.OB_GRUPS || [], BOT = window.OB_BOTONS || {};
  var prov = null, grup = null, pag = 1, sub = null, linies = [], sel = -1, qua = '', neg = false, ref = '', docSel = null;
  var alb = arrel.dataset.t === 'alb', MP = {}; (window.OB_MP || []).forEach(function (a) { MP[a] = 1; });
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function q3(x) { return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : ''; }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obcompra.php?t=' + arrel.dataset.t + (f ? '&f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  // ---- 1a pantalla ----
  $('obdocs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-k]'); if (!tr) return;
    document.querySelectorAll('#obdocs tr').forEach(function (x) { x.classList.toggle('on', x === tr); });
    post('linies', { k: tr.dataset.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } docSel = d; var tb = $('obdoclins'); tb.innerHTML = '';
      d.ls.forEach(function (l) { var r = document.createElement('tr'); [l.a, l.d, q3(num(l.uni)), q3(num(l.can))].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j > 1) td.className = 'n'; r.appendChild(td); }); tb.appendChild(r); }); });
  });
  function obre() { arrel.classList.remove('inici'); avis(''); var g = document.querySelector('#obgrups .bt'); if (!grup && g && !prov) g.click(); }
  $('obnou').addEventListener('click', function () { linies = []; prov = null; pintaLinies(); obre(); });
  $('obcopia').addEventListener('click', function () {
    if (!docSel) { avis(es ? 'Marca primero una compra de la lista.' : 'Marca primer una compra de la llista.', true); return; }
    var g = GR.filter(function (x) { return x.prov === docSel.prov; })[0];
    linies = docSel.ls.map(function (l) { return { a: +l.a, d: l.d, env: num(l.env), uni: num(l.uni), can: num(l.can) }; });
    sel = linies.length - 1; prov = { c: docSel.prov, r: g ? g.provd : String(docSel.prov) }; posaInfo(); pintaLinies(); obre();
    if (g) triaGrup(g.g);
  });
  $('obinisortir').addEventListener('click', function () { location = 'inici.php'; });
  // ---- Grups (proveïdors) i botons (matèries) ----
  function posaInfo() { $('obprovnom').textContent = prov ? (es ? 'Proveedor: ' : 'Proveïdor: ') + prov.r : (es ? 'Elige un proveedor (grupo)' : 'Tria un proveïdor (grup)'); }
  function triaGrup(g) { var x = GR.filter(function (y) { return y.g === +g; })[0]; if (!x) return;
    var canvia = function () {
      grup = x; pag = 1; sub = null;
      document.querySelectorAll('#obgrups .bt').forEach(function (b) { b.classList.toggle('on', +b.dataset.g === x.g); });
      if (x.prov) { prov = { c: x.prov, r: x.provd }; posaInfo(); } else avis(es ? 'Este grupo no tiene proveedor.' : 'Aquest grup no té proveïdor.', true);
      pinta();
    };
    if (prov && x.prov && x.prov !== prov.c && linies.length) window.erpPregunta(arrel.dataset.msgProv).then(function (si) { if (si) { linies = []; sel = -1; pintaLinies(); canvia(); } });
    else canvia();
  }
  $('obgrups').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (b) triaGrup(b.dataset.g); });
  function botonsActuals() { var bs = BOT[grup.g] || []; return sub ? bs.filter(function (b) { return b.t === 'A' && +b.c === sub; }) : bs.filter(function (b) { return b.t === 'C'; }); }
  function pinta() { var g = $('obgraella'); g.innerHTML = ''; if (!grup) return;
    var bs = botonsActuals(), maxp = bs.reduce(function (m, b) { return Math.max(m, +b.p); }, 1), cel = [], maxo = 25;
    bs.filter(function (b) { return +b.p === pag; }).forEach(function (b) { cel[+b.o] = b; maxo = Math.max(maxo, +b.o); });
    for (var i = 1; i <= maxo; i++) { var b = cel[i], el = document.createElement('button'); el.type = 'button'; el.className = 'bt';
      if (!b) { el.disabled = true; el.classList.add('flat'); g.appendChild(el); continue; }
      var t = document.createElement('span'); t.className = 't'; [b.d, b.d1, b.d2].filter(Boolean).forEach(function (x) { var s = document.createElement('span'); s.textContent = x; t.appendChild(s); }); el.appendChild(t);
      el.dataset.a = b.a || ''; el.dataset.s = b.s || ''; el.dataset.env = b.env || 0; el.dataset.d = [b.d, b.d1, b.d2].filter(Boolean).join(' '); g.appendChild(el); }
    $('obmes').disabled = maxp <= 1 && !sub; $('obmes').dataset.max = maxp;
  }
  $('obmes').addEventListener('click', function () { if (!grup) return; var max = +this.dataset.max || 1; if (pag < max) pag++; else { pag = 1; sub = null; } pinta(); });
  $('obgraella').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b || b.disabled) return;
    if (b.dataset.s) { sub = parseInt(b.dataset.s, 10); pag = 1; pinta(); return; }
    if (!b.dataset.a) return; if (!prov) { avis(es ? 'Este grupo no tiene proveedor.' : 'Aquest grup no té proveïdor.', true); return; }
    var q = num(qua || '1') * (neg ? -1 : 1), env = num(b.dataset.env);
    linies.push({ a: +b.dataset.a, d: b.dataset.d, env: env, uni: env ? q : 0, can: env ? q * env : q });
    qua = ''; neg = false; sel = linies.length - 1; pintaLinies(); mostra(); });
  // ---- Línies i teclat ----
  function pintaLinies() { var tb = $('oblins'); tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === sel) tr.className = 'sel';
      [l.d, q3(l.uni), q3(l.env), q3(l.can)].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j) td.className = 'n'; tr.appendChild(td); });
      // 2.628: el lot i la caducitat sota el nom; la matèria primera que no en té, en vermell
      if (alb) { var fa = MP[l.a] && l.can > 0 && (!l.lot || !l.cad); if (fa || l.lot || l.cad) { var s = document.createElement('small'); s.className = 'olot' + (fa ? ' fa' : '');
        s.textContent = (l.lot ? (es ? 'Lote ' : 'Lot ') + l.lot : (es ? 'FALTA EL LOTE' : 'FALTA EL LOT')) + (l.cad ? ' · cad. ' + F360lot.dma(l.cad) : (es ? ' · sin caducidad' : ' · sense caducitat')); tr.firstChild.appendChild(s); } }
      tb.appendChild(tr); });
    var on = tb.querySelector('tr.sel'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  // 2.628: LOT I CADUCITAT de la línia triada (la mateixa per a tots els sacs)
  if ($('oblot')) $('oblot').addEventListener('click', function () { var l = linies[sel]; if (!l) { avis(es ? 'Toca primero la línea.' : 'Toca primer la línia.', true); return; }
    F360lot.demana(l.d, l.lot, l.cad).then(function (r) { if (!r) return; l.lot = r.lot; l.cad = r.cad; avis(''); pintaLinies(); }); });
  function mostra() { $('obqua').textContent = (neg ? '-' : '') + (qua || ''); $('obref').textContent = ref ? 'Ref.: ' + ref : ''; }
  $('oblins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; sel = +tr.dataset.i; pintaLinies(); });
  document.querySelector('#obcomp .keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (qua.length < 7) qua += k; }
    else if (k === '.') { if (qua.indexOf('.') < 0) qua = (qua || '0') + '.'; }
    else if (k === '-') neg = !neg;
    else if (k === 'C') { qua = ''; neg = false; }
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'ok') { var l = linies[sel]; if (l && qua) { var q = num(qua) * (neg ? -1 : 1); if (l.env) { l.uni = q; l.can = q * l.env; } else l.can = q; qua = ''; neg = false; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      window.erpPregunta(arrel.dataset.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; pintaLinies(); }); }
    else if (k === 'ref') { window.erpDemana(arrel.dataset.msgRef, ref).then(function (v) { if (v !== null && v !== undefined) { ref = String(v).trim().slice(0, 12); mostra(); } }); }
    mostra(); });
  // 25/11/2026 (l'usuari): NORMA GENERAL de totes les pantalles. ✔ ACCEPTAR: «Desar» / «No desar» i document NOU.
  //   SORTIR: «Desar» / «Sortir sense desar» i torna al menú de l'Obrador. Sense línies no es pregunta res.
  function desa(despres) {
    if (!prov) { avis(es ? 'Elige un proveedor (grupo).' : 'Tria un proveïdor (grup).', true); return; }
    post('', { dades: JSON.stringify({ prov: prov.c, fec: $('obfec').value, fecf: $('obfecf').value, serie: $('obserie').value, ref: ref, ls: linies.map(function (l) { return { a: l.a, uni: l.uni, can: l.can, lot: l.lot || '', cad: l.cad || '' }; }) }) })
      .then(function (d) { if (d.error) { avis(d.error, true); return; }
        location = despres === 'menu' && !d.etq ? 'inici.php' : 'obcompra.php?t=' + arrel.dataset.t + '&nou=1&desat=' + encodeURIComponent(d.msg) + (d.etq ? '&etq=' + encodeURIComponent(d.k) + (despres === 'menu' ? '&fi=1' : '') : ''); })
      .catch(function () { avis(es ? 'No se ha podido grabar.' : 'No s\'ha pogut desar.', true); });
  }
  $('obdesar').addEventListener('click', function () {
    if (!linies.length) { $('obnou').click(); return; }
    window.erpSortida(true).then(function (r) { if (r === 'desar') desa('nou'); else if (r === 'sortir') $('obnou').click(); });
  });
  $('obsortir').addEventListener('click', function () {
    if (!linies.length) { location = 'inici.php'; return; }
    window.erpSortida().then(function (r) { if (r === 'desar') desa('menu'); else if (r === 'sortir') location = 'inici.php'; });
  });
  var u = new URLSearchParams(location.search); if (u.get('nou')) $('obnou').click(); if (u.get('desat')) avis(u.get('desat'));
  // 2.628: albarà amb lots acabat de desar → les etiquetes dels sacs
  if (u.get('etq')) window.addEventListener('load', function () { var k = u.get('etq'), fi = u.get('fi'); try { history.replaceState(null, '', 'obcompra.php?t=alb'); } catch (e) {}
    window.erpPregunta((es ? '¿Imprimir las etiquetas de los sacos del albarán ' : 'Imprimir les etiquetes dels sacs de l\'albarà ') + k + '?').then(function (si) {
      if (!si) { if (fi) location = 'inici.php'; return; }
      var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = 'lot_etiq.php?y=' + window.OB_ANY + '&k=' + encodeURIComponent(k); a.dataset.titol = es ? 'Etiquetas de los sacos' : 'Etiquetes dels sacs'; document.body.appendChild(a); a.click(); a.remove(); }); });
  mostra(); posaInfo();
})();
