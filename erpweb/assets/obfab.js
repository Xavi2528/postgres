// Fabricació del mode obrador (obfab.php): 1) últimes fabricacions (productes i matèries consumides) · 2) entrada amb els botons de la pantalla de venda.
(function () {
  'use strict';
  var arrel = document.getElementById('obf'); if (!arrel) return;
  var $ = function (id) { return document.getElementById(id); }, es = document.documentElement.lang === 'es';
  var BOT = window.OB_BOTONS || [];
  var docs = [], docSel = -1, linies = [], sel = -1, buf = '', kMod = '', canvis = false, pagina = null;
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function eur(x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ','); }
  function q3(x) { return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : '0'; }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function vista(v) { arrel.classList.toggle('inici', v === 'inici'); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obfab.php' + (f ? '?f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { top.location = 'login.php'; return {}; } return r.text(); })
      .then(function (t) { try { return typeof t === 'string' ? JSON.parse(t) : t; } catch (e) { return { error: t || 'Error' }; } }, function () { return { error: es ? 'Sin conexión con el servidor.' : 'Sense connexió amb el servidor.' }; }); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v; if (cls) c.className = cls; tr.appendChild(c); return c; }
  function dma(f) { return f ? f.split('-').reverse().join('/') : ''; }

  // ============ 1) Últimes fabricacions ============
  function carrega() { return post('llista', {}).then(function (d) { if (d.error) { avis(d.error, true); return; } docs = d.docs || []; docSel = docs.length - 1; pintaDocs(); }); }
  function pintaDocs() { var tb = $('fDocs'); tb.innerHTML = '';
    docs.forEach(function (x, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === docSel) tr.className = 'on';
      td(tr, dma(x.f)); td(tr, x.s + '-' + x.n); td(tr, x.kc ? x.kc.replace(/^([A-Za-z]+)(\d+)$/, '$1-$2') : '—'); td(tr, x.nl, 'n'); td(tr, eur(+x.t) + ' €', 'n'); if (x.av) tr.title = x.av; tb.appendChild(tr); });
    if (!docs.length) { var tr = document.createElement('tr'); td(tr, es ? 'Ninguna fabricación todavía.' : 'Encara cap fabricació.').colSpan = 5; tb.appendChild(tr); }
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' }); liniesDoc(); }
  function liniesDoc() { $('fDocLins').innerHTML = ''; $('fDocMat').innerHTML = ''; var x = docs[docSel]; if (!x) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error) return;
      d.ls.forEach(function (l) { var tr = document.createElement('tr'); if (!+l.for) { tr.className = 'noconsum'; tr.title = arrel.dataset.msgSensefor; } td(tr, l.d); td(tr, q3(num(l.can)), 'n'); $('fDocLins').appendChild(tr); });
      d.mat.forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.d); td(tr, q3(num(l.can)), 'n'); $('fDocMat').appendChild(tr); });
      if (x.av) { var tr = document.createElement('tr'); tr.className = 'noconsum'; td(tr, '⚠ ' + x.av.replace(/\n/g, ' · ')).colSpan = 2; $('fDocMat').appendChild(tr); } }); }
  $('fDocs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr[data-i]'); if (!tr) return; docSel = +tr.dataset.i; pintaDocs(); });
  $('fAmunt').addEventListener('click', function () { if (docSel > 0) { docSel--; pintaDocs(); } });
  $('fAvall').addEventListener('click', function () { if (docSel < docs.length - 1) { docSel++; pintaDocs(); } });
  $('fEsb').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    window.erpPregunta(arrel.dataset.msgEsb.replace('%s', x.s + '-' + x.n)).then(function (si) { if (!si) return;
      post('esborrar', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); carrega(); }); }); });
  $('fModi').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      kMod = x.k; linies = d.ls.map(function (l) { return { a: +l.a, d: l.d, can: num(l.can), for: +l.for }; }); sel = linies.length - 1; canvis = false;
      if (d.fec) $('fFec').value = d.fec; $('fDocNom').textContent = x.s + '-' + x.n; entrada(); }); });
  $('fNou').addEventListener('click', function () { kMod = ''; linies = []; sel = -1; canvis = false; $('fDocNom').textContent = arrel.dataset.nou; entrada(); });
  $('fSortir').addEventListener('click', function () { location = 'inici.php'; });

  // ============ 2) Entrada ============
  function entrada() { vista(''); buf = ''; pintaLinies(); mostra(); avis(''); var g = document.querySelector('#fGrups .bt'); if (g && !pagina) g.click(); }
  function img(i) { if (!i) return null; var m = document.createElement('img'); m.src = '../tpvweb/assets/bmp/' + encodeURIComponent(i) + '.png'; m.alt = ''; m.onerror = function () { this.remove(); }; return m; }
  function pinta(tip, cai, nump) { pagina = { tip: tip, cai: cai, nump: nump }; var g = $('fGraella'); g.innerHTML = '';
    var bs = BOT.filter(function (b) { return b.t === tip && b.c === cai && b.p === nump; }), cel = [], maxo = 25;
    bs.forEach(function (b) { cel[b.o] = b; maxo = Math.max(maxo, b.o); });
    for (var i = 1; i <= maxo; i++) { var b = cel[i], el = document.createElement('button'); el.type = 'button'; el.className = 'bt';
      if (!b) { el.className = 'bt flat'; el.disabled = true; g.appendChild(el); continue; }
      var im = img(b.i); if (im) el.appendChild(im);
      var t = document.createElement('span'); t.className = 't'; if (b.col) t.style.color = b.col; if (b.bo) t.style.fontWeight = '700';
      [b.d, b.d1, b.d2].filter(Boolean).forEach(function (x) { var s = document.createElement('span'); s.textContent = x; t.appendChild(s); }); el.appendChild(t);
      el.dataset.a = b.a || ''; el.dataset.s = b.s || ''; g.appendChild(el); }
    var max = BOT.filter(function (b) { return b.t === tip && b.c === cai; }).reduce(function (m, b) { return Math.max(m, b.p); }, 1);
    $('fMes').disabled = max <= 1; $('fMes').dataset.max = max; }
  $('fGrups').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b) return;
    document.querySelectorAll('#fGrups .bt').forEach(function (x) { x.classList.toggle('on', x === b); }); pinta('C', +b.dataset.g, 1); });
  $('fMes').addEventListener('click', function () { if (!pagina) return; var n = pagina.nump + 1; if (n > +this.dataset.max) n = 1; pinta(pagina.tip, pagina.cai, n); });
  $('fGraella').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b || b.disabled) return;
    if (b.dataset.s) { pinta('A', parseInt(b.dataset.s, 10), 1); return; } if (b.dataset.a) afegeix(+b.dataset.a); });
  // Afegir un producte: la quantitat del teclat (1 si no se n'ha posat); si ja hi és, se suma a la seva línia
  function afegeix(art) { var q = num(buf || '1'); if (!q) return;
    post('art', { a: art }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      var i = linies.findIndex(function (l) { return l.a === d.a; });
      if (i >= 0) linies[i].can += q; else { linies.push({ a: d.a, d: d.d, can: q, for: +d.for }); i = linies.length - 1; }
      sel = i; buf = ''; canvis = true; pintaLinies(); mostra(); avis(+d.for ? '' : d.d + ': ' + arrel.dataset.msgSensefor, !+d.for); }); }
  function pintaLinies() { var tb = $('fLins'), tot = 0; tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; tr.className = (i === sel ? 'sel ' : '') + (l.for ? '' : 'sensefor'); if (!l.for) tr.title = arrel.dataset.msgSensefor;
      td(tr, l.d); td(tr, q3(l.can), 'n can'); tb.appendChild(tr); tot += l.can; });
    $('fTot').textContent = linies.length + (es ? ' productos · ' : ' productes · ') + q3(tot) + (es ? ' unid.' : ' unit.');
    var on = tb.querySelector('tr.sel'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  // Amb un número teclejat, tocar la quantitat d'una línia hi posa aquest valor
  $('fLins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; sel = +tr.dataset.i;
    var c = ev.target.closest('td'); if (buf && c && c.classList.contains('can')) { linies[sel].can = num(buf); buf = ''; canvis = true; mostra(); }
    pintaLinies(); });
  function mostra() { $('fBuf').textContent = buf || '0'; }
  arrel.querySelector('.keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (buf.length < 7) buf += k; }
    else if (k === '.') { if (buf.indexOf('.') < 0) buf = (buf || '0') + '.'; }
    else if (k === 'X') buf = '';
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      window.erpPregunta(arrel.dataset.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; canvis = true; pintaLinies(); }); }
    mostra(); });
  // CARREGAR PRODUCCIÓ: el que demanen els albarans del dia (s'afegeix a les línies que ja hi ha)
  $('fDia').addEventListener('click', function () { var f = $('fFec').value;
    window.erpPregunta(arrel.dataset.msgDia.replace('%s', dma(f))).then(function (si) { if (!si) return;
      post('dia', { fec: f }).then(function (d) { if (d.error) { avis(d.error, true); return; }
        if (!d.ls.length) { avis(arrel.dataset.msgDia0, true); return; }
        d.ls.forEach(function (l) { var i = linies.findIndex(function (x) { return x.a === +l.a; });
          if (i >= 0) linies[i].can += num(l.can); else linies.push({ a: +l.a, d: l.d, can: num(l.can), for: +l.for }); });
        sel = linies.length - 1; canvis = true; pintaLinies();
        var sf = d.ls.filter(function (l) { return !+l.for; }).length;
        avis(d.ls.length + (es ? ' productos cargados' : ' productes carregats') + (sf ? ' · ⚠ ' + sf + ' ' + arrel.dataset.msgSensefor : ''), !!sf); }); }); });
  function desa() { return post('', { dades: JSON.stringify({ k: kMod, fec: $('fFec').value, ls: linies.map(function (l) { return { a: l.a, can: l.can }; }) }) }); }
  function tornaLlista(msg, err) { vista('inici'); carrega().then(function () { if (msg) avis(msg, err); }); }
  function resultat(d) { if (d.error) { avis(d.error, true); return; } canvis = false;
    tornaLlista(d.msg + (d.avis && d.avis.length ? ' · ' + arrel.dataset.msgAvis + ' ' + d.avis.join(' · ') : ''), !!(d.avis && d.avis.length)); }
  $('fDesar').addEventListener('click', function () { if (!linies.length) return; var b = this; b.disabled = true;
    desa().then(function (d) { b.disabled = false; resultat(d); }); });
  $('fSortirE').addEventListener('click', function () {
    if (!canvis || !linies.length) { tornaLlista(); return; }
    window.erpPregunta(arrel.dataset.msgDesar).then(function (si) {
      if (si) desa().then(resultat);
      else window.erpPregunta(arrel.dataset.msgPerd).then(function (ok) { if (ok) tornaLlista(); }); });
  });
  carrega();
})();
