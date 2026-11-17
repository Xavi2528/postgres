// Compra del mode obrador (com FACWIN PedVer/Pedido2): 1a pantalla = últimes compres (capçalera i línies) → NOU o COPIAR;
// després proveïdor → fabricant → matèries com a botons (28 per pàgina); el teclat posa caixes o quantitat.
(function () {
  'use strict';
  var arrel = document.getElementById('obcomp'); if (!arrel) return;
  var $ = function (id) { return document.getElementById(id); }, es = document.documentElement.lang === 'es';
  var prov = null, fab = null, mat = [], pag = 0, linies = [], sel = -1, qua = '', neg = false, ref = '', docSel = null;
  var PER = 28;
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function q3(x) { return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : ''; }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obcompra.php?t=' + arrel.dataset.t + (f ? '&f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { top.location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  // ---- 1a pantalla: últimes compres ----
  arrel.classList.add('inici');
  $('obdocs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-k]'); if (!tr) return;
    document.querySelectorAll('#obdocs tr').forEach(function (x) { x.classList.toggle('on', x === tr); });
    post('linies', { k: tr.dataset.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } docSel = d; var tb = $('obdoclins'); tb.innerHTML = '';
      d.ls.forEach(function (l) { var r = document.createElement('tr'); [l.a, l.d, q3(num(l.uni)), q3(num(l.can))].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j > 1) td.className = 'n'; r.appendChild(td); }); tb.appendChild(r); }); });
  });
  function obreEntrada() { arrel.classList.remove('inici'); avis(''); }
  $('obnou').addEventListener('click', function () { docSel = null; linies = []; pintaLinies(); obreEntrada(); triaProv(); });
  $('obcopia').addEventListener('click', function () {
    if (!docSel) { avis(es ? 'Marca primero una compra de la lista.' : 'Marca primer una compra de la llista.', true); return; }
    var p = (window.OB_PROVS || []).filter(function (x) { return x.c === docSel.prov; })[0] || { c: docSel.prov, r: String(docSel.prov) };
    linies = docSel.ls.filter(function (l) { return l.n !== null; }).map(function (l) { return { a: +l.a, n: +l.n, d: l.d, env: num(l.env), uni: num(l.uni), can: num(l.can) }; });
    sel = linies.length - 1; pintaLinies(); obreEntrada(); posaProv(p, docSel.fab);
  });
  $('obinisortir').addEventListener('click', function () { location = 'inici.php'; });
  // ---- Proveïdor i fabricant ----
  var dcli = $('dcli'), cerca = $('clicerca'), mode = 'prov', fabs = [];
  function llista(items) { var ll = $('clillista'); ll.innerHTML = ''; var q = cerca.value.trim().toLowerCase();
    items.filter(function (x) { return !q || String(x.r).toLowerCase().indexOf(q) >= 0 || String(x.c) === q; }).slice(0, 60).forEach(function (x) {
      var b = document.createElement('button'); b.type = 'button'; b.dataset.c = x.c; b.textContent = x.r; ll.appendChild(b); }); }
  function triaProv() { mode = 'prov'; $('dclitit').textContent = es ? 'Elige el proveedor' : 'Tria el proveïdor'; cerca.value = ''; dcli.showModal(); cerca.focus(); llista(window.OB_PROVS || []); }
  function triaFab() { mode = 'fab'; $('dclitit').textContent = es ? 'Elige el fabricante' : 'Tria el fabricant'; cerca.value = ''; dcli.showModal(); llista(fabs); }
  cerca.addEventListener('input', function () { llista(mode === 'prov' ? (window.OB_PROVS || []) : fabs); });
  $('clillista').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return; dcli.close();
    if (mode === 'prov') { var p = (window.OB_PROVS || []).filter(function (x) { return String(x.c) === b.dataset.c; })[0]; if (prov && p.c !== prov.c && linies.length) { linies = []; pintaLinies(); } posaProv(p, null); }
    else carregaMat(b.dataset.c);
  });
  dcli.addEventListener('click', function (ev) { if (ev.target === dcli) dcli.close(); });
  $('obprov').addEventListener('click', triaProv);
  function posaProv(p, f) {
    prov = p; $('obprovnom').textContent = (es ? 'Proveedor: ' : 'Proveïdor: ') + p.r; fab = null; $('obfabnom').textContent = '';
    var d = { prov: p.c }; if (f !== null && f !== undefined && f !== '') d.fab = f;
    post('materies', d).then(function (r) { if (r.error) { avis(r.error, true); return; } fabs = r.fabs.map(function (x) { return { c: x.c === null ? '' : x.c, r: x.r || '—' }; });
      if (r.fab === null) { if (!fabs.length) { mat = []; pintaMat(); avis(es ? 'Este proveedor no tiene materias de obrador.' : 'Aquest proveïdor no té matèries d\'obrador.', true); } else triaFab(); return; }
      posaMat(r); });
  }
  function carregaMat(f) { post('materies', { prov: prov.c, fab: f }).then(function (r) { if (r.error) { avis(r.error, true); return; } posaMat(r); }); }
  function posaMat(r) { fab = r.fab; mat = r.mat; pag = 0; var fn = (fabs.filter(function (x) { return String(x.c) === String(fab); })[0] || {}).r || '';
    $('obfabnom').textContent = fn ? (es ? 'Fabricante: ' : 'Fabricant: ') + fn : ''; pintaMat(); }
  // ---- Matèries (botons) ----
  function pintaMat() { var g = $('obgraella'); g.innerHTML = '';
    mat.slice(pag * PER, pag * PER + PER).forEach(function (m) { var b = document.createElement('button'); b.type = 'button'; b.textContent = m.d; b.dataset.a = m.a; b.dataset.n = m.n; b.dataset.env = m.env || 0; g.appendChild(b); });
    $('obmes').disabled = (pag + 1) * PER >= mat.length; $('obant').disabled = pag === 0; }
  $('obmes').addEventListener('click', function () { if ((pag + 1) * PER < mat.length) { pag++; pintaMat(); } });
  $('obant').addEventListener('click', function () { if (pag > 0) { pag--; pintaMat(); } });
  $('obgraella').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return;
    var q = num(qua || '1') * (neg ? -1 : 1), env = num(b.dataset.env);
    linies.push({ a: +b.dataset.a, n: +b.dataset.n, d: b.textContent, env: env, uni: env ? q : 0, can: env ? q * env : q });
    qua = ''; neg = false; sel = linies.length - 1; pintaLinies(); mostra(); });
  // ---- Línies i teclat ----
  function pintaLinies() { var tb = $('oblins'); tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === sel) tr.className = 'on';
      [l.a + '/' + l.n, l.d, q3(l.uni), q3(l.env), q3(l.can)].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j > 1) td.className = 'n'; tr.appendChild(td); }); tb.appendChild(tr); });
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  function mostra() { $('obqua').textContent = (neg ? '-' : '') + (qua || ''); $('obref').textContent = ref ? (es ? 'Ref.: ' : 'Ref.: ') + ref : ''; }
  $('oblins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; sel = +tr.dataset.i; pintaLinies(); });
  document.querySelector('.obteclat2').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (qua.length < 7) qua += k; }
    else if (k === '.') { if (qua.indexOf('.') < 0) qua = (qua || '0') + '.'; }
    else if (k === '-') neg = !neg;
    else if (k === 'C') { qua = ''; neg = false; }
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'ok') {          // canvia les caixes (o la quantitat) de la línia marcada
      var l = linies[sel]; if (l && qua) { var q = num(qua) * (neg ? -1 : 1); if (l.env) { l.uni = q; l.can = q * l.env; } else l.can = q; qua = ''; neg = false; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      window.erpPregunta(arrel.dataset.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; pintaLinies(); }); }
    else if (k === 'ref') { window.erpDemana(arrel.dataset.msgRef, ref).then(function (v) { if (v !== null && v !== undefined) { ref = String(v).trim().slice(0, 12); mostra(); } }); }
    mostra(); });
  // ---- Acceptar / Sortir ----
  $('obdesar').addEventListener('click', function () {
    if (!prov) { triaProv(); return; } if (!linies.length) return;
    window.erpPregunta(arrel.dataset.msgDesar).then(function (si) { if (!si) return;
      post('', { dades: JSON.stringify({ prov: prov.c, fab: fab, fec: $('obfec').value, fecf: $('obfecf').value, serie: $('obserie').value, ref: ref, ls: linies.map(function (l) { return { a: l.a, n: l.n, uni: l.uni, can: l.can }; }) }) })
        .then(function (d) { if (d.error) { avis(d.error, true); return; } location = 'obcompra.php?t=' + arrel.dataset.t + '&desat=' + encodeURIComponent(d.msg); })
        .catch(function () { avis(es ? 'No se ha podido grabar.' : 'No s\'ha pogut desar.', true); });
    });
  });
  $('obsortir').addEventListener('click', function () {
    var torna = function () { location = 'obcompra.php?t=' + arrel.dataset.t; };
    if (linies.length) window.erpPregunta(arrel.dataset.msgSurt).then(function (si) { if (si) torna(); }); else torna();
  });
  var u = new URLSearchParams(location.search); if (u.get('desat')) avis(u.get('desat'));
  mostra(); pintaMat();
})();
