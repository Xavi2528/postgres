// Display Encàrrecs (encarrecs_display.php): només per veure. Carrega el dia, pinta per botiga o per article, es refresca cada minut,
// reparteix les columnes segons l'amplada de la pantalla i, si una columna no hi cap, la fa baixar a poc a poc (i torna a dalt).
(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); };
  var arrel = $('edisp'); if (!arrel) return;
  var TX = JSON.parse(arrel.dataset.tx), TV = arrel.classList.contains('tv');
  var REFRESC = 60000, NOU_MS = 15 * 60000, COL_MIN = 13;   // ample mínim d'una columna, en «em» de la pantalla
  var dades = null, vista = 'b', req = 0, vistos = {}, nous = {}, darrera = '';
  var ls = { get: function (k, d) { try { var v = localStorage.getItem('erp_encd_' + k); return v === null ? d : v; } catch (e) { return d; } },
             set: function (k, v) { try { localStorage.setItem('erp_encd_' + k, v); } catch (e) {} } };
  var amagades = {}; ls.get('amagades', '').split(',').forEach(function (t) { if (t) amagades[t] = 1; });
  var mida = +ls.get('mida', 1) || 1; vista = ls.get('vista', 'b') === 'a' ? 'a' : 'b'; $('eser').checked = ls.get('vser', '1') === '1';
  $('epl').checked = ls.get('pl', '1') === '1'; $('ema').checked = ls.get('ma', '1') === '1';
  // filtres (es veuen o no): de plantilla (e.pl) / manuals / servits (un servit es mostra si la seva casella i la del seu tipus estan marcades)
  var tipusOk = function (e) { return e.pl ? $('epl').checked : $('ema').checked; };
  var passa = function (e) { return tipusOk(e) && (!e.ser || $('eser').checked); };

  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var iso = function (x) { x = x || new Date(); return x.getFullYear() + '-' + String(x.getMonth() + 1).padStart(2, '0') + '-' + String(x.getDate()).padStart(2, '0'); };
  var qt = function (c) { return (+c || 0).toLocaleString('es-ES', {maximumFractionDigits: 3}); };
  var clau = function (e) { return e.t + '-' + e.y + '-' + e.doc; };

  function posaMida() { arrel.style.setProperty('--k', ((TV ? 1.15 : 1) * mida).toFixed(3)); reparteix(); }
  function titol() {
    var d = new Date($('edia').value + 'T12:00:00');
    var tx = isNaN(d) ? '' : TX.dies[d.getDay()] + ' ' + d.toLocaleDateString(document.documentElement.lang === 'ca' ? 'ca-ES' : 'es-ES', {day: 'numeric', month: 'long'});
    $('etit').textContent = tx.charAt(0).toUpperCase() + tx.slice(1);
  }
  function rellotge(act) {
    var a = new Date();
    $('ehora').innerHTML = '<b>' + String(a.getHours()).padStart(2, '0') + ':' + String(a.getMinutes()).padStart(2, '0') + '</b>' + (act ? ' · ' + esc(TX.act) + ' ' + esc(act) : (dades && dades.ara ? ' · ' + esc(TX.act) + ' ' + esc(dades.ara) : ''));
  }

  function carrega() {
    var n = ++req, dia = $('edia').value;
    titol();
    fetch('encarrecs_display.php?f=dia&data=' + encodeURIComponent(dia), {credentials: 'same-origin', cache: 'no-store'})
      .then(function (r) { return r.json(); }).catch(function () { return {error: TX.nocon}; })
      .then(function (j) {
        if (n !== req) return;
        if (j.error) { $('eerr').textContent = j.error; if (j.error && /sessi|autoritzat|accés/i.test(j.error) && TV) setTimeout(function () { location.href = 'login.php'; }, 5000); return; }
        $('eerr').textContent = '';
        // NOU: el que no hi era a la càrrega anterior del mateix dia (la primera càrrega d'un dia no marca res)
        var ara = Date.now(), v = vistos[j.data];
        j.e.forEach(function (e) { var k = clau(e); if (v && !v[k] && !nous[k]) nous[k] = ara; });
        vistos[j.data] = {}; j.e.forEach(function (e) { vistos[j.data][clau(e)] = 1; });
        Object.keys(nous).forEach(function (k) { if (ara - nous[k] > NOU_MS) delete nous[k]; });
        // si no ha canviat res, no es torna a pintar (així no salta el que s'està llegint)
        var firma = j.data + JSON.stringify(j.b) + JSON.stringify(j.e) + Object.keys(nous).join();
        dades = j; rellotge();
        if (firma !== darrera) { darrera = firma; pinta(); if (obert && $('edlg').open) detall(obert); }
      });
  }

  function botiguesVisibles() { return (dades ? dades.b : []).filter(function (b) { return !amagades[b.t]; }); }
  function encsDe(t) { return dades.e.filter(function (e) { return e.t === t && passa(e); }); }

  function pinta() {
    if (!dades) return;
    $('ebots').innerHTML = dades.b.map(function (b) {
      var nb = dades.e.filter(function (e) { return e.t === b.t && tipusOk(e); }).length;
      return '<button type="button" data-t="' + b.t + '" class="' + (amagades[b.t] ? '' : 'on') + '" aria-pressed="' + (amagades[b.t] ? 'false' : 'true') + '">' + esc(b.n) + ' (' + nb + ')</button>';
    }).join('');
    document.querySelectorAll('.evis button').forEach(function (b) { b.classList.toggle('on', b.dataset.v === vista); });
    var bs = botiguesVisibles();
    if (vista === 'a') return pintaArticles(bs);
    var sc = {}; document.querySelectorAll('#ecos .elist').forEach(function (l) { sc[l.dataset.t] = l.scrollTop; });   // es manté on era cada columna
    $('ecos').className = 'ecos';
    bs = bs.filter(function (b) { return encsDe(b.t).length; });   // sense encàrrecs no ocupa columna (la píndola de dalt diu «(0)»)
    $('ecos').innerHTML = bs.map(function (b) {
      var es = encsDe(b.t), pend = es.filter(function (e) { return !e.ser; }).length;
      return '<section class="ecol" aria-label="' + esc(b.n) + '"><h3>' + esc(b.n) + '<span><b>' + es.length + '</b> ' + esc(TX.enc) + (pend !== es.length ? ' · ' + pend + ' ' + esc(TX.pend) : '') + '</span></h3>'
        + '<div class="elist" data-t="' + b.t + '">' + (es.length ? '<div class="eicos">' + es.map(icona).join('') + '</div>' : '<p class="ebuit">' + esc(TX.capb) + '</p>') + '</div></section>';
    }).join('') || '<p class="ebuit">' + esc(TX.cap) + '</p>';
    reparteix();
    document.querySelectorAll('#ecos .elist').forEach(function (l) { if (sc[l.dataset.t]) l.scrollTop = sc[l.dataset.t]; if (est[l.dataset.t]) est[l.dataset.t].y = l.scrollTop; });
  }
  // Cada encàrrec és una icona (hora, client, nombre d'articles); en tocar-la s'obre el detall (24/11/2026, l'usuari)
  function icona(e) {
    var nou = !!nous[clau(e)], nota = e.txt.length || e.ls.some(function (l) { return l.nota; });
    return '<button type="button" class="eico' + (e.ser ? ' ser' : '') + (e.pl ? ' pl' : '') + (nou ? ' nou' : '') + '" data-k="' + esc(clau(e)) + '" title="' + esc((e.h || '') + ' ' + (e.n || '') + (e.ser ? ' · ' + TX.Servit : '')) + '">'
      + '<span class="ih">' + (e.pl ? '<i class="etag pl">P</i>' : '') + esc(e.h || '--:--') + '</span>'
      + '<span class="in">' + esc(e.n || 'nº ' + e.doc) + '</span>'
      + '<span class="ia">' + e.ls.length + ' ' + esc(TX.art) + (nota ? ' <b title="' + esc(TX.Textos) + '">✎</b>' : '') + (e.ser ? ' <b class="iok">✔</b>' : '') + '</span>'
      + (nou ? '<i class="etag nou">' + esc(TX.Nou) + '</i>' : '') + '</button>';
  }
  var obert = '';   // encàrrec obert a la finestra de detall (es torna a pintar en refrescar)
  function detall(k) {
    var e = dades && dades.e.filter(function (x) { return clau(x) === k; })[0], d = $('edlg');
    if (!e) { if (d.open) d.close(); obert = ''; return; }
    obert = k;
    var b = dades.b.filter(function (x) { return x.t === e.t; })[0];
    d.querySelector('.dtit').textContent = (b ? b.n + ' · ' : '') + 'nº ' + e.doc;
    d.querySelector('.dcos').innerHTML = targeta(e);
    if (!d.open) d.showModal();
  }
  function targeta(e) {
    var nou = !!nous[clau(e)];
    return '<article class="eenc' + (e.ser ? ' ser' : '') + (e.pl ? ' pl' : '') + (nou ? ' nou' : '') + '">'
      + '<div class="ecap"><span class="eh">' + esc(e.h || '--:--') + '</span><span class="en">' + esc(e.n || '') + '</span>'
      + (nou ? '<span class="etag nou">' + esc(TX.Nou) + '</span>' : '') + (e.pl ? '<span class="etag pl" title="' + esc(TX.Plantilla) + '">P</span>' : '')
      + (e.ser ? '<span class="etag ser">' + esc(TX.Servit) + '</span>' : '') + (e.per ? '<small>' + e.per + ' ' + esc(TX.Pers) + '</small>' : '') + '<small>nº ' + e.doc + '</small></div>'
      + (e.ls.length ? '<ul class="els">' + e.ls.map(function (l) { return '<li><span class="q">' + qt(l.c) + '</span><span>' + esc(l.d) + '</span>' + (l.nota ? '<span class="nota">✎ ' + esc(l.nota) + '</span>' : '') + '</li>'; }).join('') + '</ul>' : '')
      + (e.txt.length ? '<div class="etxt">' + e.txt.map(esc).join('\n') + '</div>' : '') + '</article>';
  }
  function pintaArticles(bs) {
    var arts = {}, ordre = [];
    bs.forEach(function (b) {
      encsDe(b.t).forEach(function (e) {
        e.ls.forEach(function (l) {
          var k = l.art > 0 ? 'a' + l.art : 'd' + l.d.toUpperCase();
          if (!arts[k]) { arts[k] = {d: l.d, q: {}, tot: 0}; ordre.push(k); }
          arts[k].q[b.t] = (arts[k].q[b.t] || 0) + (+l.c || 0); arts[k].tot += +l.c || 0;
        });
      });
    });
    ordre.sort(function (a, b) { return arts[a].d.localeCompare(arts[b].d, 'es'); });
    $('ecos').className = 'ecos apilat'; $('ecos').style.removeProperty('--c');
    $('ecos').innerHTML = ordre.length ? '<div class="eart"><table><thead><tr><th>' + esc(TX.Article) + '</th>' + bs.map(function (b) { return '<th>' + esc(b.n) + '</th>'; }).join('') + '<th class="tot">' + esc(TX.Total) + '</th></tr></thead><tbody>'
      + ordre.map(function (k) { var a = arts[k]; return '<tr><td>' + esc(a.d) + '</td>' + bs.map(function (b) { var q = a.q[b.t] || 0; return '<td' + (q ? '' : ' class="z"') + '>' + (q ? qt(q) : '·') + '</td>'; }).join('') + '<td class="tot">' + qt(a.tot) + '</td></tr>'; }).join('')
      + '</tbody></table></div>' : '<p class="ebuit">' + esc(TX.cap) + '</p>';
  }

  // Columnes segons l'amplada: totes en una fila si hi caben; si no, en files; en un mòbil, una sota l'altra (amb scroll normal)
  function reparteix() {
    var c = $('ecos'); if (vista !== 'b' || !c.querySelector('.ecol')) return;
    var n = c.querySelectorAll('.ecol').length, em = parseFloat(getComputedStyle(arrel).fontSize) || 16;
    var cab = Math.max(1, Math.floor((c.clientWidth + em * 0.5) / (COL_MIN * em + em * 0.5)));
    var cols = Math.min(n, cab), files = Math.ceil(n / cols);
    var apilat = cols === 1 && n > 1 || c.clientHeight / files < em * 12;   // massa baixes: millor una sota l'altra
    c.classList.toggle('apilat', apilat);
    c.style.setProperty('--c', apilat ? Math.max(1, Math.min(cols, cab)) : cols);
  }

  // Desplaçament automàtic de les columnes que no hi caben: quiet 4 s a dalt, baixa a poc a poc, quiet 5 s a baix i torna a dalt.
  // S'atura mentre hi ha el ratolí a sobre (per llegir o fer scroll a mà). L'estat va a cada botiga (es manté en tornar a pintar).
  var aturat = null, ultim = 0, est = {};
  arrel.addEventListener('pointerover', function (e) { aturat = e.target.closest('.elist'); });
  arrel.addEventListener('pointerleave', function () { aturat = null; });
  function roda(t) {
    var dt = ultim ? Math.min(100, t - ultim) : 0; ultim = t;
    var vel = 0.012 *(parseFloat(getComputedStyle(arrel).fontSize) || 16) / 16;   // px per ms
    document.querySelectorAll('#ecos:not(.apilat) .elist').forEach(function (l) {
      var k = l.dataset.t, s = est[k] || (est[k] = {f: 'espera', fins: t + 4000, y: 0});
      if (l.scrollHeight - l.clientHeight < 4) { s.f = 'espera'; s.fins = t + 4000; return; }
      if (l === aturat) { s.y = l.scrollTop; return; }
      if (s.f === 'espera' || s.f === 'fi') {
        if (t < s.fins) return;
        if (s.f === 'fi') { l.scrollTop = s.y = 0; s.f = 'espera'; s.fins = t + 4000; return; }
        s.f = 'baixa'; s.y = l.scrollTop;
      }
      s.y += dt * vel; l.scrollTop = s.y;
      if (l.scrollTop + l.clientHeight >= l.scrollHeight - 1) { s.f = 'fi'; s.fins = t + 5000; }
    });
    requestAnimationFrame(roda);
  }
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches) requestAnimationFrame(roda);

  // Finestra de detall
  var dlg = document.createElement('dialog'); dlg.id = 'edlg'; dlg.className = 'edlg';
  dlg.innerHTML = '<div class="dcap"><b class="dtit"></b><button type="button" class="dx" aria-label="' + esc(TX.Tancar) + '">✕</button></div><div class="dcos"></div>';
  arrel.appendChild(dlg);
  dlg.querySelector('.dx').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });   // clic fora: es tanca
  dlg.addEventListener('close', function () { obert = ''; });
  $('ecos').addEventListener('click', function (e) { var b = e.target.closest('.eico'); if (b) detall(b.dataset.k); });

  // Controls
  var mouDia = function (d) { var x = new Date($('edia').value + 'T12:00:00'); if (isNaN(x)) x = new Date(); x.setDate(x.getDate() + d); $('edia').value = iso(x); seguirAvui = $('edia').value === iso(); carrega(); };
  var seguirAvui = true;   // si es mira «avui», a mitjanit passa sol al dia nou
  $('eant').onclick = function () { mouDia(-1); }; $('eseg').onclick = function () { mouDia(1); };
  $('eav').onclick = function () { $('edia').value = iso(); seguirAvui = true; carrega(); };
  $('edia').onchange = function () { seguirAvui = $('edia').value === iso(); carrega(); };
  $('eser').onchange = function () { ls.set('vser', this.checked ? '1' : '0'); pinta(); };
  $('epl').onchange = function () { ls.set('pl', this.checked ? '1' : '0'); pinta(); };
  $('ema').onchange = function () { ls.set('ma', this.checked ? '1' : '0'); pinta(); };
  document.querySelector('.evis').onclick = function (e) { var b = e.target.closest('[data-v]'); if (!b) return; vista = b.dataset.v; ls.set('vista', vista); pinta(); };
  $('ebots').onclick = function (e) {
    var b = e.target.closest('[data-t]'); if (!b) return;
    if (amagades[b.dataset.t]) delete amagades[b.dataset.t]; else amagades[b.dataset.t] = 1;
    ls.set('amagades', Object.keys(amagades).join(',')); pinta();
  };
  $('emen').onclick = function () { mida = Math.max(0.6, +(mida - 0.1).toFixed(2)); ls.set('mida', mida); posaMida(); };
  $('emes').onclick = function () { mida = Math.min(2.5, +(mida + 0.1).toFixed(2)); ls.set('mida', mida); posaMida(); };
  if ($('efull')) $('efull').onclick = function () {
    if (document.fullscreenElement) document.exitFullscreen(); else if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {});
  };
  if ($('bref')) $('bref').onclick = carrega;
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(reparteix, 150); });

  posaMida();
  carrega();
  setInterval(function () {
    if (seguirAvui && $('edia').value !== iso()) $('edia').value = iso();
    if (!document.hidden) carrega();
  }, REFRESC);
  setInterval(function () { rellotge(); }, 15000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) carrega(); });
})();
