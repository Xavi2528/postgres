// Botiga web d'encàrrecs (encarrec_web.php). 2.399: per al mòbil amb rajoles grans (tocar la foto = una més, com la caixa).
// window.F360ENC = {api, bmp, prova}: prova = DEMO de l'Oficina (grava l'encàrrec i avisa «AIXÒ ÉS UNA DEMO»).
(function () {
  var C = window.F360ENC || {}, API = C.api, BMP = C.bmp;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var e2 = function (x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ',') + ' €'; };
  var dm = function (d) { var p = String(d).split('-'); return p[2] + '/' + p[1]; };
  var ICG = ['🥐', '🎂', '🥖', '🍰', '🍪', '🥧'];
  var est = {bot: 0, q: {}, arts: {}}, D = null;
  function url(f) { return API + '?f=' + f + (C.prova ? '&prova=1' : ''); }
  function carrega() {
    fetch(url('dades') + '&d=' + encodeURIComponent($('dia').value), {cache: 'no-store', credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (d) {
      if (d.tancat) { $('app').innerHTML = '<div class="pas tancat"><div class="ic">🔒</div><p>Ara mateix no es poden fer encàrrecs per internet.<br>Pots fer-lo a la botiga o per telèfon.</p></div>'; var p = $('peu'); if (p) p.remove(); return; }
      D = d; $('dia').min = d.min; $('dia').max = d.max;
      // 2.403 (l'usuari: «la recogida es cerrada»): si la diada només es recull uns dies, rajoles amb els dies en lloc del calendari
      if (d.dies && d.dies.length) {
        $('lcal').hidden = true; $('dies').hidden = false;
        if ($('dia').value && d.dies.indexOf($('dia').value) < 0) $('dia').value = '';
        if (!$('dia').value && d.dies.length === 1) { $('dia').value = d.dies[0]; carrega(); return; }
        $('dies').innerHTML = d.dies.map(function (x) { var dt = new Date(x + 'T12:00:00');
          return '<button type="button" class="raj' + (x === $('dia').value ? ' on' : '') + '" data-d="' + x + '"><span class="ds">' + esc(dt.toLocaleDateString('ca-ES', {weekday: 'long'})) + '</span><span class="nm">' + dm(x) + '</span></button>'; }).join('');
      } else { $('lcal').hidden = false; $('dies').hidden = true; }
      if (!$('bots').childElementCount) {
        var x = d.x || [];
        if (d.b.length === 1 && !x.length) est.bot = d.b[0].c;
        // 2.409: ?botiga=N (ve de la botiga web d'una altra empresa) = ja triada
        if (C.bot && d.b.some(function (b) { return b.c === C.bot; })) est.bot = C.bot;
        // 2.409: botigues d'altres empreses: en tocar-la es passa a la seva botiga web (allà tot és d'aquella empresa)
        $('bots').innerHTML = (d.b.map(function (b) { return '<button type="button" class="raj' + (b.c === est.bot ? ' on' : '') + '" data-b="' + b.c + '"><span class="ic">🏪</span><span class="nm">' + esc(b.n) + '</span></button>'; }).join('')
          + x.map(function (b) { return '<a class="raj ext" href="' + esc(b.u) + '"><span class="ic">🏪</span><span class="nm">' + esc(b.n) + '</span>' + (b.e ? '<span class="emp">' + esc(b.e) + ' ↗</span>' : '') + '</a>'; }).join(''))
          || '<p class="mut">Cap botiga accepta encàrrecs ara.</p>';
      }
      pinta();
    }).catch(function () { $('err').textContent = 'Sense connexió. Torna-ho a provar.'; });
  }
  function pinta() {
    var dia = $('dia').value, h = '';
    est.arts = {};
    D.g.forEach(function (g, gi) {
      // 2.403 (l'usuari: «el grup Roscó petit tindria de tenir un color i Roscó gran un altre»): cada grup el seu color (g0, g1…)
      h += '<div class="grup g' + (gi % 6) + '"><h3><span class="ic">' + ICG[gi % ICG.length] + '</span>' + esc(g.n) + '</h3><div class="rajoles arts">';
      g.a.forEach(function (a) {
        est.arts[a.a] = a;
        var ok = !!(dia && a.ok), q = est.q[a.a] || 0;
        if (!ok && q) { delete est.q[a.a]; q = 0; }
        var pot = ok && (a.q == null || q < a.q);
        var nota = dia && !a.ok ? '<span class="m">' + esc(a.m) + '</span>' : (!dia && a.des > D.min ? '<span class="q">A partir del ' + dm(a.des) + '</span>' : (ok && a.q != null ? '<span class="q">En queden ' + a.q + '</span>' : ''));
        h += '<div class="art' + (dia && !a.ok ? ' no' : '') + (q ? ' te' : '') + '">' + (q ? '<span class="badge">' + q + '</span>' : '')
          + '<button type="button" class="foto"' + (pot ? ' data-p="' + a.a + '"' : ' tabindex="-1"') + ' aria-label="Afegir ' + esc(a.n) + '">'
          + (a.i ? '<img src="' + BMP + encodeURIComponent(a.i) + '.png" alt="" loading="lazy" onerror="this.outerHTML=\'<span class=ic>' + ICG[gi % ICG.length] + '</span>\'">' : '<span class="ic">' + ICG[gi % ICG.length] + '</span>') + '</button>'
          + '<div class="tx"><span class="nm">' + esc(a.n) + '</span><span class="pr">' + (a.p != null ? e2(a.p) : '') + '</span>' + nota + '</div>'
          + '<div class="qty"><button type="button" data-m="' + a.a + '"' + (!ok || !q ? ' disabled' : '') + ' aria-label="Treure">−</button><b>' + q + '</b>'
          + '<button type="button" data-p="' + a.a + '"' + (!pot ? ' disabled' : '') + ' aria-label="Afegir">+</button></div></div>';
      });
      h += '</div></div>';
    });
    $('grups').innerHTML = (dia ? '' : '<div class="avis">📅 Tria primer el dia de recollida per poder posar els articles.</div>') + h;
    total();
  }
  function total() {
    var t = 0, n = 0; Object.keys(est.q).forEach(function (k) { var a = est.arts[k]; if (a) { t += est.q[k] * a.p; n += est.q[k]; } });
    $('tot').textContent = e2(t); $('ncis').textContent = n; $('ncis').hidden = !n;
    $('fer').disabled = !n || !est.bot || !$('dia').value;
  }
  $('bots').addEventListener('click', function (ev) { var b = ev.target.closest('[data-b]'); if (!b) return; est.bot = +b.dataset.b;
    Array.prototype.forEach.call(this.querySelectorAll('[data-b]'), function (x) { x.classList.toggle('on', x === b); }); total(); });
  $('grups').addEventListener('click', function (ev) {
    var p = ev.target.closest('[data-p]'), m = ev.target.closest('[data-m]'); if (!p && !m) return;
    var k = (p || m).dataset[p ? 'p' : 'm']; est.q[k] = Math.max(0, (est.q[k] || 0) + (p ? 1 : -1)); if (!est.q[k]) delete est.q[k]; pinta();
  });
  $('dia').addEventListener('change', carrega);
  $('dies').addEventListener('click', function (ev) { var b = ev.target.closest('[data-d]'); if (!b) return; $('dia').value = b.dataset.d;
    Array.prototype.forEach.call(this.querySelectorAll('[data-d]'), function (x) { x.classList.toggle('on', x === b); }); carrega(); });
  // 2.403 (l'usuari: «para poner la hora, con reloj normal»): números grans amb ▲ ▼; hores d'1 en 1, minuts de 15 en 15
  var rh = -1, rm = 0;
  function rellotge() {
    var on = rh >= 0; $('rh').textContent = on ? ('0' + rh).slice(-2) : '--'; $('rm').textContent = on ? ('0' + rm).slice(-2) : '--';
    $('hora').value = on ? ('0' + rh).slice(-2) + ':' + ('0' + rm).slice(-2) : ''; $('rx').hidden = !on;
  }
  $('rell').addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b) return;
    if (b.id === 'rx') { rh = -1; rm = 0; rellotge(); return; }
    if (rh < 0) { rh = 9; rm = 0; rellotge(); return; }   // primer toc: les 9:00
    if (b.dataset.h) rh = (rh + +b.dataset.h + 24) % 24;
    if (b.dataset.m) { rm += 15 * +b.dataset.m; if (rm >= 60) { rm = 0; rh = (rh + 1) % 24; } else if (rm < 0) { rm = 45; rh = (rh + 23) % 24; } }
    rellotge();
  });
  $('fer').onclick = function () {
    var b = this; $('err').textContent = '';
    if (!est.bot) { $('err').textContent = 'Tria la botiga on el recolliràs.'; $('bots').scrollIntoView({behavior: 'smooth', block: 'center'}); return; }
    if ($('nom').value.trim().length < 2 || $('tel').value.replace(/\D/g, '').length < 9) { $('err').textContent = 'Escriu el teu nom i el telèfon.'; $('nom').focus(); return; }
    var em = $('email').value.trim(); if (em && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { $('err').textContent = 'L\'email no és correcte (o deixa\'l buit).'; $('email').focus(); return; }
    // l'usuari: «cuando le demos acabar, una pantalla que diga esto es una demo» · «es una empresa de pruebas, se tiene que grabar»:
    // la DEMO de l'Oficina (C.prova) grava l'encàrrec com un de veritat i en acabar surt l'avís AIXÒ ÉS UNA DEMO
    b.disabled = true;
    fetch(url('fer'), {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({botiga: est.bot, dia: $('dia').value, hora: $('hora').value,
      nom: $('nom').value, tel: $('tel').value, email: em, obs: $('obs').value, web: $('web').value, lin: Object.keys(est.q).map(function (k) { return [+k, est.q[k]]; })})})
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d.error) { $('err').textContent = d.error; $('err').scrollIntoView({behavior: 'smooth', block: 'center'}); b.disabled = false; carrega(); return; }
        final(d, !!(C.prova || d.prova));
      }).catch(function () { $('err').textContent = 'Sense connexió. Torna-ho a provar.'; b.disabled = false; });
  };
  function final(d, demo) {
        $('peu').remove(); window.scrollTo(0, 0);
        $('app').innerHTML = (demo ? '<div class="demo"><div class="ic">🧪</div><b>AIXÒ ÉS UNA DEMO</b><br>Empresa de proves: l\'encàrrec nº ' + esc(d.doc) + ' s\'ha gravat i ja surt a la botiga (ENCÀRRECS). Així és com ho veurà el client.<br><button type="button" class="gran" onclick="location.reload()">↺ Tornar a provar</button></div>' : '')
          + '<div class="fet"><div class="ic">✅</div><h2>Encàrrec fet! Nº ' + d.doc + '</h2><p>🏪 <b>' + esc(d.botiga) + '</b><br>📅 ' + esc(d.dia) + (d.hora ? ' · 🕒 ' + esc(d.hora) : '') + '</p>'
          + '<table>' + d.lin.map(function (l) { return '<tr><td>' + l[0] + ' × ' + esc(l[1]) + '</td><td class="r">' + esc(l[2]) + ' €</td></tr>'; }).join('') + '<tr><td><b>Total</b></td><td class="r"><b>' + esc(d.total) + ' €</b></td></tr></table>'
          // 2.403 (l'usuari: «paga: Bizum amb el número d'encàrrec, o passa per la botiga a pagar-lo; marge dos dies abans» ·
          // «si hi ha alguna modificació, passa per qualsevol botiga nostra per pagar o modificar amb el número d'encàrrec»)
          + (d.bizum_tel ? '<div class="biz"><div class="ic">📱</div>Per confirmar-lo, envia per <b>Bizum</b><div class="imp">' + esc(d.total) + ' €</div>al número<div class="tel">' + esc(d.bizum_tel) + '</div>' + (d.bizum_nom ? '<div class="mut">' + esc(d.bizum_nom) + '</div>' : '')
             + '<div>amb el concepte</div><div class="con" id="con">' + esc(d.concepte) + '</div><br><button type="button" id="bcon">📋 Copiar el concepte</button>'
             + '<p>o passa per la botiga a pagar-lo.</p><div class="lim">⏰ Com a molt tard el <b>' + esc(d.pagar) + '</b></div></div>'
             : '<div class="biz pb"><div class="ic">🏪</div>Passa per la botiga a pagar-lo<div class="lim">⏰ Com a molt tard el <b>' + esc(d.pagar) + '</b></div></div>')
          + '<p class="mod">✏️ Si vols canviar alguna cosa, passa per qualsevol de les nostres botigues amb el número d\'encàrrec (<b>' + esc(d.doc) + '</b>), per pagar-lo o modificar-lo.</p>'
          + (d.email ? '<p>✉️ T\'hem enviat l\'encàrrec a <b>' + esc(d.email) + '</b>.</p>' : '')
          + '<p>Recull-lo a la botiga dient el teu nom o el número d\'encàrrec.<br>Fes una captura d\'aquesta pantalla.</p></div>';
        var bc = $('bcon'); if (bc) bc.onclick = function () { try { navigator.clipboard.writeText(d.concepte); bc.textContent = '✔ Copiat'; } catch (e) {} };
  }
  carrega();
})();
