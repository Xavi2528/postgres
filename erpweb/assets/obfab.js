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
  function vista(v) { arrel.classList.toggle('inici', v === 'inici'); arrel.classList.toggle('acabar', v === 'acabar'); }   // inici = llista · '' = NOU · acabar = PECES
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades || {}).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obfab.php' + (f ? '?f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; return '{}'; } return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { return { error: t || 'Error' }; } }, function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; }); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v; if (cls) c.className = cls; tr.appendChild(c); return c; }
  function buit(tb, n, txt) { var tr = document.createElement('tr'); td(tr, txt).colSpan = n; tb.appendChild(tr); }
  function dma(f) { return f ? f.split('-').reverse().join('/') : ''; }
  function pregunta(t) { return window.erpPregunta ? window.erpPregunta(t) : Promise.resolve(confirm(t)); }
  function demana(t, v) { return window.erpDemana ? window.erpDemana(t, v) : Promise.resolve(prompt(t, v)); }

  // ============ 1) Llista ============
  var anyPreg = false;   // 2.790: un sol cop, les fabricacions del 31 de desembre sense acabar
  function carrega(vell) { return post('llista', { tots: tots ? 1 : '', vell: vell === true ? 1 : '' }).then(function (d) { if (d.error) { avis(d.error, true); return; }
    if (d.altre && !anyPreg) { anyPreg = true; pregunta(es ? 'Hay ' + d.altre.n + ' fabricaciones del ' + d.altre.y + ' sin acabar. ¿Verlas?' : 'Hi ha ' + d.altre.n + ' fabricacions del ' + d.altre.y + ' sense acabar. Les vols veure?').then(function (si) { if (si) carrega(true); }); }
    docs = d.docs || []; if (docSel < 0 || docSel >= docs.length) docSel = docs.length - 1; pintaDocs(); }); }
  // Cada fabricació és una ICONA (com els encàrrecs del display): pendent = VERD, acabada = VERMELL ✔ (i només surt amb TOTS); al costat, els productes i les matèries
  function perPesar(x) { return x && +x.nmat > 0 && +x.npes < +x.nmat; }   // (2.20) encara hi ha matèries sense pesar (no en verd)
  function pintaDocs() { var g = $('fDocs'); g.innerHTML = '';
    docs.forEach(function (x, i) { var kg = +x.t > 0 ? +x.m * +x.t : 0;
      var b = document.createElement('button'); b.type = 'button'; b.dataset.i = i; b.className = 'fico' + (x.ac ? ' ac' : '') + (i === docSel ? ' on' : '');   // (l'usuari, 2.17) VERD mentre no està ACABADA; VERMELL acabada (sense taronja)
      b.title = (x.ref || '') + ' · ' + dma(x.f) + (x.kc ? ' · DOC. ' + x.kc : '');
      [['fn', x.s + x.n], ['fh', dma(x.f).slice(0, 5) + (x.h ? ' · ' + x.h : '')], ['ff', x.fd || x.ref || ''], ['fk', kg ? q3(Math.round(kg * 10) / 10) + ' kg' : (+x.m ? '×' + q3(+x.m) : '')],
       ['fe', x.ac ? (x.tc ? '🔒 ' : '✔ ') + q3(Math.round(num(x.pq) * 1000) / 1000) + (es ? ' pzs.' : ' peces') : perPesar(x) ? (es ? 'PESANDO ' : 'PESANT ') + (+x.npes) + '/' + (+x.nmat) : x.ini ? (es ? 'EN CURSO' : 'EN CURS') + (num(x.pq) > 0 ? ' · ' + q3(Math.round(num(x.pq) * 1000) / 1000) : '') : (es ? 'PENDIENTE' : 'PENDENT')]]
        .forEach(function (p) { var s = document.createElement('span'); s.className = p[0]; s.textContent = p[1]; b.appendChild(s); });
      g.appendChild(b); });
    if (!docs.length) { var p = document.createElement('p'); p.className = 'mut'; p.style.padding = '8px'; p.textContent = es ? 'Ninguna fabricación.' : 'Cap fabricació.'; g.appendChild(p); }
    var on = g.querySelector('.fico.on'); if (on) on.scrollIntoView({ block: 'nearest' }); detallDoc(); }
  // Al costat: els PRODUCTES de la fórmula (amb les peces fetes) i, a sota, les MATÈRIES
  // (2.19) si el detall es demana dues vegades seguides (p. ex. en desar), NOMÉS es pinta la darrera resposta (abans se sumaven: tot sortia dues vegades)
  var detId = 0;
  var detLin = [], etSel = -1;   // 2.187: les línies fabricades del document triat (per a IMPRIMIR ETIQUETA) · 2.190: la línia tocada
  // 2.190 (l'usuari: «solo el artículo seleccionado»): es toca l'article de la llista (fabricació acabada) i IMPRIMIR ETIQUETA fa només aquest
  document.addEventListener('click', function (ev) { var tr = ev.target.closest && ev.target.closest('#fDocProd tr[data-li]'); if (!tr || $('fEtiq').hidden) return;
    etSel = +tr.dataset.li; $('fDocProd').querySelectorAll('tr').forEach(function (r) { r.style.background = r === tr ? '#ffe3b0' : ''; r.style.outline = r === tr ? '3px solid #e09a00' : ''; }); });
  function detallDoc() { var tp = $('fDocProd'), tm = $('fDocMat'), id = ++detId; tp.innerHTML = ''; tm.innerHTML = ''; var x = docs[docSel];
    detLin = []; $('fEtiq').hidden = true;
    $('fDetT').textContent = x ? (x.s + x.n + ' · ' + (x.ref || x.fd || '') + (x.kc ? ' · DOC. ' + x.kc : '')) : ''; if (!x) return;
    post('productes', { k: x.k }).then(function (d) { if (d.error || docs[docSel] !== x || id !== detId) return;
      tp.innerHTML = '';
      detLin = d.lin || []; $('fEtiq').hidden = !((x.ac || x.tc) && detLin.length);   // 2.187: només amb la fabricació ACABADA
      // (l'usuari) només el FABRICAT, línia a línia (cada una és un codi de barres): ni els productes a zero ni la llista de la fórmula
      etSel = -1;
      (d.lin || []).forEach(function (l, li) { var tr = document.createElement('tr'); tr.dataset.li = li; if (x.ac || x.tc) tr.style.cursor = 'pointer'; var c = td(tr, l.d + (l.en ? ' · ' + (num(l.n) !== 1 ? q3(num(l.n)) + ' × ' : '') + l.en : ''));
        if (l.lot || l.tn) { var s = document.createElement('small'); s.className = 'alot'; s.textContent = (l.lot ? (es ? 'Lote ' : 'Lot ') + l.lot : '') + (l.tn ? ' · 👤 ' + l.tn : ''); c.appendChild(s); }
        td(tr, q3(num(l.can)), 'n'); tp.appendChild(tr); });
      if (!(d.lin || []).length) buit(tp, 2, es ? 'Todavía no se ha fabricado nada: toca el icono para poner las piezas.' : 'Encara no s\'ha fabricat res: toca la icona per posar-hi les peces.');
      // 2.358: la fabricació pendent diu quantes peces i llaunes s'han de fer (productes de pes)
      if (!x.ac && !x.tc && +x.t > 0) pecesDe(x.fc).then(function (pr) { if (docs[docSel] !== x || id !== detId) return;
        textPeces(pr, +x.m * +x.t).forEach(function (t) { var tr = document.createElement('tr'), c = td(tr, (es ? 'A hacer: ' : 'A fer: ') + t); c.colSpan = 2; c.className = 'fpeces'; tp.insertBefore(tr, tp.firstChild); }); }); });
    if (tm.closest('[hidden]')) return;                               // (l'usuari) les matèries ja no es veuen
    post('linies', { k: x.k }).then(function (d) { if (d.error || docs[docSel] !== x || id !== detId) return; tm.innerHTML = '';
      d.mat.forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.a); td(tr, l.d); td(tr, +l.uni ? q3(num(l.uni)) : '', 'n'); td(tr, +l.env ? q3(num(l.env)) : '', 'n'); td(tr, q3(num(l.can)), 'n'); tm.appendChild(tr); }); }); }
  // Tocar la icona: es tria i es demanen les peces de cada producte de la fórmula (ACABAR)
  $('fDocs').addEventListener('click', function (ev) { var b = ev.target.closest('.fico'); if (!b) return; docSel = +b.dataset.i; var x = docs[docSel];
    if (x.ac || x.tc) { pintaDocs(); return; }                        // (l'usuari) ACABADA (vermella) o tancada: només es veuen els seus articles
    if (perPesar(x)) { pintaDocs(); modificar(); return; }           // (2.20) falten matèries per pesar: es continua pesant (no es pot començar a fabricar)
    pintaDocs(); obreAcabar(); });
  $('fModi').addEventListener('click', function () { modificar(); });
  // (l'usuari) TANCAR l'albarà: queda blocat (només consulta); abans es demana
  function tancat(x) { if (x && x.tc) { avis(es ? 'Albarán cerrado: solo consulta.' : 'Albarà tancat: només consulta.', true); return true; } return false; }
  // (l'usuari, 2.15) ACABADA (vermella) = BLOCADA DEL TOT: ni acabar, ni modificar, ni esborrar
  function blocada(x) { if (x && x.ac) { avis(es ? 'Fabricación acabada: bloqueada, solo consulta.' : 'Fabricació acabada: blocada, només consulta.', true); return true; } return tancat(x); }
  $('fTanc').addEventListener('click', function () { var x = docs[docSel]; if (!x || tancat(x)) return;
    if (!x.ac) { avis(es ? 'Primero hay que ACABAR (poner las piezas).' : "Primer s'ha d'ACABAR (posar les peces).", true); return; }
    pregunta(es ? '¿Cerrar el albarán ' + x.s + x.n + '? Quedará bloqueado: solo consulta.' : "Tancar l'albarà " + x.s + x.n + '? Quedarà blocat: només consulta.').then(function (si) { if (!si) return;
      post('tancar', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); carrega(); }); }); });
  $('fAmunt').addEventListener('click', function () { if (docSel > 0) { docSel--; pintaDocs(); } });
  $('fAvall').addEventListener('click', function () { if (docSel < docs.length - 1) { docSel++; pintaDocs(); } });
  $('fTots').addEventListener('click', function () { tots = !tots; this.classList.toggle('on', tots); docSel = -1; carrega(); });
  $('fBusca').addEventListener('click', function () { demana(D.msgBusca, '').then(function (v) { v = String(v || '').trim().toUpperCase(); if (!v) return;
    var i = docs.findIndex(function (x) { return String(x.n) === v || (x.s + x.n) === v; }); if (i >= 0) { docSel = i; pintaDocs(); } else avis(D.msgNohi, true); }); });
  $('fEsb').addEventListener('click', function () { var x = docs[docSel]; if (!x || blocada(x)) return;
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
    $('fObrD').close(); if (fab && !fab.k) { fab.prov = ob; pintaFab(); estatSacs(); } var f = despresOb; despresOb = null; if (f) f(); });
  $('fObrX').addEventListener('click', function () { despresOb = null; $('fObrD').close(); });
  $('fObr').addEventListener('click', function () { if (fab && !fab.k) triaOb(null); });   // una fabricació ja desada es queda amb el seu obrador
  function modificar() { var x = docs[docSel]; if (!x || blocada(x)) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      fab = { k: x.k, c: +d.fc, d: d.fd || '', m: +d.m || 1, t: num(d.t), prov: +d.prov || 0 }; $('fRef').value = d.ref || ''; if (d.fec) $('fFec').value = d.fec;
      // (2.20) es continua on es va deixar: les línies ja pesades surten en verd (amb qui i quan)
      linies = d.mat.map(function (l) { return { a: +l.a, d: l.d, can: num(l.can), env: num(l.env), ok: 1, pes: +l.pes ? 1 : 0, t: +l.t || 0, ts: l.ts || '' }; }); sel = -1; canvis = false;
      $('fDocNom').textContent = x.s + x.n; mode = 'mat'; pag = 0; entrada(); }); }

  // ============ 2) NOU / MODIFICAR ============
  // Dreta: FÓRMULES (primer el grup i després les fórmules; en triar-ne una es demana la quantitat a fabricar) o MATÈRIES (botons de la pantalla de compra).
  // Esquerra: PREPARAR, com un tiquet: tocar una línia = pesada i validada (verd); amb una línia triada, un botó de matèria la CANVIA (si no n'hi ha).
  var mode = 'for', grupMat = null, MAT = window.FAB_MAT || { g: [], b: {} };
  // 2.628: SACS. Botó LLEGIR SAC (o el lector, sense tocar res): el sac queda actiu i l'anterior acabat; sota cada matèria, el lot d'on sortirà
  var sacs = {}, t0 = 0;   // sacs: article → {lot, cad, resta} o {cal}; t0: quan s'ha començat a pesar
  var SAC = F360lot.sac({ post: function (f, d) { return post('sac_' + f, d); }, avis: avis, fet: function () { estatSacs(); }, obr: function () { return (fab && fab.prov) || ob || 0; } });
  function estatSacs() { var f = fab; if (!f || !linies.length) return; post('sac_estat', { ob: f.prov || ob || 0, arts: linies.map(function (l) { return l.a; }).join(',') }).then(function (d) { if (d.error || fab !== f) return; sacs = d.e || {}; pintaLinies(); }); }
  SAC.escolta(function () { return !arrel.classList.contains('inici') && !arrel.classList.contains('acabar'); });
  $('fLot').addEventListener('click', function () { if (!((fab && fab.prov) || ob)) { triaOb(function () { SAC.finestra(); }); return; } SAC.finestra(); });
  $('fTraz').addEventListener('click', function () { var x = docs[docSel]; if (!x) return; var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = 'traca_imp.php?y=' + D.any + '&q=' + encodeURIComponent(x.k); a.dataset.titol = (es ? 'Trazabilidad ' : 'Traçabilitat ') + x.s + x.n; document.body.appendChild(a); a.click(); a.remove(); });
  function peuSac(c, l) { var s = sacs[l.a]; if (!s || (!('resta' in s) && !+s.cal)) return; var e = document.createElement('small'), hi = 'resta' in s; e.className = 'slot' + (!hi || !s.lot ? ' fa' : '');
    e.textContent = hi ? (s.lot ? (es ? 'Lote ' : 'Lot ') + s.lot : (es ? 'Saco SIN LOTE' : 'Sac SENSE LOT')) + (s.cad ? ' · cad. ' + F360lot.dma(s.cad) : '') + (es ? ' · quedan ' : ' · queden ') + F360lot.q3(s.resta) : (es ? 'Sin saco activo' : 'Sense sac actiu'); c.appendChild(e); }
  function kgFab() { return fab && fab.c ? (fab.t > 0 ? fab.m * fab.t : fab.m) : 0; }
  function entrada() { t0 = Date.now(); sacs = {}; estatSacs(); vista(''); buf = ''; avis(''); if (!fab.c) { mode = 'for'; grupSel = null; $('fQ').value = ''; } pag = 0; pintaFab(); pintaLinies(); mostra(); carregaFormules(); }
  // 2.358 (l'usuari: «si demanem 1 kg, l'article pesa 25 grams: seran 40 unitats, i a l'ordre de fabricació posarà que 40 unitats són 1,25 llaunes»):
  // els productes de pes de la fórmula (fitxa › Pes) amb el seu envàs: kg → peces → llaunes
  var pecesF = {};
  function pecesDe(c) { c = +c; if (!c) return Promise.resolve([]); if (pecesF[c]) return Promise.resolve(pecesF[c]);
    return post('peces', { c: c }).then(function (d) { pecesF[c] = (d && d.pr) || []; return pecesF[c]; }).catch(function () { return []; }); }
  function textPeces(pr, kg) { return pr.map(function (p) { if (!(kg > 0) || !(+p.pw > 0)) return ''; var u = Math.ceil(Math.round(kg / +p.pw * 1000) / 1000);
    return p.d + ': ' + q3(u) + (es ? ' uds.' : ' u.') + (+p.ec > 0 ? ' = ' + q3(Math.round(u / +p.ec * 100) / 100) + ' ' + (p.en || (es ? 'latas' : 'llaunes')) : ''); }).filter(Boolean); }
  function pintaPeces(el, c, kg) { pecesDe(c).then(function (pr) { var t = textPeces(pr, kg); el.innerHTML = ''; t.forEach(function (x) { var d = document.createElement('div'); d.textContent = x; el.appendChild(d); }); el.hidden = !t.length; }); }
  function pintaFab() { $('fForNom').textContent = fab && fab.c ? fab.d : D.msgTria;
    if (fab && fab.c && fab.t > 0) pintaPeces($('fPeces'), fab.c, kgFab()); else $('fPeces').hidden = true;
    $('fMasN').textContent = fab && fab.c ? q3(Math.round(kgFab() * 1000) / 1000) + (fab.t > 0 ? ' kg' : '') : '—';
    $('fObrNom').textContent = fab && fab.prov ? nomOb(fab.prov) : (es ? 'Elige el obrador' : "Tria l'obrador"); $('fObr').disabled = !!(fab && fab.k) || OBSES; }
  function carregaFormules() { if (forms) { pintaDreta(); return; }
    post('formules').then(function (d) { if (d.error) { avis(d.error, true); return; } forms = d.f || []; grups = (d.g || []).filter(function (g) { return forms.some(function (f) { return +f.g === +g.c; }); }); pintaDreta(); }); }
  function boto(txt, cls, data) { var b = document.createElement('button'); b.type = 'button'; b.className = 'bt' + (cls ? ' ' + cls : '');
    Object.keys(data || {}).forEach(function (k) { b.dataset[k] = data[k]; });
    var s = document.createElement('span'); s.className = 't';
    (Array.isArray(txt) ? txt : (String(txt).match(/.{1,16}(\s|$)|\S+/g) || [String(txt)])).filter(Boolean).slice(0, 3).forEach(function (x) { var s2 = document.createElement('span'); s2.textContent = String(x).trim(); s.appendChild(s2); });
    b.appendChild(s); return b; }
  function pintaDreta() {
    $('fModeT').textContent = mode === 'for' ? (es ? 'FÓRMULAS' : 'FÓRMULES') : (es ? 'MATERIAS' : 'MATÈRIES');
    $('fModeB').textContent = mode === 'for' ? (es ? 'MATERIAS' : 'MATÈRIES') : (es ? 'FÓRMULAS' : 'FÓRMULES');
    $('fQ').parentNode.hidden = mode !== 'for';
    if (mode === 'for') pintaFormules(); else pintaMateries(); }
  function senseGrup(f) { return !grups.some(function (x) { return +x.c === +f.g; }); }
  function pintaFormules() { var g = $('fGraella'), q = $('fQ').value.trim().toLowerCase(); g.innerHTML = ''; $('fGrups').hidden = true; if (!forms) return;
    if (grupSel === null && !q && grups.length) {          // 1r: els GRUPS
      grups.forEach(function (x) { g.appendChild(boto(x.d, 'grup', { g: x.c })); });
      if (forms.some(senseGrup)) g.appendChild(boto(es ? 'OTRAS' : 'ALTRES', 'grup', { g: 0 }));
      $('fMes').disabled = true; return; }
    var ls = forms.filter(function (f) { return q ? (String(f.d).toLowerCase().indexOf(q) >= 0 || String(+f.c) === q) : (grupSel === null || (grupSel === 0 ? senseGrup(f) : +f.g === +grupSel)); });
    var per = grups.length ? PAG - 1 : PAG, np = Math.max(1, Math.ceil(ls.length / per)); if (pag >= np) pag = 0;
    if (grups.length) g.appendChild(boto(es ? '◀ GRUPOS' : '◀ GRUPS', 'torna', { torna: 1 }));
    ls.slice(pag * per, pag * per + per).forEach(function (f) { g.appendChild(boto(f.d, fab && +fab.c === +f.c ? 'on' : '', { c: f.c })); });   // 2n: les FÓRMULES del grup
    $('fMes').disabled = np <= 1; }
  function pintaMateries() { var gr = $('fGrups'), g = $('fGraella'); gr.hidden = false; gr.innerHTML = ''; g.innerHTML = '';
    if (!MAT.g.length) { var p = document.createElement('p'); p.className = 'mut'; p.style.padding = '10px'; p.textContent = D.msgNomat; g.appendChild(p); $('fMes').disabled = true; return; }
    if (grupMat === null || !MAT.b[grupMat]) grupMat = MAT.g[0].g;
    MAT.g.forEach(function (x) { gr.appendChild(boto([x.d], grupMat === x.g ? 'on' : '', { mg: x.g })); });
    var bs = MAT.b[grupMat] || [], np = bs.reduce(function (m, b) { return Math.max(m, b.p); }, 1); if (pag >= np) pag = 0;
    var cel = [], maxo = 25; bs.filter(function (b) { return b.p === pag + 1; }).forEach(function (b) { cel[b.o] = b; maxo = Math.max(maxo, b.o); });
    for (var i = 1; i <= maxo; i++) { var b = cel[i];
      if (!b || !b.a) { var e = document.createElement('button'); e.type = 'button'; e.className = 'bt flat'; e.disabled = true; g.appendChild(e); continue; }
      g.appendChild(boto([b.d, b.d1, b.d2].filter(Boolean), '', { a: b.a })); }
    $('fMes').disabled = np <= 1; }
  $('fGraella').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b || b.disabled) return;
    if (mode === 'for') {
      if (b.dataset.torna) { grupSel = null; $('fQ').value = ''; pag = 0; pintaDreta(); return; }
      if (b.dataset.g !== undefined) { grupSel = +b.dataset.g; pag = 0; pintaDreta(); return; }
      if (b.dataset.c) triaFormula(+b.dataset.c); return; }
    if (b.dataset.a) materia(+b.dataset.a); });
  $('fGrups').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b || mode !== 'mat') return; grupMat = +b.dataset.mg; pag = 0; pintaDreta(); });
  $('fQ').addEventListener('input', function () { pag = 0; pintaDreta(); });
  $('fMes').addEventListener('click', function () { pag++; pintaDreta(); });
  $('fMode').addEventListener('click', function () { mode = mode === 'for' ? 'mat' : 'for'; pag = 0; pintaDreta(); });

  // QUANTITAT A FABRICAR: en triar la fórmula (kg de massa; ×1 ×2... = masses senceres). Amb «A fabricar» es pot canviar després.
  var qtF = null, qtBuf = '';
  function obreQt(f) { qtF = f; qtBuf = ''; $('fQtT').textContent = f.d + ' · ' + (es ? 'cantidad a fabricar' : 'quantitat a fabricar');
    $('fQtInfo').textContent = +f.t > 0 ? (es ? '1 masa = ' : '1 massa = ') + q3(+f.t) + ' kg' : (es ? 'Esta fórmula no tiene total: la cantidad son masas.' : 'Aquesta fórmula no té total: la quantitat són masses.');
    $('fQtBuf').textContent = '0'; $('fQtPeces').hidden = true; $('fQtD').showModal(); }
  function qtPeces() { if (qtF && +qtF.t > 0) pintaPeces($('fQtPeces'), qtF.c, num(qtBuf)); }
  function triaFormula(c) { var f = (forms || []).filter(function (x) { return +x.c === c; })[0]; if (!f) return;
    if (linies.length && canvis && fab.c && +fab.c !== c) pregunta(es ? '¿Cambiar de fórmula? Se cambiarán las materias.' : 'Canviar de fórmula? Es canviaran les matèries.').then(function (si) { if (si) obreQt(f); });
    else obreQt(f); }
  $('fMas').addEventListener('click', function () { if (!fab || !fab.c) { avis(D.msgTria, true); return; } var f = (forms || []).filter(function (x) { return +x.c === +fab.c; })[0] || { c: fab.c, d: fab.d, t: fab.t }; obreQt(f); });
  $('fQtD').querySelector('.keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (qtBuf.length < 8) qtBuf += k; } else if (k === '.') { if (qtBuf.indexOf('.') < 0) qtBuf = (qtBuf || '0') + '.'; } else if (k === 'X') qtBuf = '';
    $('fQtBuf').textContent = (qtBuf || '0').replace('.', ','); qtPeces(); });
  $('fQtD').querySelector('.fqmas').addEventListener('click', function (ev) { var b = ev.target.closest('[data-x]'); if (!b || !qtF) return; var x = +b.dataset.x;
    qtBuf = String(+qtF.t > 0 ? Math.round(x * qtF.t * 1000) / 1000 : x); $('fQtBuf').textContent = qtBuf.replace('.', ','); qtPeces(); });
  $('fQtX').addEventListener('click', function () { $('fQtD').close(); });
  $('fQtOk').addEventListener('click', function () { var q = num(qtBuf); if (!(q > 0) || !qtF) return; var f = qtF, m = +f.t > 0 ? q / +f.t : q; $('fQtD').close();
    if (fab.c && +fab.c === +f.c && linies.length) {        // mateixa fórmula: es reescalen les línies (es mantenen els canvis de matèria)
      var r = m / (fab.m || 1); linies.forEach(function (l) { l.can = Math.round(l.can * r * 10000) / 10000; l.pes = 0; }); fab.m = m; canvis = true; pintaFab(); pintaLinies(); return; }
    post('formula', { c: f.c, m: m }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      fab.c = d.c; fab.d = d.d; fab.m = m; fab.t = +f.t || 0; $('fRef').value = d.d;
      linies = d.ls.map(function (l) { return { a: l.a, d: l.d, can: l.can, env: l.env, ok: l.ok, pes: 0 }; }); sel = -1; canvis = true; estatSacs();
      mode = 'mat'; pag = 0; pintaFab(); pintaLinies(); pintaDreta();      // al costat, les matèries (pantalla de l'obrador)
      var no = d.ls.filter(function (l) { return !l.ok; }).length; avis(no ? '⚠ ' + no + (es ? ' materias no están en los artículos' : ' matèries no són als articles') : '', !!no); }); });

  // PREPARAR
  function pintaLinies() { var tb = $('fLins'), np = 0; tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === sel ? 'sel ' : '') + (l.pes ? 'pes ' : '') + (l.ok === 0 ? 'noart' : '');
      td(tr, '', 'ok'); peuSac(td(tr, l.d), l); td(tr, l.env > 0 ? q3(Math.round(l.can / l.env * 100) / 100) : '', 'n'); td(tr, q3(Math.round(l.can * 1000) / 1000), 'n can'); tb.appendChild(tr); if (l.pes) np++; });
    if (!linies.length) buit(tb, 4, D.msgTria);
    $('fTot').textContent = linies.length ? np + ' / ' + linies.length + (es ? ' pesadas' : ' pesades') : '';
    $('fBand').classList.toggle('tot', linies.length > 0 && np === linies.length);
    var on = tb.querySelector('tr.sel'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  // tocar una línia: pesada i validada (verd) — i queda triada per canviar-ne la matèria; amb un número teclejat, tocar la QUANT. la canvia
  $('fLins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; var i = +tr.dataset.i, c = ev.target.closest('td');
    if (buf && c && c.classList.contains('can')) { linies[i].can = num(buf); buf = ''; sel = i; canvis = true; mostra(); pintaLinies(); return; }
    linies[i].pes = linies[i].pes ? 0 : 1; linies[i].ts = linies[i].pes ? segell() : ''; linies[i].t = 0; sel = i; canvis = true; pintaLinies(); });   // (2.20) el MINUT en què s'ha pesat
  // tocar la línia del total: totes validades (o cap)
  $('fBand').addEventListener('click', function () { if (!linies.length) return; var tot = linies.every(function (l) { return l.pes; }), ara = segell(); linies.forEach(function (l) { var era = l.pes; l.pes = tot ? 0 : 1; if (!l.pes || !era) { l.ts = l.pes ? ara : ''; l.t = 0; } }); canvis = true; pintaLinies(); });
  // botó de matèria: amb una línia triada, la CANVIA (no n'hi ha); sense, l'AFEGEIX (amb la quantitat del teclat)
  function materia(a) {
    post('art', { a: a }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      if (sel >= 0 && linies[sel]) { var l = linies[sel]; if (l.a === d.a) return;
        pregunta(D.msgCanvi.replace('%s', l.d).replace('%n', d.d)).then(function (si) { if (!si) return;
          linies[sel] = { a: d.a, d: d.d, can: l.can, env: num(d.env), ok: 1, pes: 0 }; canvis = true; pintaLinies(); estatSacs(); avis((es ? 'Cambiada: ' : 'Canviada: ') + l.d + ' → ' + d.d); }); return; }
      linies.push({ a: d.a, d: d.d, can: num(buf), env: num(d.env), ok: 1, pes: 0 }); sel = linies.length - 1; buf = ''; canvis = true; mostra(); pintaLinies(); estatSacs(); }); }
  function mostra() { $('fBuf').textContent = buf || '0'; }
  arrel.querySelector('section.L .keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (buf.length < 8) buf += k; }
    else if (k === '.') { if (buf.indexOf('.') < 0) buf = (buf || '0') + '.'; }
    else if (k === 'X') { buf = ''; if (!buf) { sel = -1; pintaLinies(); } }
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      pregunta(D.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = -1; canvis = true; pintaLinies(); }); }
    mostra(); });
  function desa() { return post('', { dades: JSON.stringify({ seg: t0 ? Math.round((Date.now() - t0) / 1000) : 0, k: fab.k, prov: fab.prov, c: fab.c, m: fab.m, treb: fab.treb || 0, ref: $('fRef').value, fec: $('fFec').value, ls:linies.map(function (l) { return { a: l.a, can: l.can, pes: l.pes ? 1 : 0, ts: l.pes ? (l.ts || segell()) : '', t: l.pes ? (l.t || fab.treb || 0) : 0 }; }) }) }); }
  function tornaLlista(msg, k) { vista('inici'); carrega().then(function () { if (k) { var i = docs.findIndex(function (x) { return x.k === k; }); if (i >= 0) { docSel = i; pintaDocs(); } } if (msg) avis(msg); }); }
  // 25/11/2026 (l'usuari): NORMA GENERAL de totes les pantalles. ✔ ACCEPTAR: «Desar» / «No desar» i fabricació NOVA.
  //   SORTIR: «Desar» / «Sortir sense desar» i torna al menú de l'Obrador. Sense res per desar no es pregunta.
  function novaFab(msg, lot) { canvis = false; carrega(); $('fNou').click(); if (msg) avis(msg + (lot ? ' — ⚠ ' + lot : ''), !!lot); }
  $('fDesar').addEventListener('click', function () {
    if (!fab || !fab.c || !linies.length) { novaFab(); return; }
    window.erpSortida(true).then(function (r) { if (r === 'desar') acceptar(); else if (r === 'sortir') novaFab(); });
  });
  function acceptar() {
    if (!fab.k && !fab.prov) { triaOb(acceptar); return; }   // sense obrador: primer es tria
    var desaJa = function () { var b = $('fDesar'); b.disabled = true;
      desa().then(function (d) { b.disabled = false; if (d.error) { avis(d.error, true); return; } novaFab(d.msg, d.avisLot); }); };
    // (l'usuari, 2.20) amb les quantitats pesades, també es demana QUI ho ha fet (treballador ACTIU, per a estadístiques)
    var fer = function () { post('trebs').then(function (d) { if (d.error) { avis(d.error, true); return; }
      trebs = (d.trebs || []).map(function (t) { return { c: +t.c, d: t.d }; }); if (!trebUlt) trebUlt = +d.treb || 0;
      demanaTreb(fab.d || $('fRef').value || (es ? 'Fórmula' : 'Fórmula'), function (t) { fab.treb = t;
        linies.forEach(function (l) { if (l.pes && !l.t) { l.t = t; if (!l.ts) l.ts = segell(); } });   // les pesades ara: d'aquest treballador
        desaJa(); }); }); };
    // (l'usuari, 2.20) es pot desar a mitges (pesar en una o dues vegades): no es pregunta; la fabricació no comença fins que totes estan en verd
    fer(); }
  $('fSortirE').addEventListener('click', function () {
    if (!fab || !fab.c || !linies.length || (fab.k && !canvis)) { location = 'inici.php'; return; }   // 2.683: una fabricació desada sense tocar surt com l'Esc
    window.erpSortida().then(function (r) {
      if (r === 'desar') desa().then(function (d) { if (d.error) { avis(d.error, true); return; } canvis = false; if (!d.avisLot) { location = 'inici.php'; return; }
        window.erpPregunta('⚠ ' + d.avisLot, true).then(function () { location = 'inici.php'; }); });
      else if (r === 'sortir') location = 'inici.php'; }); });

  // ============ ACABAR: peces fabricades ============
  // (l'usuari, 2.10) a fabricació MAI se sumen línies del mateix article: cada línia és un CODI DE BARRES de traçabilitat.
  //   Tocar un producte → es tria l'envàs (que ja sap les peces) → LÍNIA NOVA d'un envàs. Número + producte → línia nova d'aquestes peces (soltes).
  //   Tocar una línia: es corregeix amb el teclat (envasos o soltes) i l'envàs es canvia tocant-lo (⇄); 🗑 l'esborra.
  var prods = [], lins = [], acaSel = -1, acaCamp = 'n', acaBuf = '', totsEnv = [];   // prods: botons de producte; lins: les línies; totsEnv: tots els envasos de fabricació
  // (l'usuari, 2.11) cada línia: el TREBALLADOR que l'ha feta (es demana en tocar el producte; per a estadístiques) i el LOT
  //   lot = sèrie+núm . línia . ddmmaa . hh.mm (quan es fa la línia), p. ex. F480.1.231126.21.41
  var trebs = [], trebUlt = 0;
  function dd2(n) { return String(n).padStart(2, '0'); }
  function segell() { var d = new Date(); return dd2(d.getDate()) + dd2(d.getMonth() + 1) + dd2(d.getFullYear() % 100) + '.' + dd2(d.getHours()) + '.' + dd2(d.getMinutes()); }
  function lotDe(x, l, n) { return x.s + x.n + '.' + n + '.' + (l.ts || segell()); }
  function nomTreb(c) { var t = trebs.filter(function (t) { return t.c === c; })[0]; return t ? t.d : ''; }
  function demanaTreb(titol, fer) {                                  // icones dels treballadors actius (el darrer, marcat)
    var g = $('fEnvL'); g.innerHTML = '';
    if (!trebs.length) { var m = document.createElement('p'); m.className = 'obsenv';   // (l'usuari) només els ACTIUS: si ningú ha fitxat, es diu
      m.textContent = es ? 'Nadie ha fichado la entrada: id a PRESENCIA (botones del obrador).' : 'Ningú ha fitxat l\'entrada: aneu a PRESÈNCIA (botons de l\'obrador).'; g.appendChild(m); }
    trebs.forEach(function (t) { var b = document.createElement('button'); b.type = 'button'; b.className = 'entusu' + (t.c === trebUlt ? ' on' : ''); b.dataset.c = t.c;
      var ic = document.createElement('span'); ic.className = 'ic'; ic.textContent = '👤'; b.appendChild(ic); b.appendChild(document.createTextNode(t.d)); g.appendChild(b); });
    $('fEnvT').textContent = titol + ' · ' + (es ? '¿quién lo ha hecho?' : "qui l'ha fet?");
    obreTria(function (c) { trebUlt = c; fer(c); }); }
  // (2.16, l'usuari: «1 toc = 2 línies») cada finestra de tria accepta UNA sola tria: els tocs repetits (doble toc, toc fantasma de la pantalla tàctil) no fan res
  var triaId = 0;
  function obreTria(fer) { var id = ++triaId, fet = false, obert = Date.now();
    $('fEnvD').showModal();
    $('fEnvL').onclick = function (ev) { var b = ev.target.closest('.entusu'); if (!b || fet || id !== triaId) return;
      if (Date.now() - obert < 250) return;                          // el mateix toc que l'ha obert: no compta
      fet = true; triaId++; tocBloc(); $('fEnvD').close(); fer(+b.dataset.c); }; }
  // (2.18, l'usuari: «encara repeteix la pulsació») hi ha pantalles tàctils que envien cada toc com DOS clics: el segon cau sobre el que queda
  //   a sota quan es tanca la finestra i torna a començar. Després de cada toc que fa alguna cosa, durant mig segon NO s'accepta cap altre clic.
  var blocFins = 0;
  function tocBloc() { blocFins = Date.now() + 500; }
  document.addEventListener('click', function (ev) { if (Date.now() < blocFins && ev.target.closest('#fAcaP, #fAcaL, #fAcaK, #fEnvD, #fAcaOk, #fAcaArt')) { ev.stopPropagation(); ev.preventDefault(); } }, true);
  function llEnv(v) { return (v || []).map(function (e) { return { c: +e.c, d: e.d, q: num(e.q), x: e.x || '', def: +e.def }; }); }
  function envDe(l) { var p = prods[l.p]; return p ? (p.envs.filter(function (e) { return e.c === l.env; })[0] || null) : null; }
  function pecesAca(l) { var e = envDe(l); return e ? Math.round((l.n * e.q + l.sol) * 1000) / 1000 : l.sol; }
  function pecesProd(i) { return Math.round(lins.reduce(function (s, l) { return s + (l.p === i ? pecesAca(l) : 0); }, 0) * 1000) / 1000; }
  function idxProd(a, d, envs) { var i = prods.findIndex(function (p) { return p.a === a; }); if (i < 0) { prods.push({ a: a, d: d, envs: envs || [] }); i = prods.length - 1; } return i; }
  var acaId = 0;
  function obreAcabar() { var x = docs[docSel]; if (!x) return;
    if (blocada(x)) return;
    if (perPesar(x)) { avis((es ? 'Faltan materias por pesar (' : 'Falten matèries per pesar (') + x.npes + '/' + x.nmat + (es ? '): hasta que todas no están en verde no se empieza la fabricación.' : '): fins que totes no estan en verd no es comença la fabricació.'), true); return; }
    var id = ++acaId;                                                 // (2.19) si s'obre dues vegades seguides, només compta la darrera
    if (!x.ac && !x.ini) { x.ini = 1; post('inicia', { k: x.k }); pintaDocs(); }   // (l'usuari) en obrir-la: EN CURS (taronja)
    post('productes', { k: x.k }).then(function (d) { if (id !== acaId) return; if (d.error) { avis(d.error, true); return; }
      totsEnv = llEnv(d.tots); trebs = (d.trebs || []).map(function (t) { return { c: +t.c, d: t.d }; }); if (!trebUlt) trebUlt = +d.treb || 0;
      prods = (d.ls || []).map(function (p) { return { a: +p.a, d: p.d, envs: llEnv(p.envs) }; });
      lins = (d.lin || []).map(function (l) { var i = idxProd(+l.a, l.d, []), p = prods[i];
        if (+l.env && !p.envs.some(function (e) { return e.c === +l.env; })) p.envs = p.envs.concat(totsEnv.filter(function (e) { return e.c === +l.env; }));   // triat abans entre tots
        var m = String(l.lot || '').match(/(\d{6}\.\d{2}\.\d{2})$/);
        var it = { p: i, env: +l.env || 0, n: num(l.n), sol: num(l.sol), t: +l.t || 0, tn: l.tn || '', ts: m ? m[1] : '' };
        if (!envDe(it)) { it.env = 0; it.n = 0; it.sol = num(l.can); }   // sense envàs (o d'abans): les peces, com a soltes
        return it; });
      acaSel = -1; acaCamp = 'n'; acaBuf = '';
      $('fAcaT').textContent = (es ? 'PIEZAS ' : 'PECES ') + x.s + x.n; $('fAcaSub').textContent = (x.fd || x.ref || '') + ' · ' + dma(x.f); $('fAcaDoc').textContent = x.s + x.n;
      vista('acabar'); avis(''); pintaAca(); }); }   // pantalla com el tiquet (no una finestra)
  // (l'usuari, 2.15) el botó ACABAR BLOCA la fabricació (vermella, només consulta); les peces es posen tocant la icona (taronja, ACCEPTAR les desa)
  $('fAca').addEventListener('click', function () { var x = docs[docSel]; if (!x || blocada(x)) return;
    if (!(num(x.pq) > 0)) { avis(es ? 'Todavía no hay piezas: toca el icono y ponlas.' : 'Encara no hi ha peces: toca la icona i posa-les.', true); return; }
    pregunta((es ? '¿Acabar la fabricación ' : 'Acabar la fabricació ') + x.s + x.n + ' (' + q3(num(x.pq)) + (es ? ' piezas)? Quedará BLOQUEADA: solo consulta.' : ' peces)? Quedarà BLOCADA: només consulta.')).then(function (si) { if (!si) return;
      post('bloca', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); carrega(); }); }); });
  function pintaAca() { var tb = $('fAcaL'), x = docs[docSel], nl = 0; tb.innerHTML = '';
    lins.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === acaSel) tr.className = 'on'; var e = envDe(l), p = prods[l.p];
      var cp = td(tr, p.d), sm = document.createElement('small'); sm.className = 'alot';   // sota el producte: el lot i qui l'ha fet
      sm.textContent = (pecesAca(l) > 0 && x ? lotDe(x, l, ++nl) : '') + (l.tn ? ' · 👤 ' + l.tn : ''); cp.appendChild(sm);
      var ce = td(tr, e ? e.d + (p.envs.length > 1 ? ' ⇄' : '') : (es ? '— piezas —' : '— peces —'), 'aenv'); if (e && p.envs.length > 1) ce.title = es ? 'Tocar: cambiar el envase' : "Tocar: canviar l'envàs";
      td(tr, e ? (l.n ? q3(l.n) : '') : '', 'n acn' + (i === acaSel && acaCamp === 'n' && e ? ' camp' : ''));
      td(tr, l.sol ? q3(l.sol) : '', 'n acs' + (i === acaSel && (acaCamp === 'sol' || !e) ? ' camp' : ''));
      td(tr, pecesAca(l) ? q3(pecesAca(l)) : '', 'n acp');
      var cd = td(tr, '🗑️', 'adel'); cd.title = es ? 'Borrar la línea' : 'Esborrar la línia'; tb.appendChild(tr); });   // (l'usuari) icona per esborrar cada línia
    if (!lins.length) buit(tb, 6, prods.length ? (es ? 'Toca un producto de la derecha: pedirá el envase y hará una línea.' : "Toca un producte de la dreta: demanarà l'envàs i farà una línia.")
      : (es ? 'Esta fórmula no tiene productos: añade uno con «Otro producto».' : 'Aquesta fórmula no té productes: afegeix-ne un amb «Altre producte».'));
    var tot = lins.reduce(function (s, l) { return s + pecesAca(l); }, 0);
    $('fAcaBuf').textContent = acaBuf || '0'; $('fAcaTot').textContent = 'Total: ' + q3(Math.round(tot * 1000) / 1000) + (es ? ' piezas' : ' peces') + ' · ' + lins.length + (es ? ' líneas' : ' línies');
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' });
    // a la dreta: un botó per producte de la fórmula (amb les peces que porta, sumant les seves línies)
    var g = $('fAcaP'), ps = acaSel >= 0 && lins[acaSel] ? lins[acaSel].p : -1; g.innerHTML = '';
    prods.forEach(function (l, i) { var b = document.createElement('button'); b.type = 'button'; b.className = 'bt prod' + (i === ps ? ' on' : ''); b.dataset.i = i;
      var t = document.createElement('span'); t.className = 't'; (String(l.d).match(/.{1,16}(\s|$)|\S+/g) || [l.d]).slice(0, 2).forEach(function (x) { var s = document.createElement('span'); s.textContent = x.trim(); t.appendChild(s); }); b.appendChild(t);
      var p = pecesProd(i); if (p) { var q = document.createElement('span'); q.className = 'qp'; q.textContent = q3(p); b.appendChild(q); }
      g.appendChild(b); }); }
  // botó de producte (l'usuari): una LÍNIA NOVA d'un envàs. (2.16, l'usuari) Si l'ARTICLE ja té envàs, NO es pregunta: es fa servir el seu
  //   (el per defecte; per canviar-lo, es toca l'envàs de la línia ⇄). Si no en té, es tria entre tots i QUEDA POSAT A L'ARTICLE per a la propera vegada.
  function triaEnvas(i, t) { var pr = prods[i]; acaSel = -1; acaBuf = '';
    var opc = pr.envs.length ? pr.envs : totsEnv;
    var fet = function (c) { if (c && !pr.envs.some(function (e) { return e.c === c; })) {   // (l'usuari) i queda posat a l'ARTICLE (pestanya Envasos)
        pr.envs = pr.envs.concat(opc.filter(function (e) { return e.c === c; }).map(function (e) { return Object.assign({}, e, { def: pr.envs.length ? 0 : 1 }); }));
        post('assigna', { a: pr.a, e: c }).then(function (d) { if (d.error) avis(d.error, true); }); }
      lins.push({ p: i, env: c, n: c ? 1 : 0, sol: c ? 0 : 1, t: t || 0, tn: nomTreb(t), ts: segell() }); pintaAca(); };   // línia nova: un envàs (o una peça sense envàs)
    if (pr.envs.length) { var def = pr.envs.filter(function (e) { return e.def; })[0] || pr.envs[0]; fet(def.c); return; }   // ja el sap: directament
    var ult = 0; lins.forEach(function (l) { if (l.p === i) ult = l.env; });   // el darrer envàs que s'ha fet servir, marcat
    var g = $('fEnvL'); g.innerHTML = '';
    if (!opc.length) { var m = document.createElement('p'); m.className = 'obsenv';
      m.textContent = es ? 'No hay envases de fabricación. Créalos en Envases (General).' : 'No hi ha envasos de fabricació. Crea-los a Envasos (General).';
      g.appendChild(m); }
    opc.concat([{ c: 0, d: es ? 'Sin envase (piezas)' : 'Sense envàs (peces)', q: 0 }]).forEach(function (e) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'entusu' + (ult && e.c === ult ? ' on' : ''); b.dataset.c = e.c;
      var ic = document.createElement('span'); ic.className = 'ic'; ic.textContent = e.c ? '📦' : '🥐'; b.appendChild(ic); b.appendChild(document.createTextNode(e.d));
      // (l'usuari) el nom i la descripció de les línies de l'envàs: «4 × 20 + 1 × 19 = 99 peces»
      if (e.q || e.x) { var s = document.createElement('small'); s.textContent = e.x || (q3(e.q) + (es ? ' piezas' : ' peces')); b.appendChild(s); }
      g.appendChild(b); });
    $('fEnvT').textContent = pr.d + ' · ' + (es ? '¿qué envase? (quedará puesto en el artículo)' : "quin envàs? (quedarà posat a l'article)");
    obreTria(fet); }
  $('fEnvX').addEventListener('click', function () { $('fEnvD').close(); pintaAca(); });
  // (l'usuari) com el tiquet: si ABANS s'ha teclejat un número, no es demana l'envàs: és una línia de PECES (sense envàs) d'aquest producte
  var tocP = 0;
  $('fAcaP').addEventListener('click', function (ev) { var b = ev.target.closest('.bt[data-i]'); if (!b) return; var i = +b.dataset.i;
    if ($('fEnvD').open || Date.now() - tocP < 600) return; tocP = Date.now(); tocBloc();   // (2.16) un doble toc no fa dues línies
    if (acaSel >= 0) { acaSel = -1; acaBuf = ''; }                  // s'estava corregint una línia: el número ja era d'aquella
    var q = num(acaBuf); acaBuf = ''; $('fAcaBuf').textContent = '0';
    demanaTreb(prods[i].d, function (t) {                            // (l'usuari) primer, QUI ho fa (treballador actiu)
      if (q > 0) { lins.push({ p: i, env: 0, n: 0, sol: Math.round(q * 1000) / 1000, t: t, tn: nomTreb(t), ts: segell() }); pintaAca(); return; }   // número + producte = línia de PECES
      triaEnvas(i, t); }); });
  $('fAcaL').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; var i = +tr.dataset.i, l = lins[i], c = ev.target.closest('td'), p = prods[l.p];
    if (c && c.classList.contains('adel')) { lins.splice(i, 1); acaSel = -1; acaBuf = ''; pintaAca(); return; }   // 🗑 esborrar la línia
    acaSel = i; acaBuf = '';
    if (c && c.classList.contains('aenv') && envDe(l) && p.envs.length > 1) { var j = p.envs.findIndex(function (e) { return e.c === l.env; }); l.env = p.envs[(j + 1) % p.envs.length].c; }   // canviar l'envàs
    else if (c && c.classList.contains('acs')) acaCamp = 'sol';
    else acaCamp = envDe(l) ? 'n' : 'sol';
    pintaAca(); });
  $('fAcaK').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (acaSel < 0 || !lins[acaSel]) {                               // cap línia triada: el número queda a punt i en tocar un producte és una línia de peces
      if (/^\d$/.test(k)) { if (acaBuf.length < 7) acaBuf += k; } else if (k === '.') { if (acaBuf.indexOf('.') < 0) acaBuf = (acaBuf || '0') + '.'; } else if (k === 'X') acaBuf = '';
      else { avis(es ? 'Toca primero una línea o un producto.' : 'Toca primer una línia o un producte.', true); return; }
      $('fAcaBuf').textContent = acaBuf || '0'; return; }
    var l = lins[acaSel];
    if (k === 'X') { acaSel = -1; acaBuf = ''; pintaAca(); return; }   // X = línia acabada (queda com està)
    if (k === 'amunt' || k === 'avall') { acaSel = Math.max(0, Math.min(lins.length - 1, acaSel + (k === 'amunt' ? -1 : 1))); acaBuf = ''; acaCamp = envDe(lins[acaSel]) ? 'n' : 'sol'; pintaAca(); return; }
    if (k === 'treu') { lins.splice(acaSel, 1); acaSel = -1; acaBuf = ''; pintaAca(); return; }   // es treu la línia
    if (/^\d$/.test(k)) { if (acaBuf.length < 7) acaBuf += k; } else if (k === '.') { if (acaBuf.indexOf('.') < 0) acaBuf = (acaBuf || '0') + '.'; }
    var camp = acaCamp === 'n' && envDe(l) ? 'n' : 'sol'; l[camp] = num(acaBuf);
    pintaAca(); });
  $('fAcaArt').addEventListener('click', function () { demana(D.msgCodi, '').then(function (v) { v = parseInt(v, 10); if (!v) return;
    post('art', { a: v }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      if (d.tots) totsEnv = llEnv(d.tots);
      var i = idxProd(+d.a, d.d, llEnv(d.envs)); demanaTreb(d.d, function (t) { triaEnvas(i, t); }); }); }); });
  $('fAcaX').addEventListener('click', function () { vista('inici'); avis(''); });
  // ============ 2.187 IMPRIMIR ETIQUETA (fabricació acabada): les etiquetes de venda de cada línia, amb el seu LOT i la data de fabricació ============
  // (com FACWIN des de les línies: còpies = els envasos de la línia, o 1); el format és el de la fitxa de l'article (Etiqueta Venda)
  var etC = [];
  $('fEtiq').addEventListener('click', function () { var tb = $('fEtiqL'); tb.innerHTML = ''; etC = [];
    if (etSel < 0 || !detLin[etSel]) { avis(es ? 'Toca primero el artículo de la lista.' : 'Toca primer l\'article de la llista.', true); return; }
    avis('');
    detLin.forEach(function (l, i) { etC[i] = i === etSel ? Math.max(1, Math.round(num(l.n)) || 1) : 0; if (i !== etSel) return;   // només l'article tocat
      var tr = document.createElement('tr'); tr.style.borderBottom = '1px solid #ddd';
      var c = td(tr, l.d); if (l.lot) { var s = document.createElement('small'); s.style.cssText = 'display:block;color:#555'; s.textContent = (es ? 'Lote ' : 'Lot ') + l.lot; c.appendChild(s); }
      var q = document.createElement('td'); q.style.cssText = 'white-space:nowrap;text-align:center';
      q.innerHTML = '<button type="button" class="fx" data-m="-1" data-i="' + i + '" style="min-width:52px;color:#000">−</button> <b data-v="' + i + '" style="display:inline-block;min-width:3ch;font-size:22px">' + etC[i] + '</b> <button type="button" class="fx" data-m="1" data-i="' + i + '" style="min-width:52px;color:#000">+</button>';
      tr.appendChild(q); tb.appendChild(tr); });
    $('fEtiqD').showModal(); });
  $('fEtiqL').addEventListener('click', function (ev) { var b = ev.target.closest('[data-m]'); if (!b) return; var i = +b.dataset.i;
    etC[i] = Math.max(0, (etC[i] || 0) + +b.dataset.m); $('fEtiqL').querySelector('[data-v="' + i + '"]').textContent = etC[i]; });
  $('fEtiqX').addEventListener('click', function () { $('fEtiqD').close(); });
  function etiqUrl(imp) { var x = docs[docSel]; if (!x) return '';
    var its = detLin.map(function (l, i) { return etC[i] > 0 ? l.a + ':' + etC[i] + ':' + encodeURIComponent(l.lot || '') : ''; }).filter(Boolean);
    if (!its.length) { avis(es ? 'No hay ninguna etiqueta para imprimir.' : 'No hi ha cap etiqueta per imprimir.', true); return ''; }
    return 'etiquetes_imp.php?doc=obr&fab=' + encodeURIComponent(x.f || '') + '&items=' + encodeURIComponent(its.join(',')) + (imp ? '&imprimir=1' : ''); }
  $('fEtiqOk').addEventListener('click', function () { var u = etiqUrl(true); if (!u) return; $('fEtiqD').close();
    if (window.F360imp && F360imp.marc && F360imp.marc(u)) return; window.open(u, '_blank'); });
  // 2.190: PANTALLA = al visor (com els llistats de l'Oficina); IMPRESSORA = directe
  $('fEtiqVeu').addEventListener('click', function () { var u = etiqUrl(false); if (!u) return; $('fEtiqD').close();
    var a = document.createElement('a'); a.href = '#'; a.dataset.pdf = u; a.dataset.titol = es ? 'Etiquetas' : 'Etiquetes'; document.body.appendChild(a); a.click(); a.remove(); });   // TORNAR a la pantalla de fabricació (sense desar)
  var C39 = { '0': 'nnnwwnwnn', '1': 'wnnwnnnnw', '2': 'nnwwnnnnw', '3': 'wnwwnnnnn', '4': 'nnnwwnnnw', '5': 'wnnwwnnnn', '6': 'nnwwwnnnn', '7': 'nnnwnnwnw', '8': 'wnnwnnwnn', '9': 'nnwwnnwnn',
    A: 'wnnnnwnnw', B: 'nnwnnwnnw', C: 'wnwnnwnnn', D: 'nnnnwwnnw', E: 'wnnnwwnnn', F: 'nnwnwwnnn', G: 'nnnnnwwnw', H: 'wnnnnwwnn', I: 'nnwnnwwnn', J: 'nnnnwwwnn',
    K: 'wnnnnnnww', L: 'nnwnnnnww', M: 'wnwnnnnwn', N: 'nnnnwnnww', O: 'wnnnwnnwn', P: 'nnwnwnnwn', Q: 'nnnnnnwww', R: 'wnnnnnwwn', S: 'nnwnnnwwn', T: 'nnnnwnwwn',
    U: 'wwnnnnnnw', V: 'nwwnnnnnw', W: 'wwwnnnnnn', X: 'nwnnwnnnw', Y: 'wwnnwnnnn', Z: 'nwwnwnnnn', '-': 'nwnnnnwnw', '.': 'wwnnnnwnn', ' ': 'nwwnnnwnn', '*': 'nwnnwnwnn' };
  function code39(txt) { var s = '*' + String(txt).toUpperCase().replace(/[^0-9A-Z\-. ]/g, '-') + '*', x = 0, h = 50, n = 2, w = 5, r = '';
    s.split('').forEach(function (ch) { C39[ch].split('').forEach(function (p, i) { var wd = p === 'w' ? w : n; if (i % 2 === 0) r += '<rect x="' + x + '" y="0" width="' + wd + '" height="' + h + '"/>'; x += wd; }); x += n; });
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + x + ' ' + h + '" width="100%" height="' + h + '" preserveAspectRatio="none">' + r + '</svg>'; }
  // (l'usuari) una ETIQUETA per LÍNIA: el codi de barres = el LOT de la línia (F480.1.231126.21.41; la línia és la del document, lin_num)
  function codiLin(x, l, n) { return lotDe(x, l, n); }
  $('fAcaImp').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    var et = [], n = 0, escH = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    lins.forEach(function (l) { var p = pecesAca(l); if (!p) return; var e = envDe(l), codi = codiLin(x, l, ++n);
      var txt = e ? (l.n !== 1 ? q3(l.n) + ' × ' : '') + e.d + (l.sol ? ' + ' + q3(l.sol) : '') + ' = ' + q3(p) + (es ? ' pzs.' : ' peces') : q3(p) + (es ? ' piezas' : ' peces');
      et.push('<div class="et"><b>' + escH(prods[l.p].d) + '</b><span>' + escH(txt) + '</span>' + code39(codi) + '<small>' + escH(es ? 'Lote ' : 'Lot ') + escH(codi) + '</small></div>'); });
    if (!et.length) { avis(es ? 'No hay piezas para imprimir.' : 'No hi ha peces per imprimir.', true); return; }
    window.__f360docFinestra = 'obr_etiqueta';   // 2.149: va a la impressora de les etiquetes de lot (Utilitats › Impressores)
    var w = window.open('', '_blank'); if (!w) { avis(es ? 'El navegador ha bloqueado la ventana de impresión.' : "El navegador ha blocat la finestra d'impressió.", true); return; }
    w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + escH(x.s + x.n) + '</title><style>@page{margin:6mm}body{font:12px system-ui,Arial;margin:0}'
      + '.et{display:inline-flex;flex-direction:column;gap:2px;width:62mm;height:38mm;padding:3mm;margin:1mm;border:1px dashed #999;box-sizing:border-box;page-break-inside:avoid;vertical-align:top}'
      + '.et b{font-size:14px}.et svg{fill:#000;flex:1;min-height:12mm}.et small{text-align:center;font:700 12px monospace}@media print{.et{border-color:#ddd}}</style></head><body>'
      + et.join('') + '<script>window.onload=function(){window.print();}<\/script></body></html>');
    w.document.close(); });
  $('fAcaOk').addEventListener('click', function () { var x = docs[docSel]; if (!x) return; var b = this; b.disabled = true;
    post('acabar', { dades: JSON.stringify({ k: x.k, ls: lins.filter(function (l) { return pecesAca(l) > 0; }).map(function (l) { var e = envDe(l); return { a: prods[l.p].a, env: e ? e.c : 0, n: e ? l.n : 0, sol: l.sol, can: pecesAca(l), t: l.t || 0, ts: l.ts || segell() }; }) }) })
      .then(function (d) { b.disabled = false;
        // (l'usuari, 2.17) només hi ha ACCEPTAR: si no es pot desar, es diu el motiu i es pot tornar sense desar (no es queda encallat)
        if (d.error) { avis(d.error, true); pregunta(String(d.error).slice(0, 200) + '\n\n' + (es ? '¿Volver a la lista sin guardar?' : 'Tornar a la llista sense desar?')).then(function (si) { if (si) { vista('inici'); carrega(); } }); return; }
        tornaLlista(d.msg, x.k); }); });

  // ============ PRODUCCIÓ: el gastat i el fabricat del dia ============
  // (l'usuari, 2.22) PRODUCCIÓ: es demana el TREBALLADOR que prem el botó, es crea l'ALBARÀ de matèries de cada fabricació del dia i se n'ensenya la llista
  var prodTreb = 0, albs = [];
  function albarans() { var f = $('fResFec').value, tb = $('fResA'); tb.innerHTML = '';
    post('produccio', { fec: f, treb: prodTreb || 0 }).then(function (d) { if (d.error) { avis(d.error, true); return; } if ($('fResFec').value !== f) return;
      albs = d.ls || []; tb.innerHTML = '';
      albs.forEach(function (a, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (+a.nou) tr.className = 'nou';
        td(tr, a.alb); td(tr, a.fab); td(tr, a.for + (+a.m && +a.m !== 1 ? ' × ' + q3(+a.m) : '')); td(tr, String(a.mat.length), 'n'); td(tr, eur(num(a.cost)) + ' €', 'n');
        td(tr, (+a.nou ? (es ? '✔ ahora · ' : '✔ ara · ') : '') + a.at + (a.tn ? ' · 👤 ' + a.tn : '')); tb.appendChild(tr); });
      if (!albs.length) buit(tb, 6, es ? 'Ninguna fabricación este día.' : 'Cap fabricació aquest dia.');
      if (+d.nous) avis((es ? 'Albaranes de materias creados: ' : 'Albarans de matèries creats: ') + d.nous); }); }
  $('fResA').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return;   // tocar-ne un: les seves matèries a sota (o s'amaguen)
    var nx = tr.nextElementSibling; if (nx && nx.classList.contains('rdet')) { nx.remove(); return; }
    var a = albs[+tr.dataset.i], dt = document.createElement('tr'); dt.className = 'rdet'; var c = document.createElement('td'); c.colSpan = 6;
    c.textContent = a.mat.map(function (m) { return m.a + ' ' + m.d + ': ' + q3(num(m.can)); }).join(' · '); dt.appendChild(c); tr.after(dt); });
  $('fResImp').addEventListener('click', function () { if (!albs.length) return;   // un ALBARÀ per fabricació, amb les matèries gastades
    var escH = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var w = window.open('', '_blank'); if (!w) { avis(es ? 'El navegador ha bloqueado la ventana de impresión.' : "El navegador ha blocat la finestra d'impressió.", true); return; }
    var html = albs.map(function (a) { return '<section><h2>' + escH((es ? 'Albarán de materias ' : 'Albarà de matèries ') + a.alb) + '</h2><p>' + escH((es ? 'Fabricación ' : 'Fabricació ') + a.fab + ' · ' + a.for + ' · ' + dma($('fResFec').value) + (a.tn ? ' · ' + a.tn : '')) + '</p>'
      + '<table><thead><tr><th>Art.</th><th>' + (es ? 'Materia' : 'Matèria') + '</th><th class="n">' + (es ? 'Cantidad' : 'Quantitat') + '</th><th class="n">' + (es ? 'Coste' : 'Cost') + '</th></tr></thead><tbody>'
      + a.mat.map(function (m) { return '<tr><td>' + escH(m.a) + '</td><td>' + escH(m.d) + '</td><td class="n">' + escH(q3(num(m.can))) + '</td><td class="n">' + escH(eur(num(m.imp))) + ' €</td></tr>'; }).join('')
      + '</tbody><tfoot><tr><td></td><td>TOTAL</td><td></td><td class="n">' + escH(eur(num(a.cost))) + ' €</td></tr></tfoot></table></section>'; }).join('');
    w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + escH(es ? 'Producción ' : 'Producció ') + escH(dma($('fResFec').value)) + '</title><style>body{font:13px system-ui,Arial;margin:10mm}section{page-break-inside:avoid;margin-bottom:8mm}h2{margin:0 0 2px;font-size:16px}p{margin:0 0 4px;color:#444}'
      + 'table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #ccc;padding:3px 6px;text-align:left}.n{text-align:right}tfoot td{font-weight:700}</style></head><body>' + html + '<script>window.onload=function(){window.print();}<\/script></body></html>');
    w.document.close(); });
  function resum() { var f = $('fResFec').value; albarans();
    post('resum', { fec: f }).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      [['mat', 'fResM', 'fResMt'], ['prod', 'fResP', 'fResPt']].forEach(function (x) { var tb = $(x[1]), tot = 0; tb.innerHTML = '';
        d[x[0]].forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.d); td(tr, q3(num(l.can)), 'n'); td(tr, eur(num(l.imp)) + ' €', 'n'); tb.appendChild(tr); tot += num(l.imp); });
        if (!d[x[0]].length) buit(tb, 3, es ? 'Nada este día.' : 'Res aquest dia.');
        $(x[2]).innerHTML = ''; var tf = document.createElement('tr'); td(tf, 'TOTAL'); td(tf, ''); td(tf, eur(tot) + ' €', 'n'); $(x[2]).appendChild(tf); });
      $('fResN').textContent = d.nf + (es ? (d.nf === 1 ? ' fabricación' : ' fabricaciones') : (d.nf === 1 ? ' fabricació' : ' fabricacions')); }); }
  function mouRes(n) { var x = new Date($('fResFec').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + n);
    $('fResFec').value = x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); resum(); }
  $('fRes').addEventListener('click', function () { var x = docs[docSel];
    post('trebs').then(function (d) { if (d.error) { avis(d.error, true); return; }   // (2.22) primer, QUI prem PRODUCCIÓ (treballador actiu)
      trebs = (d.trebs || []).map(function (t) { return { c: +t.c, d: t.d }; }); if (!trebUlt) trebUlt = +d.treb || 0;
      demanaTreb(es ? 'PRODUCCIÓN' : 'PRODUCCIÓ', function (t) { prodTreb = t; if (x && x.f) $('fResFec').value = x.f; $('fResD').showModal(); resum(); }); }); });
  $('fResFec').addEventListener('change', resum);
  $('fResAnt').addEventListener('click', function () { mouRes(-1); }); $('fResSeg').addEventListener('click', function () { mouRes(1); });
  $('fResX').addEventListener('click', function () { $('fResD').close(); });

  // MODIFICAR: amb doble clic a la llista (com FACWIN obre el document)
  carrega();
})();
