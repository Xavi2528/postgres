// 2.567 Impressió de la nit (nit.php): fa les adreces de cada línia, les prepara totes, pregunta una vegada i les envia una darrere l'altra.
(function () {
  'use strict';
  var T = window.NIT.t, BUIT = window.NIT.buit, fm = document.getElementById('fitxa'), cont = document.getElementById('files'), estat = document.getElementById('estat'), ocupat = false, canvi = false, nNova = 1000;
  var files = function () { return [].slice.call(cont.querySelectorAll('.nl')).filter(function (f) { return !f.hidden; }); };
  var camp = function (f, k) { return f.querySelector('[name$="[' + k + ']"]'); }, val = function (f, k) { var c = camp(f, k); return c ? c.value.trim() : ''; };
  var diu = function (f, cls, txt) { f.classList.remove('be', 'mal', 'ara'); if (cls) f.classList.add(cls); f.querySelector('.est').textContent = txt || ''; };
  function pinta() {
    files().forEach(function (f, i) {
      f.querySelector('.num').textContent = i + 1; f.classList.toggle('off', !camp(f, 'actiu').checked);
      var us = camp(f, 'tipus').selectedOptions[0].dataset.us; f.querySelectorAll('[data-u]').forEach(function (s) { s.hidden = us.indexOf(s.dataset.u) < 0; });
    });
    // l'ordre de la pantalla és el que es desa: els noms es tornen a numerar
    [].forEach.call(cont.children, function (f, i) { f.querySelectorAll('[name^="l["]').forEach(function (c) { c.name = c.name.replace(/^l\[[^\]]*\]/, 'l[' + i + ']'); }); });
  }
  // 2.568: les impressores (imp_envia.php?a=llista, per document) al desplegable de cada línia · 2.569: les de la xarxa de qui ho demana.
  // Un altre ordinador només pot rebre feina amb el programa «fleca360 Impressió»: amb el fleca360.exe sol, les seves surten però no es poden triar (a.no)
  var LL = {}, docL = function (f) { return val(f, 'tipus') === 'alb' ? 'ofi_albara' : 'ofi_llistat'; };
  function impressores(f) {
    var d = LL[docL(f)], s = camp(f, 'impr'), v = s.value, hi = !v, nomV = s.selectedOptions[0] ? s.selectedOptions[0].dataset.n || s.selectedOptions[0].textContent : ''; if (!d) return;
    s.textContent = ''; s.add(new Option(T.sempre + (d.def ? ' (' + d.def.imp + ')' : ' (' + T.sensimp + ')'), ''));
    d.agents.forEach(function (a) { if (!a.imps.length) return; var g = document.createElement('optgroup'); g.label = a.pc + (a.no ? ' · ' + T.calprog : !a.exe && !+a.con ? ' · ' + T.nocon : ''); a.imps.forEach(function (i) { var o = new Option(i, a.ag + '|' + i); o.dataset.n = i; if (o.value === v) hi = true; else if (a.no) o.disabled = true; g.appendChild(o); }); s.appendChild(g); });
    if (!hi) { var o = new Option(nomV + ' (' + T.noes + ')', v); o.dataset.n = nomV; s.add(o); }
    s.value = v;
  }
  function carrega(doc) {
    return Promise.all([fetch('imp_envia.php?a=llista&xarxa=1&doc=' + doc, { credentials: 'same-origin' }).then(function (r) { return r.json(); }), window.F360imp.lloc()]).then(function (x) {
      var d = x[0], aqui = String(x[1] && x[1].pc || '').toLowerCase(), l = d && d.agents || [];
      l.forEach(function (a) { a.no = !!(+a.exe && !+a.propi && a.pc.toLowerCase() !== aqui); }); LL[doc] = { agents: l, def: d && d.def || null };
    }).catch(function () {});
  }
  /** La impressora triada: null = la de sempre; false = no és en aquesta xarxa; .no = el seu ordinador no pot rebre feina d'un altre. */
  function triada(f) {
    var v = val(f, 'impr'); if (!v) return null; var r = false, d = LL[docL(f)];
    (d ? d.agents : []).forEach(function (a) { a.imps.forEach(function (i) { if (a.ag + '|' + i === v) r = { ag: a.ag, imp: i, pc: a.pc, con: a.con, no: a.no }; }); }); return r;
  }
  function dies() {
    var a = fm.elements.des.value, b = fm.elements.fin.value || a, o = []; if (!/^\d{4}-\d\d-\d\d$/.test(a) || !/^\d{4}-\d\d-\d\d$/.test(b) || a > b) return null;
    for (var d = new Date(a + 'T12:00:00Z'); o.length < 8; d.setUTCDate(d.getUTCDate() + 1)) { var s = d.toISOString().slice(0, 10); if (s > b) break; o.push(s); }
    return o.length && o.length <= 7 ? o : null;
  }
  /** 2.676: els filtres desats d'una línia ({p: [[nom, valor]...], t: resum}), triats a la pantalla del llistat. */
  var par = function (f) { try { var j = JSON.parse(val(f, 'par') || '{}'); return { p: Array.isArray(j.p) ? j.p : [], t: j.t || '' }; } catch (e) { return { p: [], t: '' }; } };
  var posaPar = function (f, j) { camp(f, 'par').value = JSON.stringify(j); f.querySelector('.res').textContent = j.t || T.tots; };
  /** Les adreces d'una línia. 2.570: com demana les dades cada llistat ho diu NIT_TIPUS (nit.php): un per dia, per setmana o per tot el període.
   *  2.676: els filtres són els de la pantalla del llistat (com fa el seu botó Impressora: X_imp.php?filtres), amb les dates de dalt. */
  function adreces(f, ds) {
    var tp = val(f, 'tipus'), D = window.NIT.tipus[tp], a = ds[0], b = ds[ds.length - 1], us = camp(f, 'tipus').selectedOptions[0].dataset.us, P = par(f).p;
    var v = function (k, u) { return us.indexOf(u) < 0 ? '' : val(f, k); }, extra = [['gcli', v('gcli', 'k')], ['cam', v('cam', 'm')]];
    var q = function (parells) { var u = new URLSearchParams(); parells.forEach(function (x) { if (x[1] !== '') u.append(x[0], x[1]); }); return D.p + '?' + u.toString(); };
    if (tp === 'alb') {   // els filtres de la icona Imprimir dels albarans: les sèries hi van juntes (sers=A,C); sense ordre triat, Viatge + Ruta
      var ss = P.filter(function (x) { return x[0] === 'sers'; }).map(function (x) { return x[1]; }), al = P.filter(function (x) { return x[0] !== 'sers'; });
      if (!al.some(function (x) { return x[0] === 'ord'; })) al.push(['ord', 'vr']);
      return [q([['doc', 'alb'], ['f1', a], ['f2', b], ['sers', ss.join(',')]].concat(al, extra))];
    }
    var fix = Object.keys(D.x).filter(function (k) { return !P.some(function (x) { return x[0] === k; }); }).map(function (k) { return [k, D.x[k]]; });
    var una = function (x, y) { return q(fix.concat(P, [['des', x], ['fin', y]], extra)); };
    if (D.d === '1') return ds.map(function (d) { return una(d, d); });
    if (D.d === '7') return ds.map(function (d) { var x = new Date(d + 'T12:00:00Z'); x.setUTCDate(x.getUTCDate() - (x.getUTCDay() + 6) % 7); return x.toISOString().slice(0, 10); }).filter(function (d, k, l) { return l.indexOf(d) === k; }).map(function (d) { return una(d, ''); });
    return [una(a, b)];
  }
  // ---- 2.676 (l'usuari: «lo que pide la línea es lo que tiene el listado que pedimos»): «Filtres» obre la MATEIXA pantalla del llistat en una finestra,
  //      sense les seves icones ni les dates (són les de dalt); «Acceptar» desa els seus camps a la línia. Impressió d'albarans: la finestra de la icona Imprimir.
  var AMAGA = ['des', 'fin', 'des2', 'fin2', 'n1', 'n2', 'f1', 'f2'];   // 2.681: el Període 2 del Llistat de Producció (per comparar) tampoc
  var text = function (n) { if (!n) return ''; var c = n.cloneNode(true); c.querySelectorAll('input,select,button,small').forEach(function (x) { x.remove(); }); return c.textContent.replace(/\s+/g, ' ').trim(); };
  /** El resum que surt a la línia: «Client: Inicial 5, Final 9 · Grup Article: 01 - PA · Sense «Treure els clients de baixa»». */
  function resum(form) {
    var o = [], g = {}, ord = [];
    [].forEach.call(form.elements, function (el) {
      if (!el.name || el.type === 'hidden' || el.tagName === 'BUTTON' || AMAGA.indexOf(el.name) >= 0 || el.closest('[hidden]')) return;
      var l = el.closest('label'), fs = el.closest('fieldset'), sc = el.closest('section'); if (sc && !form.contains(sc)) sc = null; var cap = text(fs && fs.querySelector('legend')) || text(sc && sc.querySelector('h4')), sp = l && l.querySelector('span'), v;
      if (el.type === 'checkbox') { if (el.checked === el.defaultChecked) return; if (!el.checked) { o.push(T.sense + ' «' + text(l) + '»'); return; } v = text(l); }
      else if (el.type === 'radio') { if (!el.checked || el.defaultChecked) return; v = text(l); }
      else if (el.tagName === 'SELECT') { if (!el.value) return; v = el.selectedOptions[0].textContent.trim(); if (!cap) cap = text(sp); }
      else { if (!String(el.value).trim() || (el.name === 'lletra' && +el.value === 8.6)) return; v =(sp ? text(sp) + ' ' : '') + String(el.value).trim(); }
      if (!(cap in g)) { g[cap] = []; ord.push(cap); } g[cap].push(v);
    });
    return ord.map(function (k) { return (k ? k + ': ' : '') + g[k].join(', '); }).concat(o).join(' · ');
  }
  var llegeix = function (form) { var p = []; new FormData(form).forEach(function (v, k) { if (AMAGA.indexOf(k) < 0 && typeof v === 'string' && v.trim() !== '') p.push([k, v.trim()]); }); return p; };
  /** Posa a la pantalla del llistat els filtres desats de la línia. */
  function omple(form, P) {
    var n = {}, vals = function (k) { return P.filter(function (x) { return x[0] === k; }).map(function (x) { return String(x[1]); }); };
    [].forEach.call(form.elements, function (el) {
      if (!el.name || el.type === 'hidden' || el.tagName === 'BUTTON' || AMAGA.indexOf(el.name) >= 0) return; var vs = vals(el.name);
      if (el.type === 'checkbox') el.checked = vs.indexOf(el.value) >= 0;
      else if (el.type === 'radio') { if (vs.length) el.checked = vs.indexOf(el.value) >= 0; }
      else if (el.name === 'lletra') { el.value = vs[0] || '8.6'; }   // 2.684: línia desada abans de la mida de lletra = la de sempre
      else { var i = n[el.name] = (n[el.name] || 0); n[el.name]++; el.value = vs[i] || ''; }
    });
    [].forEach.call(form.elements, function (el) { if (el.tagName === 'SELECT' || el.type === 'checkbox') el.dispatchEvent(new Event('change', { bubbles: true })); });   // els seus scripts (obrador → departaments, Totes)
  }
  function filtres(f) {
    var tp = val(f, 'tipus'), D = window.NIT.tipus[tp], alb = tp === 'alb', j = par(f), form = null;
    var d = document.createElement('dialog'); d.id = 'dfil';
    d.innerHTML = '<header><span></span><small></small><span class="sp"></span><button type="button"></button><button type="button"></button></header><iframe title=""></iframe>';
    d.querySelector('header span').textContent = '⚙️ ' + T.fil + ' · ' + camp(f, 'tipus').selectedOptions[0].textContent; d.querySelector('header small').textContent = T.datesd;
    var bs = d.querySelectorAll('header button'), ifr = d.querySelector('iframe'); bs[0].textContent = '✔ ' + T.acc; bs[1].textContent = T.surt; bs[0].disabled = true; ifr.title = T.fil;
    var fi = function (ok) { if (!d.isConnected) return; if (ok && form) { posaPar(f, { p: llegeix(form), t: resum(form) }); canvi = true; } d.close(); d.remove(); camp(f, 'tipus').focus(); };
    bs[0].onclick = function () { fi(true); }; bs[1].onclick = function () { fi(false); };
    d.addEventListener('cancel', function (e) { e.preventDefault(); fi(false); });
    ifr.addEventListener('load', function () {
      var w = ifr.contentWindow, doc = ifr.contentDocument; if (!doc || !doc.body) return;
      var st = doc.createElement('style'); st.textContent = '.finestra > .ftitol, .finestra > .feines { display: none !important; }'
        // 2.678 (l'usuari: «el llistat d'albarans surt sobre la pantalla d'albarans»): només la finestra d'imprimir, sense l'albarà a sota
        + (alb ? ' body > :not(dialog) { display: none !important; } html, body { background: #fff !important; } dialog.dimpnou::backdrop { background: #fff; } dialog.dimpnou { box-shadow: none !important; margin: 0 auto !important; top: 0 !important; }' : '');
      doc.head.appendChild(st);
      // Esc dins de la pantalla: tanca aquesta finestra (sense desar), no la pantalla del llistat (Esc = una pantalla enrere)
      w.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !doc.querySelector('dialog[open]:not(.dimpnou)')) { e.preventDefault(); e.stopPropagation(); fi(false); } }, true);
      var prepara = function (fr) {
        form = fr; fr.addEventListener('submit', function (e) { e.preventDefault(); }, true);
        // 2.678 (l'usuari: «el llistat de producció no surt»): a l'Ordre de producció la data no és dins de cap caixa i el <section> trobat era tota la finestra
        AMAGA.forEach(function (k) { var e = fr.elements[k]; if (!e || !e.closest) return; var dins = function (n) { return n && fr.contains(n) ? n : null; };
          var c = dins(e.closest('fieldset')) || dins(e.closest('section')) || dins(e.closest('label')); if (c) { c.hidden = true; c.style.display = 'none'; } });
        if (alb) { fr.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.defaultChecked = false; }); omple(fr, j.p); } else if (j.p.length) omple(fr, j.p);
        bs[0].disabled = false;
      };
      if (alb) {
        var bi = doc.getElementById('bimprang'); if (!bi) return; bi.click();
        var dd = doc.querySelector('dialog.dimpnou'); if (!dd) return;
        dd.querySelectorAll('footer button, header button.x').forEach(function (b) { b.style.display = 'none'; });
        dd.addEventListener('close', function () { fi(false); });
        prepara(dd.querySelector('form'));
      } else { var fr = doc.querySelector('form[data-llistat]'); if (fr) prepara(fr); }
    });
    ifr.src = alb ? 'albara.php?nou=1' : D.u;
    document.body.appendChild(d); d.showModal();
  }
  function pregunta(html, si) {
    return new Promise(function (ok) {
      var d = document.createElement('dialog'); d.id = 'dnit'; d.innerHTML = html + '<div class="b"><button type="button" data-r="1"></button><button type="button" data-r=""></button></div>';
      var bs = d.querySelectorAll('.b button'); bs[0].textContent = si; bs[1].textContent = T.no;
      var fi = function (r) { d.close(); d.remove(); ok(r); }; bs[0].onclick = function () { fi(true); }; bs[1].onclick = function () { fi(false); };
      d.addEventListener('cancel', function (e) { e.preventDefault(); fi(false); }); document.body.appendChild(d); d.showModal(); bs[1].focus();
    });
  }
  var esc = function (s) { var x = document.createElement('i'); x.textContent = s; return x.innerHTML; }, dmy = function (s) { return s.slice(8) + '/' + s.slice(5, 7) + '/' + s.slice(2, 4); };
  // el nom és el del llistat; amb el grup d'article i l'obrador triats, per distingir-ne dos d'iguals (producció de pa i de brioixeria)
  var nom = function (f) {
    var o = camp(f, 'tipus').selectedOptions[0], r = [o.textContent];
    var t = par(f).t; if (t) r.push(t.length > 70 ? t.slice(0, 68) + '…' : t);
    [['gcli', 'k'], ['cam', 'm']].forEach(function (x) { var s = camp(f, x[0]); if (s.value && o.dataset.us.indexOf(x[1]) >= 0) r.push(s.selectedOptions[0].textContent.replace(/^.*? - /, '')); });
    return r.join(' · ');
  };
  async function imprimeix(llista) {
    if (ocupat) return; var ds = dies(); if (!ds) { estat.textContent = T.dates; return; } if (!llista.length) { estat.textContent = T.cap; return; }
    ocupat = true; fm.querySelectorAll('button,input,select').forEach(function (b) { b.dataset.abans = b.disabled ? '1' : ''; b.disabled = true; }); window.addEventListener('beforeunload', avisa);
    var feina = [], mal = 0, fets = [], resum = [], fulls = 0;
    try {
      await Promise.all(['ofi_albara', 'ofi_llistat'].map(carrega));   // ara mateix: l'ordinador pot haver-se connectat després
      // 1. preparar-ho tot (marcs amagats) i comptar els fulls
      for (const f of llista) {
        diu(f, 'ara', T.prep); estat.textContent = T.prep + ' ' + nom(f); var L = { f: f, docs: [], n: 0, err: '', avis: '', imp: {} }; feina.push(L);
        var tr = triada(f); if (tr === false) L.err = T.triaun; else if (tr && tr.no) L.err = tr.pc + ': ' + T.calprog;
        if (!L.err) for (const u of adreces(f, ds)) {
          var p = await window.F360imp.prepara(u, docL(f), BUIT, tr);
          if (p.estat === 'buit') { p.treu(); continue; }
          if (p.estat !== 'be') { L.err = p.estat === 'entra' ? T.entra : p.txt; p.treu(); break; }
          var c = p.impr ? p.copies : 1; L.docs.push(p); L.n += p.fulls * c; L.imp[p.impr || T.sensimp] = 1;
          if (p.albarans > p.fulls) L.avis = T.falten.replace('%a', p.albarans).replace('%f', p.fulls);
        }
        if (L.err) { mal++; L.docs.forEach(function (p) { p.treu(); }); L.docs = []; L.n = 0; diu(f, 'mal', '✗ ' + L.err); } else if (!L.docs.length) diu(f, '', T.res); else diu(f, '', L.n + ' ' + T.fulls + (L.avis ? ' · ' + L.avis : ''));
        fulls += L.n;
      }
      if (!fulls) { estat.textContent = mal ? T.fimal : T.nores; return; }
      // 2. una sola pregunta
      var ja = llista.filter(function (f) { return f.dataset.fet === ds[0] + ds[ds.length - 1]; }).map(nom);
      var h = '<p style="font-size:20px;font-weight:700;margin:0 0 8px">' + esc(T.segur.replace('%s', fulls)) + '</p><p style="margin:0 0 8px">' + dmy(ds[0]) + (ds.length > 1 ? ' – ' + dmy(ds[ds.length - 1]) : '') + '</p><table>'
        + feina.map(function (L) { return '<tr><td><b>' + esc(nom(L.f)) + '</b></td><td>' + (L.err ? '✗ ' + esc(L.err) : L.n ? L.n + ' ' + esc(T.fulls) : '—') + '</td><td>' + esc(L.n ? '🖨️ ' + Object.keys(L.imp).join(', ') : '') + '</td></tr>' + (L.avis ? '<tr><td colspan="3">⚠ ' + esc(L.avis) + '</td></tr>' : ''); }).join('') + '</table>'
        + (ja.length ? '<p>⚠ ' + esc(T.ja + ' ' + ja.join(', ')) + '</p>' : '');
      if (!await pregunta(h, T.si)) { estat.textContent = T.cancel; return; }
      // 3. enviar, una darrere l'altra
      for (const L of feina) {
        if (!L.docs.length) continue; diu(L.f, 'ara', T.impr); estat.textContent = T.impr + ' ' + nom(L.f); var txt = '', bo = true;
        for (const p of L.docs) {
          var r = await p.envia();
          if (r.estat === 'F') txt = '✔ ' + T.fet + ' ' + r.on; else if (r.estat === 'N') txt = T.nav; else { bo = false; txt = r.estat === 'P' ? '⏳ ' + T.cua + ' ' + r.on : '✗ ' + (r.on ? r.on + ': ' : '') + r.error; break; }
        }
        diu(L.f, bo ? 'be' : 'mal', txt + (bo ? ' · ' + L.n + ' ' + T.fulls : '') + (L.avis ? ' · ⚠ ' + L.avis : '')); resum.push(nom(L.f) + (bo ? ' ' + L.n : ' ERROR'));
        if (bo) { L.f.dataset.fet = ds[0] + ds[ds.length - 1]; if (+val(L.f, 'id')) fets.push(val(L.f, 'id')); } else mal++;
      }
      estat.textContent = mal ? T.fimal : T.fi;
      var fd = new FormData(); fd.append('csrf', fm.elements.csrf.value); fd.append('fet', fets.join(',')); fd.append('des', ds[0]); fd.append('fin', ds[ds.length - 1]); fd.append('resum', resum.join(' · '));
      fetch('nit.php', { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
    } catch (e) { estat.textContent = '✗ ' + (e && e.message || e); } finally {
      feina.forEach(function (L) { L.docs.forEach(function (p) { p.treu(); }); if (L.f.classList.contains('ara')) L.f.classList.remove('ara'); });
      fm.querySelectorAll('button,input,select').forEach(function (b) { b.disabled = b.dataset.abans === '1'; }); window.removeEventListener('beforeunload', avisa); ocupat = false;
    }
  }
  function avisa(e) { e.preventDefault(); e.returnValue = ''; }
  document.getElementById('btot').addEventListener('click', function () { imprimeix(files().filter(function (f) { return camp(f, 'actiu').checked; })); });
  document.getElementById('bnova').addEventListener('click', function () { var d = document.createElement('div'); d.innerHTML = document.getElementById('tnova').innerHTML.replace(/__N__/g, nNova++); cont.appendChild(d.firstElementChild); impressores(cont.lastElementChild); canvi = true; pinta(); camp(cont.lastElementChild, 'tipus').focus(); });
  cont.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-a]'); if (!b || ocupat) return; var f = b.closest('.nl'), l = files(), i = l.indexOf(f), a = b.dataset.a;
    if (a === 'puja' && i > 0) cont.insertBefore(f, l[i - 1]); else if (a === 'baixa' && i < l.length - 1) cont.insertBefore(l[i + 1], f);
    else if (a === 'treu') { if (+val(f, 'id')) { camp(f, 'x').value = '1'; f.hidden = true; } else f.remove(); }
    else if (a === 'una') { imprimeix([f]); return; }
    else if (a === 'fil') { filtres(f); return; }
    else if (a === 'veu') { var ds = dies(); if (!ds) { estat.textContent = T.dates; return; } var x = document.createElement('a'); x.href = '#'; x.dataset.pdf = adreces(f, ds)[0]; x.dataset.titol = nom(f); document.body.appendChild(x); x.click(); x.remove(); return; }
    else return;
    canvi = true; pinta();
  });
  fm.addEventListener('change', function (ev) {
    if (!/^l\[/.test(ev.target.name || '')) return; canvi = true;
    if (/\[tipus\]$/.test(ev.target.name)) { var f = ev.target.closest('.nl'); impressores(f); posaPar(f, { p: [], t: '' }); }   // un altre llistat: els filtres de l'anterior no hi serveixen
    pinta();
  });
  fm.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' && ev.target.tagName === 'INPUT') ev.preventDefault(); });   // un Intro no desa ni imprimeix
  document.querySelectorAll('.finestra .fexit, .finestra .ftancar, .finestra .feines a[href="inici.php"]').forEach(function (n) {
    var a = n.closest('a'); if (!a || a.dataset.nit) return; a.dataset.nit = '1';
    a.addEventListener('click', function (ev) { if (ocupat) { ev.preventDefault(); return; } ev.preventDefault();   // 2.907 (l'usuari: «cuando sales de la pantalla, siempre te ha de preguntar si los guardas sí o no»): sempre, no només si hi ha canvis pregunta('<p><b>' + esc(T.desa) + '</b></p>', '✔').then(function (si) { if (!si) { location.href = 'inici.php'; return; } fm.elements.surt.value = '1'; fm.requestSubmit(); }); });
  });
  // 2.908 (l'usuari: «estoy haciendo escape y no hace nada»): Esc també pregunta Desar sí/no i surt
  function preguntaSortir() { if (ocupat || document.querySelector('dialog[open]')) return;
    pregunta('<p><b>' + esc(T.desa) + '</b></p>', '✔').then(function (si) { if (!si) { location.href = 'inici.php'; return; } fm.elements.surt.value = '1'; fm.requestSubmit(); }); }
  window.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape' || ev.repeat || ocupat || document.querySelector('dialog[open]') || document.querySelector('.modal.on')) return;
    ev.preventDefault(); ev.stopImmediatePropagation(); preguntaSortir();
  }, true);
  // 2.909: l'Esc del marc (focus fora de la pantalla) i el botó «Esc Enrere» criden erpEscMenu: aquí, la mateixa pregunta
  window.erpEscMenu = preguntaSortir;
  document.getElementById('infb').addEventListener('click', function (e) { e.preventDefault(); var p = document.getElementById('infp'); p.hidden = !p.hidden; });
  pinta();
  Promise.all(['ofi_albara', 'ofi_llistat'].map(carrega)).then(function () { files().forEach(impressores); });
})();
