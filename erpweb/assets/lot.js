// 2.628: LOTS I SACS de matèria primera (compra.js, obcompra.js, materia.php i obfab.js).
//   F360lot.gs1(codi)  → {gtin, lot, cad} del codi de fàbrica GS1, o null (igual que lot_gs1 d'inc/lots.php)
//   F360lot.demana(titol, lot, cad) → Promise {lot, cad} o null (finestra tàctil amb els dos camps; un codi GS1 els omple tots dos)
//   F360lot.sac(opcions) → llegir i activar un sac, amb «Desfer» (materia.php i obfab.php)
(function () {
  'use strict';
  var es = document.documentElement.lang === 'es', GS = String.fromCharCode(29);
  function gtinOk(g) { var s = 0, i; for (i = 0; i < 13; i++) s += +g[i] * (i % 2 ? 1 : 3); return (10 - s % 10) % 10 === +g[13]; }
  function data(v) { var m = /^(\d{2})(\d{2})(\d{2})$/.exec(v || ''); if (!m || +m[2] < 1 || +m[2] > 12) return '';
    var ult = new Date(2000 + +m[1], +m[2], 0).getDate(), d = +m[3] || ult; return d > ult ? '' : '20' + m[1] + '-' + m[2] + '-' + (d < 10 ? '0' : '') + d; }
  function gs1(c) {
    c = String(c || '').replace(/^[ \t\r\n]+|[ \t\r\n]+$/g, '').replace(/^\][A-Za-z]\d/, ''); var v = {}, m, i, n, a, l, f;
    if (/^\(\d{2,4}\)/.test(c)) { var re = /\((\d{2,4})\)([^(]*)/g; while ((m = re.exec(c))) v[m[1]] = m[2].split(GS).join('').trim(); }
    else {
      if ((m = /^0[12](\d{14})/.exec(c))) { if (!gtinOk(m[1])) return null; }
      else if (!/^1[57]\d{6}10./.test(c) && !/^00\d{18}./.test(c)) return null;
      var fix = { '00': 18, '01': 14, '02': 14, '11': 6, '12': 6, '13': 6, '15': 6, '16': 6, '17': 6, '20': 2 };
      for (i = 0, n = c.length; i < n;) {
        if (c[i] === GS) { i++; continue; }
        a = c.substr(i, 2);
        if (fix[a]) { v[a] = c.substr(i + 2, fix[a]); i += 2 + fix[a]; continue; }
        if (/^3[1-6]/.test(a)) { i += 10; continue; }
        l = ['10', '21', '22', '30', '37'].indexOf(a) >= 0 ? 2 : (/^(24|25|40|41|42)/.test(a) ? 3 : 0); if (!l) break;
        f = c.indexOf(GS, i); if (f < 0) f = n; v[c.substr(i, l)] = c.substring(i + l, f); i = f + 1;
      }
    }
    var o = { gtin: v['01'] || v['02'] || '', lot: (v['10'] || '').replace(/\s+/g, ' ').trim().slice(0, 35), cad: data(v['17']) || data(v['15']) };
    return o.gtin || o.lot || o.cad ? o : null;
  }
  function dma(f) { return f ? String(f).slice(0, 10).split('-').reverse().join('/') : ''; }
  function q3(x) { return String(Math.round((+x || 0) * 1000) / 1000).replace('.', ','); }
  function avui() { var d = new Date(), z = function (n) { return (n < 10 ? '0' : '') + n; }; return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()); }
  function caducat(c) { return !!c && String(c).slice(0, 10) < avui(); }
  function finestra(titol) { var d = document.createElement('dialog'); d.className = 'f360sac'; d.setAttribute('aria-label', titol);
    d.style.cssText = 'border:2px solid #a0522d;border-radius:10px;padding:14px;width:min(760px,94vw);max-height:90vh;overflow:auto;font:600 18px system-ui,Arial;color:#000;background:#fffdf7';
    var b = document.createElement('b'); b.textContent = titol; b.style.cssText = 'display:block;font-size:21px;margin-bottom:10px'; d.appendChild(b);
    d.addEventListener('close', function () { d.remove(); }); document.body.appendChild(d); return d; }
  function boto(txt, fons) { var b = document.createElement('button'); b.type = 'button'; b.textContent = txt; b.style.cssText = 'font:700 19px system-ui,Arial;color:#000;min-height:58px;padding:8px 18px;border:2px solid #8a5a1f;border-radius:9px;cursor:pointer;background:' + (fons || '#fff6e6'); return b; }
  // data escrita dd/mm/aa, ddmmaa o dd/mm/aaaa → aaaa-mm-dd ('' buida, null incorrecta)
  function iso(t) { t = String(t || '').trim(); if (!t) return ''; var m = /^(\d{1,2})[\/\-. ](\d{1,2})[\/\-. ](\d{2}|\d{4})$/.exec(t) || /^(\d{2})(\d{2})(\d{2}|\d{4})$/.exec(t); if (!m) return null;
    var a = +m[3] < 100 ? 2000 + +m[3] : +m[3], d = new Date(a, +m[2] - 1, +m[1]); if (d.getMonth() !== +m[2] - 1 || d.getDate() !== +m[1]) return null;
    return a + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2); }
  function demana(titol, lot, cad) { return new Promise(function (resol) { var d = finestra(titol), r = null;
    function camp(txt, v, mode) { var l = document.createElement('label'), i = document.createElement('input'); l.style.cssText = 'display:block;margin:8px 0'; l.appendChild(document.createTextNode(txt)); i.type = 'text'; i.autocomplete = 'off'; i.spellcheck = false; i.value = v; if (mode) i.setAttribute('inputmode', mode);
      i.style.cssText = 'display:block;font:700 24px system-ui;width:100%;box-sizing:border-box;padding:10px;border:2px solid #a0522d;border-radius:8px;margin-top:4px'; l.appendChild(i); d.appendChild(l); return i; }
    var il = camp(es ? 'Lote (o lee el código de fábrica del saco)' : 'Lot (o llegeix el codi de fàbrica del sac)', lot || ''), ic = camp(es ? 'Caducidad (dd/mm/aa)' : 'Caducitat (dd/mm/aa)', dma(cad), 'numeric');
    var m = document.createElement('p'); m.style.cssText = 'color:#b3261e;min-height:1.3em;margin:6px 0'; d.appendChild(m); var fila = document.createElement('div'); fila.style.cssText = 'display:flex;gap:10px';
    var ok = boto('✔ ' + (es ? 'ACEPTAR' : 'ACCEPTAR'), '#c8e6c9'), x = boto(es ? 'Cancelar' : 'Cancel·lar'); fila.appendChild(ok); fila.appendChild(x); d.appendChild(fila);
    function llegeix() { var g = gs1(il.value); if (!g) return false; il.value = g.lot; if (g.cad) ic.value = dma(g.cad); return true; }
    function fi() { llegeix(); var c = iso(ic.value); if (c === null) { m.textContent = es ? 'Fecha incorrecta. Escríbela así: dd/mm/aa' : 'Data incorrecta. Escriu-la així: dd/mm/aa'; ic.focus(); ic.select(); return; } r = { lot: il.value.trim().slice(0, 35), cad: c }; d.close(); }
    il.addEventListener('keydown', function (ev) { if (ev.key !== 'Enter') return; ev.preventDefault(); if (llegeix() && il.value && ic.value) fi(); else { ic.focus(); ic.select(); } });
    ic.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); fi(); } });
    d.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Escape') { ev.preventDefault(); d.close(); } });
    ok.addEventListener('click', fi); x.addEventListener('click', function () { d.close(); }); d.addEventListener('close', function () { resol(r); }); d.showModal(); il.focus(); il.select(); }); }
  // o: post(f, dades) → Promise · avis(text, error) · fet() · obr() → codi de l'obrador (o 0)
  function sac(o) {
    var darrer = null;   // l'última cosa feta, per DESFER
    function p(f, d) { d = d || {}; if (o.obr) d.ob = o.obr(); return o.post(f, d); }
    function tria(ls) { return new Promise(function (ok) { var d = finestra(es ? '¿De qué entrada es este saco?' : "De quina entrada és aquest sac?"), r = null;
      ls.forEach(function (l) { var b = boto('', caducat(l.cad) ? '#fddcd9' : '#fff'); b.style.cssText += ';display:block;width:100%;text-align:left;margin:6px 0';
        b.textContent = l.d + ' · ' + (l.lot ? (es ? 'Lote ' : 'Lot ') + l.lot : (es ? 'SIN LOTE' : 'SENSE LOT')) + (l.cad ? ' · cad. ' + dma(l.cad) : '') + ' · ' + l.codi + ' · ' + dma(l.f) + ' · ' + (l.pd || '') + ' · ' + (es ? 'abiertos ' : 'oberts ') + l.oberts + '/' + l.sacs;
        b.addEventListener('click', function () { r = l; d.close(); }); d.appendChild(b); });
      var x = boto(es ? 'Cancelar' : 'Cancel·lar'); x.addEventListener('click', function () { d.close(); }); d.appendChild(x);
      d.addEventListener('close', function () { ok(r); }); d.showModal(); }); }
    function activa(l) {
      var av = [];
      if (caducat(l.cad)) av.push((es ? 'ATENCIÓN: este lote está CADUCADO (' : 'ATENCIÓ: aquest lot està CADUCAT (') + dma(l.cad) + ').');
      if (+l.oberts >= +l.sacs) av.push(es ? 'De esta entrada ya se han abierto todos los sacos (' + l.sacs + ').' : "D'aquesta entrada ja s'han obert tots els sacs (" + l.sacs + ').');
      var pas = av.length ? window.erpPregunta(l.d + '\n' + av.join('\n') + '\n' + (es ? '¿Activarlo igualmente?' : 'Activar-lo igualment?')) : Promise.resolve(true);   // en ordre: no es pregunta res
      return pas.then(function (si) { if (!si) return false;
        return p('obrir', { y: l.y, k: l.k, n: l.n }).then(function (d) { if (d.error) { o.avis(d.error, true); return false; }
          darrer = { f: 'desfer', id: d.id, d: l.d }; o.avis(d.msg, !l.lot); if (o.fet) o.fet(d); return true; }); }); }
    var ocupat = false;
    function llegeix(codi) { codi = String(codi || '').trim(); if (!codi || ocupat) return Promise.resolve(false); ocupat = true;   // un lector pot enviar el codi dues vegades
      return p('etiqueta', { codi: codi }).then(function (d) { if (d.error) { o.avis(d.error, true); return false; }
        return d.ls.length === 1 ? activa(d.ls[0]) : tria(d.ls).then(function (l) { return l ? activa(l) : false; }); })
        .then(function (r) { ocupat = false; return r; }, function (e) { ocupat = false; throw e; }); }
    function acaba(m) { return p('tancar', { id: m.id }).then(function (d) { if (d.error) { o.avis(d.error, true); return; } darrer = { f: 'reobrir', id: m.id, d: m.d }; o.avis(d.msg); if (o.fet) o.fet(d); }); }
    function desfes(m) { var x = m ? { f: 'desfer', id: m.id, d: m.d } : darrer; if (!x) { o.avis(es ? 'Toca primero el saco que quieres deshacer.' : 'Toca primer el sac que vols desfer.', true); return Promise.resolve(); }
      return window.erpPregunta((es ? '¿Deshacer el último cambio de saco de «' : 'Desfer el darrer canvi de sac de «') + x.d + '»?').then(function (si) { if (!si) return;
        return p(x.f, { id: x.id }).then(function (d) { if (d.error) { o.avis(d.error, true); return; } darrer = null; o.avis(d.msg); if (o.fet) o.fet(d); }); }); }
    // finestra per llegir el sac des d'una altra pantalla (fabricació): el lector escriu i fa Intro; a sota, els sacs actius
    function obreFinestra() { var d = finestra(es ? 'Leer el saco que se abre' : "Llegir el sac que s'obre");
      var i = document.createElement('input'); i.type = 'text'; i.autocomplete = 'off'; i.spellcheck = false; i.placeholder = 'A123.2.26'; i.style.cssText = 'font:700 26px system-ui;width:100%;box-sizing:border-box;padding:10px;text-transform:uppercase;border:2px solid #a0522d;border-radius:8px';
      var m = document.createElement('p'); m.setAttribute('role', 'status'); m.style.cssText = 'min-height:1.4em;margin:10px 0'; var tb = document.createElement('div'); tb.style.cssText = 'max-height:38vh;overflow:auto;margin-bottom:10px';
      var fila = document.createElement('div'); fila.style.cssText = 'display:flex;gap:10px;flex-wrap:wrap'; var ok = boto('✔ ' + (es ? 'ACTIVAR' : 'ACTIVAR'), '#c8e6c9'), de = boto('↩ ' + (es ? 'DESHACER' : 'DESFER')), x = boto('🚪 ' + (es ? 'SALIR' : 'SORTIR'));
      [ok, de, x].forEach(function (b) { fila.appendChild(b); }); [i, m, tb, fila].forEach(function (e) { d.appendChild(e); });
      var avisFora = o.avis; o.avis = function (t, e) { m.textContent = t || ''; m.style.color = e ? '#b3261e' : '#1b5e20'; avisFora(t, e); };
      function llista() { p('sacs').then(function (r) { tb.innerHTML = ''; (r.ls || []).forEach(function (s) { var v = document.createElement('div'); v.style.cssText = 'padding:6px 4px;border-bottom:1px solid #ddd;font-size:16px' + (caducat(s.cad) ? ';color:#b3261e' : '');
        v.textContent = s.d + ' · ' + (s.lot ? (es ? 'Lote ' : 'Lot ') + s.lot : (es ? 'SIN LOTE' : 'SENSE LOT')) + (s.cad ? ' · cad. ' + dma(s.cad) : '') + ' · ' + (es ? 'quedan ' : 'queden ') + q3(s.resta); tb.appendChild(v); });
        if (!(r.ls || []).length) tb.textContent = es ? 'Ningún saco activo.' : 'Cap sac actiu.'; }); }
      function fes() { var c = i.value; i.value = ''; llegeix(c).then(function () { llista(); if (d.isConnected) i.focus(); }); }
      ok.addEventListener('click', fes); i.addEventListener('keydown', function (ev) { ev.stopPropagation(); if (ev.key === 'Enter') { ev.preventDefault(); fes(); } else if (ev.key === 'Escape') { ev.preventDefault(); d.close(); } });
      de.addEventListener('click', function () { desfes().then(llista); }); x.addEventListener('click', function () { d.close(); });
      d.addEventListener('close', function () { o.avis = avisFora; }); llista(); d.showModal(); i.focus(); }
    // lector sense cap camp triat: tecles molt seguides acabades amb Intro = un codi
    function escolta(val) { var b = '', t = 0; document.addEventListener('keydown', function (ev) { var e = ev.target;
      if (ev.ctrlKey || ev.altKey || ev.metaKey || !val() || document.querySelector('dialog[open]') || (e && /^(INPUT|TEXTAREA|SELECT)$/.test(e.tagName))) { b = ''; return; }
      var ara = Date.now(); if (ara - t > 120) b = ''; t = ara;
      if (ev.key === 'Enter') { if (b.length >= 4) { ev.preventDefault(); ev.stopPropagation(); var c = b; b = ''; llegeix(c); } return; }
      if (ev.key.length === 1) b += ev.key; }, true); }
    return { llegeix: llegeix, activa: activa, acaba: acaba, desfes: desfes, finestra: obreFinestra, escolta: escolta };
  }
  window.F360lot = { gs1: gs1, demana: demana, sac: sac, dma: dma, q3: q3, caducat: caducat };
})();
