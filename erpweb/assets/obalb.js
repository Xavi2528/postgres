// Albarà Venda del mode obrador (com FACWIN AlbOb / AlbOb1) amb l'aspecte de la caixa del tpvweb.
(function () {
  'use strict';
  var arrel = document.getElementById('obv'); if (!arrel) return;
  var $ = function (id) { return document.getElementById(id); }, es = document.documentElement.lang === 'es';
  var BOT = window.OB_BOTONS || [];
  var filtre = { serie: '', cli: 0 }, docs = [], docSel = -1;
  var cli = null, kMod = '', linies = [], sel = -1, buf = '', pagina = null, canvis = false;
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function eur(x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ','); }
  function q3(x) { return x ? String(Math.round(x * 1000) / 1000).replace('.', ',') : '0'; }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function vista(v) { arrel.classList.remove('inici', 'triacli'); if (v) arrel.classList.add(v); }
  function post(f, dades) { var fd = new FormData($('fob')); Object.keys(dades).forEach(function (k) { fd.append(k, dades[k]); });
    return fetch('obalb.php' + (f ? '?f=' + f : ''), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { try { top.__deixaSortir(); } catch (x) {} top.location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  function td(tr, v, cls) { var c = document.createElement('td'); c.textContent = v; if (cls) c.className = cls; tr.appendChild(c); }
  // ============ 1) Últims albarans ============
  function carrega() { post('llista', filtre).then(function (d) { if (d.error) { avis(d.error, true); return; } docs = d.files; docSel = docs.length - 1; pintaDocs(); }); }
  function pintaDocs() { var tb = $('vDocs'); tb.innerHTML = '';
    docs.forEach(function (x, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === docSel) tr.className = 'on';
      td(tr, x.f.split('-').reverse().join('/')); td(tr, x.s + x.n); td(tr, x.r || x.c); td(tr, x.v || '', 'n'); td(tr, eur(num(x.t)), 'n'); tb.appendChild(tr); });
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' }); liniesDoc(); }
  function liniesDoc() { var tb = $('vDocLins'); tb.innerHTML = ''; var x = docs[docSel]; if (!x) return;
    post('linies', { k: x.k }).then(function (d) { if (d.error) return; d.ls.forEach(function (l) { var tr = document.createElement('tr'); td(tr, l.a || ''); td(tr, l.d); td(tr, q3(num(l.can)), 'n'); td(tr, q3(num(l.dev)), 'n'); td(tr, l.lot || ''); tb.appendChild(tr); }); }); }
  $('vDocs').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; docSel = +tr.dataset.i; pintaDocs(); });
  $('vAmunt').addEventListener('click', function () { if (docSel > 0) { docSel--; pintaDocs(); } });
  $('vAvall').addEventListener('click', function () { if (docSel < docs.length - 1) { docSel++; pintaDocs(); } });
  $('vSerie').addEventListener('change', function () { filtre.serie = this.value; carrega(); });
  $('vTotes').addEventListener('click', function () { filtre.serie = ''; $('vSerie').value = ''; carrega(); });
  $('vTots').addEventListener('click', function () { filtre.cli = 0; carrega(); });
  $('vClients').addEventListener('click', function () { modeCli = 'filtre'; vista('triacli'); });
  $('vBusca').addEventListener('click', function () { window.erpDemana(es ? 'Número de albarán:' : 'Número d\'albarà:', '').then(function (v) { v = String(v || '').trim(); if (!v) return;
    var i = docs.findIndex(function (x) { return String(x.n) === v; }); if (i >= 0) { docSel = i; pintaDocs(); } else avis(es ? 'No está en la lista.' : 'No és a la llista.', true); }); });
  $('vImp').addEventListener('click', function () { var x = docs[docSel]; if (x) window.open('albara_imp.php?k=' + encodeURIComponent(x.k), '_blank'); });
  $('vEsb').addEventListener('click', function () { var x = docs[docSel]; if (!x) return;
    window.erpPregunta(arrel.dataset.msgEsb.replace('%s', x.s + '-' + x.n)).then(function (si) { if (!si) return;
      post('esborrar', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; } avis(d.msg); carrega(); }); }); });
  $('vModi').addEventListener('click', function () { var x = docs[docSel]; if (!x) return; if (x.fa) { avis(es ? 'Este albarán ya está facturado.' : 'Aquest albarà ja està facturat.', true); return; }
    post('linies', { k: x.k }).then(function (d) { if (d.error) { avis(d.error, true); return; }
      kMod = x.k; posaClient({ c: +d.cab.alb_cli, r: d.cab.cli_raz || '' }); $('vFec').value = d.cab.alb_fec; $('vSerieE').value = d.cab.alb_serie; $('vVia').value = d.cab.alb_via || '1';
      linies = d.ls.filter(function (l) { return l.a; }).map(function (l) { return { a: +l.a, d: l.d, can: num(l.can), dev: num(l.dev), pre: num(l.pre), dto: num(l.dto) }; });
      sel = linies.length - 1; canvis = false; $('vDocNom').textContent = (es ? 'Albarán ' : 'Albarà ') + x.s + '-' + x.n; entrada(); }); });
  $('vNou').addEventListener('click', function () { kMod = ''; linies = []; sel = -1; canvis = false; $('vDocNom').textContent = es ? 'Nuevo' : 'Nou'; $('vFec').value = $('vFec').defaultValue; modeCli = 'nou'; vista('triacli'); });
  $('vSortir').addEventListener('click', function () { location = 'inici.php'; });
  // ============ 2) Client ============
  var modeCli = 'nou';
  function triaCli(c, r) {
    if (modeCli === 'filtre') { filtre.cli = c; vista('inici'); carrega(); return; }
    posaClient({ c: c, r: r }); entrada();
  }
  function posaClient(c) { cli = c; $('vCliNom').textContent = c.r; }
  $('vCliGrid').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (b) triaCli(+b.dataset.c, b.textContent); });
  function buscaCli() { var q = $('vCliQ').value.trim(); if (!q) return;
    fetch('api.php?f=clients&q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { var g = $('vCliGrid'); g.innerHTML = '';
      (d.files || []).forEach(function (f) { var b = document.createElement('button'); b.type = 'button'; b.className = 'bt'; b.dataset.c = f.c; b.textContent = f.r || f.c; g.appendChild(b); }); }); }
  $('vCliBusca').addEventListener('click', buscaCli); $('vCliQ').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); buscaCli(); } });
  $('vCliSortir').addEventListener('click', function () { vista('inici'); });
  // ============ 3) Entrada ============
  function entrada() { vista(''); pintaLinies(); mostra(); var g = document.querySelector('#vGrups .bt'); if (g && !pagina) g.click(); }
  function img(i) { if (!i) return ''; var m = document.createElement('img'); m.src = '../tpvweb/assets/bmp/' + encodeURIComponent(i) + '.png'; m.alt = ''; m.onerror = function () { this.remove(); }; return m; }
  function pinta(tip, cai, nump) { pagina = { tip: tip, cai: cai, nump: nump }; var g = $('vGraella'); g.innerHTML = '';
    var bs = BOT.filter(function (b) { return b.t === tip && b.c === cai && b.p === nump; }), cel = [], maxo = 25;
    bs.forEach(function (b) { cel[b.o] = b; maxo = Math.max(maxo, b.o); });
    for (var i = 1; i <= maxo; i++) { var b = cel[i], el = document.createElement('button'); el.type = 'button'; el.className = 'bt';
      if (!b) { el.className = 'bt flat'; el.disabled = true; g.appendChild(el); continue; }
      var im = img(b.i); if (im) el.appendChild(im);
      var t = document.createElement('span'); t.className = 't'; if (b.col) t.style.color = b.col; if (b.bo) t.style.fontWeight = '700';
      [b.d, b.d1, b.d2].filter(Boolean).forEach(function (x) { var s = document.createElement('span'); s.textContent = x; t.appendChild(s); }); el.appendChild(t);
      el.dataset.a = b.a || ''; el.dataset.s = b.s || ''; g.appendChild(el); }
    var max = BOT.filter(function (b) { return b.t === tip && b.c === cai; }).reduce(function (m, b) { return Math.max(m, b.p); }, 1);
    $('vMes').disabled = max <= 1; $('vMes').dataset.max = max; }
  $('vGrups').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b) return;
    document.querySelectorAll('#vGrups .bt').forEach(function (x) { x.classList.toggle('on', x === b); }); pinta('C', +b.dataset.g, 1); });
  $('vMes').addEventListener('click', function () { if (!pagina) return; var n = pagina.nump + 1; if (n > +this.dataset.max) n = 1; pinta(pagina.tip, pagina.cai, n); });
  $('vGraella').addEventListener('click', function (ev) { var b = ev.target.closest('.bt'); if (!b || b.disabled) return;
    if (b.dataset.s) { pinta('A', parseInt(b.dataset.s, 10), 1); return; } if (b.dataset.a) afegeix(+b.dataset.a); });
  function afegeix(art) { var q = num(buf || '1'); if (!q) return;
    fetch('api.php?f=preu&art=' + art + '&cli=' + cli.c, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      linies.push({ a: d.cod, d: d.des, can: q, dev: 0, pre: d.pre, dto: d.dto || 0 }); buf = ''; sel = linies.length - 1; canvis = true; pintaLinies(); mostra(); avis(''); }); }
  function imp(l) { return Math.round((l.can - l.dev) * l.pre * (1 - l.dto / 100) * 100) / 100; }
  function pintaLinies() { var tb = $('vLins'), tot = 0; tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === sel) tr.className = 'sel';
      td(tr, l.d); var c1 = document.createElement('td'); c1.className = 'n can'; c1.textContent = q3(l.can); tr.appendChild(c1);
      var c2 = document.createElement('td'); c2.className = 'n dev'; c2.textContent = l.dev ? q3(l.dev) : ''; tr.appendChild(c2); td(tr, eur(l.pre), 'n'); tb.appendChild(tr); tot += imp(l); });
    $('vTot').textContent = (es ? 'Total ' : 'Total ') + eur(tot) + ' €'; var on = tb.querySelector('tr.sel'); if (on) on.scrollIntoView({ block: 'nearest' }); }
  // Amb un número teclejat, tocar la QUAN. o la DEV. d'una línia hi posa aquest valor
  $('vLins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; sel = +tr.dataset.i;
    var c = ev.target.closest('td'); if (buf && c && (c.classList.contains('can') || c.classList.contains('dev'))) { linies[sel][c.classList.contains('can') ? 'can' : 'dev'] = num(buf); buf = ''; canvis = true; mostra(); }
    pintaLinies(); });
  function mostra() { $('vBuf').textContent = buf || '0'; }
  document.querySelector('#obv .keys').addEventListener('click', function (ev) { var b = ev.target.closest('button[data-k]'); if (!b) return; var k = b.dataset.k;
    if (/^\d$/.test(k)) { if (buf.length < 7) buf += k; }
    else if (k === '.') { if (buf.indexOf('.') < 0) buf = (buf || '0') + '.'; }
    else if (k === 'X') buf = '';
    else if (k === 'amunt') { if (sel > 0) { sel--; pintaLinies(); } }
    else if (k === 'avall') { if (sel < linies.length - 1) { sel++; pintaLinies(); } }
    else if (k === 'treu') { if (sel < 0 || !linies[sel]) return;
      window.erpPregunta(arrel.dataset.msgTreu.replace('%s', linies[sel].d)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; canvis = true; pintaLinies(); }); }
    mostra(); });
  $('vCopia').addEventListener('click', function () { if (!cli) return;
    window.erpPregunta(arrel.dataset.msgCopia).then(function (si) { if (!si) return;
      post('llista', { serie: '', cli: cli.c }).then(function (d) { var x = (d.files || []).filter(function (f) { return f.k !== kMod; }).pop();
        if (!x) { avis(es ? 'Este cliente no tiene albaranes anteriores.' : 'Aquest client no té albarans anteriors.', true); return; }
        post('linies', { k: x.k }).then(function (r) { var arts = r.ls.filter(function (l) { return l.a; });
          Promise.all(arts.map(function (l) { return fetch('api.php?f=preu&art=' + l.a + '&cli=' + cli.c, { credentials: 'same-origin' }).then(function (q) { return q.json(); }).then(function (p) {
            return p.error ? null : { a: p.cod, d: p.des, can: num(l.can), dev: 0, pre: p.pre, dto: p.dto || 0 }; }); }))     // amb els preus de tarifa d'avui
          .then(function (ls) { ls.filter(Boolean).forEach(function (l) { linies.push(l); }); sel = linies.length - 1; canvis = true; pintaLinies(); avis((es ? 'Copiado de ' : 'Copiat de ') + x.s + '-' + x.n); }); }); }); }); });
  function desa() { return post('', { dades: JSON.stringify({ k: kMod, cli: cli.c, fec: $('vFec').value, serie: $('vSerieE').value, via: $('vVia').value, ls: linies }) }); }
  function tornaLlista(msg) { vista('inici'); carrega(); if (msg) avis(msg); }
  // 25/11/2026 (l'usuari): NORMA GENERAL de totes les pantalles. ✔ DESAR: «Desar» / «No desar» i albarà NOU (tria del client).
  //   SORTIR: «Desar» / «Sortir sense desar» i torna al menú de l'Obrador. Sense línies no es pregunta res.
  function nouAlb(msg) { canvis = false; carrega(); $('vNou').click(); if (msg) avis(msg); }
  $('vDesar').addEventListener('click', function () {
    if (!cli || !linies.length) { nouAlb(); return; }
    window.erpSortida(true).then(function (r) {
      if (r === 'desar') desa().then(function (d) { if (d.error) { avis(d.error, true); return; } nouAlb(d.msg); });
      else if (r === 'sortir') nouAlb(); });
  });
  $('vSortirE').addEventListener('click', function () {
    if (!cli || !linies.length || (kMod && !canvis))   // 2.683: un albarà desat sense tocar surt com l'Esc
      { location = 'inici.php'; return; }
    window.erpSortida().then(function (r) {
      if (r === 'desar') desa().then(function (d) { if (d.error) { avis(d.error, true); return; } canvis = false; location = 'inici.php'; });
      else if (r === 'sortir') location = 'inici.php'; });
  });
  carrega();
})();
