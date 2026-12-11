// 2.81 (25/11/2026, l'usuari): Factures Rebudes › «Llegir PDF de la factura».
// Llegeix el text del PDF del proveïdor al navegador (pdf.js, gratuït, a assets/pdfjs), troba el proveïdor pel NIF,
// el número i la data de la factura i les LÍNIES D'ARTICLES (quantitat × preu − dte = import), i les posa a la pantalla
// com si s'haguessin entrat a mà. Cada línia es busca entre els articles del proveïdor (artprov) per la descripció;
// les que no es troben queden en groc per triar-ne l'article. El PDF es desa amb la factura en gravar-la (compra.php).
// Les regles particulars de cada proveïdor (REGLES, per NIF) s'afegeixen quan es prova amb factures reals.
(function () {
  'use strict';
  var boto = document.getElementById('bllegirpdf'), inp = document.getElementById('pdf_llegit');
  if (!boto || !inp) return;
  var M = {}; try { M = JSON.parse(inp.dataset.msg || '{}'); } catch (e) {}
  var C = function () { return window.erpCompra; };
  var PDFJS = new URL('assets/pdfjs/pdf.min.js?v=6.5.438', location.href).href, WORKER = new URL('assets/pdfjs/pdf.worker.min.js?v=6.5.438', location.href).href;

  // Regles per proveïdor (clau = NIF sense guions). Camps opcionals: fac, data, total (RegExp amb un grup), inici / fi (RegExp: on comencen i acaben les línies),
  // ignora (RegExp de línies que no són articles). Exemple: 'B12345678': { fac: /Factura\s+(\S+)/i, inici: /^C[oó]digo\s+Descripci/i, fi: /^Base imponible/i }
  var REGLES = {};

  // ---------- text del PDF, en línies (per posició: mateixa altura = mateixa línia; espai gran = dos espais) ----------
  function llegeixText(buf) {
    return import(PDFJS).then(function (pdfjs) {
      pdfjs.GlobalWorkerOptions.workerSrc = WORKER;
      return pdfjs.getDocument({ data: new Uint8Array(buf), isEvalSupported: false }).promise;
    }).then(function (doc) {
      var pags = []; for (var i = 1; i <= doc.numPages; i++) pags.push(i);
      return Promise.all(pags.map(function (n) { return doc.getPage(n).then(function (p) { return p.getTextContent(); }); }));
    }).then(function (conts) {
      var linies = [];
      conts.forEach(function (tc) {
        var its = tc.items.filter(function (it) { return it.str && it.str.trim() !== ''; }).map(function (it) {
          return { s: it.str, x: it.transform[4], y: it.transform[5], w: it.width || 0, h: Math.abs(it.transform[3]) || Math.abs(it.transform[0]) || 8 };
        });
        its.sort(function (a, b) { return b.y - a.y || a.x - b.x; });
        var grups = [];
        its.forEach(function (it) {
          var g = grups.length ? grups[grups.length - 1] : null;
          if (g && Math.abs(g.y - it.y) <= Math.max(2, it.h * 0.35)) g.its.push(it); else grups.push({ y: it.y, its: [it] });
        });
        grups.forEach(function (g) {
          g.its.sort(function (a, b) { return a.x - b.x; });
          var t = '', fi = null;
          g.its.forEach(function (it) {
            if (fi !== null) { var buit = it.x - fi; t += buit > it.h * 1.2 ? '  ' : (buit > it.h * 0.12 ? ' ' : ''); }
            t += it.s; fi = it.x + it.w;
          });
          t = t.replace(/\s+$/, ''); if (t.trim()) linies.push(t);
        });
      });
      return linies;
    });
  }

  // ---------- números a l'espanyola (1.234,56) i també 1234.56 ----------
  var RNUM = /-?\d{1,3}(?:\.\d{3})+(?:,\d+)?|-?\d{1,3}(?:,\d{3})+\.\d+|-?\d+[,.]\d+|-?\d+/g;
  function aNum(s) {
    s = String(s);
    if (s.indexOf(',') >= 0 && s.indexOf('.') >= 0) s = s.lastIndexOf(',') > s.lastIndexOf('.') ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
    else if (/^\-?\d{1,3}(\.\d{3}){2,}$/.test(s)) s = s.replace(/\./g, '');
    else s = s.replace(',', '.');
    return parseFloat(s);
  }
  function nums(l) {   // números de la línia (sense dates), amb posició i si porten %
    var sd = l.replace(/\b\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4}\b/g, function (m) { return Array(m.length + 1).join(' '); }), r = [], m;
    RNUM.lastIndex = 0;
    while ((m = RNUM.exec(sd))) { var seg = sd.substr(m.index + m[0].length, 2); r.push({ v: aNum(m[0]), i: m.index, t: m[0], pct: /^\s?%/.test(seg) }); }
    return r;
  }
  function data(s) { var m = /(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{2,4})/.exec(s || ''); if (!m) return '';
    var a = m[3].length === 2 ? '20' + m[3] : m[3], me = +m[2], d = +m[1]; if (me < 1 || me > 12 || d < 1 || d > 31) return '';
    return a + '-' + ('0' + me).slice(-2) + '-' + ('0' + d).slice(-2); }
  function norm(s) { return String(s || '').toUpperCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^A-Z0-9]+/g, ' ').trim(); }

  // ---------- capçalera ----------
  function nifs(text) {
    var r = [], m, re = /\b(?:ES[\s-]?)?([ABCDEFGHJKLMNPQRSUVW][\s.-]?\d{7}[\s.-]?[0-9A-J]|\d{8}[\s.-]?[A-Z]|[XYZ][\s.-]?\d{7}[\s.-]?[A-Z])\b/g;
    var t = text.toUpperCase(); while ((m = re.exec(t))) r.push(m[1].replace(/[\s.-]/g, ''));
    return r.filter(function (x, i) { return r.indexOf(x) === i; });
  }
  function despresDe(ls, re, valor) {   // valor que hi ha després de l'etiqueta (a la mateixa línia o a la següent)
    for (var i = 0; i < ls.length; i++) {
      var m = re.exec(ls[i]); if (!m) continue;
      var resta = ls[i].slice(m.index + m[0].length), v = valor.exec(resta);
      if (v) return v[1] || v[0];
      if (i + 1 < ls.length && (v = valor.exec(ls[i + 1]))) return v[1] || v[0];
    }
    return '';
  }
  function capcalera(ls, regla) {
    var text = ls.join('\n'), r = {};
    var vfac = /^\s*[:#.]?\s*([A-Z0-9][A-Z0-9\/\-.]*\d[A-Z0-9\/\-.]*)/i;
    if (regla.fac) { var m = regla.fac.exec(text); if (m) r.fac = m[1]; }
    if (!r.fac) r.fac = despresDe(ls, /(n[º°o]\.?\s*(de\s+)?(factura|fra\.?)|factura\s*(n[º°o]\.?|n[úu]m\.?|n[úu]mero)|n[úu]m(ero)?\.?\s*(de\s+)?(factura|fra\.?)|invoice\s*(no\.?|number))/i, vfac)
                 || despresDe(ls, /\bfactura\b/i, vfac);
    if (regla.data) { var d = regla.data.exec(text); if (d) r.data = data(d[1]); }
    if (!r.data) r.data = data(despresDe(ls, /(fecha|data)(\s+(de\s+)?(la\s+)?(factura|emisi[óo]n|expedici[óo]n?|fra\.?))?\s*:?/i, /(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4})/));
    if (!r.data) r.data = data(text);
    if (regla.total) { var tt = regla.total.exec(text); if (tt) r.total = aNum(tt[1]); }
    if (r.total == null) {
      var best = null;
      ls.forEach(function (l) {
        if (!/total/i.test(l) || /sub\s*total|total\s+(bruto|brut|base|iva|l[ií]neas|unidades|uds|kg|bultos|peso)/i.test(l)) return;
        var ns = nums(l).filter(function (n) { return !n.pct; }); if (!ns.length) return;
        var v = ns[ns.length - 1].v; if (best === null || v > best) best = v;
      });
      r.total = best;
    }
    return r;
  }

  // ---------- línies d'articles: quantitat × preu × (1 − dte) = import ----------
  var NOARTICLE = /total|base\s*imp|subtotal|suma|i\.?v\.?a|recargo|rec\.\s*eq|r\.\s*e\.|vencim|forma\s+de\s+pago|iban|portes\s+debidos|p[aá]gina|albar[aá]n\s+n|pedido\s+n/i;
  function liniesArticles(ls, regla) {
    var r = [], dins = !regla.inici;
    ls.forEach(function (l) {
      if (regla.inici && regla.inici.test(l)) { dins = true; return; }
      if (regla.fi && regla.fi.test(l)) { dins = false; return; }
      if (!dins || NOARTICLE.test(l) || (regla.ignora && regla.ignora.test(l))) return;
      var ns = nums(l); if (ns.length < 3) return;
      var trobat = null;
      for (var k = ns.length - 1; k >= Math.max(2, ns.length - 3) && !trobat; k--) {   // l'import pot anar seguit de l'IVA o d'un altre número
        var imp = ns[k].v; if (!(imp > 0) || ns[k].pct) continue;
        var tol = Math.max(0.02, Math.abs(imp) * 0.006);
        for (var i = 0; i < k && !trobat; i++) for (var j = i + 1; j < k && !trobat; j++) {
          var a = ns[i].v, b = ns[j].v; if (!(a > 0) || !(b > 0) || ns[i].pct || ns[j].pct) continue;
          if (Math.abs(a * b - imp) <= tol) trobat = { can: a, pre: b, dto: 0, imp: imp, ini: ns[i].i, k: k };
          else for (var x = j + 1; x < k && !trobat; x++) {   // amb descompte entre el preu i l'import
            var dd = ns[x].v; if (dd > 0 && dd < 100 && Math.abs(a * b * (1 - dd / 100) - imp) <= tol) trobat = { can: a, pre: b, dto: dd, imp: imp, ini: ns[i].i, k: k };
          }
        }
      }
      if (!trobat) return;
      var des = l.slice(0, trobat.ini).replace(/\s+/g, ' ').trim(), ref = '';
      var mr = /^([A-Z0-9][A-Z0-9.\/-]{1,14})\s+(.*)$/i.exec(des);
      if (mr && /\d/.test(mr[1]) && mr[2]) { ref = mr[1]; des = mr[2]; }
      if (!des) { des = l.replace(RNUM, ' ').replace(/\s+/g, ' ').trim(); }
      var pc = ns.filter(function (n) { return n.pct && n.v >= 0 && n.v <= 21; }).map(function (n) { return n.v; }).pop();
      if (pc == null && trobat.k < ns.length - 1) { var dq = ns[ns.length - 1].v; if ([0, 2, 4, 5, 7.5, 10, 21].indexOf(dq) >= 0) pc = dq; }
      r.push({ ref: ref, des: des, can: trobat.can, pre: trobat.pre, dto: trobat.dto, imp: trobat.imp, iva: pc });
    });
    return r;
  }

  // ---------- cada línia → article del proveïdor (artprov) per la referència (codi de barres) o la descripció ----------
  function paraules(s) { return norm(s).split(' ').filter(function (w) { return w.length >= 2; }); }
  function semblanca(a, b) {
    var pa = paraules(a), pb = paraules(b); if (!pa.length || !pb.length) return 0;
    var com = pa.filter(function (w) { return pb.indexOf(w) >= 0; }).length;
    return 2 * com / (pa.length + pb.length);
  }
  function busca(l, arts) {
    var nd = norm(l.des), nr = norm(l.ref), millor = null, punts = 0;
    arts.forEach(function (a) {
      var p = 0;
      if (nr && (norm(a.cf) === nr || norm(a.bar) === nr)) p = 1;   // 2.83: codi del proveïdor (Codi Article Fabricant de la fila)
      else if (nd && (norm(a.dp) === nd || norm(a.da) === nd)) p = 0.99;
      else p = Math.max(semblanca(l.des, a.dp), semblanca(l.des, a.da));
      if (p > punts) { punts = p; millor = a; }
    });
    return punts >= 0.6 ? millor : null;
  }
  // 2.83: clau del concepte per aprendre'n l'article: paraules sense números (fora dates, períodes i imports)
  function clauDe(des) { return norm(des).split(' ').filter(function (w) { return w.length >= 2 && !/\d/.test(w); }).join(' ').slice(0, 80); }
  // Article de cada línia, per ordre: 1) el que s'ha après (mateix concepte); 2) la línia de l'última factura amb el mateix import;
  // 3) els articles del proveïdor per la referència o la descripció. Torna { art, des, iva, com } o null.
  function articleDe(l, x, usades) {
    var k = clauDe(l.des), millor = null, punts = 0;
    (x.apres || []).forEach(function (a) {
      var p = a.clau === k ? 1 : semblanca(k, a.clau);
      if (p > punts) { punts = p; millor = a; }
    });
    // 2.83: primer el codi del proveïdor (segur), després el que s'ha après, la factura anterior i la descripció
    var nr = norm(l.ref);
    if (nr) { var cf = (x.arts || []).filter(function (a) { return norm(a.cf) === nr; })[0]; if (cf) return { art: cf.c, num: cf.n, des: cf.dp || cf.da, iva: +cf.iva, com: 'codi' }; }
    if (millor && punts >= 0.75) return { art: millor.art, num: millor.num, des: millor.des, iva: +millor.iva, com: 'apres' };
    var imp = Math.round(l.imp * 100) / 100;
    for (var i = 0; i < (x.ultima || []).length; i++) {
      var u = x.ultima[i]; if (usades[i]) continue;
      if (Math.abs(Math.round(+u.imp * 100) / 100 - imp) < 0.005) { usades[i] = true; return { art: u.art, num: u.numc, des: u.des, iva: +u.iva, com: 'ultima' }; }
    }
    var a = busca(l, x.arts || []);
    return a ? { art: a.c, num: a.n, des: a.dp || a.da, iva: +a.iva, com: 'art' } : null;
  }
  function filaDe(x, art, num) { return (x.arts || []).filter(function (a) { return String(a.c) === String(art) && String(a.n) === String(num); })[0] || null; }

  // ---------- diàleg final ----------
  function mostra(files, text, ia) {
    var d = document.createElement('dialog'); d.className = 'dpregunta dpdf';
    d.innerHTML = '<h3></h3><table></table><details><summary></summary><pre></pre></details><div class="botons"><button type="button" class="si"></button></div>';
    d.querySelector('h3').textContent = (ia === 'xml' ? M.titolxml : ia ? M.titolia : M.titol) || 'PDF';
    var tb = d.querySelector('table');
    files.forEach(function (f) { var tr = tb.insertRow(), a = tr.insertCell(), b = tr.insertCell(); a.textContent = f[0]; b.textContent = f[1]; if (f[2]) tr.className = f[2]; });
    d.querySelector('summary').textContent = (ia === 'xml' ? M.dadesxml : ia ? M.dadesia : M.textpdf) || 'Text';
    d.querySelector('pre').textContent = text;
    d.querySelector('.si').textContent = M.ok || 'OK';
    d.querySelector('.si').addEventListener('click', function () { d.close(); });
    d.addEventListener('close', function () { d.remove(); });
    document.body.appendChild(d); d.showModal(); d.querySelector('.si').focus();
  }
  function f2(v) { return v == null || isNaN(v) ? '—' : v.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

  // ---------- 2.82: lectura amb IA (llegirpdf_ia.php → API de Claude): mateixes dades que la lectura gratuïta ----------
  // 2.374 (l'usuari): una FOTO del document es redueix al navegador (costat llarg 2000 px, JPEG) abans d'enviar-la a la IA
  function esFoto(f) { return /^image\//.test(f.type || '') || /\.(jpe?g|png|webp)$/i.test(f.name || ''); }
  function redueix(f) {
    if (!esFoto(f)) return Promise.resolve(f);
    return new Promise(function (ok) {
      var url = URL.createObjectURL(f), im = new Image();
      im.onload = function () {
        var k = Math.min(1, 2000 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
        c.width = Math.round(im.naturalWidth * k); c.height = Math.round(im.naturalHeight * k);
        c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
        c.toBlob(function (b) { ok(b ? new File([b], 'albara.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', 0.88);
      };
      im.onerror = function () { URL.revokeObjectURL(url); ok(f); };
      im.src = url;
    });
  }
  function llegeixIA(fitxer) {
    return redueix(fitxer).then(function (fitxer) {
    var fd = new FormData(); fd.append('csrf', inp.dataset.csrf || ''); fd.append('pdf', fitxer, fitxer.name || 'factura.pdf');
    return fetch('llegirpdf_ia.php', { method: 'POST', body: fd, credentials: 'same-origin' }); }).then(function (r) {
      if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json();
    }).then(function (x) {
      if (x.error) { var e = new Error(x.error); e.perUsuari = true; throw e; }
      var d = x.dades || {}, n = function (v) { var f = parseFloat(v); return isNaN(f) ? 0 : f; };
      var lin = (d.linies || []).map(function (l) {
        var can = n(l.quantitat), pre = n(l.preu), imp = n(l.import), dto = n(l.dte), pv = n(l.punt_verd);
        var uni = n(l.caixes), env = n(l.unitats_caixa);   // 2.375 (l'usuari): caixes i envàs
        if (!(can > 0) && uni > 0 && env > 0) can = uni * env;
        // 2.376 (l'usuari): preu per caixa → aquí es passa a preu per UNITAT (després, si la fila del proveïdor va per caixes, es torna a posar per caixa)
        if (l.preu_per_caixa && pre > 0) { var upc = env > 0 ? env : (uni > 0 && can > 0 ? can / uni : 0); if (upc > 0) { pre = pre / upc; pv = pv / upc; } }
        if (!(can > 0) || !(pre > 0)) { can = 1; pre = imp; dto = 0; pv = 0; uni = 0; env = 0; }
        return { ref: String(l.referencia || ''), des: String(l.descripcio || '').replace(/\s+/g, ' ').trim(), uni: uni > 0 ? uni : '', env: env > 0 ? env : '', can: can, pre: pre, dto: dto, pv: pv, imp: imp, iva: n(l.iva) };
      });
      var dt = /^\d{4}-\d{2}-\d{2}$/.test(d.data_factura || '') ? d.data_factura : data(d.data_factura || '');
      var text = JSON.stringify({ nif_proveidor: d.nif_proveidor, nom_proveidor: d.nom_proveidor, numero_factura: d.numero_factura, data_factura: d.data_factura, total: d.total, albarans: d.albarans, linies: d.linies, model: d._model, tokens: d._tokens }, null, 2);
      return { nifs: nifs(String(d.nif_proveidor || '')).concat(String(d.nif_proveidor || '').replace(/[^A-Za-z0-9]/g, '').toUpperCase().replace(/^ES/, '')).filter(Boolean),
               cap: { fac: String(d.numero_factura || ''), data: dt, total: d.total == null ? null : n(d.total) }, lin: lin, text: text, cost: d._cost, regla: null, nom: String(d.nom_proveidor || ''),
               albs: (d.albarans || []).map(String) };   // 2.650: albarans que diu la factura
    });
  }
  // ---------- 2.562 (l'usuari): FACTURA ELECTRÒNICA (XML: Facturae, UBL, CII) → llegirxml.php. Dades exactes, sense IA i sense cost ----------
  function esXml(f) { return /\.(xml|xsig)$/i.test(f.name || '') || /[\/+]xml$/.test(f.type || ''); }
  function llegeixXML(fitxer) {
    var fd = new FormData(); fd.append('csrf', inp.dataset.csrf || ''); fd.append('pdf', fitxer, fitxer.name || 'factura.xml');
    return fetch('llegirxml.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
      if (r.status === 401) { location = 'login.php'; throw new Error('sessió'); } return r.json();
    }).then(function (x) {
      if (x.error) { var e = new Error(x.error); e.perUsuari = true; throw e; }
      var d = x.dades;
      return { nifs: [d.nif_proveidor].filter(Boolean), cap: { fac: d.numero_factura, data: d.data_factura, total: d.total }, nom: d.nif_proveidor ? '' : d.nom_proveidor, text: JSON.stringify(d, null, 2), xml: d,
               lin: d.linies.map(function (l) { return { ref: l.referencia, des: l.descripcio, can: l.quantitat, pre: l.preu, dto: l.dte, pv: 0, imp: l.import, iva: l.iva, caixa: l.per_caixa }; }) };
    });
  }
  // L'import que sortirà a la pantalla (quantitat amb 3 decimals, preu amb 4: posaLinies de compra.js)
  function impPantalla(l) {
    var c = l.mu && +l.uni ? +l.uni : +(+l.can).toFixed(3), p = Math.round(l.pre * 10000) / 10000;
    return +(c * p * (1 - (+l.dto || 0) / 100)).toFixed(2);
  }
  // Les bases de la factura manen: els descomptes o càrrecs generals i els cèntims d'arrodonir el preu van en una línia a part per cada IVA
  function ajustos(d, ls) {
    var r = [];
    d.bases.forEach(function (b) {
      var s = 0, n = 0; ls.forEach(function (l) { if (Math.abs((+l.iva || 0) - b.iva) < 0.001) { s += impPantalla(l); n++; } });
      var dif = Math.round((b.base - s) * 100) / 100; if (Math.abs(dif) < 0.01) return;
      if (!d.ajust && (!n || Math.abs(dif) > Math.max(0.05, 0.002 * Math.abs(b.base)))) return;   // diferència de debò: no s'amaga, surt com a NO QUADRA
      r.push({ art: '', numc: '', des: String(d.ajust ? M.ajust : M.arrod).slice(0, 35), uni: '', env: '', can: dif < 0 ? -1 : 1, pre: Math.abs(dif), dto: 0, pv: 0, iva: b.iva, mu: 0,
               _preU: Math.abs(dif), _pvU: 0, _sense: false, _ajust: true, _clau: '', _ref: '', _com: 'ajust', _pdes: d.ajust ? M.ajust : M.arrod, _fila: null });
    });
    return r;
  }
  function llegeixGratis(fitxer) {
    return fitxer.arrayBuffer().then(llegeixText).then(function (ls) {
      var text = ls.join('\n');
      if (!text.replace(/\s/g, '')) { var e = new Error(M.sensetext); e.perUsuari = true; throw e; }
      return { nifs: nifs(text), ls: ls, text: text };
    });
  }

  // ---------- 2.650 (l'usuari): FACTURA llegida → primer es busquen els albarans del proveïdor que encara no tenen factura ----------
  // Es marquen sols els que surten a la factura (número d'albarà del proveïdor) o, si no, els que sumen el total. Si no n'hi ha cap, es pregunta si s'entra la factura.
  function nAlb(s) { return String(s || '').toUpperCase().replace(/[^A-Z0-9]/g, '').replace(/^0+/, ''); }
  function primerAlbarans(c, pv, cap, r, omple) {
    c.albaransPend().then(function (fs) {
      var nomP = pv.c + ' · ' + (pv.raz || '');
      if (!fs.length) {
        c.pregunta((M.noalbs || 'No he trobat cap albarà de %s sense factura. Vols entrar la factura?').replace('%s', nomP)).then(function (si) { if (si) omple(); });
        return;
      }
      var txt = nAlb(r.text), dels = (r.albs || []).map(nAlb).filter(function (a) { return a.length >= 3; }), algun = false;
      fs.forEach(function (f) {
        var v = nAlb(f.veh); f.marca = false; if (v.length < 3) return;
        if (dels.some(function (a) { return a === v || (a.length >= 4 && v.length >= 4 && (a.slice(-v.length) === v || v.slice(-a.length) === a)); }) || (v.length >= 5 && txt.indexOf(v) >= 0)) { f.marca = true; algun = true; }
      });
      var tot = cap.total != null ? +cap.total : null;
      if (!algun && tot != null) {
        var tots = fs.reduce(function (s, f) { return s + (+f.pts || 0); }, 0);
        if (Math.abs(tots - tot) <= 0.05) fs.forEach(function (f) { f.marca = true; });
        else fs.forEach(function (f) { if (Math.abs((+f.pts || 0) - tot) <= 0.05) f.marca = true; });
      }
      dialegAlbarans(fs, nomP, cap, tot).then(function (q) {
        if (q === 'fac') { omple(); return; }
        if (!q) return;
        c.passaAlbarans(q).then(function () {
          var s = q.reduce(function (a, f) { return a + (+f.pts || 0); }, 0), ok = tot != null && Math.abs(s - tot) <= 0.05;
          mostra([[M.prov, nomP], [M.fac, cap.fac || M.notrobat], [M.albsposats || 'Albarans', q.map(function (f) { return f.r; }).join('\n')],
                  [M.totalbs || 'Total dels albarans', f2(s)], [M.totpdf, f2(tot)], [M.totcalc, ok ? M.quadra : M.noquadra, ok ? 'bo' : 'mal']], r.text, ambIA);
        });
      });
    }).catch(function () { omple(); });
  }
  function dialegAlbarans(fs, nomP, cap, tot) {
    return new Promise(function (resol) {
      var d = document.createElement('dialog'), res = null; d.className = 'dpregunta dpdf dalbs';
      d.innerHTML = '<h3></h3><p class="cap"></p><ul class="llalb"></ul><p class="suma"></p><div class="botons"><button type="button" class="si"></button><button type="button" class="fac"></button><button type="button" class="no"></button></div>';
      d.querySelector('h3').textContent = (M.albstitol || 'Albarans de %s sense factura').replace('%s', nomP);
      d.querySelector('.cap').textContent = (M.fac || 'Factura') + ' ' + (cap.fac || '') + ' · ' + (M.totpdf || 'Total') + ': ' + f2(tot) + ' €';
      var ul = d.querySelector('ul'), suma = d.querySelector('.suma');
      fs.forEach(function (f, i) {
        var li = document.createElement('li'), lb = document.createElement('label'), ck = document.createElement('input'); ck.type = 'checkbox'; ck.checked = !!f.marca; ck.dataset.i = i;
        var sp = document.createElement('span'); sp.textContent = f.r + ' · ' + f.n; lb.appendChild(ck); lb.appendChild(sp); li.appendChild(lb); ul.appendChild(li);
      });
      var marcats = function () { return fs.filter(function (f, i) { return ul.querySelector('input[data-i="' + i + '"]').checked; }); };
      var calc = function () {
        var m = marcats(), s = m.reduce(function (a, f) { return a + (+f.pts || 0); }, 0), ok = tot != null && Math.abs(s - tot) <= 0.05;
        suma.textContent = (M.albsmarcats || 'Marcats') + ': ' + m.length + ' · ' + f2(s) + ' €' + (m.length && tot != null ? ' · ' + (ok ? M.quadra : M.noquadra) : '');
        suma.className = 'suma ' + (m.length ? (ok ? 'bo' : 'mal') : ''); d.querySelector('.si').disabled = !m.length;
      };
      ul.addEventListener('change', calc);
      d.querySelector('.si').textContent = M.albsfer || 'Fer la factura amb els albarans marcats';
      d.querySelector('.fac').textContent = M.albsno || 'Entrar la factura llegida (sense albarans)';
      d.querySelector('.no').textContent = M.cancel || 'Cancel·lar';
      d.querySelector('.si').addEventListener('click', function () { res = marcats(); d.close(); });
      d.querySelector('.fac').addEventListener('click', function () { res = 'fac'; d.close(); });
      d.querySelector('.no').addEventListener('click', function () { d.close(); });
      d.addEventListener('close', function () { d.remove(); resol(res); });
      document.body.appendChild(d); calc(); d.showModal(); (d.querySelector('.si').disabled ? d.querySelector('.fac') : d.querySelector('.si')).focus();
    });
  }

  function processa(fitxer, ambIA) {
    var c = C(); if (!c) return;
    var espera = document.createElement('dialog'); espera.className = 'dpregunta'; espera.innerHTML = '<p></p>'; espera.querySelector('p').textContent = (ambIA === 'xml' ? M.xmllegint : ambIA ? M.iallegint : M.llegint) || '...';
    document.body.appendChild(espera); espera.showModal();
    var tanca = function () { if (espera.open) espera.close(); espera.remove(); };
    (ambIA === 'xml' ? llegeixXML(fitxer) : ambIA ? llegeixIA(fitxer) : llegeixGratis(fitxer)).then(function (r) {
      var text = r.text, nf = r.nifs;
      return c.api('f=prov_nif&nifs=' + encodeURIComponent(nf.join(',')) + (r.nom ? '&nom=' + encodeURIComponent(r.nom) : '')).then(function (pv) {
        var cap = r.cap, lin = r.lin;
        if (!ambIA) { var regla = (pv && pv.nif && REGLES[pv.nif]) || {}; cap = capcalera(r.ls, regla); lin = liniesArticles(r.ls, regla); }
        var arts = pv && pv.c ? c.api('f=pdf_arts&prov=' + pv.c) : Promise.resolve({});
        return arts.then(function (x) {
          // 2.83: fora les línies a 0,00; els descomptes com a FACWIN (quantitat negativa, preu positiu)
          lin = lin.filter(function (l) { return Math.abs(l.imp != null ? l.imp : l.can * l.pre) >= 0.005; }).map(function (l) {
            if (l.pre < 0 && l.can > 0) { l.can = -l.can; l.pre = -l.pre; } return l; });
          tanca();
          var fr = document.querySelector('form.compra');
          if (fr) { if (r.xml) fr.dataset.xmlre = r.xml.recarrec ? '1' : '0'; else delete fr.dataset.xmlre; }   // 2.562: el R.Equiv. el diu la factura electrònica (compra.js)
          if (r.xml) { var cre = document.getElementById('alb_re'); if (cre) { cre.checked = !!r.xml.recarrec; cre.dispatchEvent(new Event('change')); } }
          if (pv && pv.c) { c.prov.value = pv.c; c.prov.dispatchEvent(new Event('change')); }
          var fm = document.querySelector('form.compra'), esAlb = !!fm && fm.dataset.t === 'alb';
          var fac = document.querySelector('input[name="alb_veh"]'), dfr = document.querySelector('input[name="alb_fecf"]');
          if (fac && cap.fac) fac.value = String(cap.fac).slice(0, esAlb ? 12 : 25);
          if (dfr && cap.data) dfr.value = cap.data;
          // 2.650 (l'usuari: «en facturas tendría que buscar primero en albaranes y si no lo encuentra pedir si se quiere entrar la factura»)
          if (!esAlb && fm && fm.dataset.t === 'fac' && pv && pv.c && c.albaransPend && !r.xml) { primerAlbarans(c, pv, cap, r, omple); return; }
          omple();
          function omple() {
          var ambArt = 0, dubte = 0, usades = {};
          var ls2 = lin.map(function (l) {
            var a = articleDe(l, x, usades); if (a) { ambArt++; if (a.com === 'art') dubte++; }
            var iva = l.iva != null && l.iva !== '' ? l.iva : (a ? a.iva : '');   // l'IVA de la factura mana; si no en diu, el de l'article
            var fila = a && a.num ? filaDe(x, a.art, a.num) : null;
            // 2.562: factura electrònica en CAIXES i la fila del proveïdor sap quantes unitats porta la caixa → unitats i preu per unitat
            if (l.caixa && fila && +fila.cenv > 0) { l.uni = l.can; l.env = +fila.cenv; l.can = l.can * l.env; l.pre = l.pre / l.env; }
            // 2.376 (l'usuari): la fila del proveïdor amb «Càlcul per Caixes» → preu i punt verd per CAIXA (import = caixes × preu)
            var env = +l.env || (fila ? +fila.cenv : 0) || 0, uni = l.uni != null && l.uni !== '' ? +l.uni : '', mu = !!(fila && +fila.mu && env > 0);
            if (mu && !(uni > 0)) uni = Math.round(l.can / env * 1000) / 1000;
            var k = mu ? env : 1;
            return { art: a ? a.art : '', numc: a && a.num ? a.num : '', des: String(a ? a.des : l.des).slice(0, 35), uni: uni, env: env || '', can: l.can, pre: l.pre * k, dto: l.dto, pv: (l.pv || 0) * k, iva: iva, mu: mu ? 1 : 0,
                     _preU: l.pre, _pvU: l.pv || 0, _sense: !a, _clau: clauDe(l.des), _ref: l.ref || '', _com: a ? a.com : '', _pdes: l.des, _fila: fila };
          });
          var nArt = ls2.length; if (r.xml) ls2 = ls2.concat(ajustos(r.xml, ls2));
          var trs = ls2.length ? c.posaLinies(ls2) : [];
          trs.forEach(function (tr, i) {
            var L = ls2[i]; if (L._ajust) return;   // 2.562: línia d'ajust (sense article)
            // 2.374 (l'usuari): el preu, el dte i el text del document queden a la línia (si es canvia l'article, manen els del document)
            tr.dataset.pdfpre = String(Math.round(L._preU * 100000) / 100000); tr.dataset.pdfpv = String(Math.round(L._pvU * 100000) / 100000); tr.dataset.pdfdto = L.dto ? (+L.dto).toFixed(2) : ''; tr.dataset.pdfdes = String(L._pdes || '').slice(0, 40);
            tr.title = (M.prov || 'Proveïdor') + ': ' + (L._pdes || '');
            // VERD = trobat segur (codi del proveïdor, après d'abans o la mateixa línia de l'últim document): s'accepta tal qual.
            // TARONJA = trobat per semblança del nom: comprovar. GROC = no trobat: lupa per triar el nostre article (en desar, s'aprèn).
            if (L._sense) tr.classList.add('pdfsense'); else tr.classList.add(L._com === 'art' ? 'pdfdubte' : 'pdfok');
            if (L._sense || L._com === 'art') {
              var ia0 = tr.querySelector('input[name$="[art]"]'), bl = document.createElement('button');
              bl.type = 'button'; bl.className = 'lupapdf'; bl.textContent = '🔍'; bl.title = M.buscar || 'Buscar'; bl.tabIndex = -1;
              bl.addEventListener('click', function () {
                if (!window.erpCercaCamp || !ia0) return;
                var w = norm(L._pdes).split(' ').filter(function (p) { return p.length >= 3 && !/\d/.test(p); })[0] || '';
                window.erpCercaCamp(ia0, { tipus: 'artcompra', titol: (M.buscar || 'Buscar') + ': ' + (L._pdes || ''), q: w });
              });
              if (ia0) ia0.parentNode.appendChild(bl);
            }
            if (L._fila && +L._fila.pac > 0) { tr.dataset.pac = L._fila.pac; tr.dataset.pacd = L._fila.pacd || ''; tr.dataset.paca = L._fila.paca || ''; }   // avís del preu pactat
            // concepte i codi del proveïdor amagats a la línia: en desar, la Oficina aprèn l'article/fila i guarda el codi a la fila (compra.php)
            var ia = tr.querySelector('input[name$="[art]"]');
            [['pdfk', L._clau], ['pdfref', L._ref]].forEach(function (p) {
              if (ia && p[1]) { var h = document.createElement('input'); h.type = 'hidden'; h.name = ia.name.replace(/\[art\]$/, '[' + p[0] + ']'); h.value = p[1]; ia.parentNode.appendChild(h); }
            });
          });
          if (c.repassa) c.repassa();
          // total calculat: bases per IVA + quotes (sense R.Equiv. ni dte general)
          var per = {}; ls2.forEach(function (l) { var k = +l.iva || 0; per[k] = (per[k] || 0) + Math.round((l.can * l._preU * (1 - (l.dto || 0) / 100) + l.can * (l._pvU || 0)) * 100) / 100; });   // 2.374: amb el punt verd
          if (r.xml) { per = {}; ls2.forEach(function (l) { var k = +l.iva || 0; per[k] = (per[k] || 0) + impPantalla(l); }); }   // 2.562: els imports que es desaran
          var calc = r.xml ? r.xml.recarrec : 0; Object.keys(per).forEach(function (k) { var b = Math.round(per[k] * 100) / 100; calc += b + Math.round(b * k) / 100; }); calc = Math.round(calc * 100) / 100;
          var quadra = cap.total != null && Math.abs(calc - cap.total) <= 0.05;
          var files = [
            [M.prov, pv && pv.c ? pv.c + ' · ' + pv.raz : (M.noprov + (nf.length ? ' (' + nf.join(', ') + ')' : '')), pv && pv.c ? '' : 'mal'],
            [M.fac, cap.fac || M.notrobat, cap.fac ? '' : 'mal'], [M.data, cap.data ? cap.data.split('-').reverse().join('/') : M.notrobat, cap.data ? '' : 'mal'],
            [M.linies, nArt ? nArt + ' · ' + (ambArt - dubte) + ' ' + M.ambart + (dubte ? ' · ' + dubte + ' ' + (M.ambdubte || '') : '') + (nArt - ambArt ? ' · ' + (nArt - ambArt) + ' ' + M.senseart : '') : M.cap, nArt && ambArt === nArt && !dubte ? '' : 'mal'],
            [r.xml ? M.totxml : M.totpdf, f2(cap.total)], [M.totcalc, f2(calc) + ' · ' + (quadra ? M.quadra : M.noquadra), quadra ? 'bo' : 'mal'],
          ];
          if (r.xml) {
            if (r.xml.irpf) files.push(['IRPF', f2(r.xml.irpf) + ' · ' + M.irpf, 'dubte']);
            (r.xml.venciments || []).forEach(function (v) { if (v.data) files.push([M.venc, v.data.split('-').reverse().join('/') + ' · ' + f2(v.import)]); });
            files = (r.xml.avisos || []).map(function (a) { return ['⚠', a, 'mal']; }).concat(files);
          }
          if (ambIA && r.cost != null) files.push([M.iacost, r.cost.toLocaleString('es-ES', { minimumFractionDigits: 3, maximumFractionDigits: 4 }) + ' $']);
          // 2.374 (l'usuari): les línies tal com les porta el proveïdor, al costat del nostre article (per veure si concorden)
          ls2.forEach(function (l) {
            files.push(['· ' + (l._pdes || ''), l._sense ? '—' : ((l.art + (l.numc ? '/' + l.numc : '') + ' ' + l.des).trim() + (l._ajust ? ' · ' + f2(l.can * l.pre) : '')), l._sense ? 'mal' : (l._com === 'art' ? 'dubte' : 'bo')]);
          });
          mostra(files, text, ambIA);
          }
        });
      });
    }).catch(function (e) { tanca(); if (window.console) console.error(e); c.pregunta(e && e.perUsuari ? e.message : (ambIA === 'xml' ? M.noxml : M.nopdf), true); });
  }

  var ambIA = false, ACC = inp.accept;
  // ---- 2.647 (l'usuari): document de la CARPETA DE DOCUMENTS DE COMPRA (bustia_compra.php): s'obre aquí sol, es llegeix gratis (PDF) o amb la IA,
  //      i els botons «Llegir PDF» / «Llegir amb IA» el tornen a llegir (sense demanar cap fitxer). En desar, queda com a document de l'albarà o la factura.
  var fitxerBustia = null;
  var llegides = function (c) { return Array.prototype.filter.call(c.tbody.rows, function (tr) { return /\bpdf(ok|dubte|sense)\b/.test(tr.className); }); };
  function rellegeix(ia) {
    var c = C(); if (!c) return;
    if (ia === true && !inp.dataset.ia) { c.pregunta(M.iasenseclau, true); return; }
    if (ia !== true && esFoto(fitxerBustia)) { c.pregunta(M.foto || M.iasenseclau, true); return; }
    var ls = llegides(c);
    (ls.length ? c.pregunta(M.rellegir) : Promise.resolve(true)).then(function (si) {
      if (!si) return; ls.forEach(function (tr) { tr.remove(); }); ambIA = ia; processa(fitxerBustia, ia); });
  }
  if (inp.dataset.bustia) window.addEventListener('load', function () {
    fetch('bustia_compra.php?f=' + encodeURIComponent(inp.dataset.bustia), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.blob(); }).then(function (b) {
      var f = new File([b], inp.dataset.bustianom || 'document.pdf', { type: b.type || 'application/pdf' });
      try { var dt = new DataTransfer(); dt.items.add(f); inp.files = dt.files; } catch (e) {}   // es desa amb el document en gravar-lo
      fitxerBustia = f;
      var ia = !!inp.dataset.bustiaia || esFoto(f), c = C();
      if (ia && !inp.dataset.ia) { if (c) c.pregunta(M.foto || M.iasenseclau, true); return; }
      ambIA = ia; processa(f, ia);
    }).catch(function (e) { if (window.console) console.error(e); var c = C(); if (c) c.pregunta(M.nobustia, true); });
  });
  function obre(ia) {
    var c = C(); if (!c) return;
    if (fitxerBustia && ia !== 'xml') { rellegeix(ia); return; }
    if (ia === true && !inp.dataset.ia) { c.pregunta(M.iasenseclau, true); return; }
    var te = Array.prototype.some.call(c.tbody.rows, function (tr) { return !c.buida(tr); });
    (te ? c.pregunta(M.jahiha) : Promise.resolve(true)).then(function (si) { if (si) { ambIA = ia; inp.accept = ia === 'xml' ? '.xml,.xsig,application/xml,text/xml' : ACC; inp.value = ''; inp.click(); } });
  }
  boto.addEventListener('click', function () { obre(false); });
  var botoIA = document.getElementById('bllegiria'); if (botoIA) botoIA.addEventListener('click', function () { obre(true); });
  var botoX = document.getElementById('bllegirxml'); if (botoX) botoX.addEventListener('click', function () { obre('xml'); });
  inp.addEventListener('change', function () {
    if (!(inp.files && inp.files[0])) return;
    var f = inp.files[0];
    if (botoX) { if (esXml(f)) { processa(f, 'xml'); return; } if (ambIA === 'xml') { inp.value = ''; C().pregunta(M.noxml, true); return; } }   // 2.562
    // 2.374: una foto només es pot llegir amb la IA (si n'hi ha, s'hi passa sola)
    if (!ambIA && esFoto(f)) { if (inp.dataset.ia) ambIA = true; else { var c = C(); if (c) c.pregunta(M.foto || M.iasenseclau, true); return; } }
    processa(f, ambIA);
  });
})();
