// Fabricació del mode obrador (obfab.php), com la pantalla de Fabricació del FACWIN:
// 1) llista (NUM., DATA, REFERÈNCIA, FÓRMULA, DOC.) i matèries · 2) NOU / MODIFICAR: fórmula, masses i matèries · ACABAR: peces fabricades · PRODUCCIÓ: el gastat del dia.
(function () {
  'use strict';
  var arrel = document.getElementById('obf'); if (!arrel) return;
  var $ = function (id) { return document.getElementById(id); }, es = document.documentElement.lang === 'es', D = arrel.dataset;
  var docs = [], docSel = -1, tots = false;
  var fab = null, linies = [], sel = -1, buf = '', canvis = false;      // fab: {k, c (fórmula), d, m (masses)}
  var forms = null, grups = [], grupSel = null, pag = 0, PAG = 25;
  // Obrador (proveïdor d'obrador) triat amb icones; es recorda en aquest aparell
  // l'obrador es tria EN ENTRAR a l'Obrador (D.obses = 1): llavors no es demana ni es pot canviar aquí
  var OBS = JSON.parse(D.obs || '[]'), OBSES = D.obses === '1', ob = 0;
  if (OBSES) ob = +D.obdef || 0;
  else { try { ob = +localStorage.getItem('erp_fab_ob') || 0; } catch (e) {} if (!OBS.some(function (o) { return o.c === ob; })) ob = +D.obdef || 0; }
  function nomOb(c) { var o = OBS.filter(function (x) { return x.c === c; })[0];
    return o ? o.d + (o.alm ? ' · ' + (es ? 'Almacén ' : 'Magatzem ') + o.alm + (o.almd ? ' ' + o.almd : '') : '') : (c ? '#' + c : ''); }
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function eur(x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ','); }
  function q3(x) { return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : '0'; }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function vista(v) { arrel.classList.toggle('inici', v === 'inici'); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades || {}).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obfab.php' + (f ? '?f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { top.location = 'login.php'; return '{}'; } return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { return { error: t || 'Error' }; } }, function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; }); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v; if (cls) c.className = cls; tr.appendChild(c); return c; }
  function buit(tb, n, txt) { var tr = document.createElement('tr'); td(tr, txt).colSpan = n; tb.appendChild(tr); }
  function dma(f) { return f ? f.split('-').reverse().join('/') : ''; }
  function pregunta(t) { return window.erpPregunta ? window.erpPregunta(t) : Promise.resolve(confirm(t)); }
  function demana(t, v) { return window.erpDemana ? window.erpDemana(t, v) : Promise.resolve(prompt(t, v)); }

  // ============ 1) Llista ============
  function carrega() { return post('llista', { tots: tots ? 1 : '' }).then(function (d) { if (d.error) { avis(d.error, true); return; } docs = d.docs || []; if (docSel < 0 || docSel >= docs.length) docSel = docs.length - 1; pintaDocs(); }); }
  function pintaDocs() { var tb = $('fDocs'); tb.innerHTML = '';
    docs.forEach(function (x, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === docSel ? 'on ' : '') + (x.ac ? 'acabat' : '');
      td(tr, x.s + x.n); td(tr, dma(x.f)); td(tr, x.ref || ''); td(tr, (x.fd || '') + (x.h ? ' ' + D.msgHora + ' ' + x.h + ':' : '') + (+x.m && +x.m !== 1 ? ' ×' + q3(+x.m) : '') + (x.ac ? ' ✔' : '')); td(tr, x.kc || ''); tb.appendChild(tr); });
    if (!docs.length) buit(tb, 5, es ? 'Ninguna fabricación.' : 'Cap fabricació.');
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' }); materies(); }
  function materies() { var tb = $('fDocMat'); tb.innerHTML = ''; var x = docs[docSel]; if (!x) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error || docs[docSel] !== x) return;
      d.mat.forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.a); td(tr, l.d); td(tr, +l.uni ? q3(num(l.uni)) : '', 'n'); td(tr, +l.env ? q3(num(l.env)) : '', 'n'); td(tr, q3(num(l.can)), 'n'); tb.appendChild(tr); });
      if (d.prod.length) { var tr = document.createElement('tr'); td(tr, '').className = ''; td(tr, (es ? 'FABRICADO: ' : 'FABRICAT: ') + d.prod.map(function (p) { return q3(num(p.can)) + ' ' + p.d; }).join(' · ')).colSpan = 4; tr.className = 'acabat'; tb.appendChild(tr); } }); }
  $('fDocs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; docSel = +tr.dataset.i; pintaDocs(); });
  $('fDocs').addEventListener('dblclick', function () { modificar(); });
  $('fAmunt').addEventListener('click', function () { if (docSel > 0) { docSel--; pintaDocs(); } });
  $('fAvall').addEventListener('click', function () { if (docSel < docs.length - 1) { docSel++; pintaDocs(); } });
  $('fTots').addEventListener('click', function () { tots = !tots; this.classList.toggle('on', tots); docSel = -1; carrega(); });
  $('fBusca').addEventListener('click', function () { demana(D.msgBusca, '').then(function (v) { v = String(v || '').trim().toUpperCase(); if (!v) return;
    var i = docs.findIndex(function (x) { return String(x.n) === v || (x.s + x.n) === v; }); if (i >= 0) { docSel = i; pintaDocs(); } else avis(D.msgNohi, true); }); });
  $('fEsb').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    pregunta(D.msgEsb.replace('%s', x.s + x.n)).then(function (si) { if (!si) return;
      post('esborrar', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); carrega(); }); }); });
  $('fFor').addEventListener('click', function () { var x = docs[docSel]; location = 'formula.php' + (x && x.fc ? '?c=' + encodeURIComponent(x.fc) : ''); });
  $('fImp').addEventListener('click', function () { window.print(); });
  $('fSortir').addEventListener('click', function () { location = 'inici.php'; });
  function nou() { fab = { k: '', c: 0, d: '', m: 1, prov: ob }; linies = []; sel = -1; canvis = false; $('fRef').value = ''; $('fDocNom').textContent = D.nou; entrada(); }
  // NOU: amb l'obrador de l'entrada; des de l'Oficina, si n'hi ha més d'un, primer es tria (amb icones)
  $('fNou').addEventListener('click', function () { if (OBSES && ob) nou(); else if (OBS.length === 1) { ob = OBS[0].c; nou(); } else triaOb(nou); });
  var despresOb = null;
  function triaOb(fer) { despresOb = fer; document.querySelectorAll('#fObrL .entusu').forEach(function (b) { b.classList.toggle('on', +b.dataset.c === ob); }); $('fObrD').showModal(); }
  $('fObrL').addEventListener('click', function (ev) { var b = ev.target.closest('.entusu'); if (!b) return; ob = +b.dataset.c;
    try { localStorage.setItem('erp_fab_ob', ob); } catch (e) {}
    $('fObrD').close(); if (fab && !fab.k) { fab.prov = ob; pintaFab(); } var f = despresOb; despresOb = null; if (f) f(); });
  $('fObrX').addEventListener('click', function () { despresOb = null; $('fObrD').close(); });
  $('fObr').addEventListener('click', function () { if (fab && !fab.k) triaOb(null); });   // una fabricació ja desada es queda amb el seu obrador
  function modificar() { var x = docs[docSel]; if (!x) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      fab = { k: x.k, c: +d.fc, d: d.fd || '', m: +d.m || 1, prov: +d.prov || 0 }; $('fRef').value = d.ref || ''; if (d.fec) $('fFec').value = d.fec;
      linies = d.mat.map(function (l) { return { a: +l.a, d: l.d, can: num(l.can), env: num(l.env), ok: 1 }; }); sel = linies.length - 1; canvis = false;
      $('fDocNom').textContent = x.s + x.n; entrada(); }); }

  // ============ 2) NOU / MODIFICAR ============
  function entrada() { vista(''); buf = ''; avis(''); pintaFab(); pintaLinies(); mostra(); carregaFormules(); }
  function pintaFab() { $('fForNom').textContent = fab && fab.c ? fab.d : D.msgTria; $('fMasN').textContent = q3(fab ? fab.m : 1);
    $('fObrNom').textContent = fab && fab.prov ? nomOb(fab.prov) : (es ? 'Elige el obrador' : "Tria l'obrador"); $('fObr').disabled = !!(fab && fab.k) || OBSES; }
  function carregaFormules() { if (forms) { pintaGrups(); pintaForms(); return; }
    post('formules').then(function (d) { if (d.error) { avis(d.error, true); return; } forms = d.f || []; grups = (d.g || []).filter(function (g) { return forms.some(function (f) { return +f.g === +g.c; }); }); pintaGrups(); pintaForms(); }); }
  function pintaGrups() { var g = $('fGrups'); g.innerHTML = '';
    [{ c: null, d: es ? 'TODAS' : 'TOTES' }].concat(grups).forEach(function (x) { var b = document.createElement('button'); b.type = 'button'; b.className = 'bt' + (grupSel === x.c ? ' on' : ''); b.dataset.g = x.c === null ? '' : x.c;
      var s = document.createElement('span'); s.className = 't'; var s2 = document.createElement('span'); s2.textContent = x.d; s.appendChild(s2); b.appendChild(s); g.appendChild(b); }); }
  function llistaForms() { var q = $('fQ').value.trim().toLowerCase();
    return (forms || []).filter(function (f) { return (grupSel === null || +f.g === +grupSel) && (!q || String(f.d).toLowerCase().indexOf(q) >= 0 || String(+f.c) === q); }); }
  function pintaForms() { var g = $('fGraella'); g.innerHTML = ''; var ls = llistaForms(), np = Math.max(1, Math.ceil(ls.length / PAG)); if (pag >= np) pag = 0;
    ls.slice(pag * PAG, pag * PAG + PAG).forEach(function (f) { var b = document.createElement('button'); b.type = 'button'; b.className = 'bt' + (fab && +fab.c === +f.c ? ' on' : ''); b.dataset.c = f.c;
      var s = document.createElement('span'); s.className = 't'; String(f.d).match(/.{1,16}(\s|$)|\S+/g).slice(0, 3).forEach(function (x) { var s2 = document.createElement('span'); s2.textContent = x.trim(); s.appendChild(s2); }); b.appendChild(s); g.appendChild(b); });
    $('fMes').disabled = np <= 1; }
  $('fGrups').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b) return; grupSel = b.dataset.g === '' ? null : +b.dataset.g; pag = 0; pintaGrups(); pintaForms(); });
  $('fQ').addEventListener('input', function () { pag = 0; pintaForms(); });
  $('fMes').addEventListener('click', function () { pag++; pintaForms(); });
  $('fGraella').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b) return; triaFormula(+b.dataset.c); });
  function triaFormula(c) {
    var fer = function () { post('formula', { c: c, m: fab.m || 1 }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      fab.c = d.c; fab.d = d.d; if (!$('fRef').value.trim()) $('fRef').value = d.d;
      linies = d.ls.map(function (l) { return { a: l.a, d: l.d, can: l.can, env: l.env, ok: l.ok }; }); sel = linies.length - 1; canvis = true; pintaFab(); pintaLinies(); pintaForms();
      var no = d.ls.filter(function (l) { return !l.ok; }).length; avis(no ? '⚠ ' + no + (es ? ' materias no están en los artículos' : ' matèries no són als articles') : '', !!no); }); };
    if (linies.length && canvis && +fab.c !== c) pregunta(es ? '¿Cambiar de fórmula? Se cambiarán las materias.' : 'Canviar de fórmula? Es canviaran les matèries.').then(function (si) { if (si) fer(); });
    else fer(); }
  // Masses: es multiplica la fórmula (amb el número del teclat)
  $('fMas').addEventListener('click', function () { var m = num(buf); if (!m) { avis(es ? 'Teclea el número de masas y toca «Masas».' : 'Tecleja el nombre de masses i toca «Masses».'); return; }
    var f = m / (fab.m || 1); fab.m = m; buf = ''; mostra(); linies.forEach(function (l) { l.can = Math.round(l.can * f * 10000) / 10000; }); canvis = true; pintaFab(); pintaLinies(); });
  function pintaLinies() { var tb = $('fLins'); tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === sel ? 'sel ' : '') + (l.ok === 0 ? 'noart' : '');
      td(tr, l.d); td(tr, l.env > 0 ? q3(Math.round(l.can / l.env * 100) / 100) : '', 'n'); td(tr, q3(l.can), 'n can'); tb.appendChild(tr); });
    if (!linies.length) buit(tb, 3, D.msgTria);
    $('fTot').textContent = linies.length + (es ? ' materias' : ' matèries');
    var on = tb.querySelector('tr.sel'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  // Amb un número teclejat, tocar la quantitat d'una matèria hi posa aquest valor
  $('fLins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; sel = +tr.dataset.i;
    var c = ev.target.closest('td'); if (buf && c && c.classList.contains('can')) { linies[sel].can = num(buf); buf = ''; canvis = true; mostra(); }
    pintaLinies(); });
  function mostra() { $('fBuf').textContent = buf || '0'; }
  arrel.querySelector('section.L .keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (buf.length < 8) buf += k; }
    else if (k === '.') { if (buf.indexOf('.') < 0) buf = (buf || '0') + '.'; }
    else if (k === 'X') buf = '';
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      pregunta(D.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; canvis = true; pintaLinies(); }); }
    mostra(); });
  // MATÈRIA: afegir-ne una a mà pel codi (amb la quantitat del teclat)
  $('fMat').addEventListener('click', function () { var q = num(buf);
    demana(D.msgCodi, '').then(function (v) { v = parseInt(v, 10); if (!v) return;
      post('art', { a: v }).then(function (d) { if (d.error) { avis(d.error, true); return; }
        linies.push({ a: d.a, d: d.d, can: q || 1, env: num(d.env), ok: 1 }); sel = linies.length - 1; buf = ''; canvis = true; mostra(); pintaLinies(); }); }); });
  function desa() { return post('', { dades: JSON.stringify({ k: fab.k, prov: fab.prov, c: fab.c, m: fab.m, ref: $('fRef').value, fec: $('fFec').value, ls: linies.map(function (l) { return { a: l.a, can: l.can }; }) }) }); }
  function tornaLlista(msg, k) { vista('inici'); carrega().then(function () { if (k) { var i = docs.findIndex(function (x) { return x.k === k; }); if (i >= 0) { docSel = i; pintaDocs(); } } if (msg) avis(msg); }); }
  $('fDesar').addEventListener('click', function () { if (!fab || !fab.c) { avis(D.msgTria, true); return; } if (!linies.length) return;
    if (!fab.k && !fab.prov) { triaOb(function () { $('fDesar').click(); }); return; }   // sense obrador: primer es tria
    var b = this; b.disabled = true;
    desa().then(function (d) { b.disabled = false; if (d.error) { avis(d.error, true); return; } canvis = false; tornaLlista(d.msg, d.k); }); });
  $('fSortirE').addEventListener('click', function () {
    if (!canvis || !linies.length || !fab.c) { tornaLlista(); return; }
    pregunta(D.msgDesar).then(function (si) {
      if (si) desa().then(function (d) { if (d.error) { avis(d.error, true); return; } canvis = false; tornaLlista(d.msg, d.k); });
      else pregunta(D.msgPerd).then(function (ok) { if (ok) tornaLlista(); }); }); });

  // ============ ACABAR: peces fabricades de cada producte de la fórmula ============
  var aca = [], acaSel = -1, acaBuf = '';
  $('fAca').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    post('productes', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      aca = d.ls.map(function (l) { return { a: +l.a, d: l.d, can: num(l.can) }; }); acaSel = aca.length ? 0 : -1; acaBuf = '';
      $('fAcaT').textContent = (es ? 'ACABAR ' : 'ACABAR ') + x.s + x.n + ' · ' + (x.fd || x.ref || ''); pintaAca(); $('fAcaD').showModal(); }); });
  function pintaAca() { var tb = $('fAcaL'); tb.innerHTML = '';
    aca.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === acaSel) tr.className = 'on'; td(tr, l.d); td(tr, l.can ? q3(l.can) : '', 'n'); tb.appendChild(tr); });
    if (!aca.length) buit(tb, 2, es ? 'Esta fórmula no tiene productos: añade uno con «Otro producto».' : 'Aquesta fórmula no té productes: afegeix-ne un amb «Altre producte».');
    $('fAcaBuf').textContent = acaBuf || '0'; }
  $('fAcaL').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; acaSel = +tr.dataset.i;
    if (acaBuf) { aca[acaSel].can = num(acaBuf); acaBuf = ''; } pintaAca(); });
  $('fAcaD').querySelector('.keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (acaBuf.length < 7) acaBuf += k; } else if (k === '.') { if (acaBuf.indexOf('.') < 0) acaBuf = (acaBuf || '0') + '.'; } else if (k === 'X') acaBuf = '';
    if (acaSel >= 0 && acaBuf !== '' && k !== 'X') aca[acaSel].can = num(acaBuf); else if (k === 'X' && acaSel >= 0) aca[acaSel].can = 0;
    pintaAca(); });
  $('fAcaArt').addEventListener('click', function () { demana(D.msgCodi, '').then(function (v) { v = parseInt(v, 10); if (!v) return;
    post('art', { a: v }).then(function (d) { if (d.error) { avis(d.error, true); return; } aca.push({ a: d.a, d: d.d, can: 0 }); acaSel = aca.length - 1; acaBuf = ''; pintaAca(); }); }); });
  $('fAcaX').addEventListener('click', function () { $('fAcaD').close(); });
  $('fAcaOk').addEventListener('click', function () { var x = docs[docSel]; if (!x) return; var b = this; b.disabled = true;
    post('acabar', { dades: JSON.stringify({ k: x.k, ls: aca.filter(function (l) { return l.can > 0; }).map(function (l) { return { a: l.a, can: l.can }; }) }) })
      .then(function (d) { b.disabled = false; if (d.error) { avis(d.error, true); return; } $('fAcaD').close(); tornaLlista(d.msg, x.k); }); });

  // ============ PRODUCCIÓ: el gastat i el fabricat del dia ============
  function resum() { var f = $('fResFec').value;
    post('resum', { fec: f }).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      [['mat', 'fResM', 'fResMt'], ['prod', 'fResP', 'fResPt']].forEach(function (x) { var tb = $(x[1]), tot = 0; tb.innerHTML = '';
        d[x[0]].forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.d); td(tr, q3(num(l.can)), 'n'); td(tr, eur(num(l.imp)) + ' €', 'n'); tb.appendChild(tr); tot += num(l.imp); });
        if (!d[x[0]].length) buit(tb, 3, es ? 'Nada este día.' : 'Res aquest dia.');
        $(x[2]).innerHTML = ''; var tf = document.createElement('tr'); td(tf, 'TOTAL'); td(tf, ''); td(tf, eur(tot) + ' €', 'n'); $(x[2]).appendChild(tf); });
      $('fResN').textContent = d.nf + (es ? (d.nf === 1 ? ' fabricación' : ' fabricaciones') : (d.nf === 1 ? ' fabricació' : ' fabricacions')); }); }
  function mouRes(n) { var x = new Date($('fResFec').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n);
    $('fResFec').value = x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); resum(); }
  $('fRes').addEventListener('click', function () { var x = docs[docSel]; if (x && x.f) $('fResFec').value = x.f; $('fResD').showModal(); resum(); });
  $('fResFec').addEventListener('change', resum);
  $('fResAnt').addEventListener('click', function () { mouRes(-1); }); $('fResSeg').addEventListener('click', function () { mouRes(1); });
  $('fResX').addEventListener('click', function () { $('fResD').close(); });

  // MODIFICAR: amb doble clic a la llista (com FACWIN obre el document)
  carrega();
})();
