// Albarà Venda tàctil (mode obrador), com FACWIN AlbOb1: grup → botons (24 per pàgina, "Més" passa de pàgina, un botó pot obrir
// una altra pantalla), el teclat posa la quantitat (o la devolució) i en tocar l'article s'afegeix la línia amb el preu del client.
(function () {
  'use strict';
  var arrel = document.getElementById('obalb'); if (!arrel) return;
  var BOT = window.OB_BOTONS || [], linies = [], cli = null, qua = '', modeDev = false, sel = -1, pagina = null;
  var $ = function (id) { return document.getElementById(id); };
  var es = document.documentElement.lang === 'es';
  function num(v) { var n = parseFloat(String(v).replace(',', '.')); return isNaN(n) ? 0 : n; }
  function eur(x) { return x.toFixed(2).replace('.', ','); }
  function q3(x) { return String(Math.round(x * 1000) / 1000).replace('.', ','); }
  function avis(t, err) { var a = $('obavis'); a.textContent = t || ''; a.className = 'obavis' + (err ? ' err' : ''); }
  function api(p) { return fetch('api.php?' + p, { credentials: 'same-origin' }).then(function (r) { if (r.status === 401) { top.location = 'login.php'; throw new Error('sessió'); } return r.json(); }); }
  // ---- Pantalla de botons ----
  function pinta(tip, cai, nump) {
    var g = $('obgraella'); g.innerHTML = ''; pagina = { tip: tip, cai: cai, nump: nump };
    var bs = BOT.filter(function (b) { return b.t === tip && +b.c === +cai && +b.p === +nump; });
    var cel = []; bs.forEach(function (b) { cel[+b.o] = b; });
    for (var i = 1; i <= 24; i++) {
      var b = cel[i], el = document.createElement('button'); el.type = 'button';
      if (!b) { el.className = 'buit'; el.disabled = true; g.appendChild(el); continue; }
      el.innerHTML = [b.d, b.d1, b.d2].filter(Boolean).map(function (x) { var s = document.createElement('span'); s.textContent = x; return s.outerHTML; }).join('');
      if (b.col) el.style.color = b.col; if (+b.b) el.style.fontWeight = '700';
      el.dataset.a = b.a || ''; el.dataset.s = b.s || ''; g.appendChild(el);
    }
    var max = BOT.filter(function (b) { return b.t === tip && +b.c === +cai; }).reduce(function (m, b) { return Math.max(m, +b.p); }, 1);
    $('obmes').hidden = max <= 1; $('obmes').dataset.max = max;
  }
  $('obgrups').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return;
    document.querySelectorAll('#obgrups button').forEach(function (x) { x.classList.toggle('on', x === b); }); pinta('C', b.dataset.g, 1); });
  $('obmes').addEventListener('click', function () { if (!pagina) return; var n = pagina.nump + 1; if (n > +this.dataset.max) n = 1; pinta(pagina.tip, pagina.cai, n); });
  $('obgraella').addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b || b.disabled) return;
    if (b.dataset.s) { pinta('A', parseInt(b.dataset.s, 10), 1); return; }     // obre una altra pantalla
    if (b.dataset.a) afegeix(b.dataset.a);
  });
  // ---- Teclat: quantitat (o devolució) ----
  function mostraQua() { $('obqua').textContent = qua || '1'; $('obmode').textContent = modeDev ? (es ? 'Devolución' : 'Devolució') : (es ? 'Cantidad' : 'Quantitat'); $('obdev').classList.toggle('on', modeDev); }
  document.querySelector('.obteclat').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return; var k = b.dataset.k;
    if (k === 'C') qua = ''; else if (k === ',') { if (qua.indexOf(',') < 0) qua = (qua || '0') + ','; } else if (qua.length < 7) qua += k; mostraQua(); });
  $('obdev').addEventListener('click', function () { modeDev = !modeDev; mostraQua(); });
  // ---- Línies ----
  function afegeix(art) {
    if (!cli) { triaClient(); return; }
    var q = num(qua || '1'); if (!q) return;
    api('f=preu&art=' + encodeURIComponent(art) + '&cli=' + cli.c).then(function (d) {
      if (d.error) { avis(d.error, true); return; }
      linies.push({ art: d.cod, des: d.des, can: modeDev ? 0 : q, dev: modeDev ? q : 0, pre: d.pre, dto: d.dto || 0 });
      qua = ''; modeDev = false; mostraQua(); sel = linies.length - 1; pintaLinies(); avis('');
    });
  }
  function imp(l) { return Math.round((l.can - l.dev) * l.pre * (1 - l.dto / 100) * 100) / 100; }
  function pintaLinies() {
    var tb = $('oblins'), tot = 0; tb.innerHTML = '';
    linies.forEach(function (l, i) { var tr = document.createElement('tr'); tr.dataset.i = i; if (i === sel) tr.className = 'on';
      [l.des, l.can ? q3(l.can) : '', l.dev ? q3(l.dev) : '', eur(l.pre), eur(imp(l))].forEach(function (v, j) { var td = document.createElement('td'); td.textContent = v; if (j) td.className = 'n'; tr.appendChild(td); });
      tb.appendChild(tr); tot += imp(l); });
    $('obtot').textContent = eur(tot);
    var on = tb.querySelector('tr.on'); if (on) on.scrollIntoView({ block: 'nearest' });
  }
  $('oblins').addEventListener('click', function (ev) { var tr = ev.target.closest('tr'); if (!tr) return; sel = +tr.dataset.i; pintaLinies(); });
  $('obtreu').addEventListener('click', function () { if (sel < 0 || !linies[sel]) return;
    window.erpPregunta(arrel.dataset.msgTreu.replace('%s', linies[sel].des)).then(function (si) { if (!si) return; linies.splice(sel, 1); sel = linies.length - 1; pintaLinies(); }); });
  // ---- Client ----
  var dcli = $('dcli'), cerca = $('clicerca'), temp = null;
  function triaClient() { dcli.showModal(); cerca.value = ''; cerca.focus(); busca(); }
  function busca() { api('f=clients&q=' + encodeURIComponent(cerca.value.trim())).then(function (d) { var ll = $('clillista'); ll.innerHTML = '';
    (d.files || []).slice(0, 40).forEach(function (f) { var b = document.createElement('button'); b.type = 'button'; b.dataset.c = f.c; b.dataset.r = f.r || ''; b.textContent = f.c + ' · ' + (f.r || ''); ll.appendChild(b); }); }); }
  cerca.addEventListener('input', function () { clearTimeout(temp); temp = setTimeout(busca, 200); });
  cerca.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); var b = $('clillista').querySelector('button'); if (b) b.click(); } });
  $('clillista').addEventListener('click', function (ev) { var b = ev.target.closest('button'); if (!b) return;
    if (linies.length && cli && +b.dataset.c !== cli.c) { linies = []; sel = -1; pintaLinies(); }
    cli = { c: +b.dataset.c, r: b.dataset.r }; $('obclinom').textContent = cli.c + ' · ' + cli.r; dcli.close(); });
  dcli.addEventListener('click', function (ev) { if (ev.target === dcli) dcli.close(); });
  $('obcli').addEventListener('click', triaClient);
  // ---- Desar / Sortir / Pantalla ----
  $('obdesar').addEventListener('click', function () {
    if (!cli) { triaClient(); return; } if (!linies.length) return;
    window.erpPregunta(arrel.dataset.msgDesar).then(function (si) { if (!si) return;
      var fd = new FormData($('fob')); fd.append('dades', JSON.stringify({ cli: cli.c, serie: $('obserie').value, ls: linies }));
      fetch('obalb.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.error) { avis(d.error, true); return; }
        avis(d.msg); linies = []; sel = -1; pintaLinies(); cli = null; $('obclinom').textContent = es ? 'Elige el cliente' : 'Tria el client';
      }).catch(function () { avis(es ? 'No se ha podido grabar.' : 'No s\'ha pogut desar.', true); });
    });
  });
  $('obsortir').addEventListener('click', function () {
    var surt = function () { location = 'inici.php'; };
    if (linies.length) window.erpPregunta(arrel.dataset.msgSurt).then(function (si) { if (si) surt(); }); else surt();
  });
  $('obpant').addEventListener('change', function () { location = 'obalb.php?pant=' + this.value; });
  var g1 = document.querySelector('#obgrups button'); if (g1) g1.click();
  mostraQua(); triaClient();
})();
