// Impressió a la impressora assignada (2.149, 27/11/2026; veure erpweb/inc/impressores.php).
// Es carrega a totes les pàgines de l'Oficina, l'Obrador i la caixa. Canvia window.print(): si el document d'aquesta pàgina té impressora
// per a aquest aparell (Utilitats › Impressores), s'envia al programa «fleca360 Impressió» de l'ordinador de la impressora; si no, la
// finestra d'imprimir del navegador, com sempre. També les finestres que s'obren per imprimir (tiquet sense connexió, etiquetes...).
(function () {
  'use strict';
  if (window.__f360imp) return; window.__f360imp = true;
  var me = document.currentScript, API = new URL('../imp_envia.php', me ? me.src : location.href).href, IW = /[?&]w=([a-z0-9-]+)/.exec(me ? me.src : ''), IQ = IW ? '&' : '?'; if (IW) API += '?w=' + IW[1];   // 2.623: l'empresa de la pàgina
  // Quin document és cada pàgina
  var PAG = {
    'ticket.php': 'tpv_tiquet', 'caja.php': 'tpv_tiquet', 'albtic.php': 'tpv_albtic', 'cerrar.php': 'tpv_z', 'parcial.php': 'tpv_parcial',
    'previsio.php': 'tpv_previsio', 'regul.php': 'tpv_regul',
    'etiquetes_imp.php': 'ofi_etiqueta',   // 2.186: Producció › Imprimir Etiqueta
    'albara_imp.php': 'ofi_albara', 'factura_imp.php': 'ofi_factura', 'compra_imp.php': 'ofi_compra',
    'obfab.php': 'obr_fab', 'produccio_imp.php': 'obr_repart', 'obpicking.php': 'obr_repart', 'appcc.php': 'obr_appcc'
  };
  function docDe(w) {
    if (w.__f360doc) return w.__f360doc;
    var p = (w.location.pathname || '').split('/'), f = p.pop() || '', app = p.pop() || '';
    if (f === 'llistart_imp.php' && /[?&]tipus=eti\b/.test(w.location.search)) return 'ofi_etiqueta';
    return PAG[f] || (app === 'tpvweb' ? 'tpv_altres' : 'ofi_llistat');
  }
  var cache = {}, sabut = {};
  function mira(doc) {
    if (!cache[doc]) cache[doc] = fetch(API + IQ + 'a=mira&doc=' + encodeURIComponent(doc), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).catch(function () { return { cap: 1 }; })
      .then(function (m) { sabut[doc] = m; return m; });
    return cache[doc];
  }
  // ---- 2.153 / TPV 3.32 (l'usuari: «la impresión pasa por pantalla, ha de ir directo a la impresora»): el que s'obre NOMÉS per imprimir
  // (finestra en blanc que s'omple, o una pàgina amb ?print=1 / ?imprimir=1) es fa en un marc amagat: no surt a la pantalla i va a la
  // impressora assignada (o, si no n'hi ha, a la del navegador; amb Chrome --kiosk-printing, sense preguntar). Si la pàgina no
  // s'imprimeix (un error, «cap document»...), s'ensenya damunt la pantalla per veure què passa.
  // Tauletes i mòbils sense programa d'impressió: com abans (finestra nova), perquè el navegador del mòbil no imprimeix bé un marc.
  var UA = navigator.userAgent || '', MOBIL = /Android|iPhone|iPad|iPod|Mobile/i.test(UA) || (/Macintosh/.test(UA) && navigator.maxTouchPoints > 1);
  function potMarc(doc) { var m = sabut[doc]; return (m && m.imp && +m.connectat) || !MOBIL; }
  function ensenya(f) {
    f.style.cssText = 'position:fixed;left:3vw;top:3vh;width:94vw;height:94vh;border:2px solid #555;background:#fff;z-index:99998;box-shadow:0 6px 30px rgba(0,0,0,.5)';
    var x = document.createElement('button'); x.type = 'button'; x.textContent = '✕'; x.title = 'Tancar';
    x.style.cssText = 'position:fixed;right:3vw;top:3vh;z-index:99999;font:22px Arial;width:44px;height:44px;border:0;background:#b3261e;color:#fff;cursor:pointer';
    x.onclick = function () { f.remove(); x.remove(); }; document.body.appendChild(x);
  }
  function marc(url, doc) {
    if (!document.body || !potMarc(doc || docDe(window))) return null;
    // 2.286 (01/12/2026, l'usuari: «la sigue mandando dos veces»): la mateixa adreça demanada dues vegades en 5 s (doble clic / doble toc) només s'imprimeix una vegada
    if (url) { var ara = Date.now(); window.__f360marcs = window.__f360marcs || {}; if (ara - (window.__f360marcs[url] || 0) < 5000) return { close: function () {}, print: function () {}, document: document }; window.__f360marcs[url] = ara; }
    var f = document.createElement('iframe'); f.dataset.f360ocult = '1'; f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1;
    var q = dependenta(window); if (q) f.dataset.qui = q;
    f.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;height:1160px;border:0;opacity:0;pointer-events:none';
    document.body.appendChild(f);
    var w = f.contentWindow;
    try { w.__f360doc = doc || docDe(window); enganxa(w); w.close = function () { f.remove(); }; } catch (e) {}
    f.addEventListener('load', function () {   // una pàgina del servidor: si als 2,5 s no s'ha imprès, s'ensenya
      var cw = f.contentWindow; try { if (!cw || cw.location.href === 'about:blank') return; } catch (e) { return; }
      setTimeout(function () { try { if (f.isConnected && !cw.__f360imprimit && f.dataset.f360ocult) { delete f.dataset.f360ocult; ensenya(f); } } catch (e) {} }, 2500);
    });
    setTimeout(function () { if (f.dataset.f360ocult) f.remove(); }, 180000);   // ja ha tingut temps d'imprimir
    if (url) f.src = url;
    return w;
  }
  // Avís petit a baix (no fa servir res de la pàgina)
  function avis(w, txt, err, ms) {
    try { if (w.frameElement && w.frameElement.dataset.f360ocult) w = w.parent; } catch (e) {}   // marc amagat: l'avís, a la pàgina de sota
    try {
      var d = w.document, el = d.getElementById('f360imp');
      if (!el) { el = d.createElement('div'); el.id = 'f360imp'; d.body.appendChild(el); }
      el.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:99999;padding:10px 18px;border-radius:8px;font:15px Arial,sans-serif;'
        + 'box-shadow:0 4px 18px rgba(0,0,0,.35);color:#fff;background:' + (err ? '#b3261e' : '#2e7d32') + ';max-width:90vw';
      el.className = 'np'; el.textContent = txt; clearTimeout(el._t);
      if (ms) el._t = setTimeout(function () { el.remove(); }, ms);
    } catch (e) {}
  }
  // Còpia del document per imprimir: sense scripts, sense les barres de la pantalla (.eines, .np) i amb l'adreça base per a imatges i estils
  function html(w) {
    var d = w.document, c = d.documentElement.cloneNode(true);
    c.querySelectorAll('script,.eines,.np,#f360imp,#f360text,dialog').forEach(function (n) { n.remove(); });
    // Caixa 5.31 (l'usuari: «al imprimir (la Z) se ha quedado atascada imprimiendo en blanco»): una pàgina que només ha d'imprimir un tros
    // (la Z: #zimp, o qualsevol [data-f360nomes]) envia NOMÉS aquest tros, sense la resta amagada que feia paper en blanc
    var nomes = c.querySelector('[data-f360nomes]') || c.querySelector('#zimp'), cos = c.querySelector('body');
    if (nomes && cos) { while (cos.firstChild) cos.removeChild(cos.firstChild); nomes.removeAttribute('style'); cos.appendChild(nomes);
      // sense @page, el programa d'impressió el feia A4 (29,7 cm de paper de tiquet, quasi tot en blanc): la mida justa del tiquet (80 mm d'ample
      // i l'alçada del tros a 72 mm, mesurada a la pàgina) + 10 mm
      var orig = d.querySelector('[data-f360nomes]') || d.getElementById('zimp'), alt = 200;
      try {   // a la pantalla fa ~380 px d'ample; a 72 mm (272 px) les línies llargues es parteixen: l'alçada creix en proporció
        var amp = 72 / 25.4 * 96, f = Math.max(1, (orig.clientWidth || amp) / amp);
        alt = Math.max(60, Math.ceil(orig.scrollHeight * f * 25.4 / 96) + 10);
      } catch (e) {}
      var stz = d.createElement('style'); stz.textContent = '@page{size:80mm ' + alt + 'mm;margin:0}html,body{margin:0;padding:0;height:auto!important;min-height:0!important}body *{visibility:visible!important}#zimp,[data-f360nomes]{position:static!important;border:0!important;margin:0 0 0 3mm!important;padding:0!important;width:72mm;max-width:none!important}';
      (c.querySelector('head') || c).appendChild(stz); }
    // 2.167: fora els onload/onclick… (p. ex. <body onload="window.print()"> de l'albarà senzill): al programa d'impressió, l'Edge que fa
    // el PDF obria la finestra d'imprimir i no feia el PDF («L'Edge no ha fet el PDF del document»)
    [c].concat([].slice.call(c.querySelectorAll('*'))).forEach(function (n) {
      for (var i = n.attributes.length - 1; i >= 0; i--) if (/^on/i.test(n.attributes[i].name)) n.removeAttribute(n.attributes[i].name);
    });
    var head = c.querySelector('head'); if (!head) { head = d.createElement('head'); c.insertBefore(head, c.firstChild); }
    var b = d.createElement('base'); b.href = d.baseURI; head.insertBefore(b, head.firstChild);
    var st = d.createElement('style'); st.textContent = 'body{background:#fff!important}'; head.appendChild(st);
    // els valors escrits als camps (no són a l'HTML)
    var orig = d.querySelectorAll('input,textarea,select'), copia = c.querySelectorAll('input,textarea,select');
    for (var i = 0; i < orig.length && i < copia.length; i++) {
      var o = orig[i], k = copia[i];
      if (o.tagName === 'SELECT') { [].forEach.call(k.options, function (op, j) { if (o.options[j] && o.options[j].selected) op.setAttribute('selected', ''); else op.removeAttribute('selected'); }); }
      else if (o.type === 'checkbox' || o.type === 'radio') { if (o.checked) k.setAttribute('checked', ''); else k.removeAttribute('checked'); }
      else if (o.tagName === 'TEXTAREA') k.textContent = o.value; else k.setAttribute('value', o.value);
    }
    return '<!doctype html>' + c.outerHTML;
  }
  function text(w) {
    var b = w.document.body; if (!b) return '';
    var ja = w.document.getElementById('f360text'); if (ja) return ja.textContent;   // TPV 3.33: la pàgina ja dona el text fet per a la impressora de tiquets
    var ocults = [].slice.call(b.querySelectorAll('.eines,.np,#f360imp,script,dialog')).filter(function (n) { return n.style.display !== 'none'; });
    ocults.forEach(function (n) { n.__d = n.style.display; n.style.display = 'none'; });
    var t = b.innerText;
    ocults.forEach(function (n) { n.style.display = n.__d; });
    return t.replace(/\n{3,}/g, '\n\n').trim();
  }
  function seguiment(w, id, on) {
    var n = 0;
    (function torna() {
      if (++n > 40) { avis(w, '⏳ ' + on + ': encara no ha dit res. Mira que l\'ordinador estigui engegat.', true, 8000); return; }
      setTimeout(function () {
        fetch(API + IQ + 'a=estat&id=' + id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (e) {
          if (e.estat === 'F') avis(w, '✔ Imprès a ' + on, false, 3500);
          else if (e.estat === 'E') avis(w, '✗ ' + on + ': ' + (e.error || 'error'), true, 10000);
          else torna();
        }).catch(torna);
      }, 1000);
    })();
  }
  // 2.161 (l'usuari: «también la dependienta»): el nom de la dependienta de la caixa (#cajNom), a la pàgina o a la que l'ha obert (marc amagat)
  function dependenta(w) {
    try { if (w.frameElement && w.frameElement.dataset.qui) return w.frameElement.dataset.qui; } catch (e) {}   // la que hi havia en obrir-lo (després la caixa ja passa a la següent)
    var ws = [w]; try { if (w.parent && w.parent !== w) ws.push(w.parent); } catch (e) {} try { if (w.opener) ws.push(w.opener); } catch (e) {}
    for (var i = 0; i < ws.length; i++) { try { var el = ws[i].document.getElementById('cajNom'); if (el && el.textContent.trim() && el.textContent.trim() !== '—') return el.textContent.trim(); } catch (e) {} }
    return '';
  }
  // ---- 2.372 (l'usuari: «a ver si va más rápido»): dins del programa fleca360.exe, si la impressora del document és d'AQUEST ordinador,
  // el programa la fa ell mateix (sense passar pel servidor ni fer el PDF amb l'Edge: de ~5 s a ~1 s). Si falla, com sempre (servidor).
  function exe() { try { var a = window.top.pywebview && window.top.pywebview.api; return a && a.imprimir && a.lloc ? a : null; } catch (e) { return null; } }
  var llocP = null;
  function lloc() { var a = exe(); if (!a) return Promise.resolve(null); if (!llocP) llocP = a.lloc().catch(function () { llocP = null; return null; }); return llocP; }
  // 2.386: dins del fleca360.exe, un cop per sessió, l'ordinador i les seves impressores van al servidor (Utilitats › Impressores)
  (function registra(n) {
    try { if (sessionStorage.getItem('f360exe')) return; } catch (e) { return; }
    if (!exe()) { if (n < 15) setTimeout(function () { registra(n + 1); }, 1000); return; }
    lloc().then(function (l) {
      if (!l || !l.pc) return;
      var fd = new FormData(); fd.append('a', 'exe'); fd.append('pc', l.pc); fd.append('imps', JSON.stringify(l.impressores || [])); fd.append('versio', l.versio || '');
      fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (j) {
          if (j && j.ok) try { sessionStorage.setItem('f360exe', '1'); } catch (e) {}
          // 2.694: el programa 1.23 fa també de «fleca360 Impressió» (un sol programa per ordinador): rep la clau i la cua del servidor
          if (j && j.token && exe().agent) exe().agent({ url: j.url, token: j.token }).catch(function () {});
        }).catch(function () {});
    });
  })(0);
  // Caixa 4.96: el tiquet amb nocal=1 a l'adreça no obre el calaix (cobrat sense efectiu, o ja obert en donar el canvi)
  // Caixa 5.82 (19/12/2026, l'usuari: «cuando salen listados por impresora de tickets la caja no se ha de abrir»): el calaix només l'obre el tiquet de venda
  // Caixa 5.87 (19/12/2026, l'usuari: «cuando imprimimos un ticket nunca se abre la caja» · «si hay datáfono, en 0 no hay caja»): imprimir no obre MAI el calaix;
  // només l'obre calaix() (cobrar en efectiu, tornar diners, el botó CALAIX, comptar la Z)
  function nocal() { return true; }   // 5.33: la Z ho diu amb <meta name="f360nocal">
  // Caixa 5.13: una pàgina pot demanar les seves còpies (la Z: Configuració Tiquet › Còpies de la Z) amb <meta name="f360copies">
  function copiesPag(w) { try { var c = w.document.querySelector('meta[name=f360copies]'); return c ? Math.max(1, Math.min(9, parseInt(c.content, 10) || 1)) : 0; } catch (e) { return 0; } }
  function local(w, doc, m) {
    return lloc().then(function (l) {
      if (!l || !m || !m.imp || !l.pc || String(m.pc || '').toLowerCase() !== String(l.pc).toLowerCase() || (l.impressores || []).indexOf(m.imp) < 0) return false;
      // 2.467: la doble cara la fa el programa des de la 1.18; un d'abans → pel servidor (o la finestra del navegador) i s'avisa
      if (+m.doble && !(parseFloat(l.versio) >= 1.18)) { avis(w, '⚠ Per imprimir a doble cara cal el programa fleca360 1.18 (torna\'l a instal·lar: l\'adreça és a l\'Oficina, Empresa › Clau per activar un terminal)', true, 7000); return false; }
      try { exe().posa_lloc({ empresa: m.empresa || '', ter: m.ter || 0, ter_nom: m.ter_nom || '', web: location.host }); } catch (e) {}
      var on = m.imp, tt = m.mode === 'T' ? text(w) : '', hh = m.mode === 'T' ? '' : html(w);
      var clau = doc + '|' + (hh || tt).length + '|' + (hh || tt).slice(-400), dalt = window; try { dalt = window.top; dalt.__f360x = dalt.__f360x; } catch (e) { dalt = window; }
      if (dalt.__f360darrer && dalt.__f360darrer.k === clau && Date.now() - dalt.__f360darrer.t < 8000) return true;   // 2.285: el mateix, dues vegades en 8 s
      dalt.__f360darrer = { k: clau, t: Date.now() };
      avis(w, '🖨️ ' + on + '...');
      return exe().imprimir({ imp: m.imp, mode: m.mode === 'T' ? 'T' : 'G', html: hh, text: tt, copies: copiesPag(w) || +m.copies || 1, calaix: +m.calaix && !nocal(w) ? 1 : 0, doble: +m.doble ? 1 : 0 }).then(function (r) {
        var err = r && r.ok ? '' : (r && r.error) || 'error';
        var fd = new FormData(); fd.append('a', 'fet'); fd.append('doc', doc); fd.append('titol', w.document.title || ''); fd.append('qui', dependenta(w)); fd.append('error', err); if (m.ag) { fd.append('xarxa', 1); fd.append('ag', m.ag); fd.append('impr', m.imp); }
        fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
        if (err) { dalt.__f360darrer = null; avis(w, '✗ ' + on + ': ' + err + ' · ho provo pel servidor', true, 6000); return false; }
        avis(w, '✔ Imprès a ' + on, false, 2500); return true;
      });
    }).catch(function () { return false; });
  }
  function imprimir(w, original) {
    var doc = docDe(w);
    w.__f360imprimit = true;   // el marc amagat sap que la pàgina s'ha imprès (si no, s'ensenya)
    // 2.191: la impressora triada al desplegable de la pantalla (si no se'n tria cap, la del document)
    var tria = null; try { tria = w.__f360tria || null; } catch (e) {}
    if (tria === 'nav') { original(); return Promise.resolve(); }
    return mira(doc).then(function (m) {
      if (!tria && m && !m.cap && m.imp) return local(w, doc, m).then(function (fet) { if (!fet) return pelServidor(m); });
      return pelServidor(m);
    }).catch(function () { original(); });
    function pelServidor(m) {
      if (!tria && (!m || m.cap || !m.imp)) { original(); return; }
      var on = tria ? tria.imp + (tria.pc ? ' (' + tria.pc + ')' : '') : m.imp + (m.pc ? ' (' + m.pc + ')' : '');
      if (!(tria ? +tria.con : +m.connectat)) { avis(w, '✗ L\'ordinador ' + ((tria ? tria.pc : m.pc) || '') + ' de la impressora no està connectat: surt la finestra del navegador.', true, 7000); setTimeout(original, 400); return; }
      avis(w, '🖨️ Enviant a ' + on + '...');
      var fd = new FormData(); fd.append('a', 'envia'); fd.append('doc', doc); fd.append('titol', w.document.title || '');
      if (tria) { fd.append('ag', tria.ag); fd.append('impr', tria.imp); }
      if (nocal(w)) fd.append('nocal', 1);
      if (copiesPag(w)) fd.append('copies', copiesPag(w));
      var hh = html(w), tt = text(w);
      // 2.285 (01/12/2026, l'usuari: «yo envío una y salen dos»): el mateix document enviat dues vegades en 8 s només s'imprimeix una vegada
      var clau = doc + '|' + hh.length + '|' + hh.slice(-400), dalt = window; try { dalt = window.top; dalt.__f360x = dalt.__f360x; } catch (e) { dalt = window; }
      if (dalt.__f360darrer && dalt.__f360darrer.k === clau && Date.now() - dalt.__f360darrer.t < 8000) return;
      dalt.__f360darrer = { k: clau, t: Date.now() };
      fd.append('html', hh); fd.append('text', tt);
      fd.append('qui', dependenta(w));   // 2.161: a la caixa, la dependienta que hi ha posada
      return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        if (r.ok) { avis(w, '🖨️ Enviat a ' + on); seguiment(w, r.id, on); return; }
        if (r.cap) { original(); return; }
        avis(w, '✗ ' + (r.error || 'No s\'ha pogut enviar') + ' · surt la finestra del navegador', true, 7000); setTimeout(original, 400);
      });
    }
  }
  // ---- 2.201 (l'usuari): VIGILÀNCIA: si s'envien més de 10 fulls a imprimir, es diu quants són i es pregunta si és correcte (Sí / No) ----
  var MAX_FULLS = 10;
  function fulls(w) {
    try {
      var d = w.document, n = d.querySelectorAll('.lfull').length || d.querySelectorAll('.full').length || d.querySelectorAll('div.pag').length;
      if (!n) n = Math.max(1, Math.round((d.documentElement.scrollHeight || 0) / 1123));   // sense fulls marcats: l'alçada en fulls A4
      return n;
    } catch (e) { return 1; }
  }
  /** La pregunta surt a la finestra de dalt (la impressió directa es fa en un marc amagat, on no es veuria). */
  function preguntaFulls(w, n) {
    return new Promise(function (resol) {
      var tw = w; try { if (w.top && w.top.document && w.top.document.body) tw = w.top; } catch (e) { tw = w; }
      var d = tw.document, es = (d.documentElement.lang || '') === 'es';
      var dl = d.createElement('dialog');
      dl.setAttribute('style', 'border:2px solid #b3261e;border-radius:10px;padding:18px 22px;max-width:460px;font:16px system-ui,Arial,sans-serif;color:#000;background:#fff');
      dl.innerHTML = '<p style="margin:0 0 6px;font-size:20px;font-weight:700">⚠ ' + (es ? 'Vas a imprimir ' : 'Vas a imprimir ') + n + (es ? ' hojas' : ' fulls') + '</p>'
        + '<p style="margin:0 0 16px">' + (es ? '¿Es correcto?' : 'És correcte?') + '</p>'
        + '<div style="display:flex;gap:12px;justify-content:flex-end"><button type="button" data-r="1" style="font:700 16px Arial;padding:8px 26px;background:#cfe8cf;color:#000;border:1px solid #2e7d32;border-radius:6px;cursor:pointer">Sí</button>'
        + '<button type="button" data-r="0" style="font:700 16px Arial;padding:8px 26px;background:#f6d5d2;color:#000;border:1px solid #b3261e;border-radius:6px;cursor:pointer">No</button></div>';
      var fet = false; function fi(v) { if (fet) return; fet = true; try { dl.close(); } catch (e) {} dl.remove(); resol(v); }
      dl.querySelector('[data-r="1"]').addEventListener('click', function () { fi(true); });
      dl.querySelector('[data-r="0"]').addEventListener('click', function () { fi(false); });
      dl.addEventListener('cancel', function (ev) { ev.preventDefault(); fi(false); });
      dl.addEventListener('keydown', function (ev) { if (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight') { var bs = dl.querySelectorAll('button'), i = [].indexOf.call(bs, d.activeElement); bs[(i + 1) % bs.length].focus(); } });
      d.body.appendChild(dl);
      try { dl.showModal(); } catch (e) { fi(tw.confirm(n + (es ? ' hojas. ¿Es correcto?' : ' fulls. És correcte?'))); return; }
      dl.querySelector('[data-r="0"]').focus();   // per defecte No: un Intro sense mirar no envia 40 fulls
    });
  }
  function enganxa(w) {
    try {
      if (!w || w.__f360print) return; var orig = w.print;
      w.__f360print = true; w.__f360orig = function () { orig.call(w); };   // 2.567: la finestra del navegador, per a prepara()
      w.print = function () {
        var fes = function () { imprimir(w, function () { orig.call(w); }); };
        var n = fulls(w);
        if (n <= MAX_FULLS) { fes(); return; }
        w.__f360imprimit = true;   // el marc amagat no s'ha d'ensenyar mentre es pregunta
        preguntaFulls(w, n).then(function (si) {
          if (si) { fes(); return; }
          avis(w, '✗ ' + ((w.document.documentElement.lang || '') === 'es' ? 'Impresión cancelada' : 'Impressió cancel·lada') + ' (' + n + ')', true, 4000);
        });
      };
    } catch (e) {}
  }
  enganxa(window);
  mira(docDe(window));   // es pregunta ja, perquè en prémer Imprimir vagi de pressa
  // ---- 2.191 (l'usuari: «en pantalla elegir impresora; en todos los listados coge la predeterminada o la del documento, pero se puede elegir otra»):
  // a les pàgines que es veuen a la PANTALLA amb la barra d'imprimir (.eines: llistats, albarans, factures, etiquetes...), un desplegable
  // amb totes les impressores; ve triada la del document (Utilitats › Impressores) o, si no en té, la finestra del navegador
  function triador() {
    try { if (window.frameElement && window.frameElement.dataset.f360ocult) return; } catch (e) {}
    if (/\/tpvweb\//.test(location.pathname)) return;
    var bar = document.querySelector('.eines'); if (!bar || bar.querySelector('#f360sel')) return;
    var doc = docDe(window);
    fetch(API + IQ + 'a=llista&doc=' + encodeURIComponent(doc), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d) return; d.agents = d.agents || [];   // 2.584: sense cap impressora coneguda també surt, amb la finestra del navegador
      var s = document.createElement('select'); s.id = 'f360sel'; s.title = 'Impressora';
      s.style.cssText = 'font:14px Arial;padding:5px 6px;margin-right:8px;max-width:42vw;color:#000;background:#fff';
      var o = document.createElement('option'); o.value = 'nav'; o.textContent = document.documentElement.lang === 'es' ? 'Ventana del navegador (elegir a mano)' : 'Finestra del navegador (triar a mà)'; s.appendChild(o);
      var mapa = {};
      d.agents.forEach(function (a) { if (!a.imps.length) return;
        var g = document.createElement('optgroup'); g.label = a.pc + (+a.con ? '' : ' · no connectat');
        a.imps.forEach(function (imp) { var k = a.ag + '|' + imp; mapa[k] = { ag: a.ag, imp: imp, pc: a.pc, con: a.con };
          var op = document.createElement('option'); op.value = k; op.textContent = '🖨️ ' + imp + (d.def && +d.def.ag === +a.ag && d.def.imp === imp ? ' ★' : ''); g.appendChild(op); });
        s.appendChild(g); });
      var def = d.def ? d.def.ag + '|' + d.def.imp : 'nav'; s.value = mapa[def] ? def : 'nav';
      var posa = function () { if (!Object.keys(mapa).length) return; window.__f360tria = s.value === 'nav' ? 'nav' : (s.value === def && d.def ? null : mapa[s.value]); };
      s.addEventListener('change', posa); posa();
      var b = bar.querySelector('button[onclick*="print"]') || bar.querySelector('button');
      if (b) bar.insertBefore(s, b); else bar.appendChild(s);
    }).catch(function () {});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', triador); else triador();
  // ---- 2.585 (l'usuari: «guardar y elegir qué formato quieres en todas las impresiones por pantalla: PDF, Excel o CSV»): «Guardar com» a les
  // pàgines amb la barra .eines que no són llistats (els llistats ja el porten: inc/llistat.php). Ho fa assets/llistat_pdf.js amb el que es veu.
  // desa(titol, f, o): f = pdf | xlsx | csv. Primer es pregunta ON i amb quin nom (finestra de Windows; l'usuari: «pide en qué formato y dónde»);
  // si el navegador no en té (mòbils, Firefox), a Descàrregues. o.url = l'Excel / CSV el fa el servidor; o.pag = el PDF d'una altra pàgina (marc amagat).
  var TIPUS = { pdf: ['PDF', 'application/pdf'], xlsx: ['Excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], csv: ['CSV', 'text/csv'] };
  function motor(w) {
    if (w.F360taula) return Promise.resolve(w);
    return new Promise(function (ok, no) { var sc = w.document.createElement('script'); sc.src = new URL('llistat_pdf.js' + (me ? new URL(me.src).search : ''), me ? me.src : location.href).href;
      sc.onload = function () { ok(w); }; sc.onerror = function () { no(new Error('llistat_pdf.js')); }; w.document.head.appendChild(sc); });
  }
  function desa(titol, f, o) {
    o = o || {}; var es = document.documentElement.lang === 'es', d = new Date(), z = function (x) { return ('0' + x).slice(-2); }, marcP = null;
    var nom = (String(titol).replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 100) || 'fleca360') + ' ' + d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + '.' + f;
    var on = Promise.resolve(null);
    if (window.showSaveFilePicker) {
      var ac = {}; ac[TIPUS[f][1]] = ['.' + f];
      try { on = window.showSaveFilePicker({ id: 'fleca360', startIn: 'documents', suggestedName: nom, types: [{ description: TIPUS[f][0], accept: ac }] }).catch(function (e) { if (e && e.name === 'AbortError') return 'no'; return null; }); } catch (e) {}
    }
    return on.then(function (h) {
      if (h === 'no') return false;   // Cancel·lar
      avis(window, '⏳ ' + (es ? 'Guardando ' : 'Guardant ') + TIPUS[f][0] + '...');
      var b;
      if (f !== 'pdf' && o.url) b = fetch(o.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok || !/attachment/i.test(r.headers.get('Content-Disposition') || '')) throw new Error(es ? 'el servidor no ha dado el archivo' : 'el servidor no ha donat el fitxer'); return r.blob(); });
      else if (o.pag) b = new Promise(function (ok, no) {
        marcP = document.createElement('iframe'); marcP.dataset.f360ocult = '1'; marcP.setAttribute('aria-hidden', 'true'); marcP.tabIndex = -1; marcP.style.cssText = 'position:fixed;left:-10000px;top:0;width:1200px;height:1160px;border:0;opacity:0;pointer-events:none';
        marcP.addEventListener('load', function () { var w = marcP.contentWindow; try { if (!w.document.querySelector('div.pag,.full')) { no(new Error(es ? 'el listado no ha salido' : 'el llistat no ha sortit')); return; } } catch (e) { no(e); return; } motor(w).then(function () { return w.F360pdf(titol); }).then(ok, no); });
        marcP.src = o.pag; document.body.appendChild(marcP);
      });
      else b = motor(window).then(function (w) { return f === 'pdf' ? w.F360pdf(titol) : w.F360taula(f === 'csv'); });
      return b.then(function (bl) {
        if (h) return h.createWritable().then(function (w) { return w.write(bl).then(function () { return w.close(); }); }).then(function () { return h.name; });
        var a = document.createElement('a'), u = URL.createObjectURL(bl); a.href = u; a.download = nom; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
        return nom + (es ? ' (Descargas)' : ' (Descàrregues)');
      }).then(function (n) { avis(window, '✔ ' + (es ? 'Guardado: ' : 'Guardat: ') + n, false, 4000); return true; });
    }).catch(function (e) { avis(window, '✗ ' + (es ? 'No se ha podido guardar: ' : 'No s\'ha pogut guardar: ') + (e && e.message || e), true, 9000); return false; })
      .then(function (r) { if (marcP) marcP.remove(); return r; });
  }
  function guardar() {
    try { if (window.frameElement && window.frameElement.dataset.f360ocult) return; } catch (e) {}
    if (/\/tpvweb\//.test(location.pathname)) return;
    var bar = document.querySelector('.eines'); if (!bar || document.getElementById('blgua')) return;
    var es = document.documentElement.lang === 'es', s = document.createElement('span'); s.style.cssText = 'position:relative;display:inline-block;margin-left:6px';
    s.innerHTML = '<button type="button" id="blgua" aria-haspopup="true" aria-expanded="false">💾 ' + (es ? 'Guardar como' : 'Guardar com') + ' ▾</button><span id="lgmenu" style="display:none;position:absolute;left:0;top:100%;z-index:50;margin-top:3px;min-width:100%;background:#fff;border:1px solid #888;border-radius:6px;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,.4)">'
      + [['pdf', '📄 PDF'], ['xlsx', '📊 Excel'], ['csv', '🧾 CSV']].map(function (f) { return '<button type="button" data-f="' + f[0] + '" style="display:block;width:100%;margin:0;border:0;border-bottom:1px solid #ddd;border-radius:0;background:#fff;color:#000;text-align:left;padding:10px 16px;white-space:nowrap">' + f[1] + '</button>'; }).join('') + '</span>';
    bar.appendChild(s);
    var b = s.firstChild, m = s.lastChild, obre = function (o) { m.style.display = o ? 'block' : 'none'; b.setAttribute('aria-expanded', o ? 'true' : 'false'); };
    b.addEventListener('click', function (e) { e.stopPropagation(); obre(m.style.display === 'none'); });
    document.addEventListener('click', function () { obre(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.style.display !== 'none') { e.preventDefault(); obre(false); b.focus(); } });
    m.addEventListener('click', function (e) {
      var x = e.target.closest('button[data-f]'); if (!x) return;
      obre(false); b.disabled = true; desa(document.title, x.dataset.f).then(function () { b.disabled = false; });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', guardar); else guardar();
  // Finestres noves en blanc que s'omplen amb document.write i s'imprimeixen (tiquet sense connexió, etiquetes, producció):
  // agafen el document de la pàgina que les obre, o window.__f360docFinestra si la pàgina en diu un altre.
  var obre = window.open;
  window.open = function (url) {
    var u = url == null ? '' : String(url), nomesImp = !u || u === 'about:blank' || /[?&](print|imprimir)=1(&|#|$)/.test(u), w;
    if (nomesImp) {   // 2.153: el que s'obre només per imprimir no surt a la pantalla
      w = marc(u && u !== 'about:blank' ? u : '', window.__f360docFinestra || null);
      if (w) { window.__f360docFinestra = null; return w; }
    }
    w = obre.apply(window, arguments);
    if (w && (!url || url === 'about:blank')) {
      try { w.__f360doc = window.__f360docFinestra || docDe(window); enganxa(w); } catch (e) {}
      window.__f360docFinestra = null;
    }
    return w;
  };
  // ---- 2.567 Impressió de la nit (nit.php): prepara(url, doc, textos «sense dades») carrega el document en un marc amagat i diu quants fulls té;
  // envia() l'imprimeix i NO acaba fins que la impressora ha contestat: {estat: F imprès · N finestra del navegador · P encara no ha contestat · E error, on, error}
  function prepara(url, doc, buits, tria) {   // 2.568: tria = {ag, imp, pc, con}: una altra impressora que la del document
    delete cache[doc];   // l'ordinador de la impressora es pot haver engegat després d'obrir la pantalla
    return Promise.all([mira(doc), new Promise(function (resol) {
      var f = document.createElement('iframe'), tmr = setTimeout(function () { resol([f, false]); }, 120000); f.dataset.f360ocult = '1'; f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1;
      f.style.cssText = 'position:fixed;left:-10000px;top:0;width:820px;height:1160px;border:0;opacity:0;pointer-events:none';
      f.addEventListener('load', function () { clearTimeout(tmr); resol([f, true]); }); f.src = url; document.body.appendChild(f);
    })]).then(function (x) {
      var m = x[0] || {}; if (tria && !(m.imp === tria.imp && m.pc === tria.pc)) m = { imp: tria.imp, pc: tria.pc, connectat: tria.con, mode: 'G', copies: 1, calaix: 0, doble: 0, empresa: m.empresa, ter: m.ter, ter_nom: m.ter_nom, ag: tria.ag };
      var f = x[1][0], w = f.contentWindow, r = { estat: 'error', txt: 'Error', fulls: 0, albarans: 0, treu: function () { f.remove(); }, impr: m.imp ? m.imp + (m.pc ? ' (' + m.pc + ')' : '') : '', copies: Math.max(1, +m.copies || 1) };
      if (!x[1][1]) { r.txt = '⏳ ' + url.split('?')[0]; return r; }
      try {
        var d = w.document, t = (d.body && d.body.innerText || '').trim();
        if (/\/(login|index|salir)\.php$/.test(w.location.pathname)) { r.estat = 'entra'; return r; }
        r.txt = t.slice(0, 200) || 'Error';
        if (buits.some(function (b) { return t.indexOf(b) >= 0; })) { r.estat = 'buit'; return r; }
        var n = d.querySelectorAll('.pag').length && d.querySelector('div.pag > *') && !d.querySelector('.full') ? d.querySelectorAll('div.pag').length : d.querySelectorAll('.full').length;
        if (!n || (d.querySelector('.lfull') && !d.querySelector('table.ll')) || (d.querySelector('.full') && !d.querySelector('.full table'))) return r;   // un avís o un error, no un document
        r.fulls = n; r.estat = 'be'; var ks = new URL(w.location.href).searchParams.get('ks'); r.albarans = ks ? ks.split(',').length : 0;
      } catch (e) { r.txt = String(e && e.message || e); return r; }
      r.envia = function () { return envia(w, doc, m); };
      return r;
    });
  }
  function envia(w, doc, m) {
    var on = m.imp ? m.imp + (m.pc ? ' (' + m.pc + ')' : '') : '', dalt = window; try { dalt = window.top; dalt.__f360x = dalt.__f360x; } catch (e) { dalt = window; }
    var nav = function () { w.focus(); (w.__f360orig || w.print).call(w); return { estat: 'N', on: '' }; };
    if (!m.imp) return new Promise(function (ok) { setTimeout(function () { ok(nav()); }, 100); });
    dalt.__f360darrer = null;
    return local(w, doc, m).then(function (fet) {
      if (fet) return { estat: 'F', on: on };
      if (!+m.connectat) return { estat: 'E', on: on, error: (document.documentElement.lang === 'es' ? 'el ordenador de la impresora no está conectado' : 'l\'ordinador de la impressora no està connectat') };
      var fd = new FormData(); fd.append('a', 'envia'); fd.append('doc', doc); fd.append('titol', w.document.title || ''); fd.append('html', html(w)); fd.append('text', text(w)); fd.append('qui', ''); if (nocal(w)) fd.append('nocal', 1); if (m.ag) { fd.append('xarxa', 1); fd.append('ag', m.ag); fd.append('impr', m.imp); }
      return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        if (!r.ok) return { estat: 'E', on: on, error: r.error || 'error' };
        return new Promise(function (ok) { var n = 0; (function torna() {
          if (++n > 120) { ok({ estat: 'P', on: on }); return; }
          setTimeout(function () { fetch(API + IQ + 'a=estat&id=' + r.id, { credentials: 'same-origin' }).then(function (q) { return q.json(); }).then(function (e) {
            if (e.estat === 'F') ok({ estat: 'F', on: on }); else if (e.estat === 'E') ok({ estat: 'E', on: on, error: e.error || 'error' }); else torna(); }).catch(torna); }, 1000);
        })(); });
      });
    }).catch(function (e) { return { estat: 'E', on: on, error: String(e && e.message || e) }; });
  }
  // Caixa 4.64 (l'usuari: «para abrir el cajón no necesita imprimir»): obrir el calaix de la impressora de tiquets sense imprimir res.
  // Només si té marcat «Obrir calaix» (Gestió › COMUNICACIONS). Dins del fleca360.exe 1.22 amb la impressora al mateix ordinador, ell mateix;
  // si no, pel servidor (programa «fleca360 Impressió» 1.12). Torna {ok} / {cap} (no hi ha calaix) / {error}.
  function calaix(qui) {
    var doc = 'tpv_tiquet';
    return mira(doc).then(function (m) {
      if (!m || m.cap || !m.imp || !+m.calaix) return { cap: 1 };
      return lloc().then(function (l) {
        var aqui = l && l.pc && String(m.pc || '').toLowerCase() === String(l.pc).toLowerCase() && (l.impressores || []).indexOf(m.imp) >= 0 && parseFloat(l.versio) >= 1.22;
        if (aqui) return exe().imprimir({ imp: m.imp, mode: 'T', html: '', text: '@@CALAIX', copies: 1, calaix: 1, doble: 0 }).then(function (r) { return r && r.ok ? { ok: 1 } : { error: (r && r.error) || 'error' }; });
        var fd = new FormData(); fd.append('a', 'calaix'); fd.append('doc', doc); fd.append('qui', qui || '');
        return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
      });
    }).catch(function () { return { error: 'Sense connexió' }; });
  }
  window.F360imp = { desa: desa, docDe: docDe, mira: mira, marc: marc, prepara: prepara, lloc: lloc, calaix: calaix };
})();
