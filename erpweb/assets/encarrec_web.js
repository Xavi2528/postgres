// Botiga web d'encàrrecs (encarrec_web.php). 2.399: per al mòbil amb rajoles grans.
// 2.417 (l'usuari: «primero Diada de Reis, después pide tienda de recogida, icono siguiente qué día recoges: sólo sale en verde el mes que hemos
// puesto en recogida, si lo eliges se marca en rojo, después pide la hora; siguiente nombre y teléfono, email no obligatorio; siguiente los
// artículos en iconos, si clicamos el petit nos pide + − artículos; siguiente el ticket con el total; ¿quieres pagar por Bizum o pasas por
// alguna tienda?, a pagar cinco días antes del encargo; gracias»): un pas cada vegada.
// window.F360ENC = {api, bmp, prova, bot, biz (hi ha Bizum), dpag (dies abans per pagar)}.
(function () {
  var C = window.F360ENC || {}, API = C.api, BMP = C.bmp;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); };
  var e2 = function (x) { return (Math.round(x * 100) / 100).toFixed(2).replace('.', ',') + ' €'; };
  var dmy = function (d) { var p = String(d).split('-'); return p[2] + '/' + p[1] + '/' + p[0]; };
  var ICG = ['🥐', '🎂', '🥖', '🍰', '🍪', '🥧'];
  var MESOS = ['Gener', 'Febrer', 'Març', 'Abril', 'Maig', 'Juny', 'Juliol', 'Agost', 'Setembre', 'Octubre', 'Novembre', 'Desembre'];
  var est = {p: 1, bot: 0, dia: '', q: {}, arts: {}, gi: {}, paga: C.biz ? '' : 'botiga', mal: {}}, D = null, rh = -1, rm = 0;
  function url(f) { return API + '?f=' + f + (C.prova ? '&prova=1' : '') + (C.w ? '&' + C.w : ''); }
  function err(t) { $('err').textContent = t || ''; if (t) $('err').scrollIntoView({behavior: 'smooth', block: 'center'}); }
  function tancat() { $('app').innerHTML = '<div class="pas tancat"><div class="ic">🔒</div><p>Ara mateix no es poden fer encàrrecs per internet.<br>Pots fer-lo a la botiga o per telèfon.</p></div>'; var p = $('peu'); if (p) p.remove(); }
  function carrega(d, fet) {
    fetch(url('dades') + (d ? '&d=' + encodeURIComponent(d) : ''), {cache: 'no-store', credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (x) {
      if (x.tancat) { tancat(); return; }
      D = x; err(''); if (fet) fet();
    }).catch(function () { err('Sense connexió. Torna-ho a provar.'); });
  }

  // ---- passos ----
  function ves(n) {
    est.p = n; err('');
    Array.prototype.forEach.call(document.querySelectorAll('section.pas[data-p]'), function (s) { s.hidden = +s.dataset.p !== n; });
    Array.prototype.forEach.call(document.querySelectorAll('#punts span'), function (s) { s.className = +s.dataset.n < n ? 'ja' : (+s.dataset.n === n ? 'on' : ''); });
    if (n === 2) pintaCal();
    if (n === 3) { $('triat').innerHTML = '📅 ' + esc(diaLlarg(est.dia)) + ' · 🏪 ' + esc(nomBot()); if (rh < 0) { rh = 9; rm = 0; } rellotge(); }
    if (n === 5) pintaArts();
    if (n === 6) pintaTiq();
    $('enr').style.visibility = n > 1 ? 'visible' : 'hidden';
    $('seg').textContent = n === 6 ? '✔ Confirmar Encàrrec' : 'Següent ▶';
    document.body.classList.toggle('ultim', n === 6);   // 2.554: a l'última pàgina, el botó gran en una fila pròpia
    peu(); window.scrollTo(0, 0); fletxes();
  }
  // 2.779: articles que el servidor no ha acceptat (est.mal[art] = {n, m}): en vermell, no sumen i no es pot confirmar fins que es treuen
  function hiHaMal() { return Object.keys(est.q).some(function (k) { return est.mal[k]; }); }
  function refrescaArts() { D.g.forEach(function (g, gi) { g.a.forEach(function (a) { est.arts[a.a] = a; est.gi[a.a] = gi; }); }); }
  function peu() {
    var t = 0, n = 0; Object.keys(est.q).forEach(function (k) { var a = est.arts[k]; if (a && !est.mal[k]) { t += est.q[k] * (a.p || 0); n += est.q[k]; } });
    $('tot').textContent = e2(t); $('ncis').textContent = n; $('ncis').hidden = !n;
    var ok = {1: !!est.bot, 2: !!est.dia, 3: rh >= 0, 4: true, 5: n > 0, 6: n > 0 && !!est.paga && !hiHaMal()}[est.p];
    $('seg').disabled = !ok;
  }
  function nomBot() { var b = (D && D.b || []).filter(function (x) { return x.c === est.bot; })[0]; return b ? b.n : ''; }
  function diaLlarg(d) { if (!d) return ''; var dt = new Date(d + 'T12:00:00'); return dt.toLocaleDateString('ca-ES', {weekday: 'long', day: 'numeric', month: 'long'}); }

  // ① botiga
  function pintaBots() {
    var x = D.x || [];
    if (D.b.length === 1 && !x.length) est.bot = D.b[0].c;
    if (C.bot && D.b.some(function (b) { return b.c === C.bot; })) est.bot = C.bot;
    $('bots').innerHTML = (D.b.map(function (b) { return '<button type="button" class="raj' + (b.c === est.bot ? ' on' : '') + '" data-b="' + b.c + '"><span class="ic">🏪</span><span class="nm">' + esc(b.n) + '</span></button>'; }).join('')
      + x.map(function (b) { return '<a class="raj ext" href="' + esc(b.u) + '"><span class="ic">🏪</span><span class="nm">' + esc(b.n) + '</span>' + (b.e ? '<span class="emp">' + esc(b.e) + ' ↗</span>' : '') + '</a>'; }).join(''))
      || '<p class="mut">Cap botiga accepta encàrrecs ara.</p>';
  }
  $('bots').addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-b]'); if (!b) return; est.bot = +b.dataset.b;
    Array.prototype.forEach.call(this.querySelectorAll('[data-b]'), function (x) { x.classList.toggle('on', x === b); });
    peu(); setTimeout(function () { ves(2); }, 250);
  });

  // ② dia: calendari, en verd els dies de recollida; el triat en vermell
  function pintaCal() {
    var ok = D.okd || [], h = '';
    if (!ok.length) { $('cal').innerHTML = '<p class="avis">Ara no hi ha cap dia per recollir.</p>'; return; }
    var set = {}; ok.forEach(function (d) { set[d] = 1; });
    var y = +ok[0].slice(0, 4), m = +ok[0].slice(5, 7) - 1, yf = +ok[ok.length - 1].slice(0, 4), mf = +ok[ok.length - 1].slice(5, 7) - 1;
    for (var k = 0; k < 14 && (y < yf || (y === yf && m <= mf)); k++) {
      h += '<div class="mes"><div class="mt">' + MESOS[m] + ' ' + y + '</div><div class="sem"><span>dl</span><span>dt</span><span>dc</span><span>dj</span><span>dv</span><span>ds</span><span>dg</span></div><div class="dd">';
      var pri = (new Date(y, m, 1).getDay() + 6) % 7, nd = new Date(y, m + 1, 0).getDate();
      for (var i = 0; i < pri; i++) h += '<span></span>';
      for (var d = 1; d <= nd; d++) {
        var s = y + '-' + ('0' + (m + 1)).slice(-2) + '-' + ('0' + d).slice(-2);
        h += set[s] ? '<button type="button" class="v' + (s === est.dia ? ' r' : '') + '" data-d="' + s + '">' + d + '</button>' : '<span class="x">' + d + '</span>';
      }
      h += '</div></div>';
      m++; if (m > 11) { m = 0; y++; }
    }
    $('cal').innerHTML = h;
  }
  $('cal').addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-d]'); if (!b) return; est.dia = b.dataset.d; est.mal = {};
    Array.prototype.forEach.call(this.querySelectorAll('[data-d]'), function (x) { x.classList.toggle('r', x === b); });
    peu(); carrega(est.dia, function () { if (est.p === 5) pintaArts(); setTimeout(function () { if (est.p === 2) ves(3); }, 300); });   // 2.556: si ja ha tocat Següent, no el torna enrere
  });

  // ③ hora: números grans amb ▲ ▼; hores d'1 en 1, minuts de 15 en 15
  function rellotge() {
    var on = rh >= 0; $('rh').textContent = on ? ('0' + rh).slice(-2) : '--'; $('rm').textContent = on ? ('0' + rm).slice(-2) : '--';
    $('hora').value = on ? ('0' + rh).slice(-2) + ':' + ('0' + rm).slice(-2) : ''; peu();
  }
  $('rell').addEventListener('click', function (ev) {
    var b = ev.target.closest('button'); if (!b) return;
    if (b.dataset.h) rh = (rh + +b.dataset.h + 24) % 24;
    if (b.dataset.m) { rm += 15 * +b.dataset.m; if (rm >= 60) { rm = 0; rh = (rh + 1) % 24; } else if (rm < 0) { rm = 45; rh = (rh + 23) % 24; } }
    rellotge();
  });

  // ④ dades
  function dadesOk() {
    if ($('tel').value.replace(/\D/g, '').length < 9) { err('Escriu el telèfon (9 xifres).'); $('tel').focus(); return false; }
    if ($('nom').value.trim().length < 2) { err('Escriu el teu nom.'); $('nom').focus(); return false; }
    var em = $('email').value.trim(); if (em && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { err('L\'email no és correcte (o deixa\'l buit).'); $('email').focus(); return false; }
    return true;
  }

  // ⑤ articles en icones; en tocar-ne un, finestra amb − quantitat +
  function foto(a, gi) {
    var ic = ICG[gi % ICG.length];
    return a.i ? '<img src="' + BMP + encodeURIComponent(a.i) + '.png" alt="" loading="lazy" onerror="this.outerHTML=\'<span class=ic>' + ic + '</span>\'">' : '<span class="ic">' + ic + '</span>';
  }
  function pintaArts() {
    var h = ''; est.arts = {}; refrescaArts(); Object.keys(est.q).forEach(function (k) { if (!est.arts[k]) delete est.q[k]; });   // 2.779: un article que ja no hi és no es pot quedar amagat a l'encàrrec
    D.g.forEach(function (g, gi) {
      h += '<div class="grup g' + (gi % 6) + '"><h3><span class="ic">' + ICG[gi % ICG.length] + '</span>' + esc(g.n) + '</h3><div class="rajoles arts">';
      g.a.forEach(function (a) {
        est.arts[a.a] = a; est.gi[a.a] = gi;
        if (!a.ok && est.q[a.a]) delete est.q[a.a];
        var q = est.q[a.a] || 0;
        var pot = a.ok && (a.q == null || q < a.q), mal = est.mal[a.a];
        // 2.420 (l'usuari: «la quantitat fes-ho com abans a la part baixa de la icona, sense entrar a la icona»): − n + a sota; tocar la foto = una més
        h += '<div class="art' + (!a.ok ? ' no' : '') + (q ? ' te' : '') + (!a.ok || mal ? ' mal' : '') + '">' + (q ? '<span class="badge">' + q + '</span>' : '')
          + '<button type="button" class="foto"' + (pot ? ' data-p="' + a.a + '"' : ' tabindex="-1"') + ' aria-label="Afegir ' + esc(a.n) + '">' + foto(a, gi) + '</button>'
          + '<div class="tx"><span class="nm">' + esc(a.n) + '</span><span class="pr">' + (a.p != null ? e2(a.p) : '') + '</span>'
          + (!a.ok || mal ? '<span class="m">' + esc(a.ok ? mal.m : a.m) + '</span>' : (a.q != null ? '<span class="q">En queden ' + a.q + '</span>' : '')) + '</div>'
          + '<div class="qty"><button type="button" data-m="' + a.a + '"' + (!a.ok || !q ? ' disabled' : '') + ' aria-label="Treure">−</button><b>' + q + '</b>'
          + '<button type="button" data-p="' + a.a + '"' + (!pot ? ' disabled' : '') + ' aria-label="Afegir">+</button></div></div>';
      });
      h += '</div></div>';
    });
    $('grups').innerHTML = h || '<p class="avis">Aquest dia no hi ha articles. Tria un altre dia.</p>';
    peu(); fletxes();
  }
  $('grups').addEventListener('click', function (ev) {
    // 2.779: només els botons. El pas sencer també porta data-p="5": el − no restava i afegia d'amagat l'article 5, i l'encàrrec es rebutjava
    var m = ev.target.closest('button[data-m]'), p = m ? null : ev.target.closest('button[data-p]'); if (!p && !m) return;
    est.mal = {}; var k = (p || m).dataset[p ? 'p' : 'm']; est.q[k] = Math.max(0, (est.q[k] || 0) + (p ? 1 : -1)); if (!est.q[k]) delete est.q[k]; pintaArts();
  });

  // ⑥ tiquet amb el total i com es paga
  function limit() {
    var d = new Date(est.dia + 'T12:00:00'); d.setDate(d.getDate() - (C.dpag || 5));
    var av = new Date(); av.setHours(12, 0, 0, 0); if (d < av) d = av;
    return ('0' + d.getDate()).slice(-2) + '/' + ('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear();
  }
  function pintaTiq() {
    var t = 0, h = '<div class="tiq"><div class="tc">🏪 <b>' + esc(nomBot()) + '</b><br>📅 ' + esc(diaLlarg(est.dia)) + ' · 🕒 ' + esc($('hora').value) + '<br>👤 ' + esc($('nom').value.trim()) + ' · 📞 ' + esc($('tel').value.trim()) + ($('email').value.trim() ? '<br>✉️ ' + esc($('email').value.trim()) : '') + '</div><table>';
    Object.keys(est.q).forEach(function (k) { var a = est.arts[k], mal = est.mal[k];
      if (mal) { h += '<tr class="mal"><td>' + est.q[k] + ' × ' + esc(mal.n) + '<br><small>⛔ ' + esc(mal.m) + '</small></td><td class="r">—</td></tr>'; return; }
      if (!a) return; var imp = est.q[k] * (a.p || 0); t += imp;
      h += '<tr><td>' + est.q[k] + ' × ' + esc(a.n) + '</td><td class="r">' + e2(imp) + '</td></tr>'; });
    h += '<tr class="tot"><td>TOTAL</td><td class="r">' + e2(t) + '</td></tr></table></div>';
    if (hiHaMal()) h += '<div class="malb"><button type="button" class="gran" id="malt">🗑 Treure els vermells i continuar</button><button type="button" class="gran" id="malc">✏️ Canviar la quantitat</button></div>';
    $('tiq').innerHTML = h;
    if ($('malt')) { $('malt').onclick = function () { Object.keys(est.mal).forEach(function (k) { delete est.q[k]; }); est.mal = {}; if (Object.keys(est.q).length) { err(''); pintaTiq(); peu(); window.scrollTo(0, 0); } else ves(5); }; $('malc').onclick = function () { Object.keys(est.mal).forEach(function (k) { if (!est.arts[k] || !est.arts[k].ok) delete est.q[k]; }); ves(5); }; }
    $('paga').innerHTML = (C.biz ? '<button type="button" class="raj' + (est.paga === 'bizum' ? ' on' : '') + '" data-g="bizum"><span class="ic">📱</span><span class="nm">Pagar per Bizum</span></button>' : '')
      + '<button type="button" class="raj' + (est.paga === 'botiga' ? ' on' : '') + '" data-g="botiga"><span class="ic">🏪</span><span class="nm">Passaré per una botiga a pagar-lo</span></button>';
    $('paga').classList.toggle('tria1', !est.paga);   // 2.560: s'il·luminen d'una a l'altra fins que en tria una
    $('lim').innerHTML = '⏰ S\'ha de pagar com a molt tard el <b>' + limit() + '</b> (' + (C.dpag || 5) + ' dies abans de recollir-lo).';
  }
  $('paga').addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-g]'); if (!b) return; est.paga = b.dataset.g; this.classList.remove('tria1');
    Array.prototype.forEach.call(this.querySelectorAll('[data-g]'), function (x) { x.classList.toggle('on', x === b); }); peu();
  });

  // 2.558: ▲ Amunt / ▼ Avall a la pàgina dels articles; no surten si hi cap tot, i s'apaga la que ja no pot anar més enllà
  function fletxes() {
    var f = $('fletxes'); if (!f) return;
    var de = document.documentElement; document.body.classList.toggle('ambfl', est.p === 5); f.hidden = est.p !== 5;
    if (est.p !== 5) return;
    var max = de.scrollHeight - window.innerHeight, y = window.pageYOffset;
    if (max < 20) { f.hidden = true; return; }
    $('famunt').disabled = y < 5; $('favall').disabled = y > max - 5;
  }
  function mou(s) {
    var h = document.querySelector('header'), vis = $('peu').getBoundingClientRect().top - Math.max(0, h ? h.getBoundingClientRect().bottom : 0);
    window.scrollBy({top: s * Math.max(120, vis * 0.8), behavior: 'smooth'});
  }
  $('famunt').onclick = function () { mou(-1); }; $('favall').onclick = function () { mou(1); };
  window.addEventListener('scroll', fletxes, {passive: true}); window.addEventListener('resize', fletxes);

  // ---- botons del peu ----
  $('enr').onclick = function () { if (est.p > 1) ves(est.p - 1); };
  $('seg').onclick = function () {
    if (est.p === 4 && !dadesOk()) return;
    if (est.p < 6) { ves(est.p + 1); return; }
    fer(this);
  };
  var cli = {nom: '', tel: '', email: ''};   // 2.560: final() esborra els camps de la pàgina; aquí queden les dades del client
  function fer(b) {
    err(''); b.disabled = true; cli = {nom: $('nom').value.trim(), tel: $('tel').value.trim(), email: $('email').value.trim()};
    fetch(url('fer'), {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({botiga: est.bot, dia: est.dia, hora: $('hora').value,
      nom: $('nom').value, tel: $('tel').value, email: $('email').value.trim(), obs: $('obs').value, web: $('web').value, paga: est.paga, lin: Object.keys(est.q).map(function (k) { return [+k, est.q[k]]; })})})
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d.error) {
          // 2.779: carrega() esborrava l'avís de seguida i no es veia el motiu: ara es torna a posar, amb els articles que fallen en vermell
          est.mal = {}; (d.arts || []).forEach(function (x) { est.mal[x.a] = {n: x.n, m: x.m}; });
          var diu = function () { pintaTiq(); peu(); err(d.error); if (d.arts) window.scrollTo(0, 0); };
          b.disabled = false; diu(); carrega(est.dia, function () { refrescaArts(); diu(); }); return;
        }
        final(d, !!(C.prova || d.prova)); preguntaDades(d);
      }).catch(function () { err('Sense connexió. Torna-ho a provar.'); b.disabled = false; });
  }
  // ---- 2.560: la imatge de l'encàrrec. Una web no pot fer la captura de pantalla del mòbil: es dibuixa amb les mateixes dades ----
  function imatge(d) {
    var W = 720, M = 40, c = document.createElement('canvas'), x = c.getContext('2d'), y = 0, L = [], logo = document.querySelector('header .logo img'), F = 'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif';
    function talla(t, f, w) {   // línies que hi caben
      x.font = f; var o = [], l = '';
      String(t).split(' ').forEach(function (p) { var n = l ? l + ' ' + p : p; if (l && x.measureText(n).width > w) { o.push(l); l = p; } else l = n; });
      o.push(l); return o;
    }
    function text(t, px, o) {
      o = o || {}; var f = (o.b ? '800 ' : '400 ') + px + 'px ' + F, dr = o.dr ? 170 : 0;
      talla(t, f, W - 2 * M - dr).forEach(function (s, i) { var yy = y + px; L.push(function () { x.font = f; x.fillStyle = o.c || '#000'; x.textAlign = o.e ? 'left' : 'center'; x.fillText(s, o.e ? M : W / 2, yy); if (o.dr && !i) { x.textAlign = 'right'; x.fillText(o.dr, W - M, yy); } }); y += Math.round(px * 1.35); });
    }
    function ratlla() { var yy = y + 10; L.push(function () { x.strokeStyle = '#cdb795'; x.lineWidth = 2; x.setLineDash([8, 6]); x.beginPath(); x.moveTo(M, yy); x.lineTo(W - M, yy); x.stroke(); x.setLineDash([]); }); y += 26; }
    y = 28;
    if (logo && logo.complete && logo.naturalWidth) { var k = Math.min(360 / logo.naturalWidth, 130 / logo.naturalHeight), lw = logo.naturalWidth * k, lh = logo.naturalHeight * k, ly = y; L.push(function () { x.drawImage(logo, (W - lw) / 2, ly, lw, lh); }); y += lh + 18; }
    text('Encàrrec Nº ' + d.doc, 44, {b: 1, c: '#2c7a3a'});
    var tds = document.querySelectorAll('.fet .barres td'), amp = [];
    Array.prototype.forEach.call(tds, function (t) { amp.push([+t.getAttribute('width') || 0, t.getAttribute('bgcolor') === '#000000']); });
    if (amp.length) { var tot = amp.reduce(function (s, a) { return s + a[0]; }, 0), z = Math.max(1, Math.floor((W - 2 * M) / tot)), by = y + 6; L.push(function () { var bx = Math.round((W - tot * z) / 2); amp.forEach(function (a) { if (a[1]) { x.fillStyle = '#000'; x.fillRect(bx, by, a[0] * z, 90); } bx += a[0] * z; }); }); y += 112; }
    text(d.botiga, 32, {b: 1}); text('Recollida: ' + d.dia + (d.hora ? ' · ' + d.hora : ''), 28, {b: 1}); text(cli.nom + ' · ' + cli.tel, 26);
    ratlla(); d.lin.forEach(function (l) { text(l[0] + ' × ' + l[1], 26, {e: 1, dr: l[2] + ' €'}); }); text('TOTAL', 34, {e: 1, b: 1, dr: d.total + ' €'}); ratlla();
    if (d.bizum_tel) { text('Bizum al número', 26); text(d.bizum_tel, 46, {b: 1}); if (d.bizum_nom) text(d.bizum_nom, 22, {c: '#555'}); text('Concepte', 26); text(d.concepte, 46, {b: 1}); }
    else text('Es paga en qualsevol de les nostres botigues amb el número d\'encàrrec ' + d.doc, 26);
    text('Pagar com a molt tard el ' + d.pagar, 28, {b: 1, c: '#a33'});
    c.width = W; c.height = Math.ceil(y + 26); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); L.forEach(function (f) { f(); });
    try { var q = atob(c.toDataURL('image/png').split(',')[1]), a = new Uint8Array(q.length); for (var i = 0; i < q.length; i++) a[i] = q.charCodeAt(i); return new Blob([a], {type: 'image/png'}); } catch (e) { return null; }
  }
  function guarda(im, d) {
    if (!im) return;
    var nom = 'encarrec-' + d.tienda + '-' + d.doc + '.png', ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (ios && navigator.canShare) {   // iPhone: el menú de compartir té «Desar la imatge»
      try { var f = new File([im], nom, {type: 'image/png'}); if (navigator.canShare({files: [f]})) { navigator.share({files: [f]}).catch(function () {}); return; } } catch (e) {}
    }
    var u = URL.createObjectURL(im), a = document.createElement('a'); a.href = u; a.download = nom; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
  }
  function copia(b, txt, mes) {
    if (!b) return;
    var lab = b.textContent;
    function diu(ok) { b.textContent = ok ? '✔ Copiat' : 'No s\'ha pogut copiar'; setTimeout(function () { b.textContent = lab; }, 2500); }
    function antic() {   // mòbils sense navigator.clipboard
      var x = document.createElement('textarea'), ok = false; x.value = txt; x.readOnly = true; x.style.cssText = 'position:fixed;top:0;left:0;opacity:0'; document.body.appendChild(x);
      x.select(); x.setSelectionRange(0, txt.length); try { ok = document.execCommand('copy'); } catch (e) {} x.remove(); diu(ok);
    }
    b.onclick = function () { if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(function () { diu(true); }, antic); else antic(); if (mes) mes(); };
  }
  function final(d, demo) {
    $('peu').remove(); window.scrollTo(0, 0);
    $('app').innerHTML = (demo ? '<div class="demo"><div class="ic">🧪</div><b>AIXÒ ÉS UNA DEMO</b><br>Empresa de proves: l\'encàrrec nº ' + esc(d.doc) + ' s\'ha gravat i ja surt a la botiga (ENCÀRRECS). Així és com ho veurà el client.<br><button type="button" class="gran" onclick="location.reload()">↺ Tornar a provar</button></div>' : '')
      + '<div class="fet"><div class="ic">✅</div><h2>Encàrrec fet! Nº ' + esc(d.doc) + '</h2>' + (d.barres ? '<div class="barres" style="overflow-x:auto">' + d.barres + '</div>' : '') + '<p>🏪 <b>' + esc(d.botiga) + '</b><br>📅 ' + esc(d.dia) + (d.hora ? ' · 🕒 ' + esc(d.hora) : '') + '<br>👤 ' + esc($('nom').value.trim()) + ' · 📞 ' + esc($('tel').value.trim()) + ($('email').value.trim() ? '<br>✉️ ' + esc($('email').value.trim()) : '') + '</p>'
      + '<table>' + d.lin.map(function (l) { return '<tr><td>' + l[0] + ' × ' + esc(l[1]) + '</td><td class="r">' + esc(l[2]) + ' €</td></tr>'; }).join('') + '<tr><td><b>Total</b></td><td class="r"><b>' + esc(d.total) + ' €</b></td></tr></table>'
      + (d.bizum_tel ? '<div class="biz"><div class="ic">📱</div>Envia per <b>Bizum</b><div class="imp">' + esc(d.total) + ' €</div>al número<div class="tel">' + esc(d.bizum_tel) + '</div>' + (d.bizum_nom ? '<div class="mut">' + esc(d.bizum_nom) + '</div>' : '') + ''
         + '<div style="margin-top:12px">amb el concepte</div><div class="con">' + esc(d.concepte) + '</div><br><button type="button" class="gran" id="bcop">📋 Copiar número i concepte</button><div class="mut">També es guarda una imatge de l\'encàrrec al mòbil.</div>'
         + '<div class="lim">⏰ Com a molt tard el <b>' + esc(d.pagar) + '</b></div></div>'
         : '<div class="biz pb"><div class="ic">🏪</div>Passa per qualsevol de les nostres botigues a pagar-lo amb el número d\'encàrrec <b>' + esc(d.doc) + '</b><div class="lim">⏰ Com a molt tard el <b>' + esc(d.pagar) + '</b></div><br><button type="button" class="gran" id="bimg">📷 Guardar la imatge</button></div>')
      + '<p class="mod">✏️ Si vols canviar alguna cosa, passa per qualsevol de les nostres botigues amb el número d\'encàrrec (<b>' + esc(d.doc) + '</b>).</p>'
      + (d.email ? '<p>✉️ T\'hem enviat l\'encàrrec a <b>' + esc(d.email) + '</b>.</p>' : '')
      + '<p>Recull-lo a la botiga dient el teu nom o el número d\'encàrrec, o ensenyant aquest codi.</p>'
      + '<div class="gracies">🙏 Moltes gràcies!</div></div>';
    // 2.560 (l'usuari: «només hi ha d'haver un copiar número i concepte» · «podem fer una captura de pantalla al copiar»)
    var im = imatge(d);
    copia($('bcop'), String(d.bizum_tel || '').replace(/\D/g, '') + ' ' + d.concepte, function () { guarda(im, d); });
    if ($('bimg')) $('bimg').onclick = function () { guarda(im, d); };
  }

  // ---- 2.490 (l'usuari: «a l'inici i al final un botó de sortir, i pregunta: vols sortir sense fer l'encàrrec? sí o no») ----
  // 2.491 (l'usuari: «si porta 15 minuts sense acabar, anul·lar l'encàrrec i tancar la sessió; tot això es grava a l'activitat, i com a
  // encàrrec fallit amb les dades aportades»): també en sortir amb «Sí» es grava el fallit (si havia triat o escrit alguna cosa)
  var MINUTS = 15, tancada = false;
  function fet() { return !!document.querySelector('.fet'); }
  function dades() {
    var v = function (i) { var x = $(i); return x ? x.value : ''; };
    return {botiga: est.bot, dia: est.dia, hora: v('hora'), nom: v('nom'), tel: v('tel'), email: v('email').trim(), obs: v('obs'), paga: est.paga, pas: est.p,
      lin: Object.keys(est.q).map(function (k) { return [+k, est.q[k]]; })};
  }
  function fallit(motiu) {
    try { var b = JSON.stringify(Object.assign({motiu: motiu}, dades()));
      fetch(url('fallit'), {method: 'POST', credentials: 'same-origin', keepalive: true, headers: {'Content-Type': 'application/json'}, body: b}).catch(function () {}); } catch (e) {}
  }
  function tanca(motiu) {
    if (tancada) return; tancada = true; clearTimeout(rel);
    var d = $('dsortir'); if (d) d.hidden = true;
    if (!fet()) fallit(motiu);
    if (motiu === 'sortir') { try { window.close(); } catch (e) {} }   // si la finestra l'ha obert un enllaç, es tanca
    setTimeout(function () {
      var m = $('app'), p = $('peu'); if (m) m.hidden = true; if (p) p.hidden = true;
      Array.prototype.forEach.call(document.querySelectorAll('header [data-sortir]'), function (b) { b.hidden = true; });
      if (motiu === 'fora') { $('adeui').textContent = '🚫'; $('adeut').textContent = 'Massa intents: l\'encàrrec s\'ha anul·lat'; $('adeup').textContent = 'Torna-ho a provar d\'aquí a una hora.'; $('tornar').hidden = true; }
      if (motiu === 'temps') { $('adeui').textContent = '⏰'; $('adeut').textContent = 'Han passat ' + MINUTS + ' minuts i l\'encàrrec s\'ha anul·lat'; }
      // 2.493 (l'usuari: «si has confirmat l'encàrrec, al fer sortir un rètol de moltes gràcies pel teu encàrrec»)
      if (motiu === 'fet') { $('adeui').textContent = '🙏'; $('adeut').textContent = 'Moltes gràcies pel teu encàrrec' + (cli.nom ? ', ' + cli.nom.split(' ')[0] : '') + '!'; $('adeup').textContent = 'Et l\'esperem a la botiga. Ja pots tancar aquesta pàgina.'; $('tornar').textContent = '🥐 Fer un altre encàrrec'; }
      $('adeu').hidden = false; window.scrollTo(0, 0);
    }, 250);
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-sortir]'), function (b) { b.addEventListener('click', function () {
    if (fet()) { tanca('fet'); return; }   // l'encàrrec ja està fet: surt sense preguntar
    $('dsortir').hidden = false; $('dsortirNo').focus();
  }); });
  // el botó de baix és dins #app, que final() esborra: el de dalt continua
  $('dsortirSi').addEventListener('click', function () { tanca('sortir'); });
  $('dsortirNo').addEventListener('click', function () { $('dsortir').hidden = true; });
  $('dsortir').addEventListener('click', function (ev) { if (ev.target === this) this.hidden = true; });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && !$('dsortir').hidden) $('dsortir').hidden = true; });
  $('tornar').addEventListener('click', function () { location.reload(); });
  // 15 minuts des que s'obre la pàgina; amb el mòbil adormit el setTimeout s'atura, per això també es mira l'hora en tornar
  var inici = Date.now(), rel = setTimeout(function () { if (!fet()) tanca('temps'); }, MINUTS * 60000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden && !tancada && !fet() && Date.now() - inici >= MINUTS * 60000) tanca('temps'); });

  // ---- 2.494 (l'usuari: «fes una fitxa de client, nom i telèfon, a la web, per saludar») ----
  // la fitxa es grava a l'Oficina (web_cli); aquest mòbil recorda nom, telèfon i email per saludar i omplir-los la propera vegada.
  // No es busca el nom pel telèfon al servidor: ningú no pot veure el nom d'un altre escrivint-ne el telèfon.
  var CLAU = 'f360enc_cli';
  // 2.495 (l'usuari: «pregunta: vols que et guardem les dades o les esborrem?»): només amb «Sí» es fa la fitxa i el mòbil les recorda
  function preguntaDades(d) {
    var dd = {nom: cli.nom, tel: cli.tel, email: cli.email, salut: typeof salutWeb === 'string' ? salutWeb : ''}, fet = document.querySelector('.fet'); if (!fet) return;
    fet.insertAdjacentHTML('afterbegin', '<div class="guarda" id="guarda"><div class="ic">💾</div><p><b>Vols que et guardem les dades</b><br>(nom, telèfon i email) per a la propera vegada?</p>'
      + '<div class="bb"><button type="button" class="si" id="gsi">Sí, guardeu-les</button><button type="button" class="no" id="gno">No, esborreu-les</button></div></div>');
    function respon(si) {
      try { if (si) localStorage.setItem(CLAU, JSON.stringify(dd)); else localStorage.removeItem(CLAU); } catch (e) {}
      fetch(url('client'), {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({botiga: d.tienda, doc: d.doc, tel: dd.tel, si: si ? 1 : 0})}).catch(function () {});
      $('guarda').innerHTML = si ? '<div class="ic">✅</div><p><b>Guardades.</b> La propera vegada et saludarem i ja hi seran.</p>' : '<div class="ic">🗑️</div><p><b>Esborrades.</b> No guardem les teves dades (només les d\'aquest encàrrec, per a la botiga).</p>';
    }
    $('gsi').onclick = function () { respon(true); }; $('gno').onclick = function () { respon(false); };
  }
  function recorda() { try { localStorage.setItem(CLAU, JSON.stringify({nom: $('nom').value.trim(), tel: $('tel').value.trim(), email: $('email').value.trim()})); } catch (e) {} }
  function client() { try { var x = JSON.parse(localStorage.getItem(CLAU) || 'null'); return x && x.nom ? x : null; } catch (e) { return null; } }
  (function () {
    var cl = client(), s1 = document.querySelector('section.pas[data-p="1"]'); if (!cl || !s1) return;
    $('nom').value = cl.nom || ''; $('tel').value = cl.tel || ''; $('email').value = cl.email || '';
    var nom1 = String(cl.nom).split(' ')[0];
    s1.insertAdjacentHTML('afterbegin', '<div class="hola" id="hola"><span class="ic">👋</span><div>' + (cl.salut ? '<b>' + esc(cl.salut) + '</b>' : '<b>Hola, ' + esc(nom1) + '!</b><br>Quina alegria tornar-te a veure.') + '</div>'
      + '<button type="button" class="nosoc" id="nosoc">No sóc ' + esc(nom1) + '</button></div>');
    $('nosoc').onclick = function () { try { localStorage.removeItem(CLAU); } catch (e) {} $('nom').value = $('tel').value = $('email').value = ''; $('hola').remove(); };
  })();

  // 2.498 (l'usuari: «quan es posa el telèfon, en sortir del camp ja l'ha de saludar i omplir l'email si hi és»): nom + telèfon → si hi ha
  // fitxa de client web amb aquest telèfon, salutació, nom (si és buit) i email. L'usuari: «només consulta el telèfon».
  var holaFet = '', salutWeb = '';
  function holaTel() {
    var t = $('tel').value.replace(/\D/g, '').replace(/^34(\d{9})$/, '$1');
    if (!/^[6789]\d{8}$/.test(t) || holaFet === t) return;
    holaFet = t;
    fetch(url('hola'), {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({tel: t})})
      .then(function (r) { return r.json(); }).then(function (d) {
        if (d && d.fora) { tanca('fora'); return; }   // 2.499: 10 telèfons que no hi són → fora
        if (!d || !d.ok) return;
        var v = $('hola4'); if (v) v.remove();
        var nom1 = String(d.nom).split(' ')[0];
        document.querySelector('section.pas[data-p="4"] .camps').insertAdjacentHTML('beforebegin', '<div class="hola" id="hola4"><span class="ic">👋</span><div>' + (d.salut ? '<b>' + esc(d.salut) + '</b>' + (d.email ? '<br>T\'hem posat l\'email.' : '') : '<b>Hola, ' + esc(nom1) + '!</b><br>Ja et coneixem' + (d.email ? ': t\'hem posat l\'email.' : '.')) + '</div></div>');
        salutWeb = d.salut || '';   // 2.506: la salutació de la fitxa (buida = la de sempre)
        if (!$('nom').value.trim()) $('nom').value = d.nom;
        if (d.email && !$('email').value.trim()) $('email').value = d.email;
      }).catch(function () {});
  }
  $('tel').addEventListener('change', holaTel); $('tel').addEventListener('blur', holaTel);
  carrega('', function () { pintaBots(); ves(est.bot && C.bot ? 2 : 1); });
})();
